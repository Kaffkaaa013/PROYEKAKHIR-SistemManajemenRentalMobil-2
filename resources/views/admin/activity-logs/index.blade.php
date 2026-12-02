@extends('layouts.dashboard')

@section('title', 'Log Aktivitas Admin')
@section('page-title', 'Log Aktivitas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Audit</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Log Aktivitas</h1>
            <p class="mt-2 text-sm text-slate-400">Riwayat aksi penting oleh admin dan petugas.</p>
        </div>
        <form action="{{ route('admin.activity-logs.index') }}" method="GET" class="flex items-center gap-2">
            <input type="date" name="date" value="{{ $date ?? '' }}" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
            <button type="submit" class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-bold text-white hover:bg-brand-500 transition-colors">Filter</button>
            @if($date)
                <a href="{{ route('admin.activity-logs.index') }}" class="rounded-xl border border-white/15 px-3 py-2 text-xs font-bold text-slate-300 hover:bg-white/5 transition-colors">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/[0.07] text-[10px] uppercase text-slate-500 font-bold tracking-[0.15em]">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">User</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.05]">
                    @forelse($logs as $log)
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-5 py-3.5 font-display font-semibold text-white">{{ $log->user?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full bg-white/5 border border-white/10 px-2.5 py-0.5 text-xs font-semibold text-slate-300">{{ $log->action }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-400">{{ $log->description ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada aktivitas tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
