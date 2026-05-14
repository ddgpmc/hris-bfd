<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'team_id' => ['nullable', 'exists:teams,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', 'in:all,late,missing_clock_out,completed'],
            'start_date' => ['nullable', 'date', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:today'],
            'download' => ['nullable', 'in:csv'],
        ]);

        $startDate = $validated['start_date'] ?? now()->startOfMonth()->toDateString();
        $endDate = $validated['end_date'] ?? now()->endOfMonth()->toDateString();
        $teamId = $validated['team_id'] ?? null;
        $userId = $validated['user_id'] ?? null;
        $status = $validated['status'] ?? 'all';

        $teams = Team::orderBy('name')->get();
        $users = User::orderBy('name')
            ->when($teamId, fn ($query) => $query->where('team_id', $teamId))
            ->get();

        $query = AttendanceRecord::with('user.team')
            ->whereBetween('work_date', [$startDate, $endDate])
            ->when($teamId, fn ($query) => $query->whereHas('user', fn ($query) => $query->where('team_id', $teamId)))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->orderBy('work_date', 'desc')
            ->orderBy('clock_in_at', 'desc');

        $records = $query->get()->filter(fn (AttendanceRecord $record) => $this->recordMatchesStatus($record, $status));
        $recentRecords = new LengthAwarePaginator(
            $records->forPage($request->get('page', 1), 15),
            $records->count(),
            15,
            $request->get('page', 1),
            ['path' => $request->url(), 'query' => $request->query()],
        );

        if (($validated['download'] ?? null) === 'csv') {
            return $this->downloadCsv($records, $startDate, $endDate);
        }

        return view('admin.attendance.index', [
            'teams' => $teams,
            'users' => $users,
            'lateRecords' => $records->filter(fn (AttendanceRecord $record) => $record->isLate())->take(25),
            'missingClockOutRecords' => $records->filter(fn (AttendanceRecord $record) => $record->clock_in_at && ! $record->clock_out_at)->take(25),
            'recentRecords' => $recentRecords,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'teamId' => $teamId,
            'userId' => $userId,
            'status' => $status,
        ]);
    }

    private function recordMatchesStatus(AttendanceRecord $record, string $status): bool
    {
        return match ($status) {
            'late' => $record->isLate(),
            'missing_clock_out' => $record->clock_in_at && ! $record->clock_out_at,
            'completed' => $record->clock_in_at && $record->clock_out_at,
            default => true,
        };
    }

    private function downloadCsv(Collection $records, string $startDate, string $endDate)
    {
        $filename = "attendance-monitor-{$startDate}-to-{$endDate}.csv";

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['Employee Name', 'Email', 'Team', 'Date', 'Clock In', 'Clock Out', 'Status', 'Late Minutes']);

            foreach ($records as $record) {
                fputcsv($file, [
                    $record->user?->name,
                    $record->user?->email,
                    $record->user?->team?->name ?? '--',
                    $record->work_date?->format('Y-m-d'),
                    optional($record->clock_in_at)->format('H:i:s') ?: '--',
                    optional($record->clock_out_at)->format('H:i:s') ?: '--',
                    $record->attendanceStatus(),
                    $record->lateMinutes(),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function user(User $user): View
    {
        return view('admin.attendance.user', [
            'user' => $user,
            'records' => $user->attendanceRecords()
                ->latest('work_date')
                ->latest('clock_in_at')
                ->paginate(15),
        ]);
    }
}
