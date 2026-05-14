<?php

namespace App\Http\Controllers;

use App\Services\LeaveCreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserLeaveRequestController extends Controller
{
    public function index(Request $request, LeaveCreditService $leaveCredits): View
    {
        abort_unless(
            $request->user()->hasAnyRole(['User', 'Manager']),
            403,
        );

        $year = now()->year;

        return view('user.leave-requests', [
            'requests' => $request->user()
                ->leaveRequests()
                ->latest('start_date')
                ->latest('created_at')
                ->paginate(10),
            'leaveTypes' => $leaveCredits->leaveTypeOptions($request->user()),
            'balances' => $request->user()
                ->leaveCreditBalances()
                ->where('year', $year)
                ->orderBy('leave_type')
                ->get(),
            'upcomingHolidays' => $leaveCredits->holidaysBetween(
                now(),
                now()->addMonths(3),
                $leaveCredits->holidayCountryForUser($request->user()),
            ),
            'year' => $year,
        ]);
    }

    public function store(Request $request, LeaveCreditService $leaveCredits): RedirectResponse
    {
        abort_unless(
            $request->user()->hasAnyRole(['User', 'Manager']),
            403,
        );

        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'max:100'],
            'custom_leave_type' => [Rule::requiredIf($request->input('leave_type') === 'custom'), 'string', 'max:100'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'custom_leave_type.required_if' => 'Enter a custom leave type.',
            'custom_leave_type.required' => 'Enter a custom leave type.',
        ]);

        $leaveType = trim($validated['leave_type'] === 'custom' ? ($validated['custom_leave_type'] ?? '') : $validated['leave_type']);

        if ($leaveType === '') {
            throw ValidationException::withMessages([
                'custom_leave_type' => 'Enter a custom leave type.',
            ]);
        }

        $preview = $leaveCredits->previewUsage(
            $request->user(),
            $leaveType,
            $validated['start_date'],
            $validated['end_date'],
        );

        if ($preview['leave_days'] <= 0) {
            throw ValidationException::withMessages([
                'start_date' => 'Selected dates do not include any working leave days.',
            ]);
        }

        $request->user()->leaveRequests()->create([
            'leave_type' => $leaveType,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'leave_days' => $preview['leave_days'],
            'paid_days' => $preview['paid_days'],
            'unpaid_days' => $preview['unpaid_days'],
            'reason' => $validated['reason'],
            'status' => 'Pending',
        ]);

        $response = back()->with('leave_status', 'Leave request submitted successfully.');

        if ($preview['available_credits'] <= 0 && $preview['unpaid_days'] > 0) {
            $response->with('leave_unpaid_notice', 'This leave is unpaid as you have 0 credits.');
        }

        return $response;
    }
}
