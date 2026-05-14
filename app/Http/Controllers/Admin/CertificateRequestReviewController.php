<?php

namespace App\Http\Controllers\Admin;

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
        $user = $request->user();
        $teamIds = $this->accessibleTeamIds($request);

        return view('admin.certificate-requests.index', [
            'requests' => CertificateRequest::with('user.team', 'user.department', 'reviewer')
                ->when(! $user->hasRole('Super Admin'), function ($query) use ($teamIds): void {
                    $query->whereHas('user', fn ($query) => $query
                        ->role('Manager')
                        ->whereIn('team_id', $teamIds));
                })
                ->latest('created_at')
                ->paginate(12),
        ]);
    }

    public function update(Request $request, CertificateRequest $certificateRequest): RedirectResponse
    {
        $user = $request->user();
        $teamIds = $this->accessibleTeamIds($request);

        $certificateRequest->load('user');

        abort_unless(
            $user->hasRole('Super Admin')
            || ($certificateRequest->user && $certificateRequest->user->hasRole('Manager') && $teamIds->contains($certificateRequest->user->team_id)),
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

        return back()->with('admin_status', 'Certificate request updated successfully.');
    }
}
