<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Payroll Deductions') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Create and manage deductions that apply to payroll calculations for assigned teams.') }}</p>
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
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Create Payroll Deduction') }}</h3>
                    <p class="text-sm font-semibold text-gray-700">{{ __('Assigned team:') }} {{ $teams->first()?->name ?? __('No assigned team') }}</p>
                </div>

                <form method="POST" action="{{ route('finance.payroll.deductions.store') }}" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-end">
                    @csrf

                    <div>
                        <x-input-label for="name" :value="__('Deduction Name')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="category" :value="__('Category')" />
                        <select id="category" name="category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            @foreach (['Tax', 'SSS', 'PhilHealth', 'Pag-IBIG', 'Loans', 'Custom'] as $category)
                                <option value="{{ $category }}" @selected(old('category', 'Custom') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('category')" />
                    </div>

                    <div>
                        <x-input-label for="deduction_type" :value="__('Type')" />
                        <select id="deduction_type" name="deduction_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            <option value="fixed" @selected(old('deduction_type') === 'fixed')>{{ __('Fixed amount') }}</option>
                            <option value="percentage" @selected(old('deduction_type') === 'percentage')>{{ __('Percentage') }}</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('deduction_type')" />
                    </div>

                    <div>
                        <x-input-label for="value" :value="__('Value')" />
                        <x-text-input id="value" name="value" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('value')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('value')" />
                    </div>

                    <div>
                        <x-input-label for="schedule" :value="__('Deduction Schedule')" />
                        <select id="schedule" name="schedule" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            <option value="every_cutoff" @selected(old('schedule') === 'every_cutoff')>{{ __('Every cutoff') }}</option>
                            <option value="every_11th_cutoff" @selected(old('schedule') === 'every_11th_cutoff')>{{ __('Every 11th cutoff') }}</option>
                            <option value="every_25th_cutoff" @selected(old('schedule') === 'every_25th_cutoff')>{{ __('Every 25th cutoff') }}</option>
                            <option value="first_cutoff_only" @selected(old('schedule') === 'first_cutoff_only')>{{ __('First cutoff of month') }}</option>
                            <option value="second_cutoff_only" @selected(old('schedule') === 'second_cutoff_only')>{{ __('Second cutoff of month') }}</option>
                            <option value="specific_cutoff" @selected(old('schedule') === 'specific_cutoff')>{{ __('Specific cutoff') }}</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('schedule')" />
                    </div>

                    <div>
                        <x-input-label for="specific_cutoff_id" :value="__('Specific Cutoff')" />
                        <select id="specific_cutoff_id" name="specific_cutoff_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('None') }}</option>
                            @foreach ($cutoffs as $cutoff)
                                <option value="{{ $cutoff->id }}" @selected((string) old('specific_cutoff_id') === (string) $cutoff->id)>{{ $cutoff->name }} ({{ $cutoff->period_start->toDateString() }} – {{ $cutoff->period_end->toDateString() }})</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('specific_cutoff_id')" />
                    </div>

                    <div class="flex items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', true)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                            {{ __('Active') }}
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <x-primary-button>{{ __('Save Deduction') }}</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Active Payroll Deductions') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Name') }}</th>
                                <th class="px-4 py-3">{{ __('Team') }}</th>
                                <th class="px-4 py-3">{{ __('Category') }}</th>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3">{{ __('Value') }}</th>
                                <th class="px-4 py-3">{{ __('Schedule') }}</th>
                                <th class="px-4 py-3">{{ __('Specific Cutoff') }}</th>
                                <th class="px-4 py-3">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($deductions as $deduction)
                                <tr>
                                    <td class="px-4 py-3">{{ $deduction->name }}</td>
                                    <td class="px-4 py-3">{{ $deduction->team?->name ?? __('Global') }}</td>
                                    <td class="px-4 py-3">{{ $deduction->category }}</td>
                                    <td class="px-4 py-3">{{ $deduction->deduction_type === 'percentage' ? __('Percentage') : __('Fixed') }}</td>
                                    <td class="px-4 py-3">{{ $deduction->deduction_type === 'percentage' ? number_format($deduction->value, 2). '%' : number_format($deduction->value, 2) }}</td>
                                    <td class="px-4 py-3">{{ [
                                            'every_cutoff' => __('Every cutoff'),
                                            'every_11th_cutoff' => __('Every 11th cutoff'),
                                            'every_25th_cutoff' => __('Every 25th cutoff'),
                                            'first_cutoff_only' => __('First cutoff of month'),
                                            'second_cutoff_only' => __('Second cutoff of month'),
                                            'specific_cutoff' => __('Specific payroll period only'),
                                        ][$deduction->schedule] ?? $deduction->schedule }}</td>
                                    <td class="px-4 py-3">{{ optional($deduction->specificCutoff)->name ?? __('N/A') }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('finance.payroll.deductions.destroy', $deduction) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded border border-red-300 px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-600">{{ __('No payroll deductions configured yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
