<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Departments') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('admin_status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('admin_status') }}
                </div>
            @endif

            <div class="flex items-center justify-between">
                <p class="text-sm text-gray-600">{{ __('One manager per department. Managers only see members of their department.') }}</p>
                <a href="{{ route('admin.departments.create') }}"
                    class="inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    {{ __('Add Department') }}
                </a>
            </div>

            <section class="overflow-hidden rounded-md border border-gray-300 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-semibold text-gray-700">
                            <tr>
                                <th class="px-4 py-3">{{ __('Department') }}</th>
                                <th class="px-4 py-3">{{ __('Team') }}</th>
                                <th class="px-4 py-3">{{ __('Manager') }}</th>
                                <th class="px-4 py-3">{{ __('Members') }}</th>
                                <th class="px-4 py-3">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($departments as $department)
                                <tr>
                                    <td class="px-4 py-3 font-semibold">{{ $department->name }}</td>
                                    <td class="px-4 py-3">{{ $department->team?->name ?? '--' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($department->manager)
                                            <div class="font-medium">{{ $department->manager->name }}</div>
                                            <div class="text-gray-500">{{ $department->manager->email }}</div>
                                        @else
                                            <span class="text-gray-400">{{ __('Unassigned') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">{{ $department->members->count() }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex gap-2">
                                            <a href="{{ route('admin.departments.edit', $department) }}"
                                                class="rounded border border-slate-300 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                {{ __('Edit') }}
                                            </a>
                                            <form method="POST" action="{{ route('admin.departments.destroy', $department) }}"
                                                onsubmit="return confirm('{{ __('Delete this department?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="rounded border border-red-300 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                    {{ __('Delete') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-600">
                                        {{ __('No departments yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($departments->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $departments->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
