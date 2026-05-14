<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Concerns\WritesAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\LeaveCreditTransaction;
use App\Models\User;
use App\Services\LeaveCreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveCreditController extends Controller
{
    use ResolvesTeamAccess;
    use WritesAuditLogs;

    public function index(Request $request, LeaveCreditService $leaveCredits): View
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $teamIds = $this->accessibleTeamIds($request);

        $employees = User::with([
            'team',
            'department',
            'leaveCreditBalances' => fn ($query) => $query->where('year', $year)->orderBy('leave_type'),
        ])
            ->whereIn('team_id', $teamIds)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['User', 'Manager']))
            ->orderBy('name')
            ->get();

        $transactions = LeaveCreditTransaction::with('user.team', 'balance', 'actor')
            ->whereHas('user', fn ($query) => $query->whereIn('team_id', $teamIds))
            ->latest('transaction_date')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.leave-credits.index', [
            'employees' => $employees,
            'leaveTypes' => $leaveCredits->leaveTypeOptions(),
            'transactions' => $transactions,
            'year' => $year,
        ]);
    }

    public function store(Request $request, LeaveCreditService $leaveCredits): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'leave_type' => ['required', 'string', 'max:100'],
            'custom_leave_type' => ['required_if:leave_type,custom', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'action' => ['required', 'in:add,deduct,reset'],
            'amount' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'custom_leave_type.required_if' => 'Enter a custom leave type.',
        ]);

        if ($validated['action'] !== 'reset' && (float) $validated['amount'] <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Amount must be greater than zero.',
            ]);
        }

        $employee = User::findOrFail($validated['user_id']);
        abort_unless($this->accessibleTeamIds($request)->contains($employee->team_id), 403);

        $leaveType = trim($validated['leave_type'] === 'custom' ? ($validated['custom_leave_type'] ?? '') : $validated['leave_type']);

        if ($leaveType === '') {
            throw ValidationException::withMessages([
                'custom_leave_type' => 'Enter a custom leave type.',
            ]);
        }

        $balance = $leaveCredits->adjustBalance(
            $employee,
            $leaveType,
            (int) $validated['year'],
            $validated['action'],
            (float) $validated['amount'],
            $request->user(),
            $validated['remarks'] ?? null,
        );

        $this->audit($request, 'leave-credit.'.$validated['action'], ucfirst($validated['action']).' leave credits for '.$employee->name, $balance, [
            'team_id' => $employee->team_id,
            'department_id' => $employee->department_id,
            'leave_type' => $leaveType,
            'amount' => (float) $validated['amount'],
            'year' => (int) $validated['year'],
        ]);

        return back()->with('admin_status', 'Leave credits updated successfully.');
    }
}
