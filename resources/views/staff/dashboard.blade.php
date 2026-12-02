@extends('layouts.dashboard')

@section('title', 'Dashboard Petugas')
@section('page-title', 'Dashboard Petugas')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Operasional</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Halo, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-sm text-slate-400">Antrean kerja operasional hari ini.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 border-y border-white/[0.07] divide-x divide-white/[0.07] mb-10">
        @php
            $stats = [
                ['Pembayaran Perlu Verifikasi', $pendingPayments, route('admin.payments.index', ['status' => 'pending']), 'text-amber-300'],
                ['Siap Serah Terima', $readyForHandover, route('admin.rentals.index', ['status' => 'confirmed']), 'text-brand-300'],
                ['Sedang Disewa', $ongoingCount, route('admin.rentals.index', ['status' => 'ongoing']), 'text-indigo-300'],
                ['Denda Perlu Verifikasi', $waitingFines, route('admin.fines.index', ['status' => 'waiting']), 'text-rose-300'],
            ];
        @endphp
        @foreach ($stats as [$label, $value, $url, $color])
            <a href="{{ $url }}" class="py-6 px-5 group transition-colors hover:bg-white/[0.02] {{ $loop->first ? 'pr-6' : 'px-6' }} {{ $loop->last ? 'pl-6' : '' }}">
                <span class="block text-[10px] text-slate-500 uppercase font-bold tracking-[0.15em] group-hover:text-slate-400 transition-colors">{{ $label }}</span>
                <span class="block mt-1.5 font-display text-3xl font-semibold {{ $color }}">{{ $value }}</span>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Antrean Serah Terima</h2>
            @forelse ($handoverQueue as $b)
                <a href="{{ route('admin.rentals.show', $b) }}" class="flex items-center justify-between py-3 border-b border-white/[0.05] last:border-0 text-xs text-slate-300 hover:text-white transition-colors">
                    <span><strong class="text-white">#{{ $b->id }}</strong> {{ $b->car->brand }} {{ $b->car->name }} · {{ $b->borrower_name ?? $b->user->name }}</span>
                    <span class="text-slate-500 shrink-0 ml-3">{{ $b->start_date->format('d M H:i') }}</span>
                </a>
            @empty
                <p class="text-xs text-slate-500">Tidak ada antrean.</p>
            @endforelse
        </div>

        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Mobil Sedang Disewa</h2>
            @forelse ($ongoingRentals as $b)
                <a href="{{ route('admin.rentals.show', $b) }}" class="flex items-center justify-between py-3 border-b border-white/[0.05] last:border-0 text-xs text-slate-300 hover:text-white transition-colors">
                    <span><strong class="text-white">#{{ $b->id }}</strong> {{ $b->car->brand }} {{ $b->car->name }} · {{ $b->borrower_name ?? $b->user->name }}</span>
                    <span class="{{ $b->end_date->isPast() ? 'text-rose-300 font-bold' : 'text-slate-500' }} shrink-0 ml-3">kembali {{ $b->end_date->format('d M H:i') }}</span>
                </a>
            @empty
                <p class="text-xs text-slate-500">Tidak ada mobil yang sedang disewa.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-6 p-4 rounded-2xl border border-amber-400/20 bg-amber-400/5 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-200">
        <span>Menemukan mobil bermasalah atau butuh servis? Laporkan ke Admin; mobil otomatis disembunyikan dari Customer.
            @if ($myOpenReports > 0) <strong>({{ $myOpenReports }} laporan Anda masih diproses)</strong>@endif</span>
        <a href="{{ route('admin.car-reports.create') }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-ink-950 font-bold rounded-lg transition-colors">Lapor Mobil Bermasalah</a>
    </div>

    <p class="mt-6 text-xs text-slate-600">Armada tersedia: {{ $availableCars }} dari {{ $totalCars }} unit.</p>
@endsection
