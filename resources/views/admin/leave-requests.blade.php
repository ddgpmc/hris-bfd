<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manager Leave Requests') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('admin_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('admin_status') }}
                </div>
            @endif

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3">{{ __('Dates') }}</th>
                                <th class="px-4 py-3">{{ __('Balance') }}</th>
                                <th class="px-4 py-3">{{ __('Paid / Unpaid') }}</th>
                                <th class="px-4 py-3">{{ __('Reason') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($requests as $leaveRequest)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ $leaveRequest->user->name }}</div>
                                        <div class="text-gray-500">{{ $leaveRequest->user->team?->name ?? '--' }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $leaveRequest->leave_type }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $leaveRequest->start_date->format('M j, Y') }} - {{ $leaveRequest->end_date->format('M j, Y') }}</td>
                                    <td class="px-4 py-3">
                                        @php
                                            $balance = $leaveRequest->user->leaveCreditBalances->firstWhere('leave_type', $leaveRequest->leave_type);
                                        @endphp
                                        @if ($balance)
                                            <div>{{ __('Total:') }} {{ number_format((float) $balance->total_credits, 2) }}</div>
                                            <div>{{ __('Used:') }} {{ number_format((float) $balance->used_credits, 2) }}</div>
                                            <div class="font-semibold text-emerald-700">{{ __('Left:') }} {{ number_format($balance->remainingCredits(), 2) }}</div>
                                        @else
                                            <span class="text-gray-500">{{ __('No credits') }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <div>{{ number_format((float) $leaveRequest->paid_days, 2) }} {{ __('paid') }}</div>
                                        <div class="text-gray-500">{{ number_format((float) $leaveRequest->unpaid_days, 2) }} {{ __('unpaid') }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $leaveRequest->reason }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $leaveRequest->status }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('admin.leave-requests.update', $leaveRequest) }}" class="flex flex-col gap-2 lg:flex-row">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                                                <option value="Approved" @selected($leaveRequest->status === 'Approved')>{{ __('Approved') }}</option>
                                                <option value="Rejected" @selected($leaveRequest->status === 'Rejected')>{{ __('Rejected') }}</option>
                                            </select>
                                            <input type="text" name="review_notes" value="{{ $leaveRequest->review_notes }}" placeholder="{{ __('Review notes') }}" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                                                {{ __('Update') }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No manager leave requests for your teams yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($requests->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $requests->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
