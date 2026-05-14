<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Access Denied') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
        <main class="flex min-h-screen items-center justify-center px-4">
            <section class="w-full max-w-md rounded-md border border-gray-300 bg-white p-6 text-center shadow-sm">
                <p class="text-sm font-semibold uppercase tracking-wide text-red-700">403</p>
                <h1 class="mt-2 text-2xl font-bold text-gray-950">{{ __('Access Denied') }}</h1>
                <p class="mt-3 text-sm text-gray-600">
                    {{ __('You do not have permission to access this feature.') }}
                </p>
                <a href="{{ route('dashboard') }}" class="mt-5 inline-flex rounded bg-slate-900 px-4 py-2 text-sm font-bold text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                    {{ __('Back to Dashboard') }}
                </a>
            </section>
        </main>
    </body>
</html>
