<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add Team Member') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border border-gray-300 bg-white p-6">
                <div class="mb-5 rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                    {{ __('New team members will automatically be added to your team:') }}
                    <span class="font-semibold">{{ $team->name }}</span>
                </div>

                @include('admin.users.form', [
                    'action' => route('manager.team-members.store'),
                    'method' => 'POST',
                    'buttonText' => __('Create Team Member'),
                    'showRole' => false,
                    'showTeam' => false,
                    'teamRequired' => false,
                    'cancelRoute' => route('manager.team-members.index'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
