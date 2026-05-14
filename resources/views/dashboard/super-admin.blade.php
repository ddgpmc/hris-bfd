<div class="py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        <div class="grid gap-4 md:grid-cols-6">
            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Total Users') }}</div>
                <div class="mt-2 text-3xl font-bold text-gray-950">{{ $adminStats['users'] ?? 0 }}</div>
            </div>

            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Teams') }}</div>
                <div class="mt-2 text-3xl font-bold text-gray-950">{{ $adminStats['teams'] ?? 0 }}</div>
            </div>

            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Late Records') }}</div>
                <div class="mt-2 text-3xl font-bold text-amber-700">{{ $adminStats['late'] ?? 0 }}</div>
            </div>

            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Did Not Clock Out') }}</div>
                <div class="mt-2 text-3xl font-bold text-red-700">{{ $adminStats['missing_clock_out'] ?? 0 }}</div>
            </div>

            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Certificate Requests') }}</div>
                <div class="mt-2 text-3xl font-bold text-slate-900">{{ $adminStats['pending_certificate_requests'] ?? 0 }}</div>
            </div>
            <div class="rounded-md border border-gray-300 bg-white p-5">
                <div class="text-sm font-medium text-gray-500">{{ __('Audit Logs') }}</div>
                <div class="mt-2 text-3xl font-bold text-slate-900">{{ $adminStats['logs'] ?? 0 }}</div>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-6">
            <a href="{{ route('admin.teams.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Manage Teams') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Create teams and assign managers.') }}</p>
            </a>

            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Manage Users') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Add, edit, delete users, and update their schedules.') }}</p>
            </a>

            <a href="{{ route('admin.roles.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Role Management') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Create roles and assign feature access.') }}</p>
            </a>

            <a href="{{ route('admin.attendance.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Attendance Monitor') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Review late users, missed clock-outs, and attendance history.') }}</p>
            </a>

            <a href="{{ route('admin.leave-credits.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Leave Credits') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Assign and adjust employee leave balances.') }}</p>
            </a>

            <a href="{{ route('admin.holidays.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Holiday Calendar') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Manage paid, unpaid, and special holidays.') }}</p>
            </a>

            <a href="{{ route('admin.logs.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Audit Logs') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('View system activity across all teams.') }}</p>
            </a>

            <a href="{{ route('admin.certificate-requests.index') }}" class="rounded-md border border-gray-300 bg-white p-5 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <div class="text-lg font-bold text-gray-950">{{ __('Certificate Requests') }}</div>
                <p class="mt-2 text-sm text-gray-600">{{ __('Approve or reject certificate of attendance requests.') }}</p>
            </a>
        </div>
    </div>
</div>
