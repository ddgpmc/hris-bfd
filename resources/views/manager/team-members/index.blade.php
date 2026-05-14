<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Team Members') }}
            </h2>

            @if ($teams->isNotEmpty())
                <a href="{{ route('manager.team-members.create') }}" class="rounded bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    {{ __('Add Team Member') }}
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('manager_status'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('manager_status') }}
                </div>
            @endif

            @if ($teams->isEmpty())
                <div class="rounded-md border border-gray-300 bg-white p-6 text-gray-700">
                    {{ __('No team has been assigned to you yet.') }}
                </div>
            @else
                <div class="overflow-hidden rounded-md border border-gray-300 bg-white">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Name') }}</th>
                                    <th class="px-4 py-3">{{ __('Team') }}</th>
                                    <th class="px-4 py-3">{{ __('Schedule') }}</th>
                                    <th class="px-4 py-3">{{ __('Salary Rate') }}</th>
                                    <th class="px-4 py-3">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 text-gray-900">
                                @forelse ($users as $user)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold">{{ $user->name }}</div>
                                            <div class="text-gray-500">{{ $user->email }}</div>
                                        </td>
                                        <td class="px-4 py-3">{{ $user->team?->name ?? '--' }}</td>
                                        <td class="px-4 py-3">{{ $user->scheduleLabel() }}</td>
                                        <td class="px-4 py-3">{{ $user->salary_rate !== null ? number_format((float) $user->salary_rate, 2) : '--' }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-2">
                                                <a href="{{ route('manager.team-members.edit', $user) }}" class="rounded border border-gray-300 px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-50">
                                                    {{ __('Edit') }}
                                                </a>
                                                <form method="POST" action="{{ route('manager.team-members.destroy', $user) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded border border-red-300 px-3 py-1.5 font-semibold text-red-700 hover:bg-red-50">
                                                        {{ __('Delete') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-600">
                                            {{ __('No team members found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($users->hasPages())
                        <div class="border-t border-gray-200 px-4 py-3">
                            {{ $users->links() }}
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
