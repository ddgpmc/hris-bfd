<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Holiday Calendar') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Manage paid, unpaid, and special holidays for attendance and payroll.') }}</p>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <form method="GET" action="{{ route('admin.holidays.index') }}" class="flex items-end gap-2">
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    <label class="block">
                        <span class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Country') }}</span>
                        <select name="country_code" class="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500" onchange="this.form.submit()">
                            @foreach ($countryOptions as $code => $country)
                                <option value="{{ $code }}" @selected($selectedCountry === $code)>{{ $country }}</option>
                            @endforeach
                        </select>
                    </label>
                </form>
                <a href="{{ route('admin.holidays.index', ['month' => $month->subMonth()->format('Y-m'), 'country_code' => $selectedCountry]) }}" class="rounded border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    {{ __('Previous') }}
                </a>
                <a href="{{ route('admin.holidays.index', ['month' => $month->addMonth()->format('Y-m'), 'country_code' => $selectedCountry]) }}" class="rounded border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    {{ __('Next') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('admin_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('admin_status') }}
                </div>
            @endif
            @if ($syncedHolidayCount > 0)
                <div class="rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-800">
                    {{ __('Loaded :count preset holidays for :country.', ['count' => $syncedHolidayCount, 'country' => $selectedCountryName]) }}
                </div>
            @endif

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Add Holiday') }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Country:') }} {{ $selectedCountryName }}</p>
                </div>
                <form method="POST" action="{{ route('admin.holidays.store') }}" class="grid gap-4 p-4 md:grid-cols-4">
                    @csrf
                    <input type="hidden" name="country_code" value="{{ $selectedCountry }}">
                    <div>
                        <x-input-label for="name" :value="__('Holiday Name')" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>
                    <div>
                        <x-input-label for="holiday_date" :value="__('Holiday Date')" />
                        <x-text-input id="holiday_date" name="holiday_date" type="date" class="mt-1 block w-full" :value="old('holiday_date', $month->toDateString())" required />
                        <x-input-error class="mt-2" :messages="$errors->get('holiday_date')" />
                    </div>
                    <div>
                        <x-input-label for="holiday_type" :value="__('Holiday Type')" />
                        <select id="holiday_type" name="holiday_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                            @foreach ($holidayTypes as $type)
                                <option value="{{ $type }}" @selected(old('holiday_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('holiday_type')" />
                    </div>
                    <div class="flex items-end">
                        <x-primary-button class="w-full justify-center">{{ __('Add Holiday') }}</x-primary-button>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ $month->format('F Y') }} - {{ $selectedCountryName }}</h3>
                </div>
                <div class="grid grid-cols-7 border-b border-gray-200 bg-gray-50 text-center text-xs font-bold uppercase tracking-wide text-gray-600">
                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName)
                        <div class="px-2 py-3">{{ __($dayName) }}</div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7">
                    @foreach ($calendarDays as $day)
                        @php
                            $dayHolidays = $holidaysByDate->get($day->toDateString(), collect());
                            $isCurrentMonth = $day->month === $month->month;
                        @endphp
                        <div class="min-h-32 border-b border-r border-gray-200 p-2 {{ $isCurrentMonth ? 'bg-white' : 'bg-gray-50 text-gray-400' }}">
                            <div class="text-sm font-semibold">{{ $day->day }}</div>
                            <div class="mt-2 space-y-1">
                                @foreach ($dayHolidays as $holiday)
                                    <div class="rounded px-2 py-1 text-xs font-semibold
                                        {{ $holiday->holiday_type === 'Paid Holiday' ? 'bg-emerald-100 text-emerald-800' : ($holiday->holiday_type === 'Unpaid Holiday' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800') }}">
                                        {{ $holiday->name }}
                                        @if ($holiday->source === 'asean_preset')
                                            <span class="font-normal">({{ __('Preset') }})</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Manage Holidays') }}</h3>
                </div>
                <div class="divide-y divide-gray-200">
                    @forelse ($holidays as $holiday)
                        <div class="grid gap-3 p-4 lg:grid-cols-[1fr_auto] lg:items-start">
                            <form method="POST" action="{{ route('admin.holidays.update', $holiday) }}" class="grid gap-3 md:grid-cols-4">
                                @csrf
                                @method('PATCH')
                                <label class="block">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Holiday Name') }}</span>
                                    <input type="text" name="name" value="{{ old("holidays.{$holiday->id}.name", $holiday->name) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Holiday Date') }}</span>
                                    <input type="date" name="holiday_date" value="{{ old("holidays.{$holiday->id}.holiday_date", $holiday->holiday_date->toDateString()) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Holiday Type') }}</span>
                                    <select name="holiday_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                                        @foreach ($holidayTypes as $type)
                                            <option value="{{ $type }}" @selected($holiday->holiday_type === $type)>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Country') }}</span>
                                    <select name="country_code" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                                        @foreach ($countryOptions as $code => $country)
                                            <option value="{{ $code }}" @selected(($holiday->country_code ?? $selectedCountry) === $code)>{{ $country }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <div class="md:col-span-4">
                                    <button type="submit" class="rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                        {{ __('Save Changes') }}
                                    </button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">
                                    {{ __('Remove') }}
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-gray-600">{{ __('No holidays found for this calendar range.') }}</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
