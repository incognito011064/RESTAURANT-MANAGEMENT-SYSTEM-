@extends('layouts.auth')
@section('title', 'Update password')
@section('content')
<div class="mb-8 text-center"><span class="mb-5 inline-flex h-11 w-11 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)]"><i data-lucide="shield-check" class="h-5 w-5"></i></span><p class="eyebrow">Security check</p><h1 class="mt-2 text-3xl font-semibold">Set a new password.</h1><p class="mt-2 text-sm leading-6 text-zinc-500">Choose a password of at least 12 characters to continue.</p></div>
<form method="POST" action="{{ route('admin.account.password.update') }}" class="admin-card space-y-5 rounded-2xl p-6 sm:p-8">@csrf @method('PUT')
    <div><label for="current_password" class="admin-label">Current password</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="admin-input">@error('current_password')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <div><label for="password" class="admin-label">New password</label><input id="password" name="password" type="password" required minlength="12" maxlength="128" autocomplete="new-password" class="admin-input">@error('password')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror</div>
    <div><label for="password_confirmation" class="admin-label">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" required class="admin-input"></div>
    <button class="btn-gold w-full rounded-xl px-5 py-3 text-xs font-bold uppercase tracking-[.15em]">Update password</button>
</form>
@endsection
