@extends('layouts.dashboard')

@section('title', 'Pembayaran')
@section('page-title', 'Pembayaran')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Verifikasi pembayaran</h1>
        <p class="mt-1 text-sm text-slate-400">Periksa bukti transfer dan konfirmasi pembayaran</p>
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex gap-1 rounded-lg border border-white/[0.08] bg-ink-850 p-1">
            <a href="{{ route('admin.payments.index', array_filter(['search' => $search, 'date' => $date])) }}" class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ !$status ? 'bg-white/10 text-white' : 'text-slate-400 hover:text-slate-200' }}">Semua</a>
            @foreach (['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'] as $st => $label)
                <a href="{{ route('admin.payments.index', array_filter(['status' => $st, 'search' => $search, 'date' => $date])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ $status === $st ? 'bg-white/10 text-white' : 'text-slate-400 hover:text-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau mobil..."
               class="px-3 py-2 rounded-lg bg-ink-800 border border-white/10 text-xs text-slate-200 placeholder-slate-600 w-52 focus:border-brand-400 focus:outline-none">
        <input type="date" name="date" value="{{ $date }}" title="Tanggal pembayaran"
               class="px-3 py-2 rounded-lg bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
        <button type="submit" class="px-3.5 py-2 bg-white text-ink-950 text-xs font-bold rounded-lg hover:bg-brand-300 transition-colors cursor-pointer">Filter</button>
        @if ($search || $date)
            <a href="{{ route('admin.payments.index', $status ? ['status' => $status] : []) }}" class="text-xs font-medium text-slate-500 hover:text-slate-300 transition-colors">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-white/[0.06] text-xs text-slate-500">
                        <th class="px-5 py-3 font-medium">Booking / Customer</th>
                        <th class="px-5 py-3 font-medium">Jumlah</th>
                        <th class="px-5 py-3 font-medium">Bukti</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.04] text-sm">
                    @forelse ($payments as $payment)
                        @php
                            $statusDot = [
                                'pending' => 'bg-amber-400',
                                'verified' => 'bg-emerald-400',
                                'rejected' => 'bg-rose-400',
                            ][$payment->payment_status] ?? 'bg-slate-500';
                            $statusLabel = [
                                'pending' => 'Menunggu',
                                'verified' => 'Terverifikasi',
                                'rejected' => 'Ditolak',
                            ][$payment->payment_status] ?? $payment->payment_status;
                        @endphp
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.rentals.show', $payment->booking) }}" class="font-medium text-white hover:text-brand-300 transition-colors">
                                    #{{ $payment->booking_id }} · {{ $payment->booking->user->name ?? '-' }}
                                </a>
                                <p class="text-[11px] text-slate-600 mt-0.5">{{ $payment->booking->car->brand ?? '' }} {{ $payment->booking->car->name ?? '' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-medium text-slate-200 tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                                <p class="text-slate-600">{{ $payment->payment_method }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($payment->proof_image)
                                    <a href="{{ \App\Services\PublicStorageService::url($payment->proof_image) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-medium text-brand-300 hover:text-brand-200 transition-colors">
                                        <i data-lucide="image" class="w-3.5 h-3.5"></i>Lihat bukti
                                    </a>
                                @else
                                    <span class="text-xs text-slate-600">Belum diunggah</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-300">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                @if ($payment->payment_status === 'pending')
                                    <form action="{{ route('admin.payments.verify', $payment) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-lg transition-colors cursor-pointer">Verifikasi</button>
                                    </form>
                                    <form action="{{ route('admin.payments.reject', $payment) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-semibold rounded-lg transition-colors cursor-pointer">Tolak</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.rentals.show', $payment->booking) }}" class="px-3 py-1.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-medium rounded-lg transition-colors">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3.5 border-t border-white/[0.06]">
            {{ $payments->withQueryString()->links() }}
        </div>
    </div>
@endsection
