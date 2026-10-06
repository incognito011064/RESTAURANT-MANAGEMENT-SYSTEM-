<!doctype html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteSettings['site_name'] ?? 'Restfood')</title>
    <meta name="description" content="@yield('description', $siteSettings['meta_description'] ?? 'A considered dining experience by Restfood.')">
    <meta property="og:title" content="@yield('title', $siteSettings['site_name'] ?? 'Restfood')">
    <meta property="og:description" content="{{ $siteSettings['meta_description'] ?? 'A considered dining experience by Restfood.' }}">
    <link rel="icon" href="{{ !empty($siteSettings['favicon_path']) ? media_url($siteSettings['favicon_path']) : asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root { --rf-gold: {{ $siteSettings['primary_color'] ?? '#E5A638' }}; --rf-gold-dark: {{ $siteSettings['secondary_color'] ?? '#C68223' }}; --rf-text: {{ $siteSettings['text_color'] ?? '#FFFFFF' }}; --rf-ink: {{ $siteSettings['background_color'] ?? '#0B0B0C' }}; }
    </style>
    @stack('head')
</head>
<body class="site-shell min-h-screen antialiased">
    <header class="fixed inset-x-0 top-0 z-50 border-b border-[rgba(229,166,56,.15)] bg-[#0b0b0c]/75 backdrop-blur-xl">
        <div class="mx-auto flex h-[76px] max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="group flex items-center gap-3" aria-label="{{ $siteSettings['site_name'] ?? 'Restfood' }} home">
                @if (!empty($siteSettings['logo_path']))
                    <img src="{{ media_url($siteSettings['logo_path']) }}" alt="{{ $siteSettings['site_name'] ?? 'Restfood' }}" class="rf-brand-logo h-10 max-w-[130px] object-contain" onerror="var b=this.closest('a'),t=b.querySelector?.('.rf-brand-text'); if(t){t.classList.remove('hidden');}b.querySelector?.('.rf-brand-icon')?.classList.add('flex');b.querySelector?.('.rf-brand-icon')?.classList.remove('hidden');this.remove();">
                @else
                    <span class="rf-brand-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)] transition group-hover:bg-[rgba(229,166,56,.1)]"><i data-lucide="flame" class="h-5 w-5"></i></span>
                @endif
                <span class="rf-brand-text text-sm font-bold tracking-[.26em] text-white{{ !empty($siteSettings['logo_path']) ? ' hidden' : '' }}">{{ $siteSettings['logo_text'] ?? ($siteSettings['site_name'] ?? 'Restfood') }}</span>
            </a>
            <nav class="hidden items-center gap-5 xl:flex" aria-label="Primary navigation">
                @foreach (['Home' => '#home', 'Story' => '#story', 'Menu' => '#menu', 'Specials' => '#specials', 'Chefs' => '#chefs', 'Gallery' => '#gallery', 'Reviews' => '#reviews'] as $label => $href)
                    <a href="{{ route('home').$href }}" class="text-[11px] font-semibold uppercase tracking-[.13em] text-zinc-400 transition hover:text-[var(--rf-gold)]">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="hidden items-center gap-3 xl:flex">
                <a href="{{ route('reservations.create') }}" class="btn-gold rounded-full px-5 py-2.5 text-[11px] font-bold uppercase tracking-[.14em]">Book a table</a>
                @unless(auth()->check() && auth()->user()->hasPermission('dashboard.view'))
                <a href="{{ route('login') }}" class="btn-ghost rounded-full px-5 py-2.5 text-[11px] font-bold uppercase tracking-[.14em]">Login</a>
                @endunless
                @auth
                @if(auth()->user()->hasPermission('dashboard.view'))
                <a href="{{ route('admin.dashboard') }}" class="btn-gold rounded-full px-5 py-2.5 text-center text-[11px] font-bold uppercase tracking-[.14em]">Dashboard</a>
                @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost rounded-full px-5 py-3 text-xs font-bold uppercase">Log out</button>
                </form>
                @endif
                @endauth
            </div>
            <button class="rounded-lg p-2 text-zinc-300 hover:bg-white/5 xl:hidden" data-menu-toggle="#mobile-menu" aria-label="Open navigation" aria-expanded="false"><i data-lucide="menu" class="h-6 w-6"></i></button>
        </div>
        <div id="mobile-menu" class="hidden border-t border-white/10 bg-[#111113]/95 px-5 py-6 backdrop-blur-xl xl:hidden">
            <nav class="flex flex-col gap-5" aria-label="Mobile navigation">
                @foreach (['Home' => '#home', 'Story' => '#story', 'Menu' => '#menu', 'Specials' => '#specials', 'Chefs' => '#chefs', 'Gallery' => '#gallery', 'Reviews' => '#reviews'] as $label => $href)
                    <a href="{{ route('home').$href }}" class="text-sm font-semibold uppercase tracking-[.16em] text-zinc-300">{{ $label }}</a>
                @endforeach
                <a href="{{ route('reservations.create') }}" class="btn-gold mt-2 rounded-full px-5 py-3 text-center text-xs font-bold uppercase tracking-[.14em]">Book a table</a>
                @unless(auth()->check() && auth()->user()->hasPermission('dashboard.view'))
                <a href="{{ route('login') }}" class="btn-ghost rounded-full px-5 py-3 text-center text-xs font-bold uppercase tracking-[.14em]">Login</a>
                @endunless
                @guest
                <a href="{{ route('register') }}" class="btn-ghost rounded-full px-5 py-3 text-center text-xs font-bold uppercase tracking-[.14em]">Sign up</a>
                @endguest
                @auth
                @if(auth()->user()->hasPermission('dashboard.view'))
                <a href="{{ route('admin.dashboard') }}" class="btn-gold rounded-full px-5 py-2.5 text-center text-[11px] font-bold uppercase tracking-[.14em]">Dashboard</a>
                @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost rounded-full px-5 py-3 text-xs font-bold uppercase">Log out</button>
                </form>
                @endif
                @endauth
            </nav>
        </div>
    </header>
    @if (session('success'))
        <div data-auto-dismiss class="fixed right-4 top-24 z-[60] max-w-sm rounded-xl border border-emerald-400/20 bg-[#16231b] px-4 py-3 text-sm text-emerald-200 shadow-2xl">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mx-4 mt-24 rounded-xl border border-red-400/20 bg-[#291517] px-4 py-3 text-sm text-red-200 shadow-2xl"><p>Please correct the following:</p><ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <main>@yield('content')</main>
    <footer class="border-t border-white/10 bg-[#0b0b0c]">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.3fr_1fr_1fr] lg:px-8">
        <div><div class="mb-4 flex items-center gap-3"><span class="flex h-9 w-9 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)]"><i data-lucide="flame" class="h-4 w-4"></i></span><span class="text-sm font-bold tracking-[.25em]">{{ $siteSettings['logo_text'] ?? 'RESTFOOD' }}</span></div><p class="max-w-sm text-sm leading-7 text-zinc-500">{{ $siteSettings['tagline'] ?? 'Where culinary artistry meets timeless elegance.' }}</p>@if($socialLinks->isNotEmpty())<div class="mt-5 flex gap-3">@foreach($socialLinks as $social)<a href="{{ safe_link($social->url) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social->platform }}" class="flex h-9 w-9 items-center justify-center rounded-full border border-white/10 text-zinc-400 transition hover:border-[rgba(229,166,56,.4)] hover:text-[var(--rf-gold)]"><i data-lucide="{{ $social->platform }}" class="h-4 w-4"></i></a>@endforeach</div>@endif
            </div>

            <div><p class="eyebrow mb-4">Visit us</p><p class="whitespace-pre-line text-sm leading-7 text-zinc-400">{{ $restaurantSettings['address'] ?? '' }}<br>{{ $restaurantSettings['phone'] ?? '' }}<br>{{ $restaurantSettings['email'] ?? '' }}</p></div>
            <div><p class="eyebrow mb-4">Opening hours</p><p class="whitespace-pre-line text-sm leading-7 text-zinc-400">{{ $restaurantSettings['opening_hours'] ?? '' }}</p></div>
        </div>
        <div class="mx-auto flex max-w-7xl flex-col gap-3 border-t border-white/10 px-4 py-6 text-[11px] uppercase tracking-[.12em] text-zinc-600 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8"><span>Â© {{ date('Y') }} {{ $siteSettings['site_name'] ?? 'Restfood' }}. All rights reserved.</span><span>Fire Â· Field Â· Table</span></div>
    </footer>
    <script data-currency-symbol="{{ $restaurantSettings['currency_symbol'] ?? '₱' }}">
        window.restfoodCurrency = document.currentScript.dataset.currencySymbol;
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    @stack('scripts')
</body>
</html>
