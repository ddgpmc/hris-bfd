<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Leave Requests') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('leave_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('leave_status') }}
                </div>
            @endif

            @if (session('leave_unpaid_notice'))
                <div id="leave-unpaid-popup" class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4 py-6">
                    <div class="max-w-lg rounded-2xl border border-rose-200 bg-white p-6 shadow-xl">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-semibold text-rose-800">{{ __('Unpaid Leave Notice') }}</h3>
                                <p class="mt-2 text-sm text-gray-700">{{ session('leave_unpaid_notice') }}</p>
                            </div>
                            <button type="button" class="text-gray-500 hover:text-gray-700" onclick="document.getElementById('leave-unpaid-popup').remove()">
                                <span class="sr-only">{{ __('Close') }}</span>
                                &times;
                            </button>
                        </div>
                        <div class="mt-6 text-right">
                            <button type="button" class="rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700" onclick="document.getElementById('leave-unpaid-popup').remove()">
                                {{ __('Okay') }}
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <section class="grid gap-4 lg:grid-cols-[2fr_1fr]">
                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="border-b border-gray-200 px-4 py-4">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('My Leave Balances') }} {{ $year }}</h3>
                    </div>
                    <div class="grid gap-3 p-4 sm:grid-cols-3">
                        @forelse ($balances as $balance)
                            <div class="rounded-md border border-gray-200 p-3">
                                <div class="text-sm font-semibold text-gray-900">{{ $balance->leave_type }}</div>
                                <div class="mt-2 grid grid-cols-3 gap-2 text-xs text-gray-600">
                                    <div>
                                        <div class="font-bold text-gray-900">{{ number_format((float) $balance->total_credits, 2) }}</div>
                                        <div>{{ __('Total') }}</div>
                                    </div>
                                    <div>
                                        <div class="font-bold text-rose-700">{{ number_format((float) $balance->used_credits, 2) }}</div>
                                        <div>{{ __('Used') }}</div>
                                    </div>
                                    <div>
                                        <div class="font-bold text-emerald-700">{{ number_format($balance->remainingCredits(), 2) }}</div>
                                        <div>{{ __('Left') }}</div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="sm:col-span-3 text-sm text-gray-600">{{ __('No leave credits assigned yet.') }}</div>
                        @endforelse
                    </div>
                </div>

                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="border-b border-gray-200 px-4 py-4">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Upcoming Holidays') }}</h3>
                    </div>
                    <div class="divide-y divide-gray-200">
                        @forelse ($upcomingHolidays as $holiday)
                            <div class="px-4 py-3 text-sm">
                                <div class="font-semibold text-gray-900">{{ $holiday->holiday_date->format('M j') }} - {{ $holiday->name }}</div>
                                <div class="text-gray-500">{{ $holiday->holiday_type }}</div>
                            </div>
                        @empty
                            <div class="px-4 py-6 text-sm text-gray-600">{{ __('No holidays scheduled soon.') }}</div>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-5">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('File a Leave Request') }}</h3>
                </div>
                <div class="px-4 py-5">
                    <form method="POST" action="{{ route('leave-requests.store') }}" class="grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div>
                            <x-input-label for="leave_type" :value="__('Leave Type')" />
                            <select id="leave_type" name="leave_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">{{ __('Select type') }}</option>
                                @foreach ($leaveTypes as $type)
                                    <option value="{{ $type }}" @selected(old('leave_type') === $type)>{{ $type }}</option>
                                @endforeach
                                <option value="custom" @selected(old('leave_type') === 'custom')>{{ __('Custom') }}</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('leave_type')" />
                        </div>

                        <div id="custom_leave_type_group" class="{{ old('leave_type') !== 'custom' ? 'hidden' : '' }}">
                            <x-input-label for="custom_leave_type" :value="__('Custom Leave Type')" />
                            <x-text-input id="custom_leave_type" name="custom_leave_type" class="mt-1 block w-full" :value="old('custom_leave_type')" @if(old('leave_type') !== 'custom') disabled @endif />
                            <x-input-error class="mt-2" :messages="$errors->get('custom_leave_type')" />
                        </div>

                        <div>
                            <x-input-label for="start_date" :value="__('Start Date')" />
                            <x-text-input id="start_date" name="start_date" type="date"
                                min="{{ now()->toDateString() }}"
                                class="mt-1 block w-full" :value="old('start_date')" required />
                            <x-input-error class="mt-2" :messages="$errors->get('start_date')" />
                        </div>

                        <div>
                            <x-input-label for="end_date" :value="__('End Date')" />
                            <x-text-input id="end_date" name="end_date" type="date"
                                min="{{ now()->toDateString() }}"
                                class="mt-1 block w-full" :value="old('end_date')" required />
                            <x-input-error class="mt-2" :messages="$errors->get('end_date')" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="reason" :value="__('Reason')" />
                            <textarea id="reason" name="reason" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required>{{ old('reason') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('reason')" />
                        </div>

                        <div class="sm:col-span-2 flex justify-end">
                            <x-primary-button>{{ __('Submit Leave Request') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </section>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const leaveTypeSelect = document.getElementById('leave_type');
                    const customGroup = document.getElementById('custom_leave_type_group');
                    const customInput = document.getElementById('custom_leave_type');

                    function toggleCustomLeaveType() {
                        const isCustom = leaveTypeSelect.value === 'custom';
                        customGroup.classList.toggle('hidden', !isCustom);
                        customInput.required = isCustom;
                        customInput.disabled = !isCustom;

                        if (! isCustom) {
                            customInput.value = '';
                        }
                    }

                    leaveTypeSelect.addEventListener('change', toggleCustomLeaveType);
                    toggleCustomLeaveType();
                });
            </script>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('My Leave Requests') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3">{{ __('Dates') }}</th>
                                <th class="px-4 py-3">{{ __('Days') }}</th>
                                <th class="px-4 py-3">{{ __('Reason') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3">{{ __('Review Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($requests as $leaveRequest)
                                <tr>
                                    <td class="px-4 py-3">{{ $leaveRequest->leave_type }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $leaveRequest->start_date->format('M j, Y') }} - {{ $leaveRequest->end_date->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <div>{{ __('Paid:') }} {{ number_format((float) $leaveRequest->paid_days, 2) }}</div>
                                        <div class="text-gray-500">{{ __('Unpaid:') }} {{ number_format((float) $leaveRequest->unpaid_days, 2) }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $leaveRequest->reason }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="inline-flex items-center rounded px-2 py-0.5 text-xs font-semibold
                                            {{ $leaveRequest->status === 'Approved' ? 'bg-emerald-100 text-emerald-800' : ($leaveRequest->status === 'Rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                            {{ $leaveRequest->status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-500">{{ $leaveRequest->review_notes ?? '--' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No leave requests yet.') }}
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
