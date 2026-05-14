<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit User') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border border-gray-300 bg-white p-6">
                @include('admin.users.form', [
                    'action' => route('admin.users.update', $user),
                    'method' => 'PATCH',
                    'buttonText' => __('Save Changes'),
                    'cancelRoute' => route('admin.users.index'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
