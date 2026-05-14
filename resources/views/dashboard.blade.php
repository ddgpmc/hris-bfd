<x-app-layout>
    @php
        $user = Auth::user();
        $roles = $user->getRoleNames()->join(', ');
        $isSuperAdmin = $user->hasRole('Super Admin');
        $showsEmployeeDashboard = ! $isSuperAdmin && $user->canAccessAnyFeature([
            'Clock In / Clock Out',
            'Attendance Summary',
            'Attendance Reports',
            'Leave Filing',
            'Certificate Requests',
        ]);
        $showsManagerDashboard = $user->hasRole('Manager') && $user->canAccessAnyFeature([
            'Team Management',
            'Team Attendance Reports',
            'Request Approvals',
        ]);
    @endphp

    @unless ($showsEmployeeDashboard || $isSuperAdmin || $showsManagerDashboard)
        <x-slot name="header">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard') }}
            </h2>
        </x-slot>
    @endunless

    @if ($showsEmployeeDashboard)
        @include('dashboard.user', [
            'todayRecord' => $todayRecord ?? null,
            'employeeStats' => $employeeStats ?? [],
            'cutoffDiscrepancies' => $cutoffDiscrepancies ?? collect(),
            'leaveBalances' => $leaveBalances ?? collect(),
            'upcomingHolidays' => $upcomingHolidays ?? collect(),
            'canClockInOut' => $user->canAccessFeature('Clock In / Clock Out'),
            'canViewAttendanceSummary' => $user->canAccessFeature('Attendance Summary'),
            'canViewAttendanceReports' => $user->canAccessFeature('Attendance Reports'),
            'canFileLeave' => $user->canAccessFeature('Leave Filing'),
            'canRequestCertificates' => $user->canAccessFeature('Certificate Requests'),
        ])
    @endif

    @if ($isSuperAdmin)
        @include('dashboard.super-admin', ['adminStats' => $adminStats ?? []])
    @endif

    @if ($showsManagerDashboard)
        @include('dashboard.manager', [
            'managerStats' => $managerStats ?? [],
            'canManageTeamMembers' => $user->canAccessFeature('Team Management'),
            'canViewTeamAttendanceReports' => $user->canAccessFeature('Team Attendance Reports'),
            'canReviewTeamRequests' => $user->canAccessFeature('Request Approvals'),
        ])
    @endif

    @unless ($showsEmployeeDashboard || $isSuperAdmin || $showsManagerDashboard)
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <p>{{ __("You're logged in!") }}</p>
                        <p class="mt-2 text-sm text-gray-600">
                            {{ __('Role:') }} {{ $roles ?: __('No role assigned') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endunless
</x-app-layout>
