@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Halo, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-slate-400">Ringkasan rental Anda</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('customer.rentals.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white text-ink-950 text-sm font-semibold rounded-lg hover:bg-brand-300 transition-colors">
                <i data-lucide="plus" class="w-4 h-4"></i>Sewa mobil
            </a>
            <a href="{{ route('customer.returns.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 border border-white/15 text-slate-200 text-sm font-medium rounded-lg hover:bg-white/5 transition-colors">
                Pengembalian
            </a>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="mb-6 grid grid-cols-2 lg:grid-cols-4 rounded-xl border border-white/[0.06] bg-ink-850 divide-x divide-white/[0.06]">
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Total booking</p>
            <p class="mt-1 font-display text-2xl font-semibold text-white tabular-nums">{{ $totalBookings }}</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Booking aktif</p>
            <p class="mt-1 font-display text-2xl font-semibold text-brand-300 tabular-nums">{{ $activeBookings }}</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Selesai</p>
            <p class="mt-1 font-display text-2xl font-semibold text-emerald-300 tabular-nums">{{ $completedBookings }}</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Total belanja</p>
            <p class="mt-1 font-display text-xl font-semibold text-white tabular-nums truncate">Rp {{ number_format($totalSpent, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Booking aktif --}}
    <section class="mb-6">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-white">Booking aktif</h2>
            @if ($activeBookings > 0)
                <span class="flex items-center gap-1.5 text-xs text-slate-500">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>{{ $activeBookings }} berjalan
                </span>
            @endif
        </div>

        <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
            @if ($currentBookings->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-slate-300">Belum ada booking aktif</p>
                    <p class="mt-1 text-xs text-slate-500">Jelajahi katalog dan mulai sewa sekarang.</p>
                    <a href="{{ route('homepage') }}#katalog" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">
                        Lihat armada
                    </a>
                </div>
            @else
                <div class="divide-y divide-white/[0.04]">
                    @foreach ($currentBookings as $booking)
                        @php
                            $badgeMap = [
                                'pending' => ['Menunggu pembayaran', 'text-amber-300'],
                                'confirmed' => ['Dikonfirmasi', 'text-brand-300'],
                                'ongoing' => ['Sedang disewa', 'text-indigo-300'],
                            ];
                            [$badgeLabel, $badgeCls] = $badgeMap[$booking->booking_status] ?? [$booking->booking_status, 'text-slate-400'];

                            if ($booking->booking_status === 'pending' && $booking->payment) {
                                if ($booking->payment->payment_status === 'pending') {
                                    [$badgeLabel, $badgeCls] = ['Menunggu verifikasi', 'text-sky-300'];
                                } elseif ($booking->payment->payment_status === 'rejected') {
                                    [$badgeLabel, $badgeCls] = ['Pembayaran ditolak', 'text-rose-300'];
                                }
                            }
                        @endphp
                        <div class="group px-5 py-4 transition-colors hover:bg-white/[0.02]">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                <a href="{{ route('customer.rentals.show', $booking) }}" class="block w-full sm:w-20 h-16 rounded-lg overflow-hidden bg-ink-800 border border-white/[0.06] shrink-0">
                                    <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                                </a>

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 mb-1">
                                        <a href="{{ route('customer.rentals.show', $booking) }}" class="text-sm font-semibold text-white hover:text-brand-300 transition-colors truncate">{{ $booking->car->name }}</a>
                                        <span class="text-xs font-medium {{ $badgeCls }}">{{ $badgeLabel }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span>{{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }}</span>
                                        <span>{{ $booking->total_days }} hari</span>
                                        <span class="font-medium text-slate-300 tabular-nums">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="shrink-0 flex flex-wrap items-center gap-2">
                                    @if ($booking->payment)
                                        @php
                                            $payCls = [
                                                'pending' => 'text-amber-300',
                                                'verified' => 'text-emerald-300',
                                                'paid' => 'text-emerald-300',
                                                'rejected' => 'text-rose-300',
                                            ];
                                            $payLabels = [
                                                'pending' => 'Menunggu verifikasi',
                                                'verified' => 'Terverifikasi',
                                                'paid' => 'Terverifikasi',
                                                'rejected' => 'Ditolak',
                                            ];
                                        @endphp
                                        <span class="text-xs font-medium {{ $payCls[$booking->payment->payment_status] ?? 'text-slate-500' }}">
                                            {{ $payLabels[$booking->payment->payment_status] ?? $booking->payment->payment_status }}
                                        </span>

                                        @if ($booking->payment->payment_status === 'rejected')
                                            <a href="{{ route('customer.payments.create', $booking->id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-500 hover:bg-amber-400 text-ink-950 text-xs font-bold rounded-lg transition-colors">
                                                Bayar ulang
                                            </a>
                                            <form action="{{ route('customer.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="px-3.5 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-semibold rounded-lg transition-colors cursor-pointer">Batalkan</button>
                                            </form>
                                        @endif
                                    @elseif ($booking->booking_status === 'pending')
                                        <a href="{{ route('customer.payments.create', $booking->id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white text-ink-950 text-xs font-bold rounded-lg hover:bg-brand-300 transition-colors">
                                            Bayar sekarang
                                        </a>
                                        <form action="{{ route('customer.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="px-3.5 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-semibold rounded-lg transition-colors cursor-pointer">Batalkan</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Riwayat --}}
    <section>
        <div class="mb-3">
            <h2 class="text-sm font-semibold text-white">Riwayat rental</h2>
        </div>

        <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
            @if ($pastBookings->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">Belum ada riwayat rental.</div>
            @else
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-white/[0.06] text-xs text-slate-500">
                                <th class="px-5 py-3 font-medium">Mobil</th>
                                <th class="px-5 py-3 font-medium">Tanggal</th>
                                <th class="px-5 py-3 font-medium">Durasi</th>
                                <th class="px-5 py-3 font-medium">Total</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.04]">
                            @foreach ($pastBookings as $booking)
                                @php
                                    $pastBadge = [
                                        'completed' => ['Selesai', 'text-emerald-300'],
                                        'cancelled' => ['Dibatalkan', 'text-rose-300'],
                                    ][$booking->booking_status] ?? [$booking->booking_status, 'text-slate-400'];
                                @endphp
                                <tr class="transition-colors hover:bg-white/[0.02]">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-lg bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                                                <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover">
                                            </div>
                                            <div>
                                                <a href="{{ route('customer.rentals.show', $booking) }}" class="text-sm font-medium text-white hover:text-brand-300 transition-colors">{{ $booking->car->name }}</a>
                                                <p class="text-[11px] text-slate-600 font-mono">{{ $booking->car->plate_number }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-400">
                                        {{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-400">{{ $booking->total_days }} hari</td>
                                    <td class="px-5 py-3.5 text-xs font-medium text-slate-200 tabular-nums">
                                        Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs font-medium {{ $pastBadge[1] }}">{{ $pastBadge[0] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="sm:hidden divide-y divide-white/[0.04]">
                    @foreach ($pastBookings as $booking)
                        @php
                            $pastBadge = [
                                'completed' => ['Selesai', 'text-emerald-300'],
                                'cancelled' => ['Dibatalkan', 'text-rose-300'],
                            ][$booking->booking_status] ?? [$booking->booking_status, 'text-slate-400'];
                        @endphp
                        <a href="{{ route('customer.rentals.show', $booking) }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-white/[0.02]">
                            <div class="w-9 h-9 rounded-lg bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                                <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-white truncate">{{ $booking->car->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }} · {{ $booking->total_days }} hari</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-xs font-medium text-slate-200 tabular-nums">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                <span class="text-[11px] font-medium {{ $pastBadge[1] }}">{{ $pastBadge[0] }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
