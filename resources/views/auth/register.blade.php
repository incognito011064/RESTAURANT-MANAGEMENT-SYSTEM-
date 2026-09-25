@extends('layouts.auth')
@section('title', 'Create account')
@section('content')
<div class="mb-8 text-center"><a href="{{ route('home') }}" class="mb-5 inline-flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)]"><i data-lucide="flame" class="h-5 w-5"></i></span><span class="text-sm font-bold tracking-[.25em]">{{ $siteSettings['logo_text'] ?? 'RESTFOOD' }}</span></a><p class="eyebrow">A seat at the table</p><h1 class="mt-2 text-3xl font-semibold">Create your account.</h1><p class="mt-2 text-sm text-zinc-500">Save your details for a smoother reservation.</p></div>
<form method="POST" action="{{ route('register.store') }}" class="admin-card space-y-5 rounded-2xl p-6 sm:p-8">@csrf
    <div><label for="name" class="admin-label">Full name</label><input id="name" name="name" value="{{ old('name') }}" required class="admin-input" placeholder="Your name">@error('name')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <div><label for="email" class="admin-label">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="admin-input" placeholder="you@example.com">@error('email')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <div><label for="password" class="admin-label">Password</label><input id="password" name="password" type="password" required autocomplete="new-password" class="admin-input" placeholder="At least 12 characters">@error('password')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <div><label for="password_confirmation" class="admin-label">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="admin-input"></div>
    <button type="submit" class="btn-gold flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-xs font-bold uppercase tracking-[.15em]">Create account <i data-lucide="arrow-right" class="h-4 w-4"></i></button>
</form>
<p class="mt-6 text-center text-sm text-zinc-500">Already have an account? <a href="{{ route('login') }}" class="text-[var(--rf-gold)] hover:underline">Sign in</a></p>
@endsection
