<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('geo-access::geo-access.blocked.title') }}</title>
    <style>
        html, body { height: 100%; margin: 0; }
        body {
            display: flex; align-items: center; justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc; color: #0f172a; padding: 1.5rem; box-sizing: border-box;
        }
        main { max-width: 32rem; text-align: center; }
        .code { font-size: .875rem; letter-spacing: .08em; color: #64748b; }
        h1 { font-size: 1.5rem; margin: .5rem 0 1rem; }
        p { line-height: 1.6; color: #334155; white-space: pre-line; }
        footer { margin-top: 2.5rem; font-size: .75rem; color: #94a3b8; }
        footer a { color: inherit; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #f1f5f9; }
            p { color: #cbd5e1; }
        }
    </style>
</head>
<body>
    <main>
        <div class="code">{{ $status }}</div>
        <h1>{{ __('geo-access::geo-access.blocked.title') }}</h1>
        <p>{{ $message }}</p>
        @if ($attribution ?? false)
            <footer><a href="https://db-ip.com" rel="noopener nofollow">IP Geolocation by DB-IP</a></footer>
        @endif
    </main>
</body>
</html>
