<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesTeamAccess;
use App\Http\Controllers\Concerns\WritesAuditLogs;
use App\Models\Department;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class UserController extends Controller
{
    use ResolvesTeamAccess;
    use WritesAuditLogs;

    public function index(Request $request): View
    {
        $users = User::with(['roles', 'team', 'department'])
            ->when(! $request->user()->hasRole('Super Admin'), function ($query) use ($request): void {
                $query->whereDoesntHave('roles', fn ($roleQuery) => $roleQuery->where('name', 'Super Admin'))
                    ->whereIn('team_id', $this->accessibleTeamIds($request));
            })
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.users.create', [
            'roles' => $this->availableRoles($request->user()),
            'teams' => $this->availableTeams($request),
            'departments' => $this->availableDepartments($request),
            'user' => new User([
                'shift_start_time' => '09:00',
                'shift_end_time' => '18:00',
                'salary_rate' => 0,
                'salary_type' => 'Monthly',
                'employment_type' => 'Full-time',
                'base_salary' => 0,
                'daily_rate' => 0,
                'hourly_rate' => 0,
            ]),
            'showTeam' => $request->user()->hasRole('Super Admin'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedUser($request);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'team_id' => $this->resolveTeamId($request, $validated),
            'department_id' => $this->resolveDepartmentId($request, $validated),
            'shift_start_time' => $validated['shift_start_time'] ?? null,
            'shift_end_time' => $validated['shift_end_time'] ?? null,
            'salary_rate' => $validated['salary_rate'] ?? null,
            'salary_type' => $validated['salary_type'] ?? null,
            'employment_type' => $validated['employment_type'] ?? null,
            'base_salary' => $validated['base_salary'] ?? null,
            'daily_rate' => $validated['daily_rate'] ?? null,
            'hourly_rate' => $validated['hourly_rate'] ?? null,
            'non_taxable_allowance' => $validated['non_taxable_allowance'] ?? 0,
        ]);

        Role::findOrCreate($validated['role']);
        $user->syncRoles([$validated['role']]);

        Log::info('Assigned role to user', [
            'user_id' => $user->id,
            'role' => $validated['role'],
            'assigned_by' => $request->user()->id,
        ]);

        $this->audit($request, $user->wasRecentlyCreated ? 'user.created' : 'user.role_assigned', 'Assigned '.$validated['role'].' role to '.$user->name, $user, [
            'team_id' => $user->team_id,
            'department_id' => $user->department_id,
            'role' => $validated['role'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('admin_status', 'User created successfully.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->abortIfProtectedUser($request, $user);

        return view('admin.users.edit', [
            'roles' => $this->availableRoles($request->user()),
            'teams' => $this->availableTeams($request),
            'departments' => $this->availableDepartments($request),
            'user' => $user,
            'showTeam' => $request->user()->hasRole('Super Admin'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->abortIfProtectedUser($request, $user);

        $validated = $this->validatedUser($request, $user);

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'team_id' => $this->resolveTeamId($request, $validated),
            'department_id' => $this->resolveDepartmentId($request, $validated),
            'shift_start_time' => $validated['shift_start_time'] ?? null,
            'shift_end_time' => $validated['shift_end_time'] ?? null,
            'salary_rate' => $validated['salary_rate'] ?? null,
            'salary_type' => $validated['salary_type'] ?? null,
            'employment_type' => $validated['employment_type'] ?? null,
            'base_salary' => $validated['base_salary'] ?? null,
            'daily_rate' => $validated['daily_rate'] ?? null,
            'hourly_rate' => $validated['hourly_rate'] ?? null,
            'non_taxable_allowance' => $validated['non_taxable_allowance'] ?? 0,
        ]);

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        Role::findOrCreate($validated['role']);
        $user->syncRoles([$validated['role']]);

        Log::info('Assigned role to user', [
            'user_id' => $user->id,
            'role' => $validated['role'],
            'assigned_by' => $request->user()->id,
        ]);

        $this->audit($request, $user->wasRecentlyCreated ? 'user.created' : 'user.role_assigned', 'Assigned '.$validated['role'].' role to '.$user->name, $user, [
            'team_id' => $user->team_id,
            'department_id' => $user->department_id,
            'role' => $validated['role'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('admin_status', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->abortIfProtectedUser($request, $user);

        if ($request->user()->is($user)) {
            return back()->with('admin_status', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('admin_status', 'User deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedUser(Request $request, ?User $user = null): array
    {
        $roles = $this->availableRoles($request->user());

        $passwordRules = $user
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
                Rule::unique(User::class)->ignore($user),
            ],
            'password' => $passwordRules,
            'role' => ['required', Rule::in($roles)],
            'team_id' => ['nullable', Rule::exists(Team::class, 'id')],
            'shift_start_time' => ['nullable', 'date_format:H:i'],
            'shift_end_time' => ['nullable', 'date_format:H:i'],
            'salary_rate' => ['nullable', 'numeric', 'min:0'],
            'salary_type' => ['nullable', 'string', 'in:Monthly,Bi-Weekly,Daily,Hourly,Lump Sum'],
            'employment_type' => ['nullable', 'string', 'in:Full-time,Part-time,Contract'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'daily_rate' => ['nullable', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'non_taxable_allowance' => ['nullable', 'numeric', 'min:0'],
            'department_id' => ['nullable', Rule::exists(Department::class, 'id')],
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function availableRoles(?User $actor = null): array
    {
        $roles = Role::orderBy('name')->pluck('name')->toArray();
        $roles = $roles ?: config('roles.roles', []);

        if ($actor?->hasRole('Super Admin')) {
            return array_values(array_intersect($roles, ['Admin']));
        }

        if ($actor?->hasRole('Admin')) {
            return array_values(array_intersect($roles, ['Manager', 'Finance', 'User']));
        }

        if ($actor?->hasRole('Manager')) {
            return array_values(array_intersect($roles, ['User']));
        }

        return array_values(array_diff($roles, ['Super Admin']));
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveTeamId(Request $request, array $validated): ?int
    {
        if ($request->user()->hasRole('Super Admin')) {
            return $validated['team_id'] ?? null;
        }

        if (! empty($validated['team_id'])) {
            return $validated['team_id'];
        }

        $routeUser = $request->route('user');

        if ($routeUser instanceof User && $routeUser->team_id && $this->accessibleTeamIds($request)->contains($routeUser->team_id)) {
            return $routeUser->team_id;
        }

        return $this->availableTeams($request)->first()?->id;
    }

    private function resolveDepartmentId(Request $request, array $validated): ?int
    {
        if (! empty($validated['department_id'])) {
            $department = $this->availableDepartments($request)->firstWhere('id', (int) $validated['department_id']);

            if ($department) {
                return $department->id;
            }
        }

        return $request->user()->hasRole('Manager') ? $request->user()->department_id : null;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Team>
     */
    private function availableTeams(Request $request)
    {
        if ($request->user()->hasRole('Super Admin')) {
            return Team::orderBy('name')->get();
        }

        return $this->accessibleTeams($request);
    }

    private function availableDepartments(Request $request)
    {
        return Department::whereIn('team_id', $this->accessibleTeamIds($request))
            ->orderBy('name')
            ->get();
    }

    private function abortIfProtectedUser(Request $request, User $user): void
    {
        abort_if(
            ! $request->user()->hasRole('Super Admin') && ($user->hasRole('Super Admin') || ! $this->accessibleTeamIds($request)->contains($user->team_id)),
            403,
            'Access Denied',
        );
    }
}
