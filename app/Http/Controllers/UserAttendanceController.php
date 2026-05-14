<?php

namespace App\Http\Controllers;

use App\Services\LeaveCreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAttendanceController extends Controller
{
    public function report(Request $request, LeaveCreditService $leaveCredits): View
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:today'],
        ]);

        $startDate = $validated['start_date'] ?? now()->startOfMonth()->toDateString();
        $endDate = $validated['end_date'] ?? now()->endOfMonth()->toDateString();

        $baseQuery = $request->user()
            ->attendanceRecords()
            ->whereDate('work_date', '>=', $startDate)
            ->whereDate('work_date', '<=', $endDate);

        $records = (clone $baseQuery)
            ->latest('work_date')
            ->latest('clock_in_at')
            ->paginate(15)
            ->withQueryString();

        $summaryRecords = (clone $baseQuery)->get();

        return view('user.attendance-report', [
            'records' => $records,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'summary' => [
                'total_days' => $summaryRecords->count(),
                'late_days' => $summaryRecords->filter(fn ($record) => $record->isLate())->count(),
                'missing_clock_out_days' => $summaryRecords->filter(fn ($record) => $record->clock_in_at && ! $record->clock_out_at)->count(),
                'on_time_days' => $summaryRecords->filter(fn ($record) => $record->clock_in_at && $record->clock_out_at && ! $record->isLate())->count(),
            ],
            'holidays' => $leaveCredits->holidaysBetween(
                $startDate,
                $endDate,
                $leaveCredits->holidayCountryForUser($request->user()),
            ),
        ]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $now = now();
        $record = $request->user()
            ->attendanceRecords()
            ->whereDate('work_date', $now->toDateString())
            ->first();

        if (! $record) {
            $request->user()->attendanceRecords()->create([
                'work_date' => $now->toDateString(),
                'clock_in_at' => $now,
            ]);

            return back()->with('attendance_status', 'Clocked in successfully.');
        }

        if (! $record->clock_in_at) {
            $record->forceFill([
                'clock_in_at' => $now,
                'clock_out_at' => null,
            ])->save();

            return back()->with('attendance_status', 'Clocked in successfully.');
        }

        return back()->with('attendance_status', 'You are already clocked in for today.');
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $record = $request->user()
            ->attendanceRecords()
            ->whereDate('work_date', now()->toDateString())
            ->first();

        if (! $record || ! $record->clock_in_at) {
            return back()->with('attendance_status', 'Please clock in before clocking out.');
        }

        if ($record->clock_out_at) {
            return back()->with('attendance_status', 'You are already clocked out for today.');
        }

        $record->forceFill(['clock_out_at' => now()])->save();

        return back()->with('attendance_status', 'Clocked out successfully.');
    }
}
