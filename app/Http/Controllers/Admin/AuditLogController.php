<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    use ResolvesTeamAccess;

    public function index(Request $request): View
    {
        $user = $request->user();
        $teamIds = $this->accessibleTeamIds($request);
        $departmentIds = $this->accessibleDepartmentIds($request);

        $logs = AuditLog::with(['user', 'team', 'department'])
            ->where('created_at', '>=', now()->subDays(AuditLog::RETENTION_DAYS))
            ->when($user->hasRole('Admin'), function ($query) use ($teamIds, $departmentIds): void {
                $query->where(function ($query) use ($teamIds, $departmentIds): void {
                    $query->whereIn('team_id', $teamIds);

                    if ($departmentIds->isNotEmpty()) {
                        $query->orWhereIn('department_id', $departmentIds);
                    }
                });
            })
            ->when($user->hasRole('Manager'), function ($query) use ($departmentIds): void {
                $query->whereIn('department_id', $departmentIds);
            })
            ->latest()
            ->paginate(20);

        return view('admin.logs.index', [
            'logs' => $logs,
        ]);
    }
}
