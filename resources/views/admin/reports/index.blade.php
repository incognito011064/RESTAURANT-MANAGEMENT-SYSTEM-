@extends('layouts.admin')
@section('title', 'Reports')
@section('heading', 'Reports & exports')
@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><p class="eyebrow">Business intelligence</p><h2 class="mt-2 text-3xl font-semibold">See the shape of the business.</h2></div>
        <form class="flex flex-wrap gap-2"><input type="date" name="from" value="{{ $from->toDateString() }}" class="admin-input !w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="admin-input !w-auto"><button class="rounded-xl border border-white/10 px-4 py-2 text-xs font-bold uppercase tracking-[.1em] text-zinc-300">Apply range</button></form>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['Attendance records','attendance','scan-line'],['Net payroll','payroll','wallet-cards'],['Active employees','employees','contact-round'],['Reviews received','reviews','star']] as [$label, $key, $icon])
            <div class="admin-card rounded-2xl p-5"><i data-lucide="{{ $icon }}" class="h-4 w-4 text-[var(--rf-gold)]"></i><p class="mt-5 text-2xl font-semibold text-zinc-100">{{ $key === 'payroll' ? ($restaurantSettings['currency_symbol'] ?? '₱').money($summary[$key]) : number_format($summary[$key]) }}</p><p class="mt-1 text-xs text-zinc-600">{{ $label }}</p></div>
        @endforeach
    </div>
    <div class="grid gap-6 xl:grid-cols-2">
        <div class="admin-card overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-white/10 p-5 sm:p-6"><div><p class="eyebrow">Daily / weekly / monthly</p><h3 class="mt-1 text-xl">Attendance report</h3></div><a href="{{ route('admin.reports.attendance.csv', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="text-xs text-[var(--rf-gold)]">Download CSV</a></div>
            <div class="max-h-[430px] overflow-auto"><table class="admin-table w-full min-w-[650px] text-left text-sm"><thead><tr><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Date</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Late / OT</th></tr></thead><tbody>
                @forelse ($attendance as $row)<tr><td class="px-5 py-3 text-zinc-300">{{ $row->employee->full_name }}</td><td class="px-5 py-3 text-zinc-500">{{ $row->attendance_date->format('M j, Y') }}</td><td class="px-5 py-3"><span class="status-pill status-{{ $row->status }}">{{ $row->status }}</span></td><td class="px-5 py-3 text-xs text-zinc-500">{{ $row->late_minutes }}m / {{ $row->overtime_minutes }}m</td></tr>@empty<tr><td colspan="4" class="px-5 py-8 text-center text-sm text-zinc-600">No attendance records in range.</td></tr>@endforelse
            </tbody></table></div>
        </div>
        <div class="admin-card overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-white/10 p-5 sm:p-6"><div><p class="eyebrow">Period & employee</p><h3 class="mt-1 text-xl">Payroll report</h3></div><a href="{{ route('admin.reports.payroll.csv') }}" class="text-xs text-[var(--rf-gold)]">Download CSV</a></div>
            <div class="max-h-[430px] overflow-auto"><table class="admin-table w-full min-w-[650px] text-left text-sm"><thead><tr><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Period</th><th class="px-5 py-3">Deductions</th><th class="px-5 py-3">Net pay</th></tr></thead><tbody>
                @forelse ($payroll as $row)<tr><td class="px-5 py-3 text-zinc-300">{{ $row->employee->full_name }}</td><td class="px-5 py-3 text-zinc-500">{{ $row->period->name }}</td><td class="px-5 py-3 text-zinc-500">{{ $restaurantSettings['currency_symbol'] ?? '₱' }}{{ money($row->deductions + $row->absence_deduction + $row->late_deduction) }}</td><td class="px-5 py-3 text-[var(--rf-gold)]">{{ $restaurantSettings['currency_symbol'] ?? '₱' }}{{ money($row->net_pay) }}</td></tr>@empty<tr><td colspan="4" class="px-5 py-8 text-center text-sm text-zinc-600">No payroll records in range.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="admin-card overflow-hidden rounded-2xl"><div class="border-b border-white/10 p-5 sm:p-6"><p class="eyebrow">Menu & reviews</p><h3 class="mt-1 text-xl">Catalogue and sentiment</h3></div><div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-2">
        <div><p class="mb-3 text-xs font-bold uppercase tracking-[.12em] text-zinc-500">Menu items by category</p><div class="space-y-2">@foreach ($menuSummary->groupBy(fn ($item) => $item->category?->name ?? 'Unassigned') as $category => $items)<div class="flex justify-between rounded-lg bg-white/[.03] px-3 py-2 text-sm"><span class="text-zinc-400">{{ $category }}</span><span class="text-[var(--rf-gold)]">{{ $items->count() }}</span></div>@endforeach</div></div>
        <div><p class="mb-3 text-xs font-bold uppercase tracking-[.12em] text-zinc-500">Rating distribution</p><div class="space-y-2">@for ($rating = 5; $rating >= 1; $rating--)<div class="flex items-center gap-3 text-xs"><span class="w-8 text-zinc-500">{{ $rating }} star</span><div class="h-2 flex-1 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-[var(--rf-gold)]" style="width: {{ $summary['reviews'] ? (($reviewSummary[$rating] ?? 0) / $summary['reviews'] * 100) : 0 }}%"></div></div><span class="w-6 text-right text-zinc-500">{{ $reviewSummary[$rating] ?? 0 }}</span></div>@endfor</div></div>
    </div></div>
</div>
@endsection
