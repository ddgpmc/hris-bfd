<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Controller;
use App\Models\CertificateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificateRequestReviewController extends Controller
{
    use ResolvesTeamAccess;
    public function index(Request $request): View
    {
        $departmentIds = $this->accessibleDepartmentIds($request);

        return view('manager.certificate-requests', [
            'requests' => CertificateRequest::with('user.team', 'user.department', 'reviewer')
                ->whereHas('user', fn ($query) => $query
                    ->role('User')
                    ->whereIn('department_id', $departmentIds))
                ->latest('created_at')
                ->paginate(12),
        ]);
    }

    public function update(Request $request, CertificateRequest $certificateRequest): RedirectResponse
    {
        $departmentIds = $this->accessibleDepartmentIds($request);

        $certificateRequest->load('user');

        abort_unless(
            $certificateRequest->user && $certificateRequest->user->hasRole('User') && $departmentIds->contains($certificateRequest->user->department_id),
            403,
        );

        $validated = $request->validate([
            'status' => ['required', 'in:Approved,Rejected'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $certificateRequest->forceFill($validated + [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        if ($certificateRequest->status === 'Approved') {
            $certificateRequest->applyToAttendance();
        }

        return back()->with('manager_status', 'Certificate request updated successfully.');
    }
}
