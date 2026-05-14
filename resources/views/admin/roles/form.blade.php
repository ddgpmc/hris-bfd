@php
    $cancelRoute = $cancelRoute ?? route('admin.roles.index');
    $buttonText = $buttonText ?? __('Save Role');
    $confirmMessage = $confirmMessage ?? null;
    $permissionGroups = $permissionGroups ?? [
        __('Features') => $permissions,
    ];
    $selectedPermissionValues = old('permissions', $selectedPermissions);
    $selectedPermissionValues = is_array($selectedPermissionValues) ? $selectedPermissionValues : [];
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" @if ($confirmMessage) onsubmit="return confirm(@js($confirmMessage))" @endif>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="name" :value="__('Role Name')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $role->name)" required autofocus />
        <x-input-error class="mt-2" :messages="$errors->get('name')" />
    </div>

    <div>
        <x-input-label for="description" :value="__('Description')" />
        <x-text-input id="description" name="description" type="text" class="mt-1 block w-full" :value="old('description', $role->description)" />
        <x-input-error class="mt-2" :messages="$errors->get('description')" />
    </div>

    <div>
        <div class="mb-2 text-sm font-medium text-gray-700">{{ __('Feature Permissions') }}</div>
        <div class="space-y-4">
            @foreach ($permissionGroups as $group => $groupPermissions)
                <fieldset class="rounded-md border border-gray-200 p-4">
                    <legend class="px-1 text-sm font-bold text-gray-800">{{ $group }}</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($groupPermissions as $permission)
                            <label class="flex items-center gap-2 rounded border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm hover:border-indigo-300">
                                <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $selectedPermissionValues)) class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>{{ $permission }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
        <x-input-error class="mt-2" :messages="$errors->get('permissions')" />
        <p class="mt-2 text-xs text-gray-500">
            {{ __('Role Management access is reserved for the Super Admin role.') }}
        </p>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ $cancelRoute }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">
            {{ __('Cancel') }}
        </a>
        <x-primary-button>
            {{ $buttonText }}
        </x-primary-button>
    </div>
</form>
