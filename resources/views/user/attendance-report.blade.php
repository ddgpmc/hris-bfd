<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Attendance Summary') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-md border border-gray-300 bg-white p-4">
                <form method="GET" action="{{ route('attendance-report') }}" class="flex flex-col gap-4 lg:flex-row lg:items-end">
                    <div class="grid flex-1 gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">{{ __('Start Date') }}</span>
                            <input type="date" max="{{ now()->toDateString() }}" name="start_date" value="{{ $startDate }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                        </label>

                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">{{ __('End Date') }}</span>
                            <input type="date" max="{{ now()->toDateString() }}" name="end_date" value="{{ $endDate }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                        </label>
                    </div>

                    <button type="submit" class="inline-flex items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                        {{ __('Filter Summary') }}
                    </button>
                </form>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('Total Days') }}</div>
                    <div class="mt-2 text-3xl font-bold text-gray-900">{{ $summary['total_days'] }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('Late Days') }}</div>
                    <div class="mt-2 text-3xl font-bold text-amber-600">{{ $summary['late_days'] }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('Missing Clock Out') }}</div>
                    <div class="mt-2 text-3xl font-bold text-rose-600">{{ $summary['missing_clock_out_days'] }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('On Time') }}</div>
                    <div class="mt-2 text-3xl font-bold text-emerald-700">{{ $summary['on_time_days'] }}</div>
                </div>
            </section>

            @if (($holidays ?? collect())->isNotEmpty())
                <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="border-b border-gray-200 px-4 py-4">
                        <h3 class="text-base font-bold text-gray-950">{{ __('Holidays in This Range') }}</h3>
                    </div>
                    <div class="divide-y divide-gray-200">
                        @foreach ($holidays as $holiday)
                            <div class="grid gap-2 px-4 py-3 text-sm sm:grid-cols-3">
                                <div class="font-semibold text-gray-900">{{ $holiday->holiday_date->format('M j, Y') }}</div>
                                <div>{{ $holiday->name }}</div>
                                <div class="text-gray-600">{{ $holiday->holiday_type }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Attendance Records') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('Clock In') }}</th>
                                <th class="px-4 py-3">{{ __('Clock Out') }}</th>
                                <th class="px-4 py-3">{{ __('Total Hours') }}</th>
                                <th class="px-4 py-3">{{ __('Attendance Status') }}</th>
                                <th class="px-4 py-3">{{ __('Source') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($records as $record)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->work_date->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->clock_in_at?->format('h:i A') ?? '--:--' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->clock_out_at?->format('h:i A') ?? '--:--' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->totalHoursLabel() }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ __($record->attendanceStatus()) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ __($record->sourceLabel()) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No attendance records found for the selected date range.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($records->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $records->appends(['start_date' => $startDate, 'end_date' => $endDate])->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
