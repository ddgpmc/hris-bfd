<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Payroll History') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Filters --}}
            <section class="rounded-md border border-gray-300 bg-white p-4 shadow-sm">
                <form method="GET" action="{{ route('finance.payroll.history') }}" class="flex flex-wrap items-end gap-4">
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Employee') }}</span>
                        <select name="user_id" class="mt-1 block rounded-md border-gray-300 bg-white text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('All Employees') }}</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Cutoff Type') }}</span>
                        <select name="type" class="mt-1 block rounded-md border-gray-300 bg-white text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('All Types') }}</option>
                            @foreach (['Weekly', 'Bi-Weekly', 'Semi-Monthly', 'Monthly'] as $t)
                                <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Year') }}</span>
                        <input type="number" name="year" value="{{ request('year', now()->year) }}" min="2020"
                               class="mt-1 block w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                    </label>
                    <button type="submit"
                            class="inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        {{ __('Filter') }}
                    </button>
                </form>
            </section>

            {{-- History Table --}}
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Cutoff Period') }}</th>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Gross') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Deductions') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Net Pay') }}</th>
                                <th class="px-4 py-3">{{ __('Released') }}</th>
                                <th class="px-4 py-3">{{ __('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($history as $record)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ $record->employee->name }}</div>
                                        <div class="text-gray-500">{{ $record->employee->team?->name ?? '--' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        {{ $record->cutoff->start_date->format('M j') }} – {{ $record->cutoff->end_date->format('M j, Y') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-800">
                                            {{ $record->cutoff->type }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">₱{{ number_format($record->gross_salary, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-red-700">
                                        −₱{{ number_format($record->total_deductions, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-emerald-700">
                                        ₱{{ number_format($record->net_pay, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-500">
                                        {{ $record->cutoff->release_date->format('M j, Y') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('finance.payroll.show', [$record->cutoff, $record->employee]) }}"
                                           class="font-semibold text-emerald-700 hover:text-emerald-900">
                                            {{ __('View') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No payroll history found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($history->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $history->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
