<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Attendance Extraction') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Filters --}}
            <section class="rounded-md border border-gray-300 bg-white p-4 shadow-sm">
                <form method="GET" action="{{ route('finance.attendance.index') }}" class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Cutoff Period') }}</span>
                        <select name="cutoff_id" class="mt-1 block w-full rounded-md border-gray-300 bg-white text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('All Periods') }}</option>
                            @foreach ($cutoffs as $cutoff)
                                <option value="{{ $cutoff->id }}" @selected(request('cutoff_id') == $cutoff->id)>
                                    {{ $cutoff->type }} – {{ $cutoff->start_date->format('M j') }} to {{ $cutoff->end_date->format('M j, Y') }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Employee') }}</span>
                        <select name="user_id" class="mt-1 block w-full rounded-md border-gray-300 bg-white text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('All Employees') }}</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Issue Type') }}</span>
                        <select name="issue" class="mt-1 block w-full rounded-md border-gray-300 bg-white text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('All Issues') }}</option>
                            <option value="absent" @selected(request('issue') === 'absent')>{{ __('Absent') }}</option>
                            <option value="late" @selected(request('issue') === 'late')>{{ __('Late') }}</option>
                            <option value="undertime" @selected(request('issue') === 'undertime')>{{ __('Undertime') }}</option>
                        </select>
                    </label>

                    <div class="flex items-end gap-2">
                        <button type="submit"
                                class="inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                            {{ __('Apply') }}
                        </button>
                        <a href="{{ route('finance.attendance.export', request()->all()) }}"
                           class="inline-flex items-center rounded-md border border-slate-900 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            {{ __('Export CSV') }}
                        </a>
                    </div>
                </form>
            </section>

            {{-- Summary Cards --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-md border border-gray-300 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Total Absent Days') }}</p>
                    <p class="mt-1 text-2xl font-bold text-red-700">{{ $summary['absent_days'] ?? 0 }}</p>
                </div>
                <div class="rounded-md border border-gray-300 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Late Occurrences') }}</p>
                    <p class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['late_count'] ?? 0 }}</p>
                </div>
                <div class="rounded-md border border-gray-300 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Total Deduction Impact') }}</p>
                    <p class="mt-1 text-2xl font-bold text-red-700">₱{{ number_format($summary['total_deductions'] ?? 0, 2) }}</p>
                </div>
            </div>

            {{-- Absent Days --}}
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Absent Days') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('Cutoff Period') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Deduction') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($absentRecords as $record)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ $record->user?->name }}</div>
                                        <div class="text-gray-500">{{ $record->user?->team?->name ?? '--' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->work_date->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                        {{ $record->cutoff?->start_date->format('M j') }} – {{ $record->cutoff?->end_date->format('M j, Y') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-red-700">
                                        −₱{{ number_format($record->deduction_amount ?? 0, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No absent records found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Late Records --}}
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Late Records') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('Clock In') }}</th>
                                <th class="px-4 py-3">{{ __('Late By') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Deduction') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($lateRecords as $record)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ $record->user?->name }}</div>
                                        <div class="text-gray-500">{{ $record->user?->team?->name ?? '--' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->work_date->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->clock_in_at?->format('h:i A') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-amber-700">
                                        {{ $record->lateMinutes() }} {{ __('mins') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-red-700">
                                        {{ $record->deduction_amount ? '−₱'.number_format($record->deduction_amount, 2) : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No late records found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($lateRecords->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $lateRecords->links() }}
                    </div>
                @endif
            </section>

        </div>
    </div>
</x-app-layout>
