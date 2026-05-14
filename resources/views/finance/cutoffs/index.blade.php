<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Payroll Cutoff Management') }}
            </h2>
            <a href="{{ route('finance.cutoffs.create') }}"
               class="rounded bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                {{ __('New Cutoff') }}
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

            {{-- Filters --}}
            <section class="rounded-md border border-gray-300 bg-white p-4 shadow-sm">
                <form method="GET" action="{{ route('finance.cutoffs.index') }}" class="flex flex-wrap items-end gap-4">
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Type') }}</span>
                        <select name="type" class="mt-1 block rounded-md border-gray-300 bg-white text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('All Types') }}</option>
                            @foreach (['Weekly', 'Bi-Weekly', 'Semi-Monthly', 'Monthly'] as $t)
                                <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">{{ __('Year') }}</span>
                        <input type="number" name="year" value="{{ request('year', now()->year) }}" min="2020"
                               class="mt-1 block w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                    </label>
                    <button type="submit"
                            class="inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        {{ __('Filter') }}
                    </button>
                </form>
            </section>

            {{-- Cutoff Table --}}
            <section class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Type') }}</th>
                                <th class="px-4 py-3">{{ __('Start Date') }}</th>
                                <th class="px-4 py-3">{{ __('End Date') }}</th>
                                <th class="px-4 py-3">{{ __('Release Date') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($cutoffs as $cutoff)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-800">
                                            {{ $cutoff->type }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $cutoff->start_date->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $cutoff->end_date->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $cutoff->release_date->format('M j, Y') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold
                                            {{ $cutoff->status === 'finalized' ? 'bg-emerald-100 text-emerald-800' :
                                               ($cutoff->status === 'processing' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ ucfirst($cutoff->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('finance.payroll.index', ['cutoff_id' => $cutoff->id]) }}"
                                               class="rounded border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                                {{ __('View Payroll') }}
                                            </a>
                                            <a href="{{ route('finance.cutoffs.edit', $cutoff) }}"
                                               class="rounded border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                                {{ __('Edit') }}
                                            </a>
                                            @if ($cutoff->status !== 'finalized')
                                                <form method="POST" action="{{ route('finance.cutoffs.destroy', $cutoff) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="rounded border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                        {{ __('Delete') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No payroll cutoffs found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($cutoffs->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $cutoffs->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
