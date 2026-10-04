@extends('layouts.admin')
@section('title', $employee->full_name)
@section('heading', 'Employee profile')
@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="eyebrow">{{ $employee->employee_id }} Â· {{ $employee->department?->name ?? 'Team member' }}</p>
            <h2 class="mt-2 text-3xl font-semibold">{{ $employee->full_name }}</h2>
            <p class="mt-2 text-sm text-zinc-500">{{ $employee->position?->name ?? $employee->role_title }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.employees.edit', $employee) }}" class="rounded-xl border border-white/10 px-4 py-3 text-xs font-bold uppercase tracking-[.11em] text-zinc-300">Edit profile</a>
            <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" onsubmit="return confirm('Archive this employee?')">
                @csrf
                @method('DELETE')
                <button class="rounded-xl border border-red-400/10 px-4 py-3 text-xs font-bold uppercase tracking-[.11em] text-red-300/80">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[1fr_.8fr]">
        <div class="min-w-0 space-y-5">
            <div class="admin-card grid gap-5 rounded-2xl p-5 sm:grid-cols-2 sm:p-7">
                <div><p class="eyebrow">Email</p><p class="mt-2 text-sm text-zinc-300">{{ $employee->email ?? 'â€”' }}</p></div>
                <div><p class="eyebrow">Phone</p><p class="mt-2 text-sm text-zinc-300">{{ $employee->phone ?? 'â€”' }}</p></div>
                <div><p class="eyebrow">Hire date</p><p class="mt-2 text-sm text-zinc-300">{{ $employee->hire_date?->format('M j, Y') ?? 'â€”' }}</p></div>
                <div><p class="eyebrow">Daily rate</p><p class="mt-2 text-sm text-[var(--rf-gold)]">{{ $restaurantSettings['currency_symbol'] ?? '₱' }}{{ money($employee->daily_rate) }}</p></div>
                <div class="sm:col-span-2"><p class="eyebrow">Address</p><p class="mt-2 text-sm text-zinc-300">{{ $employee->address ?? 'â€”' }}</p></div>
                <div><p class="eyebrow">Emergency contact</p><p class="mt-2 text-sm text-zinc-300">{{ $employee->emergency_name ?? 'â€”' }}</p></div>
                <div><p class="eyebrow">Emergency phone</p><p class="mt-2 text-sm text-zinc-300">{{ $employee->emergency_phone ?? 'â€”' }}</p></div>
            </div>

            <div class="admin-card overflow-hidden rounded-2xl">
                <div class="border-b border-white/10 p-5 sm:p-6">
                    <p class="eyebrow">Payroll adjustments</p>
                    <h3 class="mt-1 text-xl">Allowances &amp; deductions</h3>
                </div>
                <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                    <form method="POST" action="{{ route('admin.employees.allowances.store', $employee) }}" class="space-y-3">
                        @csrf
                        <p class="text-sm font-semibold text-zinc-300">Add allowance</p>
                        <div class="grid grid-cols-2 gap-2">
                            <input name="label" required placeholder="e.g. Meal" class="admin-input rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm">
                            <input name="amount" required type="number" step="0.01" min="0" placeholder="Amount" class="admin-input rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm">
                        </div>
                        <label class="flex items-center gap-2 text-xs text-zinc-400"><input type="checkbox" name="is_recurring" value="1" class="accent-[var(--rf-gold)]"> Recurring</label>
                        <button class="btn-gold w-full rounded-lg px-4 py-2 text-[10px] font-bold uppercase tracking-[.1em]">Add allowance</button>
                    </form>
                    <form method="POST" action="{{ route('admin.employees.deductions.store', $employee) }}" class="space-y-3">
                        @csrf
                        <p class="text-sm font-semibold text-zinc-300">Add deduction</p>
                        <div class="grid grid-cols-2 gap-2">
                            <input name="label" required placeholder="e.g. Loan" class="admin-input rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm">
                            <input name="amount" required type="number" step="0.01" min="0" placeholder="Amount" class="admin-input rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm">
                        </div>
                        <label class="flex items-center gap-2 text-xs text-zinc-400"><input type="checkbox" name="is_recurring" value="1" class="accent-[var(--rf-gold)]"> Recurring</label>
                        <button class="rounded-lg border border-white/10 px-4 py-2 text-[10px] font-bold uppercase tracking-[.1em] text-zinc-300">Add deduction</button>
                    </form>
                </div>
                <div class="space-y-4 p-5 pt-0 sm:p-6 sm:pt-0">
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[.11em] text-zinc-500">Allowances</p>
                        @forelse($employee->allowances as $allowance)
                        <div class="flex items-center justify-between rounded-lg border border-white/5 px-3 py-2 text-sm">
                            <span class="text-zinc-300">{{ $allowance->label }} @if($allowance->is_recurring)<span class="ml-2 text-[10px] uppercase tracking-wider text-zinc-600">recurring</span>@endif</span>
                            <span class="flex items-center gap-2 text-zinc-300">+{{ $restaurantSettings['currency_symbol'] ?? '₱' }}{{ money($allowance->amount) }}
                                <form method="POST" action="{{ route('admin.employees.allowances.destroy', $allowance) }}" onsubmit="return confirm('Remove this allowance?')">
                                    @csrf @method('DELETE')
                                    <button class="text-[11px] text-red-300/70 hover:text-red-300">Remove</button>
                                </form>
                            </span>
                        </div>
                        @empty<span class="text-sm text-zinc-600">No allowances set.</span>@endforelse
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[.11em] text-zinc-500">Deductions</p>
                        @forelse($employee->deductions as $deduction)
                        <div class="flex items-center justify-between rounded-lg border border-white/5 px-3 py-2 text-sm">
                            <span class="text-zinc-300">{{ $deduction->label }} @if($deduction->is_recurring)<span class="ml-2 text-[10px] uppercase tracking-wider text-zinc-600">recurring</span>@endif</span>
                            <span class="flex items-center gap-2 text-zinc-300">âˆ’{{ $restaurantSettings['currency_symbol'] ?? '₱' }}{{ money($deduction->amount) }}
                                <form method="POST" action="{{ route('admin.employees.deductions.destroy', $deduction) }}" onsubmit="return confirm('Remove this deduction?')">
                                    @csrf @method('DELETE')
                                    <button class="text-[11px] text-red-300/70 hover:text-red-300">Remove</button>
                                </form>
                            </span>
                        </div>
                        @empty<span class="text-sm text-zinc-600">No deductions set.</span>@endforelse
                    </div>
                </div>
            </div>

            <div class="admin-card overflow-hidden rounded-2xl">
                <div class="border-b border-white/10 p-5 sm:p-6">
                    <p class="eyebrow">Attendance history</p>
                    <h3 class="mt-1 text-xl">Recent records</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="admin-table w-full min-w-[550px] text-left text-sm">
                        <thead>
                            <tr>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">In</th>
                                <th class="px-5 py-3">Out</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($employee->attendances as $attendance)
                            <tr>
                                <td class="px-5 py-3 text-zinc-400">{{ $attendance->attendance_date->format('M j, Y') }}</td>
                                <td class="px-5 py-3 text-zinc-400">{{ $attendance->time_in?->format('g:i A') ?? 'â€”' }}</td>
                                <td class="px-5 py-3 text-zinc-400">{{ $attendance->time_out?->format('g:i A') ?? 'â€”' }}</td>
                                <td class="px-5 py-3"><span class="status-pill status-{{ $attendance->status }}">{{ $attendance->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-zinc-600">No attendance records.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="admin-card h-fit min-w-0 rounded-2xl p-5 text-center sm:p-7">
            <p class="eyebrow">Secure attendance token</p>
            <div class="mx-auto mt-5 max-w-[230px] rounded-xl bg-white p-4">
                <img src="{{ route('admin.employees.qr', $employee) }}" alt="Attendance QR code for {{ $employee->full_name }}" class="h-auto w-full">
            </div>
            <p class="mt-4 text-xs leading-5 text-zinc-500">Scan to identify {{ $employee->first_name }}. Tokens are regenerated server-side and cannot be edited.</p>
            <div class="mt-5 flex gap-2">
                <a href="{{ route('admin.employees.qr.download', $employee) }}" class="btn-gold flex-1 rounded-lg px-3 py-2 text-[10px] font-bold uppercase tracking-[.1em]">Download</a>
                <a href="{{ route('admin.employees.print', $employee) }}" target="_blank" class="flex-1 rounded-lg border border-white/10 px-3 py-2 text-center text-[10px] font-bold uppercase tracking-[.1em] text-zinc-300">Print card</a>
            </div>
            <form method="POST" action="{{ route('admin.employees.qr.regenerate', $employee) }}" class="mt-2">
                @csrf
                <button class="w-full rounded-lg border border-white/10 px-3 py-2 text-[10px] font-bold uppercase tracking-[.1em] text-zinc-300">Regenerate</button>
            </form>
        </div>
    </div>
</div>
@endsection
