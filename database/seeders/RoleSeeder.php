<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guardName = config('auth.defaults.guard', 'web');

        foreach (config('roles.aliases', []) as $alias => $roleName) {
            $legacyRole = Role::query()
                ->where('name', $alias)
                ->where('guard_name', $guardName)
                ->first();

            if (! $legacyRole || $legacyRole->name !== $alias) {
                continue;
            }

            $canonicalRole = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', $guardName)
                ->get()
                ->first(fn (Role $role) => $role->name === $roleName);

            if ($canonicalRole && ! $canonicalRole->is($legacyRole)) {
                $legacyRole->users->each(function ($user) use ($canonicalRole, $legacyRole): void {
                    $user->assignRole($canonicalRole);
                    $user->removeRole($legacyRole);
                });

                $legacyRole->delete();

                continue;
            }

            $legacyRole->forceFill(['name' => $roleName])->save();
        }

        foreach (config('roles.features', []) as $permissionName) {
            Permission::findOrCreate($permissionName, $guardName);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (config('roles.roles', []) as $roleName) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', $guardName)
                ->first();

            if ($role) {
                if ($role->name !== $roleName) {
                    $role->forceFill(['name' => $roleName])->save();
                }
            } else {
                $role = Role::create([
                    'name' => $roleName,
                    'guard_name' => $guardName,
                ]);
            }

            $role->forceFill([
                'description' => config("roles.role_descriptions.{$roleName}", $role->description),
            ])->save();

            $role->syncPermissions(config("roles.default_permissions.{$roleName}", []));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
