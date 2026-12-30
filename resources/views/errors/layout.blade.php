{{-- Error pages work without the database, the session and built assets. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title')</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 16px; background: #f1f5f9; color: #0f172a; font-family: system-ui, -apple-system, "Segoe UI", Arial, sans-serif; }
        main { width: 100%; max-width: 480px; padding: 40px; background: #fff; border: 1px solid #e2e8f0; border-radius: 24px; text-align: center; }
        .code { margin: 0; color: #4338ca; font-size: 14px; font-weight: 700; }
        h1 { margin: 12px 0 0; font-size: 24px; line-height: 1.3; }
        p { margin: 16px 0 0; color: #475569; line-height: 1.7; }
        a { display: inline-block; margin-top: 28px; padding: 12px 22px; border-radius: 14px; background: #4f46e5; color: #fff; font-size: 14px; font-weight: 600; text-decoration: none; }
    </style>
</head>

<body>
    <main>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        @hasSection('action')
            @yield('action')
        @else
            <a href="{{ url('/') }}">Back to the start page</a>
        @endif
    </main>
</body>

</html>
