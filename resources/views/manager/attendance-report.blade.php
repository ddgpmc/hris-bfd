<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Attendance Report - Members') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <form method="GET" action="{{ route('manager.attendance-report') }}" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end w-full">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <label class="block">
                                <span class="text-sm font-medium text-gray-700">{{ __('Start Date') }}</span>
                                <input type="date" max="{{ now()->toDateString() }}" name="start_date" id="start_date" value="{{ $startDate }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            </label>

                            <label class="block">
                                <span class="text-sm font-medium text-gray-700">{{ __('End Date') }}</span>
                                <input type="date" max="{{ now()->toDateString() }}" name="end_date" id="end_date" value="{{ $endDate }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            </label>

                            @if ($teams->count() > 1)
                                <label class="block">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Team') }}</span>
                                    <select name="team_id" class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">{{ __('All Teams') }}</option>
                                        @foreach ($teams as $team)
                                            <option value="{{ $team->id }}" @selected($team->id == $teamId)>{{ $team->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif

                            @if ($departments->isNotEmpty())
                                <label class="block">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Department') }}</span>
                                    <select name="department_id" class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">{{ __('All Departments') }}</option>
                                        @foreach ($departments as $department)
                                            <option value="{{ $department->id }}" @selected($department->id == $departmentId)>{{ $department->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif

                            <label class="block">
                                <span class="text-sm font-medium text-gray-700">{{ __('Status') }}</span>
                                <select name="status" class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="all" @selected($status === 'all')>{{ __('All Statuses') }}</option>
                                    <option value="late" @selected($status === 'late')>{{ __('Late') }}</option>
                                    <option value="missing_clock_out" @selected($status === 'missing_clock_out')>{{ __('Missing Clock Out') }}</option>
                                    <option value="completed" @selected($status === 'completed')>{{ __('Completed') }}</option>
                                </select>
                            </label>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                                {{ __('Filter') }}
                            </button>

                            <a href="{{ route('manager.attendance-report', array_merge(request()->except('page'), ['download' => 'csv'])) }}" class="inline-flex items-center justify-center rounded-md bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-slate-300 hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                                {{ __('Download CSV') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('Total Records') }}</div>
                    <div class="mt-2 text-3xl font-bold text-gray-900">{{ $summary['total'] }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('Late') }}</div>
                    <div class="mt-2 text-3xl font-bold text-amber-600">{{ $summary['late'] }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('Missing Clock Out') }}</div>
                    <div class="mt-2 text-3xl font-bold text-rose-600">{{ $summary['missing_clock_out'] }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-sm font-semibold text-gray-700">{{ __('Completed') }}</div>
                    <div class="mt-2 text-3xl font-bold text-emerald-700">{{ $summary['completed'] }}</div>
                </div>
            </div>

            @if (session('manager_status'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('manager_status') }}
                </div>
            @endif

            @if ($teams->isEmpty())
                <div class="rounded-md border border-gray-300 bg-white p-6 text-gray-700">
                    {{ __('No team has been assigned to you yet.') }}
                </div>
            @else
                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Employee Name') }}</th>
                                    <th class="px-4 py-3">{{ __('Team') }}</th>
                                    <th class="px-4 py-3">{{ __('Date') }}</th>
                                    <th class="px-4 py-3">{{ __('Clock In') }}</th>
                                    <th class="px-4 py-3">{{ __('Clock Out') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 text-gray-900">
                                @forelse ($records as $record)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold">{{ $record->user->name }}</div>
                                            <div class="text-gray-500">{{ $record->user->email }}</div>
                                        </td>
                                        <td class="px-4 py-3">{{ $record->user->team?->name ?? '--' }}</td>
                                        <td class="px-4 py-3">{{ optional($record->work_date)->format('Y-m-d') }}</td>
                                        <td class="px-4 py-3">{{ optional($record->clock_in_at)->format('h:i A') ?? '--' }}</td>
                                        <td class="px-4 py-3">{{ optional($record->clock_out_at)->format('h:i A') ?? '--' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-600">
                                            {{ __('No attendance data found for the selected period.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
