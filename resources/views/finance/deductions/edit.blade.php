<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Deduction') }}: {{ $deduction->name }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border border-gray-300 bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('finance.deductions.update', $deduction) }}">
                    @csrf
                    @method('PATCH')
                    @include('finance.deductions.form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
