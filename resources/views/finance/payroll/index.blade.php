@php
    $statusClass = [
        'Draft' => 'bg-gray-100 text-gray-700',
        'Preview' => 'bg-blue-100 text-blue-800',
        'Finalized' => 'bg-emerald-100 text-emerald-800',
        'Released' => 'bg-purple-100 text-purple-800',
    ][$selectedCutoffStatus ?? 'Draft'] ?? 'bg-gray-100 text-gray-700';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Payroll Processing') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Assigned team:') }} {{ $team->name }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('finance.payroll.cutoffs.index') }}" class="rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    {{ __('Schedules') }}
                </a>
                <a href="{{ route('finance.payroll.deductions.index') }}" class="rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    {{ __('Deductions') }}
                </a>
                <a href="{{ route('finance.payroll.records.export', array_filter(['cutoff_id' => $selectedCutoff?->id])) }}" class="rounded border border-emerald-700 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">
                    {{ __('Download CSV') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('finance_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('finance_status') }}
                </div>
            @endif

            <div class="grid gap-3 md:grid-cols-3">
                <div class="rounded-md border border-gray-300 bg-white p-4">
                    <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Step 1') }}</div>
                    <div class="mt-1 font-semibold text-gray-950">{{ __('Select Payroll Period') }}</div>
                </div>
                <div class="rounded-md border border-gray-300 bg-white p-4">
                    <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Step 2') }}</div>
                    <div class="mt-1 font-semibold text-gray-950">{{ __('Review Payroll Preview') }}</div>
                </div>
                <div class="rounded-md border border-gray-300 bg-white p-4">
                    <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Step 3') }}</div>
                    <div class="mt-1 font-semibold text-gray-950">{{ __('Finalize and Download') }}</div>
                </div>
            </div>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('Step 1 - Payroll Period') }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Team filtering and attendance coverage are automatic.') }}</p>
                </div>

                <form method="GET" action="{{ route('finance.payroll.index') }}" class="grid gap-4 p-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                    <div>
                        <x-input-label for="cutoff_id" :value="__('Available Payroll Periods')" />
                        <select id="cutoff_id" name="cutoff_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Select a generated payroll period') }}</option>
                            @foreach ($cutoffs as $cutoff)
                                <option value="{{ $cutoff->id }}" @selected((string) $selectedCutoffId === (string) $cutoff->id)>
                                    {{ $cutoff->name }} | {{ $cutoff->period_start->toDateString() }} to {{ $cutoff->period_end->toDateString() }} | {{ __('Release') }} {{ $cutoff->release_date->toDateString() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="rounded bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">
                        {{ __('Load Preview') }}
                    </button>
                </form>

                @if (! $selectedCutoff && $cutoffs->isEmpty())
                    <div class="border-t border-gray-200 px-6 py-4 text-sm text-gray-600">
                        {{ __('No payroll periods are available yet. Create a payroll schedule first.') }}
                    </div>
                @endif
            </section>

            @if ($selectedCutoff)
                <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-950">{{ __('Selected Period') }}</h3>
                            <p class="mt-1 text-sm text-gray-500">{{ $selectedCutoff->name }}</p>
                        </div>
                        <span class="inline-flex w-fit items-center rounded px-3 py-1 text-sm font-bold {{ $statusClass }}">
                            {{ $selectedCutoffStatus }}
                        </span>
                    </div>

                    <div class="grid gap-4 px-6 py-5 md:grid-cols-4">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Team') }}</div>
                            <div class="mt-1 text-sm font-semibold text-gray-950">{{ $team->name }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Coverage') }}</div>
                            <div class="mt-1 text-sm font-semibold text-gray-950">{{ $selectedCutoff->period_start->toDateString() }} to {{ $selectedCutoff->period_end->toDateString() }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Cutoff') }}</div>
                            <div class="mt-1 text-sm font-semibold text-gray-950">{{ $selectedCutoff->period_end->toDateString() }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Release') }}</div>
                            <div class="mt-1 text-sm font-semibold text-gray-950">{{ $selectedCutoff->release_date->toDateString() }}</div>
                        </div>
                    </div>
                </section>

                @if ($selectedCutoffStatus === 'Finalized' || $selectedCutoffStatus === 'Released')
                    <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                        <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-950">{{ __('Finalized Payroll Records') }}</h3>
                                <p class="text-sm text-gray-500">{{ __('Values are locked for this payroll period.') }}</p>
                            </div>
                            <a href="{{ route('finance.payroll.records.export', ['cutoff_id' => $selectedCutoff->id]) }}" class="inline-flex items-center justify-center rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                {{ __('Download Finalized CSV') }}
                            </a>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                                    <tr>
                                        <th class="px-4 py-3">{{ __('Employee') }}</th>
                                        <th class="px-4 py-3">{{ __('Taxable Gross') }}</th>
                                        <th class="px-4 py-3">{{ __('Non-Taxable Allowance') }}</th>
                                        <th class="px-4 py-3">{{ __('Gross Pay') }}</th>
                                        <th class="px-4 py-3">{{ __('Deductions') }}</th>
                                        <th class="px-4 py-3">{{ __('Leave / Holiday') }}</th>
                                        <th class="px-4 py-3">{{ __('Net Pay') }}</th>
                                        <th class="px-4 py-3">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 text-gray-900">
                                    @forelse ($selectedCutoffRecords as $record)
                                        @php $attendanceSummary = $record->attendance_summary ?? []; @endphp
                                        <tr>
                                            <td class="px-4 py-3">{{ $record->user?->name }}</td>
                                            <td class="px-4 py-3">{{ number_format(max(0, (float) $record->gross_pay - (float) $record->non_taxable_allowance), 2) }}</td>
                                            <td class="px-4 py-3">{{ number_format((float) $record->non_taxable_allowance, 2) }}</td>
                                            <td class="px-4 py-3">{{ number_format((float) $record->gross_pay, 2) }}</td>
                                            <td class="px-4 py-3">{{ number_format((float) $record->total_deductions, 2) }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                                <div>{{ __('Paid leave:') }} {{ $attendanceSummary['paid_leave_days'] ?? 0 }}</div>
                                                <div>{{ __('Unpaid leave:') }} {{ $attendanceSummary['unpaid_leave_days'] ?? 0 }}</div>
                                                <div>{{ __('Holiday pay:') }} {{ number_format((float) ($attendanceSummary['paid_holiday_adjustment'] ?? 0), 2) }}</div>
                                            </td>
                                            <td class="px-4 py-3 font-semibold text-emerald-700">{{ number_format((float) $record->net_pay, 2) }}</td>
                                            <td class="px-4 py-3">{{ ucfirst($record->status ?? 'Finalized') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="px-4 py-8 text-center text-gray-600">{{ __('No finalized records found for this period.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @else
                    <form method="POST" action="{{ route('finance.payroll.generate') }}" class="space-y-6">
                        @csrf
                        <input type="hidden" name="cutoff_id" value="{{ $selectedCutoff->id }}">

                        <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                            <div class="border-b border-gray-200 px-6 py-4">
                                <h3 class="text-base font-bold text-gray-950">{{ __('Step 2 - Payroll Preview') }}</h3>
                                <p class="text-sm text-gray-500">{{ __('Attendance, salary, and scheduled deductions are computed automatically. Tick employees to exclude before finalization.') }}</p>
                            </div>

                            <div class="grid gap-4 p-6 lg:grid-cols-2">
                                @forelse ($payrollSummaries as $summary)
                                    <article class="rounded-md border border-gray-200 bg-white p-5">
                                        <div class="flex items-start justify-between gap-4">
                                            <div>
                                                <h4 class="text-base font-bold text-gray-950">{{ $summary['employee_name'] }}</h4>
                                                <p class="text-sm text-gray-500">{{ __('Employee ID:') }} {{ $summary['user_id'] }}</p>
                                            </div>
                                            <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700">
                                                <input type="checkbox" name="exclude_user_ids[]" value="{{ $summary['user_id'] }}" class="rounded border-gray-300 text-red-600 shadow-sm focus:ring-red-500">
                                                {{ __('Exclude') }}
                                            </label>
                                        </div>

                                        <div class="mt-4 grid gap-3 sm:grid-cols-5">
                                            <div class="rounded bg-slate-50 p-3">
                                                <div class="text-xs uppercase tracking-wide text-gray-500">{{ __('Taxable Gross') }}</div>
                                                <div class="mt-1 text-lg font-bold text-gray-950">{{ number_format($summary['taxable_gross_pay'], 2) }}</div>
                                            </div>
                                            <div class="rounded bg-slate-50 p-3">
                                                <div class="text-xs uppercase tracking-wide text-gray-500">{{ __('Allowance') }}</div>
                                                <div class="mt-1 text-lg font-bold text-gray-950">{{ number_format($summary['non_taxable_allowance'], 2) }}</div>
                                            </div>
                                            <div class="rounded bg-slate-50 p-3">
                                                <div class="text-xs uppercase tracking-wide text-gray-500">{{ __('Gross') }}</div>
                                                <div class="mt-1 text-lg font-bold text-gray-950">{{ number_format($summary['gross_pay'], 2) }}</div>
                                            </div>
                                            <div class="rounded bg-slate-50 p-3">
                                                <div class="text-xs uppercase tracking-wide text-gray-500">{{ __('Deductions') }}</div>
                                                <div class="mt-1 text-lg font-bold text-rose-700">{{ number_format($summary['total_deductions'], 2) }}</div>
                                            </div>
                                            <div class="rounded bg-slate-50 p-3">
                                                <div class="text-xs uppercase tracking-wide text-gray-500">{{ __('Net') }}</div>
                                                <div class="mt-1 text-lg font-bold text-emerald-700">{{ number_format($summary['net_pay'], 2) }}</div>
                                            </div>
                                        </div>

                                        <div class="mt-4 grid gap-2 text-sm sm:grid-cols-4">
                                            <div>{{ __('Present:') }} <strong>{{ $summary['days_present'] }}</strong></div>
                                            <div>{{ __('Absent:') }} <strong>{{ $summary['days_absent'] }}</strong></div>
                                            <div>{{ __('Paid leave:') }} <strong>{{ $summary['paid_leave_days'] }}</strong></div>
                                            <div>{{ __('Unpaid leave:') }} <strong>{{ $summary['unpaid_leave_days'] }}</strong></div>
                                            <div>{{ __('Paid holidays:') }} <strong>{{ $summary['paid_holiday_days'] }}</strong></div>
                                            <div>{{ __('Unpaid holidays:') }} <strong>{{ $summary['unpaid_holiday_days'] }}</strong></div>
                                            <div>{{ __('Late:') }} <strong>{{ $summary['late_count'] }}</strong></div>
                                            <div>{{ __('Hours:') }} <strong>{{ number_format($summary['total_hours'], 2) }}</strong></div>
                                        </div>

                                        <div class="mt-4 rounded border border-gray-100">
                                            <div class="border-b border-gray-100 px-3 py-2 text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Deduction Breakdown') }}</div>
                                            <div class="divide-y divide-gray-100 text-sm">
                                                @foreach ($summary['deduction_breakdown'] as $deduction)
                                                    @if ((float) $deduction['amount'] > 0)
                                                        <div class="flex items-center justify-between px-3 py-2">
                                                            <span>{{ $deduction['name'] }}</span>
                                                            <span class="font-semibold text-rose-700">{{ number_format($deduction['amount'], 2) }}</span>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    </article>
                                @empty
                                    <div class="lg:col-span-2 rounded-md border border-gray-200 p-6 text-center text-gray-600">
                                        {{ __('No eligible employees found for your assigned team.') }}
                                    </div>
                                @endforelse
                            </div>
                        </section>

                        <section class="flex flex-col gap-3 rounded-md border border-gray-300 bg-white px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-950">{{ __('Step 3 - Finalize Payroll') }}</h3>
                                <p class="text-sm text-gray-500">{{ __('Finalization saves and locks the computed payroll records.') }}</p>
                            </div>
                            <button type="submit" class="rounded bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700" @disabled($payrollSummaries->isEmpty())>
                                {{ __('Finalize Payroll') }}
                            </button>
                        </section>
                    </form>
                @endif
            @endif

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-950">{{ __('Recent Finalized Payroll') }}</h3>
                        <p class="text-sm text-gray-500">{{ __('Only records for your assigned team are shown.') }}</p>
                    </div>
                    <a href="{{ route('finance.payroll.records.export') }}" class="inline-flex items-center justify-center rounded border border-emerald-700 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">
                        {{ __('Download All Finalized CSV') }}
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Payroll Period') }}</th>
                                <th class="px-4 py-3">{{ __('Taxable Gross') }}</th>
                                <th class="px-4 py-3">{{ __('Allowance') }}</th>
                                <th class="px-4 py-3">{{ __('Gross Pay') }}</th>
                                <th class="px-4 py-3">{{ __('Deductions') }}</th>
                                <th class="px-4 py-3">{{ __('Leave / Holiday') }}</th>
                                <th class="px-4 py-3">{{ __('Net Pay') }}</th>
                                <th class="px-4 py-3">{{ __('Release Date') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($payrollRecords as $record)
                                @php $attendanceSummary = $record->attendance_summary ?? []; @endphp
                                <tr>
                                    <td class="px-4 py-3">{{ $record->user?->name }}</td>
                                    <td class="px-4 py-3">{{ $record->cutoff?->name ?? $record->period_start->toDateString().' to '.$record->period_end->toDateString() }}</td>
                                    <td class="px-4 py-3">{{ number_format(max(0, (float) $record->gross_pay - (float) $record->non_taxable_allowance), 2) }}</td>
                                    <td class="px-4 py-3">{{ number_format((float) $record->non_taxable_allowance, 2) }}</td>
                                    <td class="px-4 py-3">{{ number_format((float) $record->gross_pay, 2) }}</td>
                                    <td class="px-4 py-3">{{ number_format((float) $record->total_deductions, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                        <div>{{ __('Paid leave:') }} {{ $attendanceSummary['paid_leave_days'] ?? 0 }}</div>
                                        <div>{{ __('Unpaid leave:') }} {{ $attendanceSummary['unpaid_leave_days'] ?? 0 }}</div>
                                        <div>{{ __('Holiday pay:') }} {{ number_format((float) ($attendanceSummary['paid_holiday_adjustment'] ?? 0), 2) }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-emerald-700">{{ number_format((float) $record->net_pay, 2) }}</td>
                                    <td class="px-4 py-3">{{ optional($record->cutoff?->release_date)->toDateString() ?? '--' }}</td>
                                    <td class="px-4 py-3">{{ ucfirst($record->status ?? 'Finalized') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-8 text-center text-gray-600">{{ __('No finalized payroll records yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
