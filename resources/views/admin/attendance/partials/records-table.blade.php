@php
    $showUser = $showUser ?? true;
    $showReport = $showReport ?? true;
    $columnCount = 5 + ($showUser ? 1 : 0) + ($showLateMinutes ? 1 : 0) + ($showReport ? 1 : 0);
@endphp

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
            <tr>
                @if ($showUser)
                    <th class="px-4 py-3">{{ __('User') }}</th>
                @endif
                <th class="px-4 py-3">{{ __('Date') }}</th>
                <th class="px-4 py-3">{{ __('Schedule') }}</th>
                <th class="px-4 py-3">{{ __('Clock In') }}</th>
                <th class="px-4 py-3">{{ __('Clock Out') }}</th>
                <th class="px-4 py-3">{{ __('Status') }}</th>
                @if ($showLateMinutes)
                    <th class="px-4 py-3">{{ __('Late By') }}</th>
                @endif
                @if ($showReport)
                    <th class="px-4 py-3">{{ __('Report') }}</th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-gray-900">
            @forelse ($records as $record)
                <tr>
                    @if ($showUser)
                        <td class="px-4 py-3">
                            <div class="font-semibold">{{ $record->user?->name ?? __('Deleted user') }}</div>
                            <div class="text-gray-500">{{ $record->user?->email }}</div>
                        </td>
                    @endif
                    <td class="whitespace-nowrap px-4 py-3">{{ $record->work_date->format('M j, Y') }}</td>
                    <td class="whitespace-nowrap px-4 py-3">
                        {{ $record->user?->scheduleLabel() ?? '--:-- - --:--' }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $record->clock_in_at?->format('h:i A') ?? '--:--' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $record->clock_out_at?->format('h:i A') ?? '--:--' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <div>{{ __($record->attendanceStatus()) }}</div>
                        <div class="text-xs text-gray-500">{{ __($record->sourceLabel()) }}</div>
                    </td>
                    @if ($showLateMinutes)
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $record->isLate() ? __(':minutes mins', ['minutes' => $record->lateMinutes()]) : __('On time') }}
                        </td>
                    @endif
                    @if ($showReport)
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($record->user)
                                <a href="{{ route('admin.users.attendance', $record->user) }}" class="font-semibold text-emerald-700 hover:text-emerald-900">
                                    {{ __('View') }}
                                </a>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $columnCount }}" class="px-4 py-8 text-center text-gray-600">
                        {{ $emptyText }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
