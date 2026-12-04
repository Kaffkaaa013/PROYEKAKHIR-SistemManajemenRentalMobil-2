@extends('layouts.dashboard')

@section('title', 'Dashboard Petugas')
@section('page-title', 'Dashboard Petugas')

@section('content')
    <div class="mb-8">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Dashboard</h1>
        <p class="mt-1 text-sm text-slate-400">Antrean kerja operasional · {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    @include('partials.schedule-conflicts')

    <div class="mb-6 grid grid-cols-2 lg:grid-cols-4 rounded-xl border border-white/[0.06] bg-ink-850 divide-x divide-white/[0.06]">
        @php
            $stats = [
                ['Perlu verifikasi pembayaran', $pendingPayments, route('admin.payments.index', ['status' => 'pending']), 'text-amber-300'],
                ['Siap serah terima', $readyForHandover, route('admin.rentals.index', ['status' => 'confirmed']), 'text-brand-300'],
                ['Sedang disewa', $ongoingCount, route('admin.rentals.index', ['status' => 'ongoing']), 'text-indigo-300'],
                ['Denda perlu verifikasi', $waitingFines, route('admin.fines.index', ['status' => 'waiting']), 'text-rose-300'],
            ];
        @endphp
        @foreach ($stats as [$label, $value, $url, $color])
            <a href="{{ $url }}" class="px-5 py-4 group transition-colors hover:bg-white/[0.02] {{ $loop->first ? '' : '' }}">
                <span class="block text-xs text-slate-500 group-hover:text-slate-400 transition-colors">{{ $label }}</span>
                <span class="mt-1 block font-display text-2xl font-semibold {{ $color }} tabular-nums">{{ $value }}</span>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-xl border border-white/[0.06] bg-ink-850 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-white/[0.06]">
                <h2 class="text-sm font-semibold text-white">Antrean serah terima</h2>
                <a href="{{ route('admin.rentals.index', ['status' => 'confirmed']) }}" class="text-xs font-medium text-slate-500 hover:text-slate-300 transition-colors">Lihat semua</a>
            </div>
            <div class="divide-y divide-white/[0.04]">
                @forelse ($handoverQueue as $b)
                    <a href="{{ route('admin.rentals.show', $b) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-white/[0.02] transition-colors">
                        <span class="min-w-0">
                            <span class="font-medium text-white">#{{ $b->id }}</span>
                            <span class="text-slate-400"> {{ $b->car->brand }} {{ $b->car->name }}</span>
                            <span class="block text-xs text-slate-500 mt-0.5">{{ $b->borrower_name ?? $b->user->name }}</span>
                        </span>
                        <span class="text-xs text-slate-500 shrink-0">{{ $b->start_date->format('d M H:i') }}</span>
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Antrean kosong.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-white/[0.06] bg-ink-850 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-white/[0.06]">
                <h2 class="text-sm font-semibold text-white">Sedang disewa</h2>
                <span class="text-xs text-slate-500 tabular-nums">{{ $ongoingRentals->count() }} unit</span>
            </div>
            <div class="divide-y divide-white/[0.04]">
                @forelse ($ongoingRentals as $b)
                    <a href="{{ route('admin.rentals.show', $b) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-white/[0.02] transition-colors">
                        <span class="min-w-0">
                            <span class="font-medium text-white">#{{ $b->id }}</span>
                            <span class="text-slate-400"> {{ $b->car->brand }} {{ $b->car->name }}</span>
                            <span class="block text-xs text-slate-500 mt-0.5">{{ $b->borrower_name ?? $b->user->name }}</span>
                        </span>
                        <span class="text-xs shrink-0 {{ $b->end_date->isPast() ? 'text-rose-300 font-medium' : 'text-slate-500' }}">kembali {{ $b->end_date->format('d M H:i') }}</span>
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada mobil yang sedang disewa.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 rounded-xl border border-amber-400/20 bg-amber-400/[0.04] px-5 py-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-amber-200/90">
            Menemukan mobil bermasalah atau butuh servis? Laporkan ke Admin — mobil otomatis disembunyikan dari customer.
            @if ($myOpenReports > 0) <span class="font-medium text-amber-200">({{ $myOpenReports }} laporan Anda masih diproses)</span>@endif
        </p>
        <a href="{{ route('admin.car-reports.create') }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-ink-950 text-xs font-bold rounded-lg transition-colors">Lapor mobil bermasalah</a>
    </div>

    <p class="mt-5 text-xs text-slate-600">Armada tersedia: {{ $availableCars }} dari {{ $totalCars }} unit.</p>
@endsection
