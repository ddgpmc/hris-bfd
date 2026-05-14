<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="name" :value="__('Team Name')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $team->name)" required autofocus />
        <x-input-error class="mt-2" :messages="$errors->get('name')" />
    </div>

    <div>
        <x-input-label for="holiday_country_code" :value="__('Holiday Country')" />
        <select id="holiday_country_code" name="holiday_country_code" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            @foreach ($countryOptions as $code => $country)
                <option value="{{ $code }}" @selected(old('holiday_country_code', $team->holiday_country_code ?? 'PH') === $code)>
                    {{ $country }}
                </option>
            @endforeach
        </select>
        <x-input-error class="mt-2" :messages="$errors->get('holiday_country_code')" />
    </div>

    <div>
        <x-input-label for="manager_id" :value="__('Assigned Manager')" />
        <select id="manager_id" name="manager_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">{{ __('Select manager') }}</option>
            @foreach ($managers as $manager)
                <option value="{{ $manager->id }}" @selected((string) old('manager_id', $team->manager_id) === (string) $manager->id)>
                    {{ $manager->name }} - {{ $manager->email }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">{{ __('Super Admin assigns an Admin to each team. The Admin manages members, departments, and managers within their team.') }}</p>
        <x-input-error class="mt-2" :messages="$errors->get('manager_id')" />
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('admin.teams.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">
            {{ __('Cancel') }}
        </a>
        <x-primary-button>
            {{ $buttonText }}
        </x-primary-button>
    </div>
</form>
