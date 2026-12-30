<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('client.unavailable_title') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 text-slate-900 antialiased">
    <main class="flex min-h-screen items-center justify-center px-4">
        <div class="max-w-md rounded-3xl border border-slate-200 bg-white p-10 text-center shadow-sm">
            <h1 class="text-2xl font-bold tracking-tight">{{ __('client.unavailable_title') }}</h1>
            <p class="mt-4 leading-7 text-slate-600">
                {{ __('client.unavailable_text') }}
            </p>
        </div>
    </main>
</body>

</html>
