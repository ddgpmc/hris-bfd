<?php

namespace App\Http\Controllers\Admin;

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
        $teamIds = $this->accessibleTeamIds($request);

        return view('admin.leave-requests', [
            'requests' => LeaveRequest::with('user.team', 'user.department', 'reviewer')
                ->whereHas('user', fn ($query) => $query->whereIn('team_id', $teamIds)->whereHas('roles', fn ($query) => $query->where('name', 'Manager')))
                ->with(['user.leaveCreditBalances' => fn ($query) => $query->where('year', now()->year)])
                ->latest('created_at')
                ->paginate(12),
        ]);
    }

    public function update(Request $request, LeaveRequest $leaveRequest, LeaveCreditService $leaveCredits): RedirectResponse
    {
        $teamIds = $this->accessibleTeamIds($request);

        $leaveRequest->load('user');

        abort_unless(
            $leaveRequest->user && $leaveRequest->user->hasRole('Manager') && $teamIds->contains($leaveRequest->user->team_id),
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

        return back()->with('admin_status', 'Leave request updated successfully.');
    }
}
