@extends('layouts.dashboard')

@section('title', 'Booking Saya')
@section('page-title', 'Booking Saya')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Booking saya</h1>
            <p class="mt-1 text-sm text-slate-400">Status pemesanan, pembayaran, dan pengembalian</p>
        </div>
        <a href="{{ route('customer.rentals.create') }}" class="inline-flex w-fit items-center gap-1.5 px-4 py-2 bg-white text-ink-950 text-sm font-semibold rounded-lg hover:bg-brand-300 transition-colors">
            <i data-lucide="plus" class="w-4 h-4"></i>Sewa mobil
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
        @if ($bookings->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="text-sm font-medium text-slate-300">Belum ada booking</p>
                <p class="mt-1 text-xs text-slate-500">Mulai sewa mobil pertama Anda sekarang.</p>
                <a href="{{ route('customer.rentals.create') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">
                    Mulai sewa
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-white/[0.06] text-xs text-slate-500">
                            <th class="px-5 py-3 font-medium">Mobil</th>
                            <th class="px-5 py-3 font-medium">Tanggal sewa</th>
                            <th class="px-5 py-3 font-medium">Total</th>
                            <th class="px-5 py-3 font-medium">Status sewa</th>
                            <th class="px-5 py-3 font-medium">Pembayaran</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04] text-sm">
                        @foreach ($bookings as $booking)
                            @php
                                $statusDot = [
                                    'pending' => 'bg-amber-400',
                                    'confirmed' => 'bg-brand-400',
                                    'ongoing' => 'bg-indigo-400',
                                    'completed' => 'bg-emerald-400',
                                    'cancelled' => 'bg-rose-400',
                                ][$booking->booking_status] ?? 'bg-slate-500';
                                $statusLabel = [
                                    'pending' => 'Menunggu',
                                    'confirmed' => 'Dikonfirmasi',
                                    'ongoing' => 'Berjalan',
                                    'completed' => 'Selesai',
                                    'cancelled' => 'Dibatalkan',
                                ][$booking->booking_status] ?? $booking->booking_status;

                                $payDot = [
                                    'pending' => 'bg-amber-400',
                                    'verified' => 'bg-emerald-400',
                                    'rejected' => 'bg-rose-400',
                                ][$booking->payment->payment_status ?? ''] ?? null;
                                $payLabel = $booking->payment
                                    ? (['pending' => 'Menunggu', 'verified' => 'Lunas', 'rejected' => 'Ditolak'][$booking->payment->payment_status] ?? $booking->payment->payment_status)
                                    : null;
                            @endphp
                            <tr class="transition-colors hover:bg-white/[0.02]">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-12 h-10 rounded-lg object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                                        <div>
                                            <p class="font-medium text-white">{{ $booking->car->brand }} {{ $booking->car->name }}</p>
                                            <p class="text-[11px] text-slate-600 font-mono">{{ $booking->car->plate_number }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-400">
                                    <p class="text-slate-300">{{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}</p>
                                    <p class="text-slate-600">{{ $booking->total_days }} hari</p>
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <p class="font-medium text-slate-200 tabular-nums">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                    @if ($booking->carReturn && $booking->carReturn->late_fee > 0)
                                        <span class="text-[11px] text-rose-300/90">+ denda Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-300">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($payLabel)
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-300">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $payDot }}"></span>{{ $payLabel }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-600">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                    @if ($booking->canViewInvoice())
                                        <a href="{{ route('customer.rentals.invoice', $booking) }}" target="_blank" class="inline-block px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-lg transition-colors">Invoice</a>
                                    @endif
                                    <a href="{{ route('customer.rentals.show', $booking) }}" class="inline-block px-3 py-1.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-medium rounded-lg transition-colors">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3.5 border-t border-white/[0.06]">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>
@endsection
