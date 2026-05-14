<?php

namespace App\Http\Controllers;

use App\Models\CertificateRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserCertificateRequestController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasAnyRole(['User', 'Manager']), 403);

        return view('user.certificate-requests', [
            'requests' => $request->user()
                ->certificateRequests()
                ->latest('start_date')
                ->latest('created_at')
                ->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['User', 'Manager']), 403);

        $validated = $request->validate([
            'start_date' => ['required', 'date', 'before_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:today'],
            'purpose' => ['nullable', 'string', 'max:255'],
        ]);

        $request->user()->certificateRequests()->create($validated + [
            'status' => 'Pending',
        ]);

        return back()->with('certificate_status', 'Certificate request submitted successfully.');
    }

    public function download(Request $request, CertificateRequest $certificateRequest): StreamedResponse
    {
        abort_unless($certificateRequest->user_id === $request->user()->id, 403);
        abort_unless($certificateRequest->status === 'Approved', 403);

        $filename = 'certificate-of-attendance-'.$certificateRequest->id.'.html';

        return response()->streamDownload(function () use ($certificateRequest): void {
            echo view('user.certificate-download', [
                'certificateRequest' => $certificateRequest->load('user', 'reviewer'),
            ])->render();
        }, $filename, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }
}
