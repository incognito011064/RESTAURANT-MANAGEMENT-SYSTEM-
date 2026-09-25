@extends('layouts.auth')
@section('title', ($adminLogin ?? false) ? 'Admin login' : 'Sign in')
@section('content')
<div class="mb-8 text-center"><a href="{{ route('home') }}" class="mb-5 inline-flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)]"><i data-lucide="flame" class="h-5 w-5"></i></span><span class="text-sm font-bold tracking-[.25em]">{{ $siteSettings['logo_text'] ?? 'RESTFOOD' }}</span></a><p class="eyebrow">Operations console</p><h1 class="mt-2 text-3xl font-semibold">{{ ($adminLogin ?? false) ? 'Admin login' : 'Welcome back.' }}</h1><p class="mt-2 text-sm text-zinc-500">{{ ($adminLogin ?? false) ? 'For authorized administrators and staff only.' : 'Sign in to your account.' }}</p></div>
<form method="POST" action="{{ route(($adminLogin ?? false) ? 'admin.login.store' : 'login.store') }}" class="admin-card space-y-5 rounded-2xl p-6 sm:p-8">@csrf
    <div><label for="email" class="admin-label">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="admin-input" placeholder="you@restfood.test">@error('email')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <div><div class="flex items-center justify-between"><label for="password" class="admin-label">Password</label></div><input id="password" name="password" type="password" required autocomplete="current-password" class="admin-input" placeholder="••••••••••••">@error('password')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <label class="flex items-center gap-2 text-xs text-zinc-500"><input type="checkbox" name="remember" value="1" class="accent-[var(--rf-gold)]"> Remember me</label>
    <button type="submit" class="btn-gold flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-xs font-bold uppercase tracking-[.15em]">Enter console <i data-lucide="arrow-right" class="h-4 w-4"></i></button>
</form>
@unless ($adminLogin ?? false)
<p class="mt-6 text-center text-sm text-zinc-500">Dining with us? <a href="{{ route('register') }}" class="text-[var(--rf-gold)] hover:underline">Create a guest account</a></p>
@endunless
<p class="mt-3 text-center"><a href="{{ route('home') }}" class="text-xs uppercase tracking-[.14em] text-zinc-600 hover:text-zinc-300">Return to website</a></p>
@endsection
