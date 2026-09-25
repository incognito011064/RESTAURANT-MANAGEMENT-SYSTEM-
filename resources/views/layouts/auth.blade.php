<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · {{ $siteSettings['site_name'] ?? 'Restfood' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#0b0b0c] px-4 py-10 text-white">
    <div class="pointer-events-none fixed inset-0 bg-[radial-gradient(circle_at_50%_0%,rgba(229,166,56,.14),transparent_38%)]"></div>
    <div class="relative w-full max-w-md">@yield('content')</div>
    @stack('scripts')
</body>
</html>
