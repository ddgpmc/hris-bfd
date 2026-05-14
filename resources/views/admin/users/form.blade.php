@php
    $showRole = $showRole ?? true;
    $showTeam = $showTeam ?? true;
    $teamRequired = $teamRequired ?? false;
    $cancelRoute = $cancelRoute ?? route('admin.users.index');
    $selectedRole = old('role', $user->getRoleNames()->first() ?? 'User');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="name" :value="__('Name')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus />
        <x-input-error class="mt-2" :messages="$errors->get('name')" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Email')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
        <x-input-error class="mt-2" :messages="$errors->get('email')" />
    </div>

    @if ($showRole)
        <div>
            <x-input-label for="role" :value="__('Role')" />
            <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected($selectedRole === $role)>
                        {{ $role }}
                    </option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('role')" />
        </div>
    @else
        <input type="hidden" name="role" value="User">
    @endif

    @if ($showTeam)
        <div>
            <x-input-label for="team_id" :value="__('Team')" />
            <select id="team_id" name="team_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" @required($teamRequired)>
                @unless ($teamRequired)
                    <option value="">{{ __('No team') }}</option>
                @endunless
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected((string) old('team_id', $user->team_id) === (string) $team->id)>
                        {{ $team->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('team_id')" />
        </div>
    @endif


        <div>
            <x-input-label for="department_id" :value="__('Department')" />
            <select id="department_id" name="department_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">{{ __('No department') }}</option>
                @foreach (($departments ?? collect()) as $department)
                    <option value="{{ $department->id }}" @selected((string) old('department_id', $user->department_id) === (string) $department->id)>
                        {{ $department->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('department_id')" />
        </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="shift_start_time" :value="__('Shift Start')" />
            <x-text-input id="shift_start_time" name="shift_start_time" type="time" class="mt-1 block w-full" :value="old('shift_start_time', $user->shift_start_time)" />
            <x-input-error class="mt-2" :messages="$errors->get('shift_start_time')" />
        </div>

        <div>
            <x-input-label for="shift_end_time" :value="__('Shift End')" />
            <x-text-input id="shift_end_time" name="shift_end_time" type="time" class="mt-1 block w-full" :value="old('shift_end_time', $user->shift_end_time)" />
            <x-input-error class="mt-2" :messages="$errors->get('shift_end_time')" />
        </div>
    </div>

    <div>
        <x-input-label for="salary_rate" :value="__('Salary Rate')" />
        <x-text-input id="salary_rate" name="salary_rate" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('salary_rate', $user->salary_rate)" />
        <x-input-error class="mt-2" :messages="$errors->get('salary_rate')" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="salary_type" :value="__('Salary Type')" />
            <select id="salary_type" name="salary_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach (['Monthly', 'Bi-Weekly', 'Daily', 'Hourly', 'Lump Sum'] as $type)
                    <option value="{{ $type }}" @selected(old('salary_type', $user->salary_type) === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('salary_type')" />
        </div>

        <div>
            <x-input-label for="employment_type" :value="__('Employment Type')" />
            <select id="employment_type" name="employment_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach (['Full-time', 'Part-time', 'Contract'] as $type)
                    <option value="{{ $type }}" @selected(old('employment_type', $user->employment_type) === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('employment_type')" />
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="base_salary" :value="__('Base Salary')" />
            <x-text-input id="base_salary" name="base_salary" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('base_salary', $user->base_salary)" />
            <x-input-error class="mt-2" :messages="$errors->get('base_salary')" />
        </div>

        <div>
            <x-input-label for="daily_rate" :value="__('Daily Rate')" />
            <x-text-input id="daily_rate" name="daily_rate" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('daily_rate', $user->daily_rate)" />
            <x-input-error class="mt-2" :messages="$errors->get('daily_rate')" />
        </div>
    </div>

    <div>
        <x-input-label for="hourly_rate" :value="__('Hourly Rate')" />
        <x-text-input id="hourly_rate" name="hourly_rate" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('hourly_rate', $user->hourly_rate)" />
        <x-input-error class="mt-2" :messages="$errors->get('hourly_rate')" />
    </div>


    <div>
        <x-input-label for="non_taxable_allowance" :value="__('Non-Taxable Allowance')" />
        <x-text-input id="non_taxable_allowance" name="non_taxable_allowance" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('non_taxable_allowance', $user->non_taxable_allowance)" />
        <p class="mt-1 text-xs text-gray-500">{{ __('Allowance is added to gross pay but percentage deductions use taxable gross pay only.') }}</p>
        <x-input-error class="mt-2" :messages="$errors->get('non_taxable_allowance')" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="password" :value="$method === 'POST' ? __('Password') : __('New Password')" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="$method === 'POST'" autocomplete="new-password" />
            <x-input-error class="mt-2" :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" :required="$method === 'POST'" autocomplete="new-password" />
            <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
        </div>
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
