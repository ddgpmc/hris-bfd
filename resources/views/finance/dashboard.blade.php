<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Finance Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Summary Cards --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Upcoming Payroll Releases') }}</p>
                    <p class="mt-1 text-3xl font-bold text-gray-900">{{ $upcomingPayrolls ?? 0 }}</p>
                </div>
                <div class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Pending Approval') }}</p>
                    <p class="mt-1 text-3xl font-bold text-amber-600">{{ $pendingPayrolls ?? 0 }}</p>
                </div>
                <div class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Attendance Issues') }}</p>
                    <p class="mt-1 text-3xl font-bold text-red-600">{{ $attendanceIssues ?? 0 }}</p>
                </div>
                <div class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Total Employees') }}</p>
                    <p class="mt-1 text-3xl font-bold text-gray-900">{{ $totalEmployees ?? 0 }}</p>
                </div>
            </div>

            {{-- Upcoming Payroll Releases --}}
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Upcoming Payroll Releases') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Cutoff Period') }}</th>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3">{{ __('Release Date') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($upcomingCutoffs ?? [] as $cutoff)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        {{ $cutoff->start_date->format('M j') }} – {{ $cutoff->end_date->format('M j, Y') }}
                                    </td>
                                    <td class="px-4 py-3">{{ $cutoff->type }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $cutoff->release_date->format('M j, Y') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold
                                            {{ $cutoff->status === 'finalized' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ ucfirst($cutoff->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('finance.payroll.index', ['cutoff_id' => $cutoff->id]) }}"
                                           class="font-semibold text-emerald-700 hover:text-emerald-900">
                                            {{ __('View Payroll') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No upcoming payroll releases.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Attendance Issues --}}
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-4 py-4 flex items-center justify-between">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Attendance Issues') }}</h3>
                    <a href="{{ route('finance.attendance.index') }}"
                       class="text-sm font-semibold text-emerald-700 hover:text-emerald-900">
                        {{ __('View All') }}
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('Issue') }}</th>
                                <th class="px-4 py-3">{{ __('Impact') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($attendanceIssueRecords ?? [] as $record)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ $record->user?->name }}</div>
                                        <div class="text-gray-500">{{ $record->user?->email }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $record->work_date->format('M j, Y') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold bg-red-100 text-red-800">
                                            {{ $record->issue_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-red-700">{{ $record->deduction_amount ? '−₱'.number_format($record->deduction_amount, 2) : '--' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No attendance issues found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>
