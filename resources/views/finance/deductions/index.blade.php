<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Deduction Management') }}
            </h2>
            <a href="{{ route('finance.deductions.create') }}"
               class="rounded bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                {{ __('Add Deduction') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Category Tabs --}}
            @php
                $tab = request('category', 'government');
                $tabs = ['government' => 'Government Deductions', 'loans' => 'Loans', 'custom' => 'Custom Deductions'];
            @endphp
            <div class="flex gap-1 border-b border-gray-200">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('finance.deductions.index', ['category' => $key]) }}"
                       class="px-4 py-2 text-sm font-semibold border-b-2 -mb-px
                           {{ $tab === $key ? 'border-slate-900 text-slate-900' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                        {{ __($label) }}
                    </a>
                @endforeach
            </div>

            {{-- Deductions Table --}}
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Name') }}</th>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3">{{ __('Amount / Rate') }}</th>
                                <th class="px-4 py-3">{{ __('Applies To') }}</th>
                                <th class="px-4 py-3">{{ __('Cutoff Schedule') }}</th>
                                <th class="px-4 py-3">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($deductions as $deduction)
                                <tr>
                                    <td class="px-4 py-3 font-semibold">{{ $deduction->name }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold
                                            {{ $deduction->computation_type === 'percentage' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                            {{ $deduction->computation_type === 'percentage' ? __('Percentage') : __('Fixed') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $deduction->computation_type === 'percentage'
                                            ? $deduction->rate.'%'
                                            : '₱'.number_format($deduction->amount, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $deduction->applies_to ?? __('All Employees') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-800">
                                            {{ $deduction->cutoff_schedule }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('finance.deductions.edit', $deduction) }}"
                                               class="rounded border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                                {{ __('Edit') }}
                                            </a>
                                            <form method="POST" action="{{ route('finance.deductions.destroy', $deduction) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                    {{ __('Delete') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No deductions configured for this category.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($deductions->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $deductions->links() }}
                    </div>
                @endif
            </section>

        </div>
    </div>
</x-app-layout>
