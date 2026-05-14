<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Leave Credit Management') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Assign, add, deduct, and reset yearly leave balances.') }}</p>
            </div>
            <form method="GET" action="{{ route('admin.leave-credits.index') }}" class="flex items-end gap-3">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">{{ __('Year') }}</span>
                    <input type="number" name="year" min="2020" max="2100" value="{{ $year }}" class="mt-1 w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                </label>
                <button type="submit" class="rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    {{ __('Load') }}
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('admin_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('admin_status') }}
                </div>
            @endif

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Update Employee Credits') }}</h3>
                </div>
                <form method="POST" action="{{ route('admin.leave-credits.store') }}" class="grid gap-4 p-4 lg:grid-cols-6">
                    @csrf
                    <div class="lg:col-span-2">
                        <x-input-label for="user_id" :value="__('Employee')" />
                        <select id="user_id" name="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                            <option value="">{{ __('Select employee') }}</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(old('user_id') == $employee->id)>
                                    {{ $employee->name }} @if ($employee->team) - {{ $employee->team->name }} @endif
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('user_id')" />
                    </div>

                    <div>
                        <x-input-label for="leave_type" :value="__('Leave Type')" />
                        <select id="leave_type" name="leave_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                            @foreach ($leaveTypes as $type)
                                <option value="{{ $type }}" @selected(old('leave_type') === $type)>{{ $type }}</option>
                            @endforeach
                            <option value="custom" @selected(old('leave_type') === 'custom')>{{ __('Custom') }}</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('leave_type')" />
                    </div>

                    <div id="custom_leave_type_group" class="{{ old('leave_type') !== 'custom' ? 'hidden' : '' }}">
                        <x-input-label for="custom_leave_type" :value="__('Custom Type')" />
                        <x-text-input id="custom_leave_type" name="custom_leave_type" class="mt-1 block w-full" :value="old('custom_leave_type')" />
                        <x-input-error class="mt-2" :messages="$errors->get('custom_leave_type')" />
                    </div>

                    <div>
                        <x-input-label for="year" :value="__('Credit Year')" />
                        <x-text-input id="year" name="year" type="number" min="2020" max="2100" class="mt-1 block w-full" :value="old('year', $year)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('year')" />
                    </div>

                    <div>
                        <x-input-label for="action" :value="__('Action')" />
                        <select id="action" name="action" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500" required>
                            <option value="add" @selected(old('action') === 'add')>{{ __('Add Credits') }}</option>
                            <option value="deduct" @selected(old('action') === 'deduct')>{{ __('Deduct Credits') }}</option>
                            <option value="reset" @selected(old('action') === 'reset')>{{ __('Reset Yearly Credits') }}</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('action')" />
                    </div>

                    <div>
                        <x-input-label for="amount" :value="__('Days')" />
                        <x-text-input id="amount" name="amount" type="number" min="0" step="0.25" class="mt-1 block w-full" :value="old('amount')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('amount')" />
                    </div>

                    <div class="lg:col-span-4">
                        <x-input-label for="remarks" :value="__('Remarks')" />
                        <x-text-input id="remarks" name="remarks" class="mt-1 block w-full" :value="old('remarks')" />
                    </div>

                    <div class="flex items-end lg:col-span-2">
                        <x-primary-button class="w-full justify-center">{{ __('Save Credit Update') }}</x-primary-button>
                    </div>
                </form>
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
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Employee Balances') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Leave Type') }}</th>
                                <th class="px-4 py-3">{{ __('Total') }}</th>
                                <th class="px-4 py-3">{{ __('Used') }}</th>
                                <th class="px-4 py-3">{{ __('Remaining') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($employees as $employee)
                                @forelse ($employee->leaveCreditBalances as $balance)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold">{{ $employee->name }}</div>
                                            <div class="text-gray-500">{{ $employee->department?->name ?? $employee->team?->name ?? '--' }}</div>
                                        </td>
                                        <td class="px-4 py-3">{{ $balance->leave_type }}</td>
                                        <td class="px-4 py-3">{{ number_format((float) $balance->total_credits, 2) }}</td>
                                        <td class="px-4 py-3">{{ number_format((float) $balance->used_credits, 2) }}</td>
                                        <td class="px-4 py-3 font-semibold text-emerald-700">{{ number_format($balance->remainingCredits(), 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold">{{ $employee->name }}</div>
                                            <div class="text-gray-500">{{ $employee->department?->name ?? $employee->team?->name ?? '--' }}</div>
                                        </td>
                                        <td colspan="4" class="px-4 py-3 text-gray-500">{{ __('No credits assigned for this year.') }}</td>
                                    </tr>
                                @endforelse
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-600">{{ __('No employees found for your assigned teams.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Recent Credit Activity') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3">{{ __('Action') }}</th>
                                <th class="px-4 py-3">{{ __('Amount') }}</th>
                                <th class="px-4 py-3">{{ __('Balance') }}</th>
                                <th class="px-4 py-3">{{ __('By') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($transactions as $transaction)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $transaction->transaction_date->format('M j, Y') }}</td>
                                    <td class="px-4 py-3">{{ $transaction->user?->name }}</td>
                                    <td class="px-4 py-3">{{ $transaction->balance?->leave_type }}</td>
                                    <td class="px-4 py-3">{{ str($transaction->type)->replace('_', ' ')->title() }}</td>
                                    <td class="px-4 py-3">{{ number_format((float) $transaction->amount, 2) }}</td>
                                    <td class="px-4 py-3">{{ number_format((float) $transaction->balance_after, 2) }}</td>
                                    <td class="px-4 py-3">{{ $transaction->actor?->name ?? '--' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-600">{{ __('No leave credit activity yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
