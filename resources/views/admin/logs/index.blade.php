<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Audit Logs') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('User') }}</th>
                                <th class="px-4 py-3">{{ __('Team') }}</th>
                                <th class="px-4 py-3">{{ __('Department') }}</th>
                                <th class="px-4 py-3">{{ __('Action') }}</th>
                                <th class="px-4 py-3">{{ __('Description') }}</th>
                                <th class="px-4 py-3">{{ __('IP Address') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($logs as $log)
                                <tr>
                                    <td class="px-4 py-3">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                    <td class="px-4 py-3">{{ optional($log->user)->name ?? __('System') }}</td>
                                    <td class="px-4 py-3">{{ optional($log->team)->name ?? __('N/A') }}</td>
                                    <td class="px-4 py-3">{{ optional($log->department)->name ?? __('N/A') }}</td>
                                    <td class="px-4 py-3">{{ $log->action }}</td>
                                    <td class="px-4 py-3">{{ $log->description }}</td>
                                    <td class="px-4 py-3">{{ $log->ip_address ?? '--' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No audit logs found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
