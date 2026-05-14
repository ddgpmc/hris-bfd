<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Payroll Schedules') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Configure recurring payroll schedules and automatically generate coverage, cutoff, and release dates.') }}</p>
            </div>
            <a href="{{ route('finance.payroll.index') }}" class="rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                {{ __('Back to Payroll') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
            @if (session('finance_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('finance_status') }}
                </div>
            @endif

            <div class="overflow-hidden rounded-md border border-gray-300 bg-white p-6">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Create Payroll Schedule') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('Bi-weekly schedules use the 11th and 25th cutoffs, 14-day coverage, and 3-day release offset automatically.') }}</p>
                    <p class="mt-1 text-sm font-semibold text-gray-700">{{ __('Assigned team:') }} {{ $teams->first()?->name ?? __('No assigned team') }}</p>
                </div>

                <form method="POST" action="{{ route('finance.payroll.cutoffs.store') }}" class="grid gap-4 lg:grid-cols-2 lg:items-end">
                    @csrf

                    <div>
                        <x-input-label for="name" :value="__('Schedule Name')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', 'Payroll Schedule')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="frequency" :value="__('Payroll Frequency')" />
                        <select id="frequency" name="frequency" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            <option value="Bi-Weekly" @selected(old('frequency', 'Bi-Weekly') === 'Bi-Weekly')>{{ __('Bi-Weekly') }}</option>
                            <option value="Semi-Monthly" @selected(old('frequency') === 'Semi-Monthly')>{{ __('Semi-Monthly') }}</option>
                            <option value="Monthly" @selected(old('frequency') === 'Monthly')>{{ __('Monthly') }}</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('frequency')" />
                    </div>

                    <div>
                        <x-input-label for="coverage_days" :value="__('Coverage Duration (days before cutoff, inclusive)')" />
                        <x-text-input id="coverage_days" name="coverage_days" type="number" min="1" max="31" class="mt-1 block w-full" :value="old('coverage_days', 14)" />
                        <p class="mt-1 text-xs text-gray-500">{{ __('Bi-weekly is fixed to 14 days.') }}</p>
                        <x-input-error class="mt-2" :messages="$errors->get('coverage_days')" />
                    </div>

                    <div>
                        <x-input-label for="release_offset_days" :value="__('Release Offset (days after cutoff)')" />
                        <x-text-input id="release_offset_days" name="release_offset_days" type="number" min="0" max="31" class="mt-1 block w-full" :value="old('release_offset_days', 3)" />
                        <p class="mt-1 text-xs text-gray-500">{{ __('Bi-weekly is fixed to 3 days.') }}</p>
                        <x-input-error class="mt-2" :messages="$errors->get('release_offset_days')" />
                    </div>

                    <div>
                        <x-input-label for="generate_from" :value="__('Generate From')" />
                        <x-text-input id="generate_from" name="generate_from" type="date" max="{{ now()->toDateString() }}" class="mt-1 block w-full" :value="old('generate_from', now()->startOfMonth()->toDateString())" required />
                        <x-input-error class="mt-2" :messages="$errors->get('generate_from')" />
                    </div>

                    <div>
                        <x-input-label for="generate_until" :value="__('Generate Until')" />
                        <x-text-input id="generate_until" name="generate_until" type="date" max="{{ now()->toDateString() }}" class="mt-1 block w-full" :value="old('generate_until', now()->endOfYear()->toDateString())" required />
                        <x-input-error class="mt-2" :messages="$errors->get('generate_until')" />
                    </div>

                    <div>
                        <x-input-label for="late_grace_minutes" :value="__('Late Grace Minutes')" />
                        <x-text-input id="late_grace_minutes" name="late_grace_minutes" type="number" min="0" class="mt-1 block w-full" :value="old('late_grace_minutes', 0)" />
                    </div>

                    <div>
                        <x-input-label for="late_deduction_minutes" :value="__('Late Deduction Minutes')" />
                        <x-text-input id="late_deduction_minutes" name="late_deduction_minutes" type="number" min="0" class="mt-1 block w-full" :value="old('late_deduction_minutes', 30)" />
                    </div>

                    <div>
                        <x-input-label for="absent_deduction_multiplier" :value="__('Absent Deduction Multiplier')" />
                        <x-text-input id="absent_deduction_multiplier" name="absent_deduction_multiplier" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('absent_deduction_multiplier', 1)" />
                    </div>

                    <div class="flex items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', true)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                            {{ __('Active') }}
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 lg:col-span-2">
                        <x-primary-button>{{ __('Create Schedule & Generate Periods') }}</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="grid gap-8 xl:grid-cols-[380px_minmax(0,1fr)]">
                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Schedules') }}</h3>
                    </div>
                    <div class="divide-y divide-gray-200">
                        @forelse ($schedules as $schedule)
                            <div class="p-4 text-sm">
                                <div class="font-semibold text-gray-900">{{ $schedule->name }}</div>
                                <div class="mt-1 text-gray-600">{{ $schedule->frequency }} · {{ __('Cutoffs') }}: {{ collect($schedule->cutoff_days)->map(fn ($day) => (int) $day === 0 ? __('Month end') : $day)->join(', ') }}</div>
                                <div class="text-gray-600">{{ __('Coverage') }}: {{ $schedule->coverage_days }} {{ __('days') }} · {{ __('Release') }}: +{{ $schedule->release_offset_days }} {{ __('days') }}</div>
                                <div class="text-gray-500">{{ $schedule->generate_from->toDateString() }} – {{ $schedule->generate_until->toDateString() }}</div>
                            </div>
                        @empty
                            <div class="p-6 text-sm text-gray-600">{{ __('No schedules configured yet.') }}</div>
                        @endforelse
                    </div>
                </div>

                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Generated Payroll Periods') }}</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Name') }}</th>
                                    <th class="px-4 py-3">{{ __('Frequency') }}</th>
                                    <th class="px-4 py-3">{{ __('Cutoff') }}</th>
                                    <th class="px-4 py-3">{{ __('Coverage Period') }}</th>
                                    <th class="px-4 py-3">{{ __('Release Date') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                    <th class="px-4 py-3">{{ __('Attendance Rules') }}</th>
                                    <th class="px-4 py-3">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 text-gray-900">
                                @forelse ($cutoffs as $cutoff)
                                    <tr>
                                        <td class="px-4 py-3">{{ $cutoff->name }}</td>
                                        <td class="px-4 py-3">{{ $cutoff->cutoff_type }}</td>
                                        <td class="px-4 py-3">{{ $cutoff->cutoff_day ? $cutoff->cutoff_day.__('th') : __('N/A') }}</td>
                                        <td class="px-4 py-3">{{ $cutoff->period_start->toDateString() }} – {{ $cutoff->period_end->toDateString() }}</td>
                                        <td class="px-4 py-3">{{ $cutoff->release_date->toDateString() }}</td>
                                        <td class="px-4 py-3">{{ $cutoff->status ?? __('Draft') }}</td>
                                        <td class="px-4 py-3 text-xs text-gray-600">{{ __('Grace: :grace min, Late: :late min, Absent x: :multiplier', ['grace' => $cutoff->late_grace_minutes, 'late' => $cutoff->late_deduction_minutes, 'multiplier' => number_format($cutoff->absent_deduction_multiplier, 2)]) }}</td>
                                        <td class="px-4 py-3">
                                            <form method="POST" action="{{ route('finance.payroll.cutoffs.destroy', $cutoff) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded border border-red-300 px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50">{{ __('Delete') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-4 py-8 text-center text-gray-600">{{ __('No payroll periods generated yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
