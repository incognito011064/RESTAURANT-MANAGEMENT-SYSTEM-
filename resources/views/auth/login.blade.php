@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
<div class="mb-8 text-center"><a href="{{ route('home') }}" class="mb-5 inline-flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)]"><i data-lucide="flame" class="h-5 w-5"></i></span><span class="text-sm font-bold tracking-[.25em]">{{ $siteSettings['logo_text'] ?? 'RESTFOOD' }}</span></a><p class="eyebrow">Your account</p><h1 class="mt-2 text-3xl font-semibold">Welcome back.</h1><p class="mt-2 text-sm text-zinc-500">Sign in with your email and password.</p></div>
<form method="POST" action="{{ route('login.store') }}" class="admin-card space-y-5 rounded-2xl p-6 sm:p-8">@csrf
    <div><label for="email" class="admin-label">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror class="admin-input" placeholder="you@restfood.test">@error('email')<p id="email-error" role="alert" class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <div><div class="flex items-center justify-between"><label for="password" class="admin-label">Password</label></div><input id="password" name="password" type="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror class="admin-input" placeholder="••••••••••••">@error('password')<p id="password-error" role="alert" class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <label class="flex items-center gap-2 text-xs text-zinc-500"><input type="checkbox" name="remember" value="1" @checked(old('remember')) class="accent-[var(--rf-gold)]"> Remember me</label>
    <button type="submit" class="btn-gold flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-xs font-bold uppercase tracking-[.15em]">Sign in <i data-lucide="arrow-right" class="h-4 w-4"></i></button>
</form>
<p class="mt-6 text-center text-sm text-zinc-400">New here? <a href="{{ route('register') }}" class="text-[var(--rf-gold)] hover:underline">Create a guest account</a></p>
<p class="mt-3 text-center"><a href="{{ route('home') }}" class="text-xs uppercase tracking-[.14em] text-zinc-600 hover:text-zinc-300">Return to website</a></p>
@endsection
