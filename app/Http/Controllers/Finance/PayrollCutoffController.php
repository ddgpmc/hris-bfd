<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Controller;
use App\Models\PayrollCutoff;
use App\Models\PayrollSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollCutoffController extends Controller
{
    use ResolvesTeamAccess;

    public function index(Request $request)
    {
        $teams = $this->accessibleTeams($request);
        $selectedTeamId = $teams->first()?->id;
        $team = $teams->first();

        return view('finance.payroll.cutoffs', [
            'teams' => $teams,
            'selectedTeamId' => $selectedTeamId,
            'schedules' => PayrollSchedule::forTeam($team?->id)->latest()->get(),
            'cutoffs' => PayrollCutoff::forTeam($team?->id)->with('schedule')->orderBy('period_start')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $teams = $this->accessibleTeams($request);

        $validated = $request->validate([
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'name' => ['required', 'string', 'max:255'],
            'frequency' => ['required', 'in:Bi-Weekly,Semi-Monthly,Monthly'],
            'coverage_days' => ['nullable', 'integer', 'min:1', 'max:31'],
            'release_offset_days' => ['nullable', 'integer', 'min:0', 'max:31'],
            'generate_from' => ['required', 'date'],
            'generate_until' => ['required', 'date', 'after_or_equal:generate_from'],
            'late_grace_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'late_deduction_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'absent_deduction_multiplier' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $assignedTeam = $teams->first();
        abort_unless($assignedTeam, 403, 'You must be assigned to a team before managing payroll schedules.');
        $validated['team_id'] = $assignedTeam->id;

        $frequency = $validated['frequency'];
        $coverageDays = $frequency === 'Bi-Weekly' ? 14 : (int) ($validated['coverage_days'] ?? 14);
        $releaseOffset = $frequency === 'Bi-Weekly' ? 3 : (int) ($validated['release_offset_days'] ?? 3);
        $cutoffDays = $this->cutoffDaysFor($frequency);
        $generateFrom = CarbonImmutable::parse($validated['generate_from'])->startOfMonth();
        $generateUntil = CarbonImmutable::parse($validated['generate_until'])->endOfMonth();
        $isActive = $request->boolean('is_active', true);

        $created = DB::transaction(function () use ($validated, $frequency, $coverageDays, $releaseOffset, $cutoffDays, $generateFrom, $generateUntil, $isActive) {
            $schedule = PayrollSchedule::create([
                'team_id' => $validated['team_id'] ?? null,
                'name' => $validated['name'],
                'frequency' => $frequency,
                'cutoff_days' => $cutoffDays,
                'coverage_days' => $coverageDays,
                'release_offset_days' => $releaseOffset,
                'generate_from' => $generateFrom->toDateString(),
                'generate_until' => $generateUntil->toDateString(),
                'is_active' => $isActive,
            ]);

            return $this->generateCutoffsForSchedule($schedule, [
                'late_grace_minutes' => $validated['late_grace_minutes'] ?? 0,
                'late_deduction_minutes' => $validated['late_deduction_minutes'] ?? 30,
                'absent_deduction_multiplier' => $validated['absent_deduction_multiplier'] ?? 1,
            ]);
        });

        return redirect()->route('finance.payroll.cutoffs.index', [])
            ->with('finance_status', "Payroll schedule saved. {$created} payroll period(s) generated automatically.");
    }

    public function destroy(Request $request, PayrollCutoff $payrollCutoff)
    {
        $teams = $this->accessibleTeams($request);

        if ($payrollCutoff->team_id && ! $teams->contains('id', $payrollCutoff->team_id)) {
            abort(403, 'Unauthorized cutoff deletion.');
        }

        $payrollCutoff->delete();

        return redirect()->route('finance.payroll.cutoffs.index', [])
            ->with('finance_status', 'Payroll period removed successfully.');
    }

    private function cutoffDaysFor(string $frequency): array
    {
        return match ($frequency) {
            'Bi-Weekly' => [11, 25],
            'Semi-Monthly' => [15, 0],
            'Monthly' => [0],
        };
    }

    private function generateCutoffsForSchedule(PayrollSchedule $schedule, array $rules): int
    {
        $created = 0;
        $cursor = CarbonImmutable::parse($schedule->generate_from)->startOfMonth();
        $until = CarbonImmutable::parse($schedule->generate_until)->endOfMonth();

        while ($cursor->lessThanOrEqualTo($until)) {
            foreach ($schedule->cutoff_days ?? [] as $day) {
                $periodEnd = (int) $day === 0
                    ? $cursor->endOfMonth()
                    : $cursor->day(min((int) $day, $cursor->daysInMonth));

                if ($periodEnd->lt($schedule->generate_from) || $periodEnd->gt($schedule->generate_until)) {
                    continue;
                }

                $periodStart = $periodEnd->subDays(max(1, $schedule->coverage_days) - 1);
                $releaseDate = $periodEnd->addDays($schedule->release_offset_days);
                $cutoffDay = (int) $day === 0 ? $periodEnd->day : (int) $day;

                PayrollCutoff::firstOrCreate([
                    'team_id' => $schedule->team_id,
                    'payroll_schedule_id' => $schedule->id,
                    'period_end' => $periodEnd->toDateString(),
                ], [
                    'name' => $this->periodName($schedule, $periodEnd, $cutoffDay),
                    'cutoff_type' => $schedule->frequency,
                    'cutoff_day' => $cutoffDay,
                    'period_start' => $periodStart->toDateString(),
                    'release_date' => $releaseDate->toDateString(),
                    'late_grace_minutes' => $rules['late_grace_minutes'],
                    'late_deduction_minutes' => $rules['late_deduction_minutes'],
                    'absent_deduction_multiplier' => $rules['absent_deduction_multiplier'],
                    'is_active' => $schedule->is_active,
                    'status' => 'Draft',
                ]);

                $created++;
            }

            $cursor = $cursor->addMonthNoOverflow()->startOfMonth();
        }

        return $created;
    }

    private function periodName(PayrollSchedule $schedule, CarbonImmutable $periodEnd, int $cutoffDay): string
    {
        return sprintf('%s - %s %d cutoff', $schedule->name, $periodEnd->format('M Y'), $cutoffDay);
    }
}
