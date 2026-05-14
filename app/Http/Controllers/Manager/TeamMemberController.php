<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class TeamMemberController extends Controller
{
    use ResolvesTeamAccess;
    public function index(Request $request): View
    {
        $teams = $this->accessibleTeams($request);
        $teamIds = $teams->pluck('id');
        $departmentIds = $this->accessibleDepartmentIds($request);

        return view('manager.team-members.index', [
            'teams' => $teams,
            'departments' => Department::whereIn('id', $departmentIds)->orderBy('name')->get(),
            'users' => User::with(['roles', 'team'])
                ->role('User')
                ->whereIn('team_id', $teamIds)
                ->whereIn('department_id', $departmentIds)
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        $team = $this->managerTeamOrAbort($request);

        return view('manager.team-members.create', [
            'team' => $team,
            'roles' => ['User'],
            'departments' => Department::whereIn('id', $this->accessibleDepartmentIds($request))->orderBy('name')->get(),
            'user' => new User([
                'team_id' => $team->id,
                'department_id' => $request->user()->department_id,
                'shift_start_time' => '09:00',
                'shift_end_time' => '18:00',
                'salary_rate' => 0,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $team = $this->managerTeamOrAbort($request);
        $validated = $this->validatedTeamMember($request);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'team_id' => $team->id,
            'department_id' => $request->user()->department_id,
            'shift_start_time' => $validated['shift_start_time'] ?? null,
            'shift_end_time' => $validated['shift_end_time'] ?? null,
            'salary_rate' => $validated['salary_rate'] ?? null,
            'department_id' => $this->resolveMemberDepartmentId($request, $validated),
        ]);

        Role::findOrCreate('User');
        $user->syncRoles(['User']);

        return redirect()
            ->route('manager.team-members.index')
            ->with('manager_status', 'Team member created successfully.');
    }

    public function edit(Request $request, User $teamMember): View
    {
        $this->abortUnlessManaged($request, $teamMember);

        return view('manager.team-members.edit', [
            'teams' => $this->accessibleTeams($request),
            'departments' => Department::whereIn('id', $this->accessibleDepartmentIds($request))->orderBy('name')->get(),
            'roles' => ['User'],
            'user' => $teamMember,
        ]);
    }

    public function update(Request $request, User $teamMember): RedirectResponse
    {
        $this->abortUnlessManaged($request, $teamMember);

        $validated = $this->validatedTeamMember($request, $teamMember);

        $teamMember->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            // Managers may edit user details and schedules, but only Super Admins may move users between teams.
            'shift_start_time' => $validated['shift_start_time'] ?? null,
            'shift_end_time' => $validated['shift_end_time'] ?? null,
            'salary_rate' => $validated['salary_rate'] ?? null,
            'department_id' => $this->resolveMemberDepartmentId($request, $validated),
        ]);

        if (! empty($validated['password'])) {
            $teamMember->password = Hash::make($validated['password']);
        }

        $teamMember->save();
        $teamMember->syncRoles(['User']);

        return redirect()
            ->route('manager.team-members.index')
            ->with('manager_status', 'Team member updated successfully.');
    }

    public function destroy(Request $request, User $teamMember): RedirectResponse
    {
        $this->abortUnlessManaged($request, $teamMember);

        $teamMember->delete();

        return redirect()
            ->route('manager.team-members.index')
            ->with('manager_status', 'Team member deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedTeamMember(Request $request, ?User $teamMember = null): array
    {
        $passwordRules = $teamMember
            ? ['nullable', 'confirmed', Rules\Password::defaults()]
            : ['required', 'confirmed', Rules\Password::defaults()];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($teamMember),
            ],
            'password' => $passwordRules,
            'team_id' => ['prohibited'],
            'department_id' => ['nullable', Rule::in($this->accessibleDepartmentIds($request)->all())],
            'shift_start_time' => ['nullable', 'date_format:H:i'],
            'shift_end_time' => ['nullable', 'date_format:H:i'],
            'salary_rate' => ['nullable', 'numeric', 'min:0'],
        ]);
    }


    private function resolveMemberDepartmentId(Request $request, array $validated): ?int
    {
        if (! empty($validated['department_id'])) {
            return (int) $validated['department_id'];
        }

        return $request->user()->department_id;
    }

    private function abortUnlessManaged(Request $request, User $teamMember): void
    {
        abort_unless(
            $teamMember->hasRole('User')
            && $this->accessibleTeamIds($request)->contains($teamMember->team_id)
            && $this->accessibleDepartmentIds($request)->contains($teamMember->department_id),
            403,
        );
    }

    public function attendanceReport(Request $request)
    {
        $teams = $this->accessibleTeams($request);
        $teamIds = $teams->pluck('id');
        $departmentIds = $this->accessibleDepartmentIds($request);

        $validated = $request->validate([
            'team_id' => ['nullable', Rule::in($teamIds->all())],
            'department_id' => ['nullable', Rule::in($departmentIds->all())],
            'status' => ['nullable', 'in:all,late,missing_clock_out,completed'],
            'start_date' => ['nullable', 'date', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:today'],
            'download' => ['nullable', 'in:csv'],
        ]);

        $startDate = $validated['start_date'] ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $validated['end_date'] ?? now()->endOfMonth()->format('Y-m-d');
        $teamId = $validated['team_id'] ?? null;
        $departmentId = $validated['department_id'] ?? null;
        $status = $validated['status'] ?? 'all';

        $records = AttendanceRecord::with('user.team')
            ->whereBetween('work_date', [$startDate, $endDate])
            ->when($teamId, fn ($query) => $query->whereHas('user', fn ($query) => $query->where('team_id', $teamId)))
            ->when($departmentId, fn ($query) => $query->whereHas('user', fn ($query) => $query->where('department_id', $departmentId)))
            ->whereHas('user', function ($query) use ($teamIds, $departmentIds) {
                $query->role('User')
                    ->whereIn('team_id', $teamIds)
                    ->whereIn('department_id', $departmentIds);
            })
            ->orderBy('work_date', 'desc')
            ->orderBy('clock_in_at', 'desc')
            ->get()
            ->filter(fn (AttendanceRecord $record) => $this->recordMatchesStatus($record, $status));

        if (($validated['download'] ?? null) === 'csv') {
            return $this->downloadCsv($records, $startDate, $endDate);
        }

        return view('manager.attendance-report', [
            'teams' => $teams,
            'departments' => Department::whereIn('id', $departmentIds)->orderBy('name')->get(),
            'records' => $records,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'teamId' => $teamId,
            'departmentId' => $departmentId,
            'status' => $status,
            'summary' => [
                'total' => $records->count(),
                'late' => $records->filter(fn (AttendanceRecord $record) => $record->isLate())->count(),
                'missing_clock_out' => $records->filter(fn (AttendanceRecord $record) => $record->clock_in_at && ! $record->clock_out_at)->count(),
                'completed' => $records->filter(fn (AttendanceRecord $record) => $record->clock_in_at && $record->clock_out_at)->count(),
            ],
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

    private function downloadCsv($records, $startDate, $endDate)
    {
        $filename = "attendance-report-{$startDate}-to-{$endDate}.csv";

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['Employee Name', 'Email', 'Team', 'Date', 'Clock In', 'Clock Out', 'Status']);

            foreach ($records as $record) {
                fputcsv($file, [
                    $record->user->name,
                    $record->user->email,
                    $record->user->team?->name ?? '--',
                    $record->work_date->format('Y-m-d'),
                    optional($record->clock_in_at)->format('H:i:s') ?: '--',
                    optional($record->clock_out_at)->format('H:i:s') ?: '--',
                    $record->attendanceStatus(),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
