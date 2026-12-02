@extends('layouts.dashboard')

@section('title', 'Daftar Booking Saya')
@section('page-title', 'Booking Saya')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Transaksi</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Booking Saya</h1>
            <p class="mt-2 text-sm text-slate-400">Pantau status pemesanan, pembayaran, dan pengembalian mobil Anda.</p>
        </div>
        <a href="{{ route('customer.rentals.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-ink-950 text-xs font-bold rounded-xl hover:bg-brand-300 transition-colors duration-200">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Sewa Mobil</span>
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
        @if ($bookings->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-white/[0.08] bg-ink-800">
                    <i data-lucide="calendar-x" class="w-6 h-6 text-slate-500"></i>
                </div>
                <p class="font-display font-semibold text-white">Belum ada booking</p>
                <p class="mt-1 text-xs text-slate-500">Mulai sewa mobil pertama Anda sekarang.</p>
                <a href="{{ route('customer.rentals.create') }}" class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-white px-5 py-2.5 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">
                    Mulai Sewa
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-white/[0.07] text-[10px] font-bold text-slate-500 uppercase tracking-[0.15em]">
                            <th class="px-6 py-3.5">Mobil</th>
                            <th class="px-6 py-3.5">Tanggal Sewa</th>
                            <th class="px-6 py-3.5">Total Biaya</th>
                            <th class="px-6 py-3.5">Status Sewa</th>
                            <th class="px-6 py-3.5">Pembayaran</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.05] text-sm">
                        @foreach ($bookings as $booking)
                            @php
                                $statusMap = [
                                    'pending' => ['Menunggu', 'bg-amber-400/10 text-amber-300 border-amber-400/20'],
                                    'confirmed' => ['Dikonfirmasi', 'bg-brand-400/10 text-brand-300 border-brand-400/20'],
                                    'ongoing' => ['Berjalan', 'bg-indigo-400/10 text-indigo-300 border-indigo-400/20'],
                                    'completed' => ['Selesai', 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20'],
                                    'cancelled' => ['Dibatalkan', 'bg-rose-400/10 text-rose-300 border-rose-400/20'],
                                ];
                                [$statusLabel, $statusCls] = $statusMap[$booking->booking_status] ?? [$booking->booking_status, 'bg-white/5 text-slate-400 border-white/10'];

                                $payMap = [
                                    'pending' => ['pending', 'bg-amber-400/10 text-amber-300 border-amber-400/20'],
                                    'verified' => ['lunas', 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20'],
                                    'rejected' => ['ditolak', 'bg-rose-400/10 text-rose-300 border-rose-400/20'],
                                ];
                                [$payLabel, $payCls] = $booking->payment
                                    ? ($payMap[$booking->payment->payment_status] ?? [$booking->payment->payment_status, 'bg-white/5 text-slate-400 border-white/10'])
                                    : ['-', 'bg-white/5 text-slate-500 border-white/10'];
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-white/[0.02]">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-12 h-10 rounded-lg object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                                        <div>
                                            <p class="font-display font-semibold text-white">{{ $booking->car->brand }} {{ $booking->car->name }}</p>
                                            <p class="text-[10px] text-slate-500 font-mono">{{ $booking->car->plate_number }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-400">
                                    <p class="font-semibold text-slate-300">{{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}</p>
                                    <p class="text-slate-500">{{ $booking->total_days }} hari</p>
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    <p class="font-display font-semibold text-slate-200">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                    @if ($booking->carReturn && $booking->carReturn->late_fee > 0)
                                        <span class="text-[10px] font-semibold text-rose-300">+ denda Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border {{ $statusCls }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border {{ $payCls }}">{{ $payLabel }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('customer.rentals.show', $booking) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 border border-white/10 bg-white/[0.03] hover:bg-white/[0.08] hover:border-white/20 text-slate-200 text-xs font-bold rounded-lg transition-colors">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-white/[0.07]">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>
@endsection
