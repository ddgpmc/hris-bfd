<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Concerns\WritesAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    use ResolvesTeamAccess;
    use WritesAuditLogs;

    public function index(Request $request): View
    {
        return view('admin.departments.index', [
            'departments' => Department::with(['team', 'manager'])
                ->whereIn('team_id', $this->accessibleTeamIds($request))
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.departments.create', [
            'department' => new Department(),
            'teams' => $this->accessibleTeams($request),
            'managers' => $this->departmentManagers($request),
            'showTeam' => $request->user()->hasRole('Super Admin'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedDepartment($request);

        $department = Department::create($validated);
        $this->audit($request, 'department.created', "Created department {$department->name} in team {$department->team?->name}", $department, [
            'team_id' => $department->team_id,
            'department_id' => $department->id,
        ]);

        return redirect()
            ->route('admin.departments.index')
            ->with('admin_status', 'Department created successfully.');
    }

    public function edit(Request $request, Department $department): View
    {
        abort_unless($this->accessibleTeamIds($request)->contains($department->team_id), 403);

        return view('admin.departments.edit', [
            'department' => $department,
            'teams' => $this->accessibleTeams($request),
            'managers' => $this->departmentManagers($request),
            'showTeam' => $request->user()->hasRole('Super Admin'),
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        abort_unless($this->accessibleTeamIds($request)->contains($department->team_id), 403);

        $validated = $this->validatedDepartment($request, $department);

        $department->update($validated);
        $this->audit($request, 'department.updated', "Updated department {$department->name}", $department, [
            'team_id' => $department->team_id,
            'department_id' => $department->id,
        ]);

        return redirect()
            ->route('admin.departments.index')
            ->with('admin_status', 'Department updated successfully.');
    }

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        abort_unless($this->accessibleTeamIds($request)->contains($department->team_id), 403);

        $this->audit($request, 'department.deleted', "Deleted department {$department->name}", $department, [
            'team_id' => $department->team_id,
            'department_id' => $department->id,
        ]);
        $department->delete();

        return redirect()
            ->route('admin.departments.index')
            ->with('admin_status', 'Department deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedDepartment(Request $request, ?Department $department = null): array
    {
        $validated = $request->validate([
            'team_id' => ['required', Rule::in($this->accessibleTeamIds($request)->all())],
            'name' => ['required', 'string', 'max:255'],
            'manager_id' => ['required', Rule::exists(User::class, 'id')],
        ]);

        $manager = User::find($validated['manager_id']);

        if (! $manager?->hasRole('Manager') || (int) $manager->team_id !== (int) $validated['team_id']) {
            throw ValidationException::withMessages([
                'manager_id' => __('Selected user must be a Manager in the selected team.'),
            ]);
        }

        $alreadyManaged = Department::where('manager_id', $manager->id)
            ->when($department, fn ($query) => $query->where('id', '!=', $department->id))
            ->exists();

        if ($alreadyManaged) {
            throw ValidationException::withMessages([
                'manager_id' => __('This Manager is already assigned to another department.'),
            ]);
        }

        return $validated;
    }

    private function departmentManagers(Request $request)
    {
        return User::role('Manager')
            ->whereIn('team_id', $this->accessibleTeamIds($request))
            ->orderBy('name')
            ->get();
    }
}
