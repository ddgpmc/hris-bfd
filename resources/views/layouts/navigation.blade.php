@php
    $user = Auth::user();
    $isSuperAdmin = $user->hasRole('Super Admin');
    $canClockInOut = ! $isSuperAdmin && $user->canAccessFeature('Clock In / Clock Out');
    $canViewAttendanceReports = ! $isSuperAdmin && $user->canAccessFeature('Attendance Reports');
    $canFileLeave = ! $isSuperAdmin && $user->hasAnyRole(['User', 'Manager']) && $user->canAccessFeature('Leave Filing');
    $canRequestCertificates = ! $isSuperAdmin && $user->hasAnyRole(['User', 'Manager']) && $user->canAccessFeature('Certificate Requests');
    $canManageTeamMembers = $user->hasRole('Manager') && $user->canAccessFeature('Team Management');
    $canViewTeamAttendanceReports = $user->hasAnyRole(['Admin', 'Manager']) && $user->canAccessFeature('Team Attendance Reports');
    $canReviewTeamRequests = $user->hasRole('Manager') && $user->canAccessFeature('Request Approvals');
    $canReviewManagerRequests = $user->hasAnyRole(['Admin', 'Super Admin']) && $user->canAccessFeature('Request Approvals');
    $canManagePayroll = $user->hasAnyRole(['Finance', 'Super Admin']) && $user->canAccessFeature('Payroll Management');
    $canManageUsers = $user->canAccessFeature('User Management');
    $canManageDepartments = $user->canAccessFeature('User Management');
    $canManageLeaveCredits = $user->hasAnyRole(['Admin', 'Super Admin']);
    $canManageHolidays = $user->hasAnyRole(['Admin', 'Super Admin']);
    $canViewLogs = $isSuperAdmin || $user->hasRole('Admin') || $user->canAccessFeature('Team Attendance Reports');

    $navBase = 'group flex items-center rounded-2xl px-4 py-3 text-base font-medium transition-colors duration-150';
    $navActive = 'bg-slate-900 text-white shadow-sm';
    $navInactive = 'text-gray-700 hover:bg-gray-100 hover:text-gray-900';
    $iconClass = 'h-6 w-6 shrink-0';
@endphp


    {{-- Sidebar --}}
    <aside
        class="fixed inset-y-0 left-0 z-50 flex min-h-screen flex-col border-r border-gray-200 bg-white shadow-xl transition-all duration-300 ease-in-out lg:w-80 lg:max-w-none lg:shadow-none"
        aria-label="Sidebar navigation"
    >
        {{-- Header --}}
        <div class="flex h-20 items-center justify-between border-b border-gray-200 px-6">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-4">
                <x-application-logo class="block h-11 w-auto shrink-0 fill-current text-gray-800" />

                <span
                    x-show="!sidebarCollapsed"
                    x-transition.opacity
                    class="truncate text-lg font-semibold text-gray-800"
                >
                    {{ config('app.name', 'Laravel') }}
                </span>
            </a>

            <div class="flex items-center gap-1">
                {{-- Collapse Button --}}
                <button
                    type="button"
                    @click="toggleCollapse()"
                    class="rounded-lg p-3 text-gray-500 hover:bg-gray-100 hover:text-gray-700 inline-flex"
                    :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                >
                    <svg
                        x-show="!sidebarCollapsed"
                        class="h-6 w-6"
                        stroke="currentColor"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>

                    <svg
                        x-show="sidebarCollapsed"
                        x-cloak
                        class="h-6 w-6"
                        stroke="currentColor"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Main Links --}}
        <div class="flex-1 overflow-y-auto px-3 py-4">
            <div
                x-show="!sidebarCollapsed"
                x-transition.opacity
                class="mb-5 rounded-2xl bg-gray-50 px-4 py-4"
            >
                <div class="truncate text-base font-semibold text-gray-800">
                    {{ $user->name }}
                </div>
                <div class="truncate text-sm text-gray-500">
                    {{ $user->email }}
                </div>
            </div>

            <div class="space-y-1">
                <a
                    href="{{ route('dashboard') }}"
                    class="{{ $navBase }} {{ request()->routeIs('dashboard') ? $navActive : $navInactive }}"
                    title="Dashboard"
                >
                    <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10" />
                    </svg>

                    <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                        {{ $canClockInOut ? __('Clock In / Out') : __('Dashboard') }}
                    </span>
                </a>

                @if ($isSuperAdmin || $canManageUsers)
                    @if ($isSuperAdmin)
                        <a
                            href="{{ route('admin.teams.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('admin.teams.*') ? $navActive : $navInactive }}"
                            title="Teams"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m8-4a4 4 0 100-8 4 4 0 000 8zM9 10a4 4 0 100-8 4 4 0 000 8z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Teams') }}
                            </span>
                        </a>
                    @endif

                    @if ($canManageUsers)
                        <a
                            href="{{ route('admin.users.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('admin.users.*') ? $navActive : $navInactive }}"
                            title="Users"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm6 0h-3v-1a6 6 0 00-4.5-5.813" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Users') }}
                            </span>
                        </a>

                        <a
                            href="{{ route('admin.departments.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('admin.departments.*') ? $navActive : $navInactive }}"
                            title="Departments"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Departments') }}
                            </span>
                        </a>
                    @endif

                    @if ($isSuperAdmin)
                        <a
                            href="{{ route('admin.roles.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('admin.roles.*') ? $navActive : $navInactive }}"
                            title="Role Management"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Role Management') }}
                            </span>
                        </a>

                        <a
                            href="{{ route('admin.attendance.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('admin.attendance.*') ? $navActive : $navInactive }}"
                            title="Attendance Monitor"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M5 11h14M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Attendance Monitor') }}
                            </span>
                        </a>
                    @endif
                @endif

                @if ($canManageLeaveCredits)
                    <a
                        href="{{ route('admin.leave-credits.index') }}"
                        class="{{ $navBase }} {{ request()->routeIs('admin.leave-credits.*') ? $navActive : $navInactive }}"
                        title="Leave Credits"
                    >
                        <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-5M7 4h10a2 2 0 012 2v14l-7-3-7 3V6a2 2 0 012-2z" />
                        </svg>

                        <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                            {{ __('Leave Credits') }}
                        </span>
                    </a>
                @endif

                @if ($canManageHolidays)
                    <a
                        href="{{ route('admin.holidays.index') }}"
                        class="{{ $navBase }} {{ request()->routeIs('admin.holidays.*') ? $navActive : $navInactive }}"
                        title="Holiday Calendar"
                    >
                        <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M5 11h14M7 21h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>

                        <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                            {{ __('Holiday Calendar') }}
                        </span>
                    </a>
                @endif

                @if ($canViewAttendanceReports || $canFileLeave || $canRequestCertificates || $canManagePayroll)
                    @if ($canViewAttendanceReports)
                        <a
                            href="{{ route('attendance-report') }}"
                            class="{{ $navBase }} {{ request()->routeIs('attendance-report') ? $navActive : $navInactive }}"
                            title="My Attendance"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('My Attendance') }}
                            </span>
                        </a>
                    @endif

                    @if ($canManagePayroll)
                        <a
                            href="{{ route('finance.payroll.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('finance.payroll.*') ? $navActive : $navInactive }}"
                            title="Payroll"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Payroll') }}
                            </span>
                        </a>
                    @endif

                    @if ($canFileLeave)
                        <a
                            href="{{ route('leave-requests.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('leave-requests.*') ? $navActive : $navInactive }}"
                            title="Leave Requests"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8M8 11h8m-8 4h5M7 3h10a2 2 0 012 2v14l-7-3-7 3V5a2 2 0 012-2z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Leave Requests') }}
                            </span>
                        </a>
                    @endif

                    @if ($canRequestCertificates)
                        <a
                            href="{{ route('certificate-requests.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('certificate-requests.*') ? $navActive : $navInactive }}"
                            title="Certificate Requests"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Certificate Requests') }}
                            </span>
                        </a>
                    @endif
                @endif

                @if ($canManageTeamMembers || $canViewTeamAttendanceReports || $canReviewTeamRequests)
                    @if ($canManageTeamMembers)
                        <a
                            href="{{ route('manager.team-members.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('manager.team-members.*') ? $navActive : $navInactive }}"
                            title="Team Members"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m8-4a4 4 0 100-8 4 4 0 000 8zM9 10a4 4 0 100-8 4 4 0 000 8z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Team Members') }}
                            </span>
                        </a>
                    @endif

                    @if ($canViewTeamAttendanceReports)
                        <a
                            href="{{ route('manager.attendance-report') }}"
                            class="{{ $navBase }} {{ request()->routeIs('manager.attendance-report') ? $navActive : $navInactive }}"
                            title="Team Attendance"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Team Attendance') }}
                            </span>
                        </a>
                    @endif

                    @if ($canReviewTeamRequests)
                        <a
                            href="{{ route('manager.leave-requests.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('manager.leave-requests.*') ? $navActive : $navInactive }}"
                            title="Team Leave Requests"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Team Leave Requests') }}
                            </span>
                        </a>

                        <a
                            href="{{ route('manager.certificate-requests.index') }}"
                            class="{{ $navBase }} {{ request()->routeIs('manager.certificate-requests.*') ? $navActive : $navInactive }}"
                            title="Team Certificate Requests"
                        >
                            <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />
                            </svg>

                            <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                                {{ __('Team Certificate Requests') }}
                            </span>
                        </a>
                    @endif
                @endif

                @if ($canReviewManagerRequests)
                    <a
                        href="{{ route('admin.leave-requests.index') }}"
                        class="{{ $navBase }} {{ request()->routeIs('admin.leave-requests.*') ? $navActive : $navInactive }}"
                        title="Manager Leave Requests"
                    >
                        <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8M8 11h8m-8 4h5M7 3h10a2 2 0 012 2v14l-7-3-7 3V5a2 2 0 012-2z" />
                        </svg>

                        <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                            {{ __('Manager Leaves') }}
                        </span>
                    </a>


                    <a
                        href="{{ route('admin.certificate-requests.index') }}"
                        class="{{ $navBase }} {{ request()->routeIs('admin.certificate-requests.*') ? $navActive : $navInactive }}"
                        title="Manager Certificate Requests"
                    >
                        <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />
                        </svg>

                        <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                            {{ __('Manager Certificates') }}
                        </span>
                    </a>
                @endif

                @if ($canViewLogs)
                    <a
                        href="{{ $isSuperAdmin || $user->hasRole('Admin') ? route('admin.logs.index') : route('manager.logs.index') }}"
                        class="{{ $navBase }} {{ request()->routeIs('admin.logs.*') || request()->routeIs('manager.logs.*') ? $navActive : $navInactive }}"
                        title="Audit Logs"
                    >
                        <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>

                        <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                            {{ __('Audit Logs') }}
                        </span>
                    </a>
                @endif

            </div>
        </div>

        {{-- Footer Links --}}
        <div class="border-t border-gray-200 px-3 py-4">
            <div class="space-y-1">
                <a
                    href="{{ route('profile.edit') }}"
                    class="{{ $navBase }} {{ request()->routeIs('profile.edit') ? $navActive : $navInactive }}"
                    title="Profile"
                >
                    <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A9 9 0 1118.879 6.196 9 9 0 015.12 17.804zM15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>

                    <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                        {{ __('Profile') }}
                    </span>
                </a>

                <a
                    href="{{ route('profile.edit') }}"
                    class="{{ $navBase }} {{ request()->routeIs('profile.edit') ? $navActive : $navInactive }}"
                    title="Settings"
                >
                    <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317a1.724 1.724 0 013.35 0 1.724 1.724 0 002.573 1.066 1.724 1.724 0 012.438 2.438 1.724 1.724 0 001.066 2.573 1.724 1.724 0 010 3.35 1.724 1.724 0 00-1.066 2.573 1.724 1.724 0 01-2.438 2.438 1.724 1.724 0 00-2.573 1.066 1.724 1.724 0 01-3.35 0 1.724 1.724 0 00-2.573-1.066 1.724 1.724 0 01-2.438-2.438 1.724 1.724 0 00-1.066-2.573 1.724 1.724 0 010-3.35 1.724 1.724 0 001.066-2.573 1.724 1.724 0 012.438-2.438 1.724 1.724 0 002.573-1.066z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>

                    <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                        {{ __('Settings') }}
                    </span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button
                        type="submit"
                        class="{{ $navBase }} w-full text-left text-red-600 hover:bg-red-50 hover:text-red-700"
                        title="Logout"
                    >
                        <svg class="{{ $iconClass }}" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2v1" />
                        </svg>

                        <span x-show="!sidebarCollapsed" x-transition.opacity class="ml-3 truncate">
                            {{ __('Logout') }}
                        </span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

