<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Payroll Details') }} – {{ $employee->name }}
                </h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    {{ $cutoff->type }}: {{ $cutoff->start_date->format('M j') }} – {{ $cutoff->end_date->format('M j, Y') }}
                    &nbsp;·&nbsp; {{ __('Release:') }} {{ $cutoff->release_date->format('M j, Y') }}
                </p>
            </div>
            <a href="{{ route('finance.payroll.index', ['cutoff_id' => $cutoff->id]) }}"
               class="text-sm font-semibold text-gray-600 hover:text-gray-900">
                ← {{ __('Back to Payroll List') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Employee Info --}}
            <section class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-500">{{ __('Employee Information') }}</h3>
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-gray-500">{{ __('Name') }}</dt>
                        <dd class="mt-0.5 font-semibold text-gray-900">{{ $employee->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">{{ __('Team') }}</dt>
                        <dd class="mt-0.5 text-gray-900">{{ $employee->team?->name ?? '--' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">{{ __('Salary Type') }}</dt>
                        <dd class="mt-0.5 text-gray-900">{{ $payroll->salary_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">{{ __('Monthly Rate') }}</dt>
                        <dd class="mt-0.5 text-gray-900">₱{{ number_format($employee->salary_rate, 2) }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Gross Salary --}}
            <section class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-500">{{ __('Gross Salary') }}</h3>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">
                            {{ $payroll->salary_type === 'Semi-Monthly' ? __('Half-month salary') : __('Salary for this period') }}
                        </p>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ $payroll->worked_days }} {{ __('days worked') }}
                            / {{ $payroll->total_days }} {{ __('total days') }}
                        </p>
                    </div>
                    <span class="text-xl font-bold text-gray-900">₱{{ number_format($payroll->gross_salary, 2) }}</span>
                </div>
            </section>

            {{-- Attendance Adjustments --}}
            <section class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-500">{{ __('Attendance Adjustments') }}</h3>
                @if (count($payroll->attendanceItems ?? []))
                    <ul class="divide-y divide-gray-100">
                        @foreach ($payroll->attendanceItems as $item)
                            <li class="flex items-center justify-between py-2.5">
                                <div>
                                    <p class="text-sm font-medium text-gray-800">{{ $item->label }}</p>
                                    <p class="text-xs text-gray-500">{{ $item->description }}</p>
                                </div>
                                <span class="text-sm font-semibold text-red-700">−₱{{ number_format($item->amount, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3 flex justify-between border-t border-gray-200 pt-3">
                        <span class="text-sm font-semibold text-gray-700">{{ __('Total Attendance Deductions') }}</span>
                        <span class="text-sm font-bold text-red-700">−₱{{ number_format($payroll->attendance_deductions, 2) }}</span>
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('No attendance deductions for this period.') }}</p>
                @endif
            </section>

            {{-- Government Deductions --}}
            <section class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-500">{{ __('Government Deductions') }}</h3>
                <ul class="divide-y divide-gray-100">
                    @foreach ($payroll->governmentDeductions ?? [] as $deduction)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $deduction->name }}</p>
                                <p class="text-xs text-gray-500">{{ $deduction->applies_to }}</p>
                            </div>
                            <span class="text-sm font-semibold text-red-700">−₱{{ number_format($deduction->amount, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3 flex justify-between border-t border-gray-200 pt-3">
                    <span class="text-sm font-semibold text-gray-700">{{ __('Total Government Deductions') }}</span>
                    <span class="text-sm font-bold text-red-700">−₱{{ number_format($payroll->government_deductions, 2) }}</span>
                </div>
            </section>

            {{-- Other Deductions (Loans, Custom) --}}
            @if (count($payroll->otherDeductions ?? []))
            <section class="rounded-md border border-gray-300 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-500">{{ __('Other Deductions') }}</h3>
                <ul class="divide-y divide-gray-100">
                    @foreach ($payroll->otherDeductions as $deduction)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $deduction->name }}</p>
                                <p class="text-xs text-gray-500">{{ $deduction->applies_to }}</p>
                            </div>
                            <span class="text-sm font-semibold text-red-700">−₱{{ number_format($deduction->amount, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3 flex justify-between border-t border-gray-200 pt-3">
                    <span class="text-sm font-semibold text-gray-700">{{ __('Total Other Deductions') }}</span>
                    <span class="text-sm font-bold text-red-700">−₱{{ number_format($payroll->other_deductions, 2) }}</span>
                </div>
            </section>
            @endif

            {{-- Net Pay --}}
            <section class="rounded-md border-2 border-emerald-300 bg-emerald-50 p-5 shadow-sm">
                <div class="space-y-2 text-sm text-gray-700">
                    <div class="flex justify-between">
                        <span>{{ __('Gross Salary') }}</span>
                        <span>₱{{ number_format($payroll->gross_salary, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-red-700">
                        <span>{{ __('Attendance Deductions') }}</span>
                        <span>−₱{{ number_format($payroll->attendance_deductions, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-red-700">
                        <span>{{ __('Government Deductions') }}</span>
                        <span>−₱{{ number_format($payroll->government_deductions, 2) }}</span>
                    </div>
                    @if ($payroll->other_deductions > 0)
                    <div class="flex justify-between text-red-700">
                        <span>{{ __('Other Deductions') }}</span>
                        <span>−₱{{ number_format($payroll->other_deductions, 2) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between border-t border-emerald-300 pt-3 text-base font-bold text-emerald-800">
                        <span>{{ __('Net Pay') }}</span>
                        <span>₱{{ number_format($payroll->net_pay, 2) }}</span>
                    </div>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>
