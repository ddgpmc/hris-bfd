<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CertificateRequest;
use App\Models\LeaveRequest;
use App\Models\PayrollCutoff;
use App\Models\Team;
use App\Models\User;
use App\Services\LeaveCreditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesTeamAccess;

    public function __invoke(Request $request, LeaveCreditService $leaveCredits): View
    {
        $user = $request->user();
        $todayRecord = null;
        $adminStats = null;
        $employeeStats = null;
        $managerStats = null;
        $cutoffDiscrepancies = collect();
        $leaveBalances = collect();
        $upcomingHolidays = collect();

        if ($user->canAccessAnyFeature([
            'Clock In / Clock Out',
            'Attendance Summary',
            'Attendance Reports',
            'Leave Filing',
            'Certificate Requests',
        ])) {
            $todayRecord = $user
                ->attendanceRecords()
                ->whereDate('work_date', now()->toDateString())
                ->first();

            $employeeStats = [
                'pending_leave_requests' => $user->leaveRequests()->where('status', 'Pending')->count(),
                'pending_certificate_requests' => $user->certificateRequests()->where('status', 'Pending')->count(),
                'latest_leave_status' => $user->leaveRequests()->latest('updated_at')->value('status'),
                'latest_certificate_status' => $user->certificateRequests()->latest('updated_at')->value('status'),
            ];

            $leaveBalances = $user->leaveCreditBalances()
                ->where('year', now()->year)
                ->orderBy('leave_type')
                ->get();
            $upcomingHolidays = $leaveCredits
                ->holidaysBetween(now(), now()->addMonths(3), $leaveCredits->holidayCountryForUser($user))
                ->take(8);
            $cutoffDiscrepancies = $this->currentCutoffDiscrepancies($user);
        }

        if ($user->hasRole('Super Admin')) {
            $clockedRecords = AttendanceRecord::with('user')
                ->whereNotNull('clock_in_at')
                ->get();

            $adminStats = [
                'users' => User::count(),
                'teams' => Team::count(),
                'late' => $clockedRecords->filter(fn (AttendanceRecord $record) => $record->isLate())->count(),
                'missing_clock_out' => $clockedRecords->filter(fn (AttendanceRecord $record) => ! $record->clock_out_at)->count(),
                'pending_certificate_requests' => CertificateRequest::where('status', 'Pending')->count(),
                'logs' => AuditLog::where('created_at', '>=', now()->subDays(AuditLog::RETENTION_DAYS))->count(),
            ];
        }

        if ($user->hasRole('Manager') && $user->canAccessAnyFeature([
            'Team Management',
            'Team Attendance Reports',
            'Request Approvals',
        ])) {
            $managedTeamIds = $this->accessibleTeamIds($request);

            $managedDeptIds = $this->accessibleDepartmentIds($request);

            $managerStats = [
                'teams' => $managedTeamIds->count(),
                'members' => User::role('User')
                    ->whereIn('team_id', $managedTeamIds)
                    ->whereIn('department_id', $managedDeptIds)
                    ->count(),
                'pending_leave_requests' => LeaveRequest::where('status', 'Pending')
                    ->whereHas('user', fn ($query) => $query
                        ->role('User')
                        ->whereIn('department_id', $managedDeptIds))
                    ->count(),
                'pending_certificate_requests' => CertificateRequest::where('status', 'Pending')
                    ->whereHas('user', fn ($query) => $query
                        ->role('User')
                        ->whereIn('department_id', $managedDeptIds))
                    ->count(),
            ];
        }

        return view('dashboard', [
            'todayRecord' => $todayRecord,
            'adminStats' => $adminStats,
            'employeeStats' => $employeeStats,
            'managerStats' => $managerStats,
            'cutoffDiscrepancies' => $cutoffDiscrepancies,
            'leaveBalances' => $leaveBalances,
            'upcomingHolidays' => $upcomingHolidays,
        ]);
    }

    private function currentCutoffDiscrepancies(User $user)
    {
        if (! $user->team_id) {
            return collect();
        }

        $cutoff = PayrollCutoff::forTeam($user->team_id)
            ->whereDate('period_start', '<=', now()->toDateString())
            ->whereDate('period_end', '>=', now()->toDateString())
            ->orderByDesc('period_end')
            ->first();

        $cutoff ??= PayrollCutoff::forTeam($user->team_id)
            ->whereDate('period_end', '<=', now()->toDateString())
            ->orderByDesc('period_end')
            ->first();

        if (! $cutoff) {
            return collect();
        }

        $records = $user->attendanceRecords()
            ->whereBetween('work_date', [$cutoff->period_start->toDateString(), $cutoff->period_end->toDateString()])
            ->get();

        $items = collect();

        foreach ($records as $record) {
            if ($record->isLate()) {
                $items->push([
                    'date' => $record->work_date->format('M j, Y'),
                    'type' => 'Late',
                    'details' => $record->lateMinutes().' minute(s) late',
                ]);
            }

            if ($record->clock_in_at && ! $record->clock_out_at) {
                $items->push([
                    'date' => $record->work_date->format('M j, Y'),
                    'type' => 'Missing Clock Out',
                    'details' => 'Clock out is missing',
                ]);
            }
        }

        return $items->take(10);
    }
}
