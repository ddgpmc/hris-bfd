<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Attendance Monitor') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-md border border-gray-300 bg-white p-4 shadow-sm">
                <form method="GET" action="{{ route('admin.attendance.index') }}" class="space-y-4">
                    <div class="grid gap-4 md:grid-cols-3 lg:grid-cols-4">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">{{ __('Start Date') }}</span>
                            <input type="date" max="{{ now()->toDateString() }}" name="start_date" value="{{ $startDate }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                        </label>

                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">{{ __('End Date') }}</span>
                            <input type="date" max="{{ now()->toDateString() }}" name="end_date" value="{{ $endDate }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                        </label>

                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">{{ __('Team') }}</span>
                            <select name="team_id" class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-slate-500 focus:ring-slate-500">
                                <option value="">{{ __('All Teams') }}</option>
                                @foreach ($teams as $team)
                                    <option value="{{ $team->id }}" @selected($team->id == $teamId)>{{ $team->name }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">{{ __('Employee') }}</span>
                            <select name="user_id" class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-slate-500 focus:ring-slate-500">
                                <option value="">{{ __('All Employees') }}</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" @selected($user->id == $userId)>{{ $user->name }} ({{ $user->email }})</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">{{ __('Status') }}</span>
                            <select name="status" class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-slate-500 focus:ring-slate-500">
                                <option value="all" @selected($status === 'all')>{{ __('All Statuses') }}</option>
                                <option value="late" @selected($status === 'late')>{{ __('Late') }}</option>
                                <option value="missing_clock_out" @selected($status === 'missing_clock_out')>{{ __('Missing Clock Out') }}</option>
                                <option value="completed" @selected($status === 'completed')>{{ __('Completed') }}</option>
                            </select>
                        </label>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <button type="submit" class="inline-flex items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                            {{ __('Apply Filters') }}
                        </button>

                        <a href="{{ route('admin.attendance.index', array_merge(request()->except('page'), ['download' => 'csv'])) }}" class="inline-flex items-center justify-center rounded-md border border-slate-900 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                            {{ __('Download CSV') }}
                        </a>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Late Users') }}</h3>
                </div>
                @include('admin.attendance.partials.records-table', [
                    'records' => $lateRecords,
                    'emptyText' => __('No late users found.'),
                    'showLateMinutes' => true,
                ])
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Did Not Clock Out') }}</h3>
                </div>
                @include('admin.attendance.partials.records-table', [
                    'records' => $missingClockOutRecords,
                    'emptyText' => __('Everyone with a clock-in has clocked out.'),
                    'showLateMinutes' => false,
                ])
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Recent Attendance Records') }}</h3>
                </div>
                @include('admin.attendance.partials.records-table', [
                    'records' => $recentRecords,
                    'emptyText' => __('No attendance records yet.'),
                    'showLateMinutes' => true,
                ])

                @if ($recentRecords->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $recentRecords->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
