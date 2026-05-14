<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Certificate Requests') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('certificate_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('certificate_status') }}
                </div>
            @endif

            <section class="rounded-md border border-gray-300 bg-white p-6">
                <h3 class="text-base font-bold text-gray-950">{{ __('Request Certificate of Attendance') }}</h3>

                <form method="POST" action="{{ route('certificate-requests.store') }}" class="mt-5 space-y-5">
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="start_date" :value="__('Start Date')" />
                            <x-text-input id="start_date" name="start_date" type="date" max="{{ now()->toDateString() }}" class="mt-1 block w-full" :value="old('start_date')" required />
                            <x-input-error class="mt-2" :messages="$errors->get('start_date')" />
                        </div>

                        <div>
                            <x-input-label for="end_date" :value="__('End Date')" />
                            <x-text-input id="end_date" name="end_date" type="date" max="{{ now()->toDateString() }}" class="mt-1 block w-full" :value="old('end_date')" required />
                            <x-input-error class="mt-2" :messages="$errors->get('end_date')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="purpose" :value="__('Purpose')" />
                        <x-text-input id="purpose" name="purpose" type="text" class="mt-1 block w-full" :value="old('purpose')" />
                        <x-input-error class="mt-2" :messages="$errors->get('purpose')" />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                            {{ __('Submit Certificate Request') }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-4 py-4">
                    <h3 class="text-base font-bold text-gray-950">{{ __('My Certificate Requests') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Date Range') }}</th>
                                <th class="px-4 py-3">{{ __('Purpose') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3">{{ __('Review Notes') }}</th>
                                <th class="px-4 py-3">{{ __('Certificate') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($requests as $certificateRequest)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $certificateRequest->start_date->format('M j, Y') }} - {{ $certificateRequest->end_date->format('M j, Y') }}</td>
                                    <td class="px-4 py-3">{{ $certificateRequest->purpose ?: '--' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $certificateRequest->status }}</td>
                                    <td class="px-4 py-3">{{ $certificateRequest->review_notes ?: '--' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($certificateRequest->status === 'Approved')
                                            <a href="{{ route('certificate-requests.download', $certificateRequest) }}" class="font-semibold text-emerald-700 hover:text-emerald-900">
                                                {{ __('Download') }}
                                            </a>
                                        @else
                                            --
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No certificate requests submitted yet.') }}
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
