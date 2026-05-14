<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="team_id" :value="__('Team')" />

        @if ($showTeam ?? false)
            <select id="team_id" name="team_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                <option value="">{{ __('Select team') }}</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected((string) old('team_id', $department->team_id ?? '') === (string) $team->id)>
                        {{ $team->name }}
                    </option>
                @endforeach
            </select>
        @else
            @php
                $selectedTeamId = old('team_id', $department->team_id ?? $teams->first()?->id);
                $selectedTeam = $teams->firstWhere('id', $selectedTeamId);
            @endphp

            <x-text-input id="team_name" value="{{ $selectedTeam?->name ?? __('Assigned team') }}" class="mt-1 block w-full bg-gray-100 text-gray-700 cursor-not-allowed" disabled />
            <input type="hidden" name="team_id" value="{{ $selectedTeamId }}" />
        @endif

        <x-input-error class="mt-2" :messages="$errors->get('team_id')" />
    </div>

    <div>
        <x-input-label for="name" :value="__('Department Name')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
            :value="old('name', $department->name ?? '')" required autofocus />
        <x-input-error class="mt-2" :messages="$errors->get('name')" />
    </div>

    <div>
        <x-input-label for="manager_id" :value="__('Department Manager')" />
        <select id="manager_id" name="manager_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">{{ __('Select manager') }}</option>
            @foreach ($managers as $manager)
                <option value="{{ $manager->id }}" @selected((string) old('manager_id', $department->manager_id ?? '') === (string) $manager->id)>
                    {{ $manager->name }} — {{ $manager->email }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">{{ __('Only one manager per department. The manager can add members to their department.') }}</p>
        <x-input-error class="mt-2" :messages="$errors->get('manager_id')" />
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('admin.departments.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">
            {{ __('Cancel') }}
        </a>
        <x-primary-button>{{ $buttonText }}</x-primary-button>
    </div>
</form>
