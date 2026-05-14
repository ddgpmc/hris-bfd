<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Certificate Requests') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('manager_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('manager_status') }}
                </div>
            @endif

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Employee') }}</th>
                                <th class="px-4 py-3">{{ __('Date Range') }}</th>
                                <th class="px-4 py-3">{{ __('Purpose') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($requests as $certificateRequest)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ $certificateRequest->user->name }}</div>
                                        <div class="text-gray-500">{{ $certificateRequest->user->team?->name ?? '--' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $certificateRequest->start_date->format('M j, Y') }} - {{ $certificateRequest->end_date->format('M j, Y') }}</td>
                                    <td class="px-4 py-3">{{ $certificateRequest->purpose ?: '--' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $certificateRequest->status }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('manager.certificate-requests.update', $certificateRequest) }}" class="flex flex-col gap-2 lg:flex-row">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                                                <option value="Approved">{{ __('Approved') }}</option>
                                                <option value="Rejected">{{ __('Rejected') }}</option>
                                            </select>
                                            <input type="text" name="review_notes" placeholder="Review notes" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500" />
                                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                                                {{ __('Update') }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No certificate requests from your team yet.') }}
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
