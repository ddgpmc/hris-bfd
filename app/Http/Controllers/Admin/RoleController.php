<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::with('permissions')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', [
            'role' => new Role,
            'permissionGroups' => config('roles.feature_groups', []),
            'permissions' => config('roles.features', []),
            'selectedPermissions' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedRole($request);
        $guardName = config('auth.defaults.guard', 'web');

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => $guardName,
            'description' => $validated['description'] ?? null,
        ]);

        $permissions = $validated['permissions'] ?? [];
        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, $guardName);
        }

        $role->syncPermissions($permissions);

        Log::info('Role created', [
            'role_id' => $role->id,
            'role' => $role->name,
            'permissions' => $permissions,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.roles.index')
            ->with('admin_status', 'Role created successfully.');
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.edit', [
            'role' => $role,
            'permissionGroups' => config('roles.feature_groups', []),
            'permissions' => config('roles.features', []),
            'selectedPermissions' => $role->permissions->pluck('name')->toArray(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $this->validatedRole($request, $role);
        $guardName = $role->guard_name ?: config('auth.defaults.guard', 'web');

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $permissions = $validated['permissions'] ?? [];
        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, $guardName);
        }

        $role->syncPermissions($permissions);

        Log::info('Role updated', [
            'role_id' => $role->id,
            'role' => $role->name,
            'permissions' => $permissions,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.roles.index')
            ->with('admin_status', 'Role updated successfully.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === 'Super Admin') {
            return back()->with('admin_status', 'The Super Admin role cannot be deleted.');
        }

        $role->delete();

        Log::info('Role deleted', [
            'role_id' => $role->id,
            'role' => $role->name,
            'deleted_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.roles.index')
            ->with('admin_status', 'Role deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedRole(Request $request, ?Role $role = null): array
    {
        $guardName = $role?->guard_name ?: config('auth.defaults.guard', 'web');
        $permissions = config('roles.features', []);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where(fn ($query) => $query->where('guard_name', $guardName))
                    ->ignore($role?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($permissions)],
        ]);

        $roleName = $validated['name'];
        $duplicateExists = Role::query()
            ->where('guard_name', $guardName)
            ->whereRaw('LOWER(name) = ?', [Str::lower($roleName)])
            ->when($role, fn ($query) => $query->where('id', '!=', $role->id))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'name' => __('A role with this name already exists.'),
            ]);
        }

        if ($role?->name === 'Super Admin' && $roleName !== 'Super Admin') {
            throw ValidationException::withMessages([
                'name' => __('The Super Admin role cannot be renamed.'),
            ]);
        }

        $restrictedPermissions = array_intersect(
            $validated['permissions'] ?? [],
            config('roles.super_admin_only_permissions', []),
        );

        if ($roleName !== 'Super Admin' && $restrictedPermissions !== []) {
            throw ValidationException::withMessages([
                'permissions' => __('Only the Super Admin role can receive Role Management access.'),
            ]);
        }

        return $validated;
    }
}
