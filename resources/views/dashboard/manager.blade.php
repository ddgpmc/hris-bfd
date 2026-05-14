@php
    $canManageTeamMembers = $canManageTeamMembers ?? true;
    $canViewTeamAttendanceReports = $canViewTeamAttendanceReports ?? true;
    $canReviewTeamRequests = $canReviewTeamRequests ?? true;
@endphp

<div class="py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Managed Teams') }}</div>
                <div class="mt-2 text-3xl font-bold text-gray-950">{{ $managerStats['teams'] ?? 0 }}</div>
            </div>

            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Team Members') }}</div>
                <div class="mt-2 text-3xl font-bold text-gray-950">{{ $managerStats['members'] ?? 0 }}</div>
            </div>
        </div>

        @if ($canManageTeamMembers)
            <a href="{{ route('manager.team-members.index') }}" class="block rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Manage Team Members') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Add and maintain users assigned to your department/team.') }}</p>
            </a>
        @endif

        @if ($canViewTeamAttendanceReports)
            <a href="{{ route('manager.logs.index') }}" class="mb-4 block rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Team Logs') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('View activity logs for your accessible team only.') }}</p>
            </a>

            <a href="{{ route('manager.attendance-report') }}" class="block rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Team Attendance') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Review attendance records for your assigned department/team.') }}</p>
            </a>
        @endif

        @if ($canReviewTeamRequests)
            <div class="grid gap-4 md:grid-cols-2">
                <a href="{{ route('manager.leave-requests.index') }}" class="block rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-lg font-bold text-gray-950">{{ __('Review Leave Requests') }}</div>
                            <p class="mt-2 text-sm text-gray-600">{{ __('Approve or reject leave requests from your team members.') }}</p>
                        </div>
                        <span class="inline-flex items-center rounded bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">
                            {{ $managerStats['pending_leave_requests'] ?? 0 }} {{ __('Pending') }}
                        </span>
                    </div>
                </a>

                <a href="{{ route('manager.certificate-requests.index') }}" class="block rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-lg font-bold text-gray-950">{{ __('Review Certificate Requests') }}</div>
                            <p class="mt-2 text-sm text-gray-600">{{ __('Approve or reject certificate requests from your team members.') }}</p>
                        </div>
                        <span class="inline-flex items-center rounded bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">
                            {{ $managerStats['pending_certificate_requests'] ?? 0 }} {{ __('Pending') }}
                        </span>
                    </div>
                </a>
            </div>
        @endif
    </div>
</div>
