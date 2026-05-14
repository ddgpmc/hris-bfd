<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Team') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border border-gray-300 bg-white p-6">
                @include('admin.teams.form', [
                    'action' => route('admin.teams.update', $team),
                    'method' => 'PATCH',
                    'buttonText' => __('Save Changes'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
