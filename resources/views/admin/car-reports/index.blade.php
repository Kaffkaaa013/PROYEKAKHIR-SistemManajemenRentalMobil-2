@extends('layouts.dashboard')

@section('title', 'Laporan Mobil Bermasalah')
@section('page-title', 'Laporan Mobil Bermasalah')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Armada</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Laporan Mobil Bermasalah</h1>
            <p class="mt-2 text-sm text-slate-400">Laporan dari Petugas. Mobil terlapor berstatus Maintenance sampai diselesaikan.</p>
        </div>
        <div class="flex gap-2 text-xs font-bold">
            @foreach (['open' => 'Terbuka', 'resolved' => 'Selesai', 'all' => 'Semua'] as $key => $label)
                <a href="{{ route('admin.car-reports.index', ['status' => $key]) }}"
                   class="px-3.5 py-2 rounded-xl border transition-colors {{ $status === $key ? 'bg-white text-ink-950 border-white' : 'bg-transparent text-slate-400 border-white/10 hover:text-slate-200 hover:border-white/20' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($reports as $r)
            <div class="rounded-2xl border {{ $r->status === 'open' ? 'border-amber-400/20' : 'border-white/[0.07]' }} bg-ink-850 p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-display font-semibold text-white">{{ $r->car->brand }} {{ $r->car->name }} <span class="font-mono text-xs text-slate-500">{{ $r->car->plate_number }}</span></p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ \App\Models\CarReport::ISSUE_TYPES[$r->issue_type] ?? $r->issue_type }} · dilapor {{ $r->reporter->name ?? '-' }} · {{ $r->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border {{ $r->status === 'open' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' }}">{{ $r->status === 'open' ? 'Terbuka' : 'Selesai' }}</span>
                </div>
                <p class="mt-3 text-sm text-slate-300 whitespace-pre-line">{{ $r->description }}</p>

                @if ($r->status === 'open')
                    <form action="{{ route('admin.car-reports.resolve', $r) }}" method="POST" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <input type="text" name="resolution_note" maxlength="500" placeholder="Catatan penyelesaian (opsional)" class="flex-1 min-w-48 px-3.5 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Tandai Selesai &amp; Aktifkan Mobil</button>
                    </form>
                @else
                    <p class="mt-3 text-[11px] text-slate-500">Diselesaikan {{ $r->resolver->name ?? '-' }} pada {{ $r->resolved_at?->format('d M Y H:i') }}{{ $r->resolution_note ? ' — ' . $r->resolution_note : '' }}</p>
                @endif
            </div>
        @empty
            <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-10 text-center text-sm text-slate-500">Tidak ada laporan.</div>
        @endforelse
    </div>
    <div class="mt-5">{{ $reports->links() }}</div>
@endsection
