<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Attendance Report') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600">{{ $user->name }} - {{ $user->email }}</p>
            </div>

            <a href="{{ route('admin.users.edit', $user) }}" class="rounded border border-gray-300 px-4 py-2 text-sm font-bold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                {{ __('Edit Schedule') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900">
                <span class="font-semibold">{{ __('Schedule:') }}</span>
                {{ $user->scheduleLabel() }}
            </div>

            <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                @include('admin.attendance.partials.records-table', [
                    'records' => $records,
                    'emptyText' => __('No attendance records yet.'),
                    'showLateMinutes' => true,
                    'showUser' => false,
                    'showReport' => false,
                ])

                @if ($records->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $records->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
