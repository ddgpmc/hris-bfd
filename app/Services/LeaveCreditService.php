<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Holiday;
use App\Models\LeaveCreditBalance;
use App\Models\LeaveCreditTransaction;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveCreditService
{
    public const DEFAULT_LEAVE_TYPES = [
        'Vacation Leave',
        'Sick Leave',
        'Emergency Leave',
    ];

    public function __construct(private readonly AseanHolidayService $aseanHolidays) {}

    public function leaveTypeOptions(?User $user = null): Collection
    {
        $types = collect(self::DEFAULT_LEAVE_TYPES);

        if ($user) {
            $types = $types
                ->merge($user->leaveCreditBalances()->pluck('leave_type'))
                ->merge($user->leaveRequests()->select('leave_type')->distinct()->pluck('leave_type'));
        } else {
            $types = $types
                ->merge(LeaveCreditBalance::query()->select('leave_type')->distinct()->pluck('leave_type'))
                ->merge(LeaveRequest::query()->select('leave_type')->distinct()->pluck('leave_type'));
        }

        return $types
            ->filter()
            ->map(fn (string $type): string => trim($type))
            ->unique()
            ->sort()
            ->values();
    }

    public function previewUsage(User $user, string $leaveType, string|CarbonInterface $startDate, string|CarbonInterface $endDate): array
    {
        $start = $this->asDate($startDate);
        $end = $this->asDate($endDate);
        $countryCode = $this->holidayCountryForUser($user);
        $leaveDays = $this->countLeaveDays($start, $end, $countryCode);
        $balance = $this->balanceFor($user, $leaveType, (int) $start->year);
        $availableCredits = $balance?->remainingCredits() ?? 0.0;
        $paidDays = min($leaveDays, $availableCredits);

        return [
            'leave_days' => $leaveDays,
            'available_credits' => $availableCredits,
            'paid_days' => $paidDays,
            'unpaid_days' => max(0, $leaveDays - $paidDays),
            'balance' => $balance,
        ];
    }

    public function countLeaveDays(string|CarbonInterface $startDate, string|CarbonInterface $endDate, ?string $countryCode = null): int
    {
        return $this->workingDates($startDate, $endDate, true, $countryCode)->count();
    }

    public function workingDates(string|CarbonInterface $startDate, string|CarbonInterface $endDate, bool $excludeHolidays = true, ?string $countryCode = null): Collection
    {
        $start = $this->asDate($startDate);
        $end = $this->asDate($endDate);
        $holidayDates = $excludeHolidays
            ? $this->holidaysBetween($start, $end, $countryCode)->pluck('holiday_date')->map(fn ($date) => $date->toDateString())->all()
            : [];

        return collect(CarbonPeriod::create($start, $end))
            ->map(fn ($date) => CarbonImmutable::parse($date->toDateString()))
            ->filter(fn (CarbonImmutable $date) => ! in_array($date->dayOfWeek, [CarbonImmutable::SATURDAY, CarbonImmutable::SUNDAY], true))
            ->reject(fn (CarbonImmutable $date) => in_array($date->toDateString(), $holidayDates, true))
            ->values();
    }

    public function allWeekdays(string|CarbonInterface $startDate, string|CarbonInterface $endDate): Collection
    {
        return $this->workingDates($startDate, $endDate, false);
    }

    public function holidaysBetween(string|CarbonInterface $startDate, string|CarbonInterface $endDate, ?string $countryCode = null): Collection
    {
        $start = $this->asDate($startDate);
        $end = $this->asDate($endDate);
        $countryCode = $countryCode ? $this->aseanHolidays->normalizeCountryCode($countryCode) : null;

        return Holiday::query()
            ->where('is_active', true)
            ->when($countryCode, function ($query) use ($countryCode): void {
                $query->where(function ($query) use ($countryCode): void {
                    $query->whereNull('country_code')
                        ->orWhere('country_code', $countryCode);
                });
            })
            ->whereDate('holiday_date', '>=', $start->toDateString())
            ->whereDate('holiday_date', '<=', $end->toDateString())
            ->orderBy('holiday_date')
            ->orderBy('name')
            ->get();
    }

    public function leaveAllocationsForPayroll(User $user, string|CarbonInterface $startDate, string|CarbonInterface $endDate): Collection
    {
        $start = $this->asDate($startDate);
        $end = $this->asDate($endDate);
        $countryCode = $this->holidayCountryForUser($user);

        $requests = $user->leaveRequests()
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->orderBy('start_date')
            ->get();

        $allocations = collect();

        foreach ($requests as $request) {
            $requestStart = CarbonImmutable::parse(max($request->start_date->toDateString(), $start->toDateString()));
            $requestEnd = CarbonImmutable::parse(min($request->end_date->toDateString(), $end->toDateString()));
            $paidRemaining = (float) $request->paid_days;

            foreach ($this->workingDates($requestStart, $requestEnd, true, $countryCode) as $date) {
                $key = $date->toDateString();

                if ($allocations->has($key)) {
                    continue;
                }

                $isPaid = $paidRemaining >= 1;

                $allocations->put($key, [
                    'date' => $key,
                    'type' => $isPaid ? 'paid' : 'unpaid',
                    'leave_type' => $request->leave_type,
                    'request_id' => $request->id,
                ]);

                if ($isPaid) {
                    $paidRemaining--;
                }
            }
        }

        return $allocations;
    }

    public function applyReview(LeaveRequest $leaveRequest, User $reviewer, array $reviewData): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $reviewer, $reviewData): LeaveRequest {
            $lockedRequest = LeaveRequest::query()
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $wasApproved = $lockedRequest->status === 'Approved';
            $newStatus = $reviewData['status'];

            if ($wasApproved && $newStatus !== 'Approved') {
                $this->reverseApproval($lockedRequest, $reviewer);
            }

            $lockedRequest->forceFill([
                'status' => $newStatus,
                'review_notes' => $reviewData['review_notes'] ?? null,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            if ($newStatus === 'Approved' && (! $wasApproved || ! $lockedRequest->credit_deducted_at || ! $lockedRequest->attendance_synced_at)) {
                $this->applyApprovalEffects($lockedRequest, $reviewer);
            }

            return $lockedRequest->refresh();
        });
    }

    public function ensureApprovedLeaveEffectsForPayroll(User $user, string|CarbonInterface $startDate, string|CarbonInterface $endDate): void
    {
        $start = $this->asDate($startDate);
        $end = $this->asDate($endDate);

        $user->leaveRequests()
            ->where('status', 'Approved')
            ->where(function ($query) {
                $query->whereNull('credit_deducted_at')
                    ->orWhereNull('attendance_synced_at');
            })
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->each(fn (LeaveRequest $request) => DB::transaction(fn () => $this->applyApprovalEffects($request)));
    }

    public function markPayrollProcessed(User $user, string|CarbonInterface $startDate, string|CarbonInterface $endDate): void
    {
        $start = $this->asDate($startDate);
        $end = $this->asDate($endDate);

        $user->leaveRequests()
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->update(['payroll_processed_at' => now()]);
    }

    public function adjustBalance(User $employee, string $leaveType, int $year, string $action, float $amount, User $actor, ?string $remarks = null): LeaveCreditBalance
    {
        return DB::transaction(function () use ($employee, $leaveType, $year, $action, $amount, $actor, $remarks): LeaveCreditBalance {
            $balance = $this->balanceFor($employee, $leaveType, $year, true);
            $balance->refresh();

            $balanceBefore = $balance->remainingCredits();

            if ($action === 'add') {
                $balance->total_credits = (float) $balance->total_credits + $amount;
            } elseif ($action === 'deduct') {
                if ($amount > $balanceBefore) {
                    throw ValidationException::withMessages([
                        'amount' => 'Deduction cannot exceed remaining leave credits.',
                    ]);
                }

                $balance->total_credits = max((float) $balance->used_credits, (float) $balance->total_credits - $amount);
            } elseif ($action === 'reset') {
                $balance->total_credits = $amount;
                $balance->used_credits = 0;
            }

            $balance->save();

            $this->recordTransaction($balance, [
                'type' => $action,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balance->remainingCredits(),
                'remarks' => $remarks,
                'transacted_by' => $actor->id,
            ]);

            return $balance;
        });
    }

    public function balanceFor(User $user, string $leaveType, int $year, bool $create = false): ?LeaveCreditBalance
    {
        $query = LeaveCreditBalance::query()
            ->where('user_id', $user->id)
            ->where('leave_type', $leaveType)
            ->where('year', $year);

        if (! $create) {
            return $query->first();
        }

        return $query->lockForUpdate()->first()
            ?? LeaveCreditBalance::create([
                'user_id' => $user->id,
                'leave_type' => $leaveType,
                'year' => $year,
                'total_credits' => 0,
                'used_credits' => 0,
            ]);
    }

    public function holidayCountryForUser(User $user): string
    {
        $user->loadMissing('team');

        return $this->aseanHolidays->normalizeCountryCode($user->team?->holiday_country_code);
    }

    private function applyApprovalEffects(LeaveRequest $leaveRequest, ?User $actor = null): void
    {
        $leaveRequest->loadMissing('user');
        $preview = $this->previewUsage($leaveRequest->user, $leaveRequest->leave_type, $leaveRequest->start_date, $leaveRequest->end_date);
        $paidDays = $preview['paid_days'];
        $unpaidDays = $preview['unpaid_days'];

        if (! $leaveRequest->credit_deducted_at && $paidDays > 0) {
            $balance = $this->balanceFor($leaveRequest->user, $leaveRequest->leave_type, (int) $leaveRequest->start_date->year, true);
            $balance->refresh();
            $balanceBefore = $balance->remainingCredits();
            $paidDays = min($paidDays, $balanceBefore);
            $unpaidDays = max(0, $preview['leave_days'] - $paidDays);

            if ($paidDays > 0) {
                $balance->used_credits = (float) $balance->used_credits + $paidDays;
                $balance->save();

                $this->recordTransaction($balance, [
                    'leave_request_id' => $leaveRequest->id,
                    'type' => 'usage',
                    'amount' => $paidDays,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balance->remainingCredits(),
                    'remarks' => 'Approved '.$leaveRequest->leave_type.' request.',
                    'transacted_by' => $actor?->id,
                ]);
            }
        }

        $leaveRequest->forceFill([
            'leave_days' => $preview['leave_days'],
            'paid_days' => $paidDays,
            'unpaid_days' => $unpaidDays,
            'credit_deducted_at' => $leaveRequest->credit_deducted_at ?? now(),
        ])->save();

        $this->syncAttendanceRecords($leaveRequest);
    }

    private function reverseApproval(LeaveRequest $leaveRequest, ?User $actor = null): void
    {
        $usageAmount = (float) $leaveRequest->paid_days;

        if ($usageAmount > 0) {
            $leaveRequest->loadMissing('user');
            $balance = $this->balanceFor($leaveRequest->user, $leaveRequest->leave_type, (int) $leaveRequest->start_date->year);

            if ($balance) {
                $balanceBefore = $balance->remainingCredits();
                $reversalAmount = min((float) $balance->used_credits, $usageAmount);
                $balance->used_credits = max(0, (float) $balance->used_credits - $reversalAmount);
                $balance->save();

                $this->recordTransaction($balance, [
                    'leave_request_id' => $leaveRequest->id,
                    'type' => 'usage_reversal',
                    'amount' => $reversalAmount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balance->remainingCredits(),
                    'remarks' => 'Reversed leave credit usage.',
                    'transacted_by' => $actor?->id,
                ]);
            }
        }

        AttendanceRecord::query()
            ->where('user_id', $leaveRequest->user_id)
            ->where('source_id', $leaveRequest->id)
            ->whereIn('source_type', ['paid_leave', 'unpaid_leave'])
            ->delete();

        $leaveRequest->forceFill([
            'paid_days' => 0,
            'unpaid_days' => $leaveRequest->leave_days,
            'credit_deducted_at' => null,
            'attendance_synced_at' => null,
            'payroll_processed_at' => null,
        ])->save();
    }

    private function syncAttendanceRecords(LeaveRequest $leaveRequest): void
    {
        $leaveRequest->loadMissing('user.team');

        AttendanceRecord::query()
            ->where('user_id', $leaveRequest->user_id)
            ->where('source_id', $leaveRequest->id)
            ->whereIn('source_type', ['paid_leave', 'unpaid_leave'])
            ->delete();

        $paidRemaining = (float) $leaveRequest->paid_days;

        foreach ($this->workingDates($leaveRequest->start_date, $leaveRequest->end_date, true, $this->holidayCountryForUser($leaveRequest->user)) as $date) {
            $existingWorkedRecord = AttendanceRecord::query()
                ->where('user_id', $leaveRequest->user_id)
                ->whereDate('work_date', $date->toDateString())
                ->whereNotNull('clock_in_at')
                ->exists();

            if ($existingWorkedRecord) {
                continue;
            }

            $sourceType = $paidRemaining >= 1 ? 'paid_leave' : 'unpaid_leave';

            AttendanceRecord::create([
                'user_id' => $leaveRequest->user_id,
                'work_date' => $date->toDateString(),
                'source_type' => $sourceType,
                'source_id' => $leaveRequest->id,
                'remarks' => $leaveRequest->leave_type,
            ]);

            if ($paidRemaining >= 1) {
                $paidRemaining--;
            }
        }

        $leaveRequest->forceFill(['attendance_synced_at' => now()])->save();
    }

    private function recordTransaction(LeaveCreditBalance $balance, array $attributes): LeaveCreditTransaction
    {
        return LeaveCreditTransaction::create([
            'leave_credit_balance_id' => $balance->id,
            'user_id' => $balance->user_id,
            'leave_request_id' => $attributes['leave_request_id'] ?? null,
            'type' => $attributes['type'],
            'amount' => $attributes['amount'],
            'balance_before' => $attributes['balance_before'],
            'balance_after' => $attributes['balance_after'],
            'remarks' => $attributes['remarks'] ?? null,
            'transacted_by' => $attributes['transacted_by'] ?? null,
            'transaction_date' => now()->toDateString(),
        ]);
    }

    private function asDate(string|CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date)->startOfDay();
    }
}
