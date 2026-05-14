<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Department') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-md border border-gray-300 bg-white p-6">
                @include('admin.departments.form', [
                    'action' => route('admin.departments.update', $department),
                    'method' => 'PUT',
                    'buttonText' => __('Update Department'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
