<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Concerns\WritesAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\LeaveCreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveRequestReviewController extends Controller
{
    use ResolvesTeamAccess;
    use WritesAuditLogs;
    public function index(Request $request): View
    {
        $departmentIds = $this->accessibleDepartmentIds($request);

        return view('manager.leave-requests', [
            'requests' => LeaveRequest::with('user.team', 'user.department', 'reviewer')
                ->whereHas('user', fn ($query) => $query->whereIn('department_id', $departmentIds)->whereHas('roles', fn ($query) => $query->where('name', 'User')))
                ->with(['user.leaveCreditBalances' => fn ($query) => $query->where('year', now()->year)])
                ->latest('created_at')
                ->paginate(12),
        ]);
    }

    public function update(Request $request, LeaveRequest $leaveRequest, LeaveCreditService $leaveCredits): RedirectResponse
    {
        $departmentIds = $this->accessibleDepartmentIds($request);

        $leaveRequest->load('user');

        abort_unless(
            $leaveRequest->user && $leaveRequest->user->hasRole('User') && $departmentIds->contains($leaveRequest->user->department_id),
            403,
        );

        $validated = $request->validate([
            'status' => ['required', 'in:Approved,Rejected'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $leaveRequest = $leaveCredits->applyReview($leaveRequest, $request->user(), $validated);
        $leaveRequest->load('user');

        $this->audit($request, 'leave.'.strtolower($validated['status']), $validated['status'].' leave request for '.$leaveRequest->user?->name, $leaveRequest, [
            'team_id' => $leaveRequest->user?->team_id,
            'department_id' => $leaveRequest->user?->department_id,
        ]);

        return back()->with('manager_status', 'Leave request updated successfully.');
    }
}
