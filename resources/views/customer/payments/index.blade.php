@extends('layouts.dashboard')

@section('title', 'Pembayaran Saya')
@section('page-title', 'Pembayaran')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Keuangan</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Pembayaran</h1>
        <p class="mt-2 text-sm text-slate-400">Unggah bukti pembayaran untuk booking pending agar segera diverifikasi.</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
        @if ($bookings->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-white/[0.08] bg-ink-800">
                    <i data-lucide="wallet" class="w-6 h-6 text-slate-500"></i>
                </div>
                <p class="font-display font-semibold text-white">Belum ada tagihan</p>
                <p class="mt-1 text-xs text-slate-500">Tagihan akan muncul setelah Anda membuat booking.</p>
            </div>
        @else
            <div class="divide-y divide-white/[0.05]">
                @foreach ($bookings as $booking)
                    <div class="p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 transition-colors hover:bg-white/[0.02]">
                        <div class="flex items-center gap-4">
                            <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-16 h-12 rounded-xl object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                            <div>
                                <p class="text-sm font-display font-semibold text-white">Booking #{{ $booking->id }} <span class="text-slate-500 font-normal">·</span> {{ $booking->car->brand }} {{ $booking->car->name }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }} ({{ $booking->total_days }} hari)</p>
                                <p class="text-sm font-display font-bold text-slate-200 mt-1">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            @if ($booking->payment)
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full w-fit border
                                    {{ $booking->payment->payment_status === 'verified' ? 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' : ($booking->payment->payment_status === 'rejected' ? 'bg-rose-400/10 text-rose-300 border-rose-400/20' : 'bg-amber-400/10 text-amber-300 border-amber-400/20') }}">
                                    {{ $booking->payment->payment_status }}
                                </span>
                            @endif

                            @if ($booking->booking_status === 'pending' && (! $booking->payment || $booking->payment->payment_status !== 'verified'))
                                <form action="{{ route('customer.payments.store', $booking) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="payment_method" class="px-2.5 py-1.5 bg-ink-800 border border-white/10 rounded-lg text-xs text-slate-200">
                                        <option value="Transfer Bank">Transfer Bank</option>
                                        <option value="E-Wallet">E-Wallet</option>
                                        <option value="Tunai">Tunai</option>
                                    </select>
                                    <input type="file" name="proof_image" accept="image/*" required class="text-xs max-w-[180px] text-slate-400 file:mr-2 file:py-1 file:px-2 file:rounded file:bg-brand-600 file:text-white file:border-0">
                                    <button type="submit" class="px-3.5 py-1.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-lg cursor-pointer transition-colors">
                                        Upload
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('customer.rentals.show', $booking) }}" class="px-3.5 py-1.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-lg transition-colors">
                                    Lihat Detail
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
