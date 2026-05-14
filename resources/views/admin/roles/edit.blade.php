<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Edit Role') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border border-gray-300 bg-white p-6 shadow-sm">
                @include('admin.roles.form', [
                    'action' => route('admin.roles.update', $role),
                    'method' => 'PUT',
                    'role' => $role,
                    'permissionGroups' => $permissionGroups,
                    'permissions' => $permissions,
                    'selectedPermissions' => $selectedPermissions,
                    'buttonText' => __('Update Role'),
                    'confirmMessage' => __('Save changes to this role?'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
