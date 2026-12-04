@extends('layouts.dashboard')

@section('title', 'Laporan Transaksi')
@section('page-title', 'Laporan')

@section('content')
    <div class="mb-8">
        <h1 class=" font-display text-2xl font-semibold text-white tracking-tight">Laporan Transaksi</h1>
        <p class="mt-1 text-sm text-slate-400">Filter berdasarkan tanggal order, lalu unduh CSV atau cetak / simpan sebagai PDF.</p>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="mb-5 rounded-xl border border-white/[0.07] bg-ink-850 p-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari</label>
            <input type="date" name="from" value="{{ $from }}" class="px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai</label>
            <input type="date" name="to" value="{{ $to }}" class="px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Booking</label>
            <select name="status" class="px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                <option value="">Semua</option>
                @foreach (['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'] as $st)
                    <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <button class="px-4 py-2 bg-brand-600 text-white text-xs font-bold rounded-xl hover:bg-brand-500 transition-colors cursor-pointer">Terapkan</button>

        <div class="ml-auto flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.reports.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 border border-white/10 text-slate-200 text-xs font-bold rounded-xl hover:bg-white/[0.05] transition-colors">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i> Unduh CSV
            </a>
            <a href="{{ route('admin.reports.print', request()->query()) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl hover:bg-emerald-500 transition-colors">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak / Unduh PDF
            </a>
        </div>
    </form>

    @include('admin.reports._summary', ['summary' => $summary])

    <div class="mb-6 rounded-xl border border-white/[0.07] bg-ink-850 p-4">
        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Piutang Denda (Unpaid / Waiting)</span>
        <span class="font-display text-xl font-semibold text-rose-300 mt-1 block">Rp {{ number_format($summary['fine_receivable'] ?? 0, 0, ',', '.') }}</span>
    </div>

    <div class="rounded-xl border border-white/[0.07] bg-ink-850 overflow-x-auto">
        @include('admin.reports._table', ['bookings' => $bookings])
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>
@endsection
