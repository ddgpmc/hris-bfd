@php
    $canClockInOut = $canClockInOut ?? true;
    $canViewAttendanceSummary = $canViewAttendanceSummary ?? true;
    $canViewAttendanceReports = $canViewAttendanceReports ?? true;
    $canFileLeave = $canFileLeave ?? true;
    $canRequestCertificates = $canRequestCertificates ?? true;
    $hasClockedIn = (bool) $todayRecord?->clock_in_at;
    $hasClockedOut = (bool) $todayRecord?->clock_out_at;
    $currentStatus = match (true) {
        $hasClockedOut => __('Clocked out'),
        $hasClockedIn => __('Clocked in'),
        default => __('Not clocked in'),
    };
@endphp

<div class="py-4">
    <div class="mx-auto max-w-7xl space-y-6 px-3 sm:px-6 lg:px-8">
        @if (session('attendance_status'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('attendance_status') }}
            </div>
        @endif

        @if ($canClockInOut)
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="flex flex-col gap-4 border-b border-gray-200 px-4 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <svg class="h-8 w-8 shrink-0 text-emerald-500" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                            <circle cx="16" cy="16" r="11" stroke="currentColor" stroke-width="2.5" />
                            <path d="M16 9v7l5 3" stroke="#2563eb" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div>
                            <h1 class="text-lg font-bold text-gray-950">{{ __('Clock In / Out') }}</h1>
                            <p class="text-sm text-gray-600">{{ now()->format('M j, Y') }}</p>
                        </div>
                    </div>

                    <span class="inline-flex w-fit items-center rounded bg-gray-100 px-3 py-1 text-sm font-bold text-gray-800">
                        {{ $currentStatus }}
                    </span>
                </div>

                <div class="grid gap-6 px-4 py-6 lg:grid-cols-[1fr_auto] lg:items-center">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-md border border-gray-200 p-4">
                            <div class="text-sm font-medium text-gray-500">{{ __('Clock In') }}</div>
                            <div class="mt-2 text-2xl font-bold text-gray-950">
                                {{ $todayRecord?->clock_in_at?->format('h:i A') ?? '--:--' }}
                            </div>
                        </div>

                        <div class="rounded-md border border-gray-200 p-4">
                            <div class="text-sm font-medium text-gray-500">{{ __('Clock Out') }}</div>
                            <div class="mt-2 text-2xl font-bold text-gray-950">
                                {{ $todayRecord?->clock_out_at?->format('h:i A') ?? '--:--' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row lg:flex-col">
                        <form method="POST" action="{{ route('clock-in') }}">
                            @csrf
                            <button type="submit" @disabled($hasClockedIn) class="w-full rounded bg-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:text-gray-600 sm:w-40">
                                {{ __('Clock In') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('clock-out') }}">
                            @csrf
                            <button type="submit" @disabled(! $hasClockedIn || $hasClockedOut) class="w-full rounded bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:text-gray-600 sm:w-40">
                                {{ __('Clock Out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        @endif

        @if ($canViewAttendanceSummary)
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="flex flex-col gap-3 border-b border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <svg class="h-7 w-7 shrink-0 text-emerald-500" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                            <rect x="4" y="5" width="20" height="20" rx="2" stroke="currentColor" stroke-width="2" />
                            <path d="M8 3v5M20 3v5M4 10h20" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <path d="M10 17l3 3 6-7" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <h2 class="text-base font-bold text-gray-950">{{ __('Attendance Summary') }}</h2>
                    </div>

                    @if ($canViewAttendanceReports)
                        <a href="{{ route('attendance-report') }}" class="rounded border border-emerald-500 px-3 py-1.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                            {{ __('View Report') }}
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-3 items-center gap-3 px-4 py-3 text-sm text-gray-950 sm:text-base">
                    <div>{{ __('Today') }}</div>
                    <div class="text-center">
                        <span class="inline-flex items-center bg-emerald-50 px-2 py-0.5 text-xs font-bold uppercase tracking-wide text-gray-700">
                            {{ $currentStatus }}
                        </span>
                    </div>
                    <div class="text-right">
                        {{ $todayRecord?->clock_in_at?->format('h:i A') ?? __('No entry') }}
                    </div>
                </div>
            </section>
        @endif

        @if (($leaveBalances ?? collect())->isNotEmpty() || ($upcomingHolidays ?? collect())->isNotEmpty())
            <section class="grid gap-4 lg:grid-cols-[2fr_1fr]">
                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="border-b border-gray-200 px-4 py-4">
                        <h2 class="text-base font-bold text-gray-950">{{ __('Leave Credits') }}</h2>
                    </div>
                    <div class="grid gap-3 p-4 sm:grid-cols-3">
                        @forelse ($leaveBalances as $balance)
                            <div class="rounded-md border border-gray-200 p-3">
                                <div class="text-sm font-semibold text-gray-900">{{ $balance->leave_type }}</div>
                                <div class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($balance->remainingCredits(), 2) }}</div>
                                <div class="text-xs text-gray-500">{{ __('remaining of') }} {{ number_format((float) $balance->total_credits, 2) }}</div>
                            </div>
                        @empty
                            <div class="sm:col-span-3 text-sm text-gray-600">{{ __('No leave credits assigned yet.') }}</div>
                        @endforelse
                    </div>
                </div>

                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="border-b border-gray-200 px-4 py-4">
                        <h2 class="text-base font-bold text-gray-950">{{ __('Holiday Calendar') }}</h2>
                    </div>
                    <div class="divide-y divide-gray-200">
                        @forelse ($upcomingHolidays as $holiday)
                            <div class="px-4 py-3 text-sm">
                                <div class="font-semibold text-gray-900">{{ $holiday->holiday_date->format('M j') }} - {{ $holiday->name }}</div>
                                <div class="text-gray-500">{{ $holiday->holiday_type }}</div>
                            </div>
                        @empty
                            <div class="px-4 py-6 text-sm text-gray-600">{{ __('No upcoming holidays.') }}</div>
                        @endforelse
                    </div>
                </div>
            </section>
        @endif


        @if (($cutoffDiscrepancies ?? collect())->isNotEmpty())
            <section class="overflow-hidden rounded-md border border-amber-300 bg-white">
                <div class="border-b border-amber-200 bg-amber-50 px-4 py-4">
                    <h2 class="text-base font-bold text-amber-900">{{ __('This Cutoff Attendance Discrepancies') }}</h2>
                    <p class="mt-1 text-sm text-amber-800">{{ __('Please resolve these before payroll is finalized.') }}</p>
                </div>
                <div class="divide-y divide-gray-200">
                    @foreach ($cutoffDiscrepancies as $item)
                        <div class="grid gap-2 px-4 py-3 text-sm sm:grid-cols-3">
                            <div class="font-semibold text-gray-900">{{ $item['date'] }}</div>
                            <div class="font-semibold text-amber-800">{{ $item['type'] }}</div>
                            <div class="text-gray-600">{{ $item['details'] }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @else
            <section class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ __('No attendance discrepancies found for the current cutoff.') }}
            </section>
        @endif

        @if ($canFileLeave || $canRequestCertificates)
            <div class="grid gap-4 md:grid-cols-2">
                @if ($canFileLeave)
                    <a href="{{ route('leave-requests.index') }}" class="block rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-lg font-bold text-gray-950">{{ __('File a Leave') }}</div>
                                <p class="mt-2 text-sm text-gray-600">{{ __('Submit leave dates and track manager approval from one place.') }}</p>
                            </div>
                            <span class="inline-flex items-center rounded bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                                {{ $employeeStats['pending_leave_requests'] ?? 0 }} {{ __('Pending') }}
                            </span>
                        </div>

                        <div class="mt-4 text-sm font-medium text-gray-700">
                            {{ __('Latest status:') }} {{ $employeeStats['latest_leave_status'] ?? __('No requests yet') }}
                        </div>
                    </a>
                @endif

                @if ($canRequestCertificates)
                    <a href="{{ route('certificate-requests.index') }}" class="block rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-lg font-bold text-gray-950">{{ __('Certificate of Attendance') }}</div>
                                <p class="mt-2 text-sm text-gray-600">{{ __('Request an attendance certificate for a selected date range.') }}</p>
                            </div>
                            <span class="inline-flex items-center rounded bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                                {{ $employeeStats['pending_certificate_requests'] ?? 0 }} {{ __('Pending') }}
                            </span>
                        </div>

                        <div class="mt-4 text-sm font-medium text-gray-700">
                            {{ __('Latest status:') }} {{ $employeeStats['latest_certificate_status'] ?? __('No requests yet') }}
                        </div>
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
