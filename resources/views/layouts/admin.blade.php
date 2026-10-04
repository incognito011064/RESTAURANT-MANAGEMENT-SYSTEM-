<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ $siteSettings['site_name'] ?? 'Restfood' }} Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="admin-body min-h-screen antialiased">
    <div id="admin-loading" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/70 p-4 backdrop-blur-sm" role="status" aria-live="polite">
        <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-[#161619] px-5 py-4 text-sm text-zinc-200 shadow-2xl">
            <span class="h-5 w-5 animate-spin rounded-full border-2 border-[var(--rf-gold)] border-r-transparent" aria-hidden="true"></span>
            <span>Processing your request…</span>
        </div>
    </div>
    <div class="flex min-h-screen">
        <div id="admin-overlay" class="fixed inset-0 z-30 hidden bg-black/70 lg:hidden" data-menu-toggle="#admin-sidebar"></div>
        <aside id="admin-sidebar" class="admin-sidebar fixed inset-y-0 left-0 z-40 flex w-[260px] -translate-x-full flex-col transition-transform duration-300 lg:static lg:translate-x-0">
            <div class="flex h-[76px] items-center justify-between border-b border-white/10 px-5"><a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3"><span class="flex h-9 w-9 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)]"><i data-lucide="flame" class="h-4 w-4"></i></span><span class="text-sm font-bold tracking-[.22em]">{{ $siteSettings['logo_text'] ?? 'RESTFOOD' }}</span></a><button class="rounded p-1 text-zinc-500 lg:hidden" data-menu-toggle="#admin-sidebar" aria-label="Close menu"><i data-lucide="x" class="h-5 w-5"></i></button></div>
            <div class="border-b border-white/10 px-5 py-5"><p class="eyebrow">Operations console</p><p class="mt-1 text-xs text-zinc-500">{{ auth()->user()->role?->name ?? 'Team member' }}</p></div>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Admin navigation">
                @php $nav = [
                    ['Dashboard', 'admin.dashboard', 'layout-dashboard', 'dashboard.view'], ['Users', 'admin.users.index', 'users', 'users.manage'], ['Employees', 'admin.employees.index', 'contact-round', 'employees.manage'], ['Attendance', 'admin.attendance.index', 'scan-line', 'attendance.manage'], ['Payroll', 'admin.payroll.index', 'wallet-cards', 'payroll.manage'], ['Reservations', 'admin.reservations.index', 'calendar-days', 'reservations.manage'], ['Menu', 'admin.menu.index', 'utensils', 'menu.manage'], ['Categories', 'admin.menu.categories', 'layers-3', 'menu.manage'], ['Offers', 'admin.offers.index', 'badge-percent', 'offers.manage'], ['Reviews', 'admin.reviews.index', 'star', 'reviews.manage'], ['Chefs', 'admin.chefs.index', 'chef-hat', 'chefs.manage'], ['Gallery', 'admin.gallery.index', 'images', 'gallery.manage'], ['Website CMS', 'admin.cms.index', 'panels-top-left', 'website.manage'], ['Media', 'admin.media.index', 'image', 'media.manage'], ['Reports', 'admin.reports.index', 'chart-no-axes-combined', 'reports.view'], ['Roles', 'admin.roles.index', 'shield-check', 'roles.manage'], ['Activity Logs', 'admin.activity.index', 'list-tree', 'reports.view'], ['Settings', 'admin.settings.index', 'settings-2', 'settings.manage']]; @endphp
                @foreach ($nav as [$label, $routeName, $icon, $permission])
                    @if (auth()->user()->hasPermission($permission) && \Illuminate\Support\Facades\Route::has($routeName))
                        <a href="{{ route($routeName) }}" class="admin-nav-link {{ request()->routeIs($routeName) ? 'active' : '' }} flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold"><i data-lucide="{{ $icon }}" class="h-4 w-4"></i><span>{{ $label }}</span></a>
                    @endif
                @endforeach
            </nav>
            <div class="border-t border-white/10 p-4"><a href="{{ route('home') }}" target="_blank" class="mb-2 flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold text-zinc-500 hover:bg-white/5 hover:text-white"><i data-lucide="external-link" class="h-4 w-4"></i>View website</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold text-zinc-500 hover:bg-red-500/10 hover:text-red-300"><i data-lucide="log-out" class="h-4 w-4"></i>Sign out</button></form></div>
        </aside>
        <div class="min-w-0 flex-1">
            <header class="flex h-[76px] items-center justify-between border-b border-white/10 bg-[#0e0e10] px-4 sm:px-6 lg:px-8"><div class="flex items-center gap-3"><button class="rounded-lg border border-white/10 p-2 text-zinc-300 lg:hidden" data-menu-toggle="#admin-sidebar" aria-label="Open sidebar"><i data-lucide="menu" class="h-5 w-5"></i></button><div><p class="eyebrow hidden sm:block">{{ now()->format('l, F j, Y') }}</p><h1 class="text-lg font-semibold text-white">@yield('heading', 'Dashboard')</h1></div></div><div class="flex items-center gap-4"><a href="{{ route('home') }}" class="hidden text-xs text-zinc-500 hover:text-[var(--rf-gold)] sm:block">{{ $siteSettings['site_name'] ?? 'Restfood' }}</a><div class="flex h-9 w-9 items-center justify-center rounded-full bg-[rgba(229,166,56,.15)] text-xs font-bold text-[var(--rf-gold)]">{{ auth()->user()->initials() }}</div></div></header>
            @if (session('success'))<div data-auto-dismiss class="mx-4 mt-4 rounded-xl border border-emerald-400/20 bg-[#132119] px-4 py-3 text-sm text-emerald-200 sm:mx-6 lg:mx-8">{{ session('success') }}</div>@endif
            @if ($errors->any())<div role="alert" class="mx-4 mt-4 rounded-xl border border-red-400/20 bg-[#291517] px-4 py-3 text-sm text-red-200 sm:mx-6 lg:mx-8"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <main class="p-4 sm:p-6 lg:p-8">@yield('content')</main>
        </div>
    </div>
    <script src="https://unpkg.com/lucide@latest"></script>
    @stack('scripts')
</body>
</html>
