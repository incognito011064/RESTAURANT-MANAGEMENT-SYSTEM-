@extends('layouts.auth')
@section('title', 'Attendance scanner')
@section('content')
<div class="mb-8 text-center"><a href="{{ route('home') }}" class="mb-5 inline-flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full border border-[rgba(229,166,56,.4)] text-[var(--rf-gold)]"><i data-lucide="scan-line" class="h-5 w-5"></i></span><span class="text-sm font-bold tracking-[.25em]">{{ $siteSettings['logo_text'] ?? 'RESTFOOD' }}</span></a><p class="eyebrow">Secure attendance</p><h1 class="mt-2 text-3xl font-semibold">Clock in with your code.</h1><p class="mt-2 text-sm text-zinc-500">Use the camera or enter the QR token manually.</p></div>
@if (session('success'))<div class="mb-4 rounded-xl border border-emerald-400/20 bg-[#132119] px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>@endif
@if ($errors->any())<div class="mb-4 rounded-xl border border-red-400/20 bg-[#291517] px-4 py-3 text-sm text-red-200">{{ $errors->first() }}</div>@endif
<div class="admin-card rounded-2xl p-5 sm:p-7"><div id="reader" class="overflow-hidden rounded-xl bg-[#0f0f11]"><p id="rf-scan-hint" style="display:none" class="p-6 text-center text-sm text-zinc-500">Starting camera… point it at the employee QR card.</p></div>@if($employee)<div class="mt-5 flex items-center gap-4 rounded-xl border border-emerald-400/20 bg-emerald-400/5 p-4"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-400/10 text-emerald-300"><i data-lucide="user-check" class="h-5 w-5"></i></span><div><p class="text-sm font-semibold text-emerald-100">{{ $employee->full_name }}</p><p class="mt-1 text-xs text-emerald-200/60">{{ $employee->employee_id }} · {{ $employee->role_title }}</p></div></div><form method="POST" action="{{ route('attendance.record') }}" class="mt-4">@csrf<input type="hidden" name="token" value="{{ $token }}"><button class="btn-gold flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-xs font-bold uppercase tracking-[.14em]">Record scan <i data-lucide="arrow-right" class="h-4 w-4"></i></button></form>@else<form method="GET" action="{{ route('attendance.scan') }}" class="mt-5 space-y-3"><label for="token" class="admin-label">Manual token</label><input id="token" name="token" value="{{ $token }}" class="admin-input" placeholder="Employee QR token"><button class="w-full rounded-xl border border-white/10 px-5 py-3 text-xs font-bold uppercase tracking-[.14em] text-zinc-300">Identify employee</button></form>@endif</div><p class="mt-5 text-center text-xs leading-5 text-zinc-600">Duplicate scans and inactive profiles are rejected by the server. Attendance corrections are audit logged.</p><p class="mt-5 text-center"><a href="{{ route('home') }}" class="text-xs uppercase tracking-[.14em] text-zinc-600 hover:text-zinc-300">Return to website</a></p>
@endsection
@push('scripts')
<script src="https://unpkg.com/html5-qrcode" defer></script>
<script>
window.addEventListener('load', () => {
    const readerEl = document.getElementById('reader');
    if (!window.Html5Qrcode || !readerEl) return;

    const base = window.location.origin + '/attendance/scan/';
    let scanner = null;

    const start = async () => {
        scanner = new Html5Qrcode('reader', { verbose: false });
        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (decoded) => {
                    const token = (() => {
                        try {
                            const u = new URL(decoded);
                            const seg = u.pathname.split('/').filter(Boolean).pop();
                            return seg || u.searchParams.get('token') || null;
                        } catch (e) { return decoded.trim() || null; }
                    })();
                    if (token) {
                        if (scanner) scanner.stop().catch(() => {}).finally(() => {
                            window.location.href = base + encodeURIComponent(token);
                        });
                    }
                },
                () => { /* rate-limited non-matches: ignore */ }
            );
            readerEl.setAttribute('data-state', 'active');
        } catch (err) {
            readerEl.innerHTML = '<div class="p-6 text-center text-sm text-zinc-500">Camera unavailable or permission denied. Enter the QR token manually below.</div>';
        }
    };

    const tag = document.getElementById('rf-scan-hint');
    if (tag) tag.style.display = 'block';
    start();
});
</script>
@endpush
