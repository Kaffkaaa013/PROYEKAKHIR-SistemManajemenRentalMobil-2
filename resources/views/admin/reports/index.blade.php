@extends('layouts.dashboard')

@section('title', 'Laporan Transaksi')
@section('page-title', 'Laporan')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Analitik</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Laporan Transaksi</h1>
        <p class="mt-2 text-sm text-slate-400">Filter berdasarkan tanggal order, lalu ekspor CSV atau cetak.</p>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="mb-5 rounded-2xl border border-white/[0.07] bg-ink-850 p-4 flex flex-wrap items-end gap-3">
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
    </form>

    @include('admin.reports._summary', ['summary' => $summary])

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-4">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Deposit Dipegang (Liabilitas)</span>
            <span class="font-display text-xl font-semibold text-amber-300 mt-1 block">Rp {{ number_format($summary['deposit_held'] ?? 0, 0, ',', '.') }}</span>
        </div>
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-4">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Piutang Denda (Unpaid / Waiting)</span>
            <span class="font-display text-xl font-semibold text-rose-300 mt-1 block">Rp {{ number_format($summary['fine_receivable'] ?? 0, 0, ',', '.') }}</span>
        </div>
    </div>

    <div class="rounded-2xl border border-white/[0.07] bg-ink-850 overflow-x-auto">
        @include('admin.reports._table', ['bookings' => $bookings])
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>
@endsection
