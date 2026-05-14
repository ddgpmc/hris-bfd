<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Models\PayrollCutoff;
use App\Models\PayrollDeduction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PayrollDeductionController extends Controller
{
    use ResolvesTeamAccess;

    public function index(Request $request)
    {
        $teams = $this->accessibleTeams($request);
        $selectedTeamId = $teams->first()?->id;
        $team = $teams->first();

        return view('finance.payroll.deductions', [
            'teams' => $teams,
            'selectedTeamId' => $selectedTeamId,
            'cutoffs' => PayrollCutoff::forTeam($team?->id)->orderBy('period_start')->get(),
            'deductions' => PayrollDeduction::where(function ($query) use ($team) {
                $query->whereNull('team_id');

                if ($team) {
                    $query->orWhere('team_id', $team->id);
                }
            })->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $teams = $this->accessibleTeams($request);
        $validated = $request->validate([
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:Tax,SSS,PhilHealth,Pag-IBIG,Loans,Custom'],
            'deduction_type' => ['required', 'in:fixed,percentage'],
            'value' => ['required', 'numeric', 'min:0'],
            'schedule' => ['required', 'in:every_cutoff,every_11th_cutoff,every_25th_cutoff,first_cutoff_only,second_cutoff_only,specific_cutoff'],
            'specific_cutoff_id' => ['nullable', 'integer', 'exists:payroll_cutoffs,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $assignedTeam = $teams->first();
        abort_unless($assignedTeam, 403, 'You must be assigned to a team before managing payroll deductions.');
        $validated['team_id'] = $assignedTeam->id;

        if ($validated['specific_cutoff_id']) {
            $cutoff = PayrollCutoff::find($validated['specific_cutoff_id']);

            if (! $cutoff || $cutoff->team_id !== $validated['team_id']) {
                abort(403, 'Unauthorized cutoff selection.');
            }
        }

        PayrollDeduction::create([
            'team_id' => $validated['team_id'] ?? null,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'deduction_type' => $validated['deduction_type'],
            'value' => $validated['value'],
            'schedule' => $validated['schedule'],
            'specific_cutoff_id' => $validated['specific_cutoff_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('finance.payroll.deductions.index', [])
            ->with('finance_status', 'Payroll deduction saved successfully.');
    }

    public function destroy(Request $request, PayrollDeduction $payrollDeduction)
    {
        $teams = $this->accessibleTeams($request);

        if ($payrollDeduction->team_id && ! $teams->contains('id', $payrollDeduction->team_id)) {
            abort(403, 'Unauthorized deduction deletion.');
        }

        $payrollDeduction->delete();

        return redirect()->route('finance.payroll.deductions.index', [])
            ->with('finance_status', 'Payroll deduction removed successfully.');
    }
}
