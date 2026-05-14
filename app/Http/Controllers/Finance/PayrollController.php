<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Concerns\WritesAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Holiday;
use App\Models\PayrollCutoff;
use App\Models\PayrollDeduction;
use App\Models\PayrollRecord;
use App\Models\Team;
use App\Models\User;
use App\Services\LeaveCreditService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class PayrollController extends Controller
{
    use ResolvesTeamAccess;
    use WritesAuditLogs;

    public function index(Request $request, LeaveCreditService $leaveCredits)
    {
        $teams = $this->accessibleTeams($request);
        $team = $this->managerTeamOrAbort($request);
        $selectedCutoffId = $request->query('cutoff_id');

        $cutoffs = PayrollCutoff::forTeam($team->id)
            ->with('schedule')
            ->orderBy('period_start')
            ->get();
        $selectedCutoff = $selectedCutoffId ? $cutoffs->firstWhere('id', $selectedCutoffId) : null;

        $startDate = $selectedCutoff ? CarbonImmutable::parse($selectedCutoff->period_start->toDateString()) : null;
        $endDate = $selectedCutoff ? CarbonImmutable::parse($selectedCutoff->period_end->toDateString()) : null;

        $employees = $this->payrollEmployees($team);
        $payrollSummaries = $selectedCutoff
            ? $employees->map(fn (User $user) => $this->computePayrollForUser($user, $startDate, $endDate, $selectedCutoff, $leaveCredits))
            : collect();

        $selectedCutoffRecords = $selectedCutoff
            ? PayrollRecord::with('user', 'team', 'cutoff')
                ->where('team_id', $team->id)
                ->where('payroll_cutoff_id', $selectedCutoff->id)
                ->orderBy('created_at')
                ->get()
            : collect();

        $selectedCutoffStatus = $this->cutoffStatus($selectedCutoff, $selectedCutoffRecords);

        return view('finance.payroll.index', [
            'teams' => $teams,
            'team' => $team,
            'employees' => $employees,
            'selectedCutoffId' => $selectedCutoffId,
            'selectedCutoff' => $selectedCutoff,
            'selectedCutoffStatus' => $selectedCutoffStatus,
            'selectedCutoffRecords' => $selectedCutoffRecords,
            'cutoffs' => $cutoffs,
            'startDate' => $startDate?->toDateString(),
            'endDate' => $endDate?->toDateString(),
            'payrollSummaries' => $payrollSummaries,
            'payrollRecords' => PayrollRecord::with('user', 'team', 'cutoff')
                ->where('team_id', $team->id)
                ->whereIn('status', ['Finalized', 'Released', 'finalized', 'released'])
                ->latest('finalized_at')
                ->latest('created_at')
                ->limit(20)
                ->get(),
            'deductions' => PayrollDeduction::forTeam($team->id)->get(),
        ]);
    }

    public function generate(Request $request, LeaveCreditService $leaveCredits)
    {
        $teams = $this->accessibleTeams($request);
        $team = $this->managerTeamOrAbort($request);

        $validated = $request->validate([
            'cutoff_id' => ['required', 'integer'],
            'exclude_user_ids' => ['array'],
            'exclude_user_ids.*' => ['integer'],
        ]);

        $selectedCutoff = $this->resolveSelectedCutoff($validated['cutoff_id'], $teams->pluck('id')->all());
        abort_unless($selectedCutoff, 404, 'Payroll period not found.');

        if (in_array($this->cutoffStatus($selectedCutoff), ['Finalized', 'Released'], true)) {
            return redirect()
                ->route('finance.payroll.index', ['cutoff_id' => $selectedCutoff->id])
                ->with('finance_status', 'This payroll period is already finalized.');
        }

        $excludedUserIds = collect($validated['exclude_user_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->all();

        $selectedUsers = $this->payrollEmployees($team, $excludedUserIds);
        $startDate = CarbonImmutable::parse($selectedCutoff->period_start->toDateString());
        $endDate = CarbonImmutable::parse($selectedCutoff->period_end->toDateString());

        $created = DB::transaction(function () use ($selectedUsers, $startDate, $endDate, $selectedCutoff, $leaveCredits): int {
            $created = 0;

            foreach ($selectedUsers as $user) {
                $leaveCredits->ensureApprovedLeaveEffectsForPayroll($user, $startDate, $endDate);
                $summary = $this->computePayrollForUser($user, $startDate, $endDate, $selectedCutoff, $leaveCredits);

                PayrollRecord::create([
                    'user_id' => $user->id,
                    'team_id' => $user->team_id,
                    'payroll_cutoff_id' => $selectedCutoff->id,
                    'period_start' => $summary['period_start'],
                    'period_end' => $summary['period_end'],
                    'salary_type' => $summary['salary_type'],
                    'base_salary' => $summary['base_salary'],
                    'daily_rate' => $summary['daily_rate'],
                    'hourly_rate' => $summary['hourly_rate'],
                    'days_present' => $summary['days_present'],
                    'days_absent' => $summary['days_absent'],
                    'late_count' => $summary['late_count'],
                    'total_hours' => $summary['total_hours'],
                    'gross_pay' => $summary['gross_pay'],
                    'non_taxable_allowance' => $summary['non_taxable_allowance'],
                    'total_deductions' => $summary['total_deductions'],
                    'net_pay' => $summary['net_pay'],
                    'deductions' => $summary['deduction_breakdown'],
                    'attendance_summary' => $summary['attendance_summary'],
                    'status' => 'Finalized',
                    'finalized_at' => now(),
                ]);

                $leaveCredits->markPayrollProcessed($user, $startDate, $endDate);
                $created++;
            }

            $selectedCutoff->forceFill(['status' => 'Finalized'])->save();

            return $created;
        });

        $this->audit($request, 'payroll.finalized', 'Finalized payroll for '.$created.' employee(s).', $selectedCutoff, [
            'team_id' => $team->id,
            'cutoff_id' => $selectedCutoff->id,
            'employees' => $created,
        ]);

        return redirect()
            ->route('finance.payroll.index', ['cutoff_id' => $selectedCutoff->id])
            ->with('finance_status', "Payroll finalized for {$created} employee(s).");
    }

    public function export(Request $request, LeaveCreditService $leaveCredits)
    {
        $teams = $this->accessibleTeams($request);
        $team = $this->managerTeamOrAbort($request);
        $selectedCutoff = $this->resolveSelectedCutoff($request->query('cutoff_id'), $teams->pluck('id')->all());
        abort_unless($selectedCutoff, 404, 'Payroll period not found.');

        $selectedUsers = $this->payrollEmployees($team);
        $startDate = CarbonImmutable::parse($selectedCutoff->period_start->toDateString());
        $endDate = CarbonImmutable::parse($selectedCutoff->period_end->toDateString());

        $filename = sprintf('payroll-%s-to-%s.csv', $startDate->toDateString(), $endDate->toDateString());

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($selectedUsers, $startDate, $endDate, $selectedCutoff, $leaveCredits) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Employee',
                'Employee ID',
                'Payroll Period',
                'Salary Type',
                'Taxable Gross Pay',
                'Non-Taxable Allowance',
                'Gross Pay',
                'Attendance Adjustments',
                'Total Deductions',
                'Deduction Details',
                'Net Pay',
                'Presents',
                'Absents',
                'Paid Leaves',
                'Unpaid Leaves',
                'Paid Holiday Days',
                'Unpaid Holiday Days',
                'Late Count',
                'Total Hours',
            ]);

            foreach ($selectedUsers as $user) {
                $summary = $this->computePayrollForUser($user, $startDate, $endDate, $selectedCutoff, $leaveCredits);

                fputcsv($handle, [
                    $user->name,
                    $user->id,
                    $selectedCutoff->name,
                    $summary['salary_type'],
                    number_format($summary['taxable_gross_pay'], 2),
                    number_format($summary['non_taxable_allowance'], 2),
                    number_format($summary['gross_pay'], 2),
                    number_format($summary['attendance_deductions'], 2),
                    number_format($summary['total_deductions'], 2),
                    $this->formatDeductionsForCsv($summary['deduction_breakdown']),
                    number_format($summary['net_pay'], 2),
                    $summary['days_present'],
                    $summary['days_absent'],
                    $summary['paid_leave_days'],
                    $summary['unpaid_leave_days'],
                    $summary['paid_holiday_days'],
                    $summary['unpaid_holiday_days'],
                    $summary['late_count'],
                    number_format($summary['total_hours'], 2),
                ]);
            }

            fclose($handle);
        };

        return Response::stream($callback, 200, $headers);
    }

    public function exportRecords(Request $request)
    {
        $teams = $this->accessibleTeams($request);
        $team = $this->managerTeamOrAbort($request);
        $selectedCutoff = $this->resolveSelectedCutoff($request->query('cutoff_id'), $teams->pluck('id')->all());

        $records = PayrollRecord::with('user', 'team', 'cutoff')
            ->where('team_id', $team->id)
            ->whereIn('status', ['Finalized', 'Released', 'finalized', 'released']);

        if ($selectedCutoff) {
            $records->where('payroll_cutoff_id', $selectedCutoff->id);
        }

        $records = $records->orderByDesc('finalized_at')
            ->orderByDesc('created_at')
            ->get();

        $filename = 'payroll-records-'.now()->format('Y-m-d-His').'.csv';

        return Response::streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Employee Name',
                'Employee ID',
                'Payroll Period',
                'Presents',
                'Absents',
                'Paid Leaves',
                'Unpaid Leaves',
                'Taxable Gross Pay',
                'Non-Taxable Allowance',
                'Gross Pay',
                'Deduction Details',
                'Total Deductions',
                'Net Pay',
                'Release Date',
                'Payroll Status',
            ]);

            foreach ($records as $record) {
                $attendanceSummary = $record->attendance_summary ?? [];

                fputcsv($handle, [
                    $record->user?->name,
                    $record->user_id,
                    $record->cutoff?->name ?? optional($record->period_start)->toDateString().' to '.optional($record->period_end)->toDateString(),
                    $attendanceSummary['present_days'] ?? $record->days_present,
                    $record->days_absent,
                    $attendanceSummary['paid_leave_days'] ?? 0,
                    $attendanceSummary['unpaid_leave_days'] ?? 0,
                    number_format(max(0, (float) $record->gross_pay - (float) $record->non_taxable_allowance), 2, '.', ''),
                    number_format((float) $record->non_taxable_allowance, 2, '.', ''),
                    number_format((float) $record->gross_pay, 2, '.', ''),
                    $this->formatDeductionsForCsv($record->deductions),
                    number_format((float) $record->total_deductions, 2, '.', ''),
                    number_format((float) $record->net_pay, 2, '.', ''),
                    optional($record->cutoff?->release_date)->toDateString(),
                    ucfirst($record->status ?? 'Finalized'),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function formatDeductionsForCsv(?array $deductions): string
    {
        return collect($deductions ?? [])
            ->map(function (array $deduction): ?string {
                $amount = (float) ($deduction['amount'] ?? 0);

                if ($amount <= 0) {
                    return null;
                }

                $name = trim((string) ($deduction['name'] ?? 'Deduction'));

                return $name.': '.number_format($amount, 2, '.', '');
            })
            ->filter()
            ->implode('; ');
    }

    /**
     * @param  array<int, int>  $excludedUserIds
     */
    private function payrollEmployees(Team $team, array $excludedUserIds = []): Collection
    {
        return User::with('team')
            ->where('team_id', $team->id)
            ->when($excludedUserIds !== [], fn ($query) => $query->whereNotIn('id', $excludedUserIds))
            ->whereDoesntHave('roles.permissions', fn ($query) => $query->where('name', 'Payroll Management'))
            ->whereDoesntHave('permissions', fn ($query) => $query->where('name', 'Payroll Management'))
            ->orderBy('name')
            ->get();
    }

    private function cutoffStatus(?PayrollCutoff $cutoff, ?Collection $records = null): string
    {
        if (! $cutoff) {
            return 'Draft';
        }

        $storedStatus = ucfirst(strtolower((string) $cutoff->status));

        if (in_array($storedStatus, ['Finalized', 'Released'], true)) {
            return $storedStatus;
        }

        $records ??= PayrollRecord::where('payroll_cutoff_id', $cutoff->id)->get();

        if ($records->contains(fn (PayrollRecord $record) => in_array($record->status, ['Finalized', 'Released', 'finalized', 'released'], true))) {
            return 'Finalized';
        }

        return 'Preview';
    }

    private function computePayrollForUser(User $user, CarbonImmutable $startDate, CarbonImmutable $endDate, ?PayrollCutoff $cutoff = null, ?LeaveCreditService $leaveCredits = null): array
    {
        $leaveCredits ??= app(LeaveCreditService::class);

        $records = $user->attendanceRecords()
            ->whereDate('work_date', '>=', $startDate->toDateString())
            ->whereDate('work_date', '<=', $endDate->toDateString())
            ->get();

        $presentDates = $records
            ->filter(fn ($record) => $record->clock_in_at !== null)
            ->map(fn (AttendanceRecord $record) => $record->work_date->toDateString())
            ->unique()
            ->values();
        $daysPresent = $presentDates->count();
        $lateCount = $records->filter(fn (AttendanceRecord $record) => $record->isLate())->count();
        $totalMinutes = $records->reduce(fn ($carry, AttendanceRecord $record) => $carry + $record->totalMinutes(), 0);
        $totalHours = round($totalMinutes / 60, 2);
        $workingDates = $leaveCredits->allWeekdays($startDate, $endDate)->map(fn (CarbonImmutable $date) => $date->toDateString());
        $workingDays = $workingDates->count();

        $holidayDates = $leaveCredits->holidaysBetween($startDate, $endDate, $leaveCredits->holidayCountryForUser($user))
            ->filter(fn (Holiday $holiday) => ! in_array($holiday->holiday_date->dayOfWeek, [CarbonImmutable::SATURDAY, CarbonImmutable::SUNDAY], true));
        $paidHolidayDates = collect($holidayDates
            ->filter(fn (Holiday $holiday) => $holiday->isPaid())
            ->map(fn (Holiday $holiday) => $holiday->holiday_date->toDateString())
            ->unique()
            ->values()
            ->all());
        $unpaidHolidayDates = collect($holidayDates
            ->filter(fn (Holiday $holiday) => $holiday->holiday_type === Holiday::TYPE_UNPAID)
            ->map(fn (Holiday $holiday) => $holiday->holiday_date->toDateString())
            ->unique()
            ->values()
            ->all());

        $leaveAllocations = $leaveCredits->leaveAllocationsForPayroll($user, $startDate, $endDate);
        $paidLeaveDates = $leaveAllocations
            ->filter(fn (array $allocation) => $allocation['type'] === 'paid')
            ->pluck('date')
            ->diff($presentDates)
            ->unique()
            ->values();
        $unpaidLeaveDates = $leaveAllocations
            ->filter(fn (array $allocation) => $allocation['type'] === 'unpaid')
            ->pluck('date')
            ->diff($presentDates)
            ->unique()
            ->values();

        $payableHolidayDates = $paidHolidayDates->diff($presentDates)->unique()->values();
        $unpaidHolidayDates = $unpaidHolidayDates->diff($presentDates)->unique()->values();

        $paidLeaveDays = $paidLeaveDates->count();
        $unpaidLeaveDays = $unpaidLeaveDates->count();
        $paidHolidayDays = $payableHolidayDates->count();
        $unpaidHolidayDays = $unpaidHolidayDates->count();
        $paidNonAttendanceDates = $paidLeaveDates->merge($payableHolidayDates)->unique()->values();
        $absentDates = $workingDates->diff($presentDates)->diff($paidNonAttendanceDates)->unique()->values();
        $absentDays = $absentDates->count();
        $otherAbsentDays = max(0, $absentDays - $unpaidLeaveDays - $unpaidHolidayDays);
        $compensatedDays = $daysPresent + $paidLeaveDays + $paidHolidayDays;
        $compensatedHours = $totalHours + (($paidLeaveDays + $paidHolidayDays) * 8);

        $salaryType = $user->salary_type ?: 'Monthly';
        $baseSalary = (float) $user->base_salary;
        $dailyRate = (float) $user->daily_rate;
        $hourlyRate = (float) $user->hourly_rate;
        $salaryRate = (float) $user->salary_rate;
        $nonTaxableAllowance = (float) $user->non_taxable_allowance;

        $baseGross = $this->computeGrossPay($salaryType, $baseSalary, $salaryRate, $dailyRate, $hourlyRate, $compensatedDays, $compensatedHours, $cutoff);
        $taxableBase = max(0.0, $baseGross);
        $grossPay = round(max(0.0, $baseGross + $nonTaxableAllowance), 2);

        $dailyAbsenceRate = $dailyRate > 0 ? $dailyRate : ($salaryRate > 0 && $workingDays > 0 ? $salaryRate / max(1, $workingDays) : 0);

        $hourlyPay = $hourlyRate > 0 ? $hourlyRate : ($dailyRate > 0 ? $dailyRate / 8 : ($salaryRate > 0 && $workingDays > 0 ? $salaryRate / (max(1, $workingDays) * 8) : 0));
        $lateGraceMinutes = (int) ($cutoff?->late_grace_minutes ?? 0);
        $lateDeductionMinutes = (int) ($cutoff?->late_deduction_minutes ?? 30);
        $absentMultiplier = (float) ($cutoff?->absent_deduction_multiplier ?? 1);
        $lateDeduction = $records
            ->sum(fn (AttendanceRecord $record) => max(0, $record->lateMinutes() - $lateGraceMinutes) > 0 ? ($hourlyPay / 60) * $lateDeductionMinutes : 0);
        $unpaidLeaveDeduction = $dailyAbsenceRate * $unpaidLeaveDays * $absentMultiplier;
        $unpaidHolidayDeduction = $dailyAbsenceRate * $unpaidHolidayDays * $absentMultiplier;
        $otherAbsentDeduction = $dailyAbsenceRate * $otherAbsentDays * $absentMultiplier;
        $absentDeduction = $unpaidLeaveDeduction + $unpaidHolidayDeduction + $otherAbsentDeduction;

        $deductions = PayrollDeduction::forTeam($user->team_id)
            ->get()
            ->filter(fn (PayrollDeduction $deduction) => $this->shouldApplyDeduction($deduction, $cutoff));

        $attendanceBreakdown = [
            [
                'name' => 'Unpaid Leave Deduction',
                'amount' => round($unpaidLeaveDeduction, 2),
            ],
            [
                'name' => 'Unpaid Holiday Deduction',
                'amount' => round($unpaidHolidayDeduction, 2),
            ],
            [
                'name' => 'Other Absence Deduction',
                'amount' => round($otherAbsentDeduction, 2),
            ],
            [
                'name' => 'Late Deduction',
                'amount' => round($lateDeduction, 2),
            ],
        ];

        $scheduledBreakdown = $deductions->map(fn (PayrollDeduction $deduction) => [
            'name' => $deduction->name,
            'category' => $deduction->category ?? 'Other',
            'schedule' => $deduction->schedule,
            'amount' => $deduction->computeAmount($deduction->deduction_type === 'percentage' ? $taxableBase : $grossPay),
        ])->all();

        $otherDeductions = $deductions->sum(fn (PayrollDeduction $deduction) => $deduction->computeAmount($deduction->deduction_type === 'percentage' ? $taxableBase : $grossPay));
        $attendanceDeductions = round($absentDeduction + $lateDeduction, 2);
        $totalDeductions = round($attendanceDeductions + $otherDeductions, 2);
        $netPay = round(max(0, $grossPay - $totalDeductions), 2);

        return [
            'user_id' => $user->id,
            'employee_name' => $user->name,
            'team_name' => $user->team?->name,
            'period_start' => $startDate->toDateString(),
            'period_end' => $endDate->toDateString(),
            'salary_type' => $salaryType,
            'base_salary' => $baseSalary,
            'daily_rate' => $dailyRate,
            'hourly_rate' => $hourlyRate,
            'days_present' => $daysPresent,
            'days_absent' => $absentDays,
            'paid_leave_days' => $paidLeaveDays,
            'unpaid_leave_days' => $unpaidLeaveDays,
            'paid_holiday_days' => $paidHolidayDays,
            'unpaid_holiday_days' => $unpaidHolidayDays,
            'late_count' => $lateCount,
            'total_hours' => $totalHours,
            'taxable_gross_pay' => round($taxableBase, 2),
            'gross_pay' => round($grossPay, 2),
            'non_taxable_allowance' => round($nonTaxableAllowance, 2),
            'attendance_deductions' => $attendanceDeductions,
            'total_deductions' => $totalDeductions,
            'net_pay' => $netPay,
            'deduction_breakdown' => array_merge($attendanceBreakdown, $scheduledBreakdown),
            'attendance_summary' => [
                'working_days' => $workingDays,
                'present_days' => $daysPresent,
                'paid_leave_days' => $paidLeaveDays,
                'unpaid_leave_days' => $unpaidLeaveDays,
                'paid_holiday_days' => $paidHolidayDays,
                'unpaid_holiday_days' => $unpaidHolidayDays,
                'other_absent_days' => $otherAbsentDays,
                'late_count' => $lateCount,
                'total_hours' => $totalHours,
                'absent_deduction' => round($absentDeduction, 2),
                'unpaid_leave_deduction' => round($unpaidLeaveDeduction, 2),
                'unpaid_holiday_deduction' => round($unpaidHolidayDeduction, 2),
                'other_absence_deduction' => round($otherAbsentDeduction, 2),
                'paid_leave_adjustment' => round($dailyAbsenceRate * $paidLeaveDays, 2),
                'paid_holiday_adjustment' => round($dailyAbsenceRate * $paidHolidayDays, 2),
                'late_deduction' => round($lateDeduction, 2),
                'late_grace_minutes' => $lateGraceMinutes,
                'late_deduction_minutes' => $lateDeductionMinutes,
                'absent_deduction_multiplier' => $absentMultiplier,
            ],
        ];
    }

    private function computeGrossPay(string $salaryType, float $baseSalary, float $salaryRate, float $dailyRate, float $hourlyRate, int $compensatedDays, float $compensatedHours, ?PayrollCutoff $cutoff): float
    {
        $monthlySalary = $baseSalary > 0 ? $baseSalary : $salaryRate;

        if ($salaryType === 'Daily') {
            return $dailyRate > 0 ? $dailyRate * $compensatedDays : $salaryRate;
        }

        if ($salaryType === 'Hourly') {
            return $hourlyRate > 0 ? $hourlyRate * $compensatedHours : $salaryRate;
        }

        if ($salaryType === 'Lump Sum') {
            return $monthlySalary;
        }

        return match ($cutoff?->cutoff_type ?? $salaryType) {
            'Weekly' => $monthlySalary / 4,
            'Bi-Weekly' => $monthlySalary / 2,
            'Semi-Monthly' => $monthlySalary / 2,
            'Monthly' => $monthlySalary,
            default => $monthlySalary,
        };
    }

    private function shouldApplyDeduction(PayrollDeduction $deduction, ?PayrollCutoff $cutoff): bool
    {
        if ($deduction->schedule === 'every_cutoff') {
            return true;
        }

        if (! $cutoff) {
            return false;
        }

        if ($deduction->schedule === 'specific_cutoff') {
            return $deduction->specific_cutoff_id === $cutoff->id;
        }

        if ($deduction->schedule === 'every_11th_cutoff') {
            return (int) $cutoff->cutoff_day === 11;
        }

        if ($deduction->schedule === 'every_25th_cutoff') {
            return (int) $cutoff->cutoff_day === 25;
        }

        if ($deduction->schedule === 'first_cutoff_only') {
            return $this->isIndexedCutoff($cutoff, 0);
        }

        if ($deduction->schedule === 'second_cutoff_only') {
            return $this->isIndexedCutoff($cutoff, 1);
        }

        return false;
    }

    private function isIndexedCutoff(PayrollCutoff $cutoff, int $index): bool
    {
        $sameMonthCutoffs = PayrollCutoff::forTeam($cutoff->team_id)
            ->whereYear('period_start', $cutoff->period_start->year)
            ->whereMonth('period_end', $cutoff->period_end->month)
            ->orderBy('period_end')
            ->get();

        return $sameMonthCutoffs->pluck('id')->search($cutoff->id) === $index;
    }

    private function resolveSelectedCutoff(?int $cutoffId, array $teamIds): ?PayrollCutoff
    {
        if (! $cutoffId) {
            return null;
        }

        return PayrollCutoff::where('id', $cutoffId)
            ->where(function ($query) use ($teamIds) {
                $query->whereIn('team_id', $teamIds)
                    ->orWhereNull('team_id');
            })
            ->first();
    }
}
