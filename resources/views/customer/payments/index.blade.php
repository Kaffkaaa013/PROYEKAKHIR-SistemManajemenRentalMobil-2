@extends('layouts.dashboard')

@section('title', 'Pembayaran')
@section('page-title', 'Pembayaran')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Pembayaran</h1>
        <p class="mt-1 text-sm text-slate-400">Unggah bukti pembayaran untuk booking pending</p>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
        @if ($bookings->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="text-sm font-medium text-slate-300">Belum ada tagihan</p>
                <p class="mt-1 text-xs text-slate-500">Tagihan akan muncul setelah Anda membuat booking.</p>
            </div>
        @else
            <div class="divide-y divide-white/[0.04]">
                @foreach ($bookings as $booking)
                    @php
                        $payDot = [
                            'pending' => 'bg-amber-400',
                            'verified' => 'bg-emerald-400',
                            'rejected' => 'bg-rose-400',
                        ][$booking->payment->payment_status ?? ''] ?? null;
                        $payLabel = $booking->payment
                            ? (['pending' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'][$booking->payment->payment_status] ?? $booking->payment->payment_status)
                            : null;
                    @endphp
                    <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 transition-colors hover:bg-white/[0.02]">
                        <div class="flex items-center gap-4 min-w-0">
                            <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-16 h-12 rounded-lg object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-white truncate">Booking #{{ $booking->id }} <span class="text-slate-600">·</span> {{ $booking->car->brand }} {{ $booking->car->name }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }} ({{ $booking->total_days }} hari)</p>
                                <p class="text-sm font-semibold text-slate-200 mt-1 tabular-nums">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 shrink-0">
                            @if ($payLabel)
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-300">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $payDot }}"></span>{{ $payLabel }}
                                </span>
                            @endif

                            @if ($booking->booking_status === 'pending' && (! $booking->payment || $booking->payment->payment_status !== 'verified'))
                                <form action="{{ route('customer.payments.store', $booking) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="payment_method" class="px-2.5 py-1.5 bg-ink-800 border border-white/10 rounded-lg text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                                        <option value="Transfer Bank">Transfer Bank</option>
                                        <option value="E-Wallet">E-Wallet</option>
                                        <option value="Tunai">Tunai</option>
                                    </select>
                                    <input type="file" name="proof_image" accept="image/*" required class="text-xs max-w-[180px] text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white/10 file:text-slate-200">
                                    <button type="submit" class="px-3.5 py-1.5 bg-white text-ink-950 text-xs font-bold rounded-lg hover:bg-brand-300 transition-colors cursor-pointer">
                                        Upload
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('customer.rentals.show', $booking) }}" class="px-3.5 py-1.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-medium rounded-lg transition-colors">
                                    Lihat detail
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
