@props(['title'])
@php($platform = platform_settings())
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ $platform->app_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 text-slate-900 antialiased">
    <main class="mx-auto max-w-3xl px-4 py-12">
        <a href="{{ url('/') }}" class="text-sm font-semibold text-indigo-700">← {{ $platform->app_name }}</a>
        <article class="mt-6 space-y-5 rounded-3xl border border-slate-200 bg-white p-8 leading-7 text-slate-700 shadow-sm sm:p-12 [&_h2]:pt-3 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-slate-900 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:ps-6">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
            {{ $slot }}
        </article>
    </main>
</body>

</html>
