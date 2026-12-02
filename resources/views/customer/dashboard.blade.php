@extends('layouts.dashboard')

@section('title', 'Dashboard Customer')
@section('page-title', 'Dashboard Customer')

@section('content')
    {{-- Header --}}
    <div class="mb-10 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Dashboard</p>
            <h1 class="mt-2 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight">Halo, {{ $user->name }}</h1>
            <p class="mt-2 text-sm text-slate-400">Pantau status rental dan kelola pesanan Anda di sini.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('customer.rentals.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-ink-950 text-xs font-bold rounded-xl hover:bg-brand-300 transition-colors duration-200">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Sewa Mobil</span>
            </a>
            <a href="{{ route('customer.returns.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-white/15 text-slate-200 text-xs font-bold rounded-xl hover:border-white/30 hover:bg-white/5 transition-colors duration-200">
                <i data-lucide="corner-down-left" class="w-3.5 h-3.5"></i>
                <span>Pengembalian</span>
            </a>
        </div>
    </div>

    {{-- Statistik — strip dengan pembatas tipis --}}
    <div class="mb-10 grid grid-cols-2 lg:grid-cols-4 border-y border-white/[0.07] divide-x divide-white/[0.07]">
        <div class="py-6 pr-6">
            <p class="font-display text-3xl font-semibold tracking-tight text-white">{{ $totalBookings }}</p>
            <p class="mt-1 text-[11px] font-medium uppercase tracking-[0.15em] text-slate-500">Total Booking</p>
        </div>
        <div class="py-6 px-6">
            <p class="font-display text-3xl font-semibold tracking-tight text-brand-300">{{ $activeBookings }}</p>
            <p class="mt-1 text-[11px] font-medium uppercase tracking-[0.15em] text-slate-500">Booking Aktif</p>
        </div>
        <div class="py-6 px-6">
            <p class="font-display text-3xl font-semibold tracking-tight text-emerald-300">{{ $completedBookings }}</p>
            <p class="mt-1 text-[11px] font-medium uppercase tracking-[0.15em] text-slate-500">Selesai</p>
        </div>
        <div class="py-6 pl-6">
            <p class="font-display text-xl font-semibold tracking-tight text-amber-300 leading-8">Rp {{ number_format($totalSpent, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] font-medium uppercase tracking-[0.15em] text-slate-500">Total Belanja</p>
        </div>
    </div>

    {{-- Booking Aktif Saat Ini --}}
    <section class="mb-10">
        <div class="mb-4 flex items-end justify-between">
            <div>
                <h2 class="font-display text-lg font-semibold text-white">Booking Aktif</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pesanan yang sedang berjalan atau menunggu pembayaran</p>
            </div>
            @if ($activeBookings > 0)
                <span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-brand-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-400 animate-pulse"></span>{{ $activeBookings }} aktif
                </span>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
            @if ($currentBookings->isEmpty())
                <div class="px-6 py-14 text-center">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-white/[0.08] bg-ink-800">
                        <i data-lucide="calendar-x" class="h-6 w-6 text-slate-500"></i>
                    </div>
                    <p class="font-display font-semibold text-white">Belum ada booking aktif</p>
                    <p class="mt-1 text-xs text-slate-500">Jelajahi katalog dan mulai sewa sekarang.</p>
                    <a href="{{ route('homepage') }}#katalog" class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-white px-5 py-2.5 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">
                        <i data-lucide="search" class="h-3.5 w-3.5"></i>Lihat Armada
                    </a>
                </div>
            @else
                <div class="divide-y divide-white/[0.05]">
                    @foreach ($currentBookings as $booking)
                        @php
                            $badgeMap = [
                                'pending' => ['Menunggu Pembayaran', 'bg-amber-400/10 text-amber-300 border-amber-400/20'],
                                'confirmed' => ['Dikonfirmasi', 'bg-brand-400/10 text-brand-300 border-brand-400/20'],
                                'ongoing' => ['Sedang Disewa', 'bg-indigo-400/10 text-indigo-300 border-indigo-400/20'],
                            ];
                            [$badgeLabel, $badgeCls] = $badgeMap[$booking->booking_status] ?? [$booking->booking_status, 'bg-white/5 text-slate-400 border-white/10'];

                            if ($booking->booking_status === 'pending' && $booking->payment) {
                                if ($booking->payment->payment_status === 'pending') {
                                    [$badgeLabel, $badgeCls] = ['Menunggu Verifikasi', 'bg-sky-400/10 text-sky-300 border-sky-400/20'];
                                } elseif ($booking->payment->payment_status === 'rejected') {
                                    [$badgeLabel, $badgeCls] = ['Pembayaran Ditolak', 'bg-rose-400/10 text-rose-300 border-rose-400/20'];
                                }
                            }
                        @endphp
                        <div class="group px-5 py-5 transition-colors duration-200 hover:bg-white/[0.02] sm:px-6">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                {{-- Car thumb --}}
                                <a href="{{ route('customer.rentals.show', $booking) }}" class="block w-full sm:w-24 h-20 rounded-xl overflow-hidden bg-ink-800 border border-white/[0.06] shrink-0">
                                    <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                                </a>

                                {{-- Info --}}
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2.5 mb-1.5">
                                        <a href="{{ route('customer.rentals.show', $booking) }}" class="font-display text-sm font-semibold text-white hover:text-brand-300 transition-colors truncate">{{ $booking->car->name }}</a>
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border {{ $badgeCls }}">{{ $badgeLabel }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span class="flex items-center gap-1.5">
                                            <i data-lucide="calendar" class="w-3 h-3"></i>
                                            {{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }}
                                        </span>
                                        <span class="flex items-center gap-1.5">
                                            <i data-lucide="clock" class="w-3 h-3"></i>{{ $booking->total_days }} hari
                                        </span>
                                        <span class="font-display font-semibold text-slate-200">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                {{-- Aksi --}}
                                <div class="sm:text-right shrink-0 flex flex-col sm:items-end gap-2.5">
                                    @if ($booking->payment)
                                        @php
                                            $payCls = [
                                                'pending' => 'text-amber-300',
                                                'verified' => 'text-emerald-300',
                                                'paid' => 'text-emerald-300',
                                                'rejected' => 'text-rose-300',
                                            ];
                                            $payLabels = [
                                                'pending' => 'Menunggu Verifikasi',
                                                'verified' => 'Terverifikasi',
                                                'paid' => 'Terverifikasi',
                                                'rejected' => 'Ditolak',
                                            ];
                                        @endphp
                                        <p class="text-[10px] font-bold uppercase tracking-wider {{ $payCls[$booking->payment->payment_status] ?? 'text-slate-500' }}">
                                            {{ $payLabels[$booking->payment->payment_status] ?? $booking->payment->payment_status }}
                                        </p>
                                        <p class="text-[10px] text-slate-600">{{ $booking->payment->payment_method }}</p>

                                        @if ($booking->payment->payment_status === 'rejected')
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('customer.payments.create', $booking->id) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-500 hover:bg-amber-400 text-ink-950 text-xs font-bold rounded-lg transition-colors">
                                                    <i data-lucide="upload" class="w-3.5 h-3.5"></i>Bayar Ulang
                                                </a>
                                                <form action="{{ route('customer.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>Batalkan
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    @elseif ($booking->booking_status === 'pending')
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('customer.payments.create', $booking->id) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-lg transition-colors">
                                                <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>Bayar Sekarang
                                            </a>
                                            <form action="{{ route('customer.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>Batalkan
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Riwayat Booking --}}
    <section class="mb-10">
        <div class="mb-4 flex items-end justify-between">
            <div>
                <h2 class="font-display text-lg font-semibold text-white">Riwayat Rental</h2>
                <p class="mt-0.5 text-xs text-slate-500">5 pesanan terakhir Anda</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
            @if ($pastBookings->isEmpty())
                <div class="px-6 py-12 text-center">
                    <i data-lucide="history" class="w-8 h-8 mx-auto text-slate-600 mb-2"></i>
                    <p class="text-sm text-slate-500">Belum ada riwayat rental</p>
                </div>
            @else
                {{-- Table Desktop --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-white/[0.07] text-[10px] font-bold text-slate-500 uppercase tracking-[0.15em]">
                                <th class="px-6 py-3.5">Mobil</th>
                                <th class="px-6 py-3.5">Tanggal</th>
                                <th class="px-6 py-3.5">Durasi</th>
                                <th class="px-6 py-3.5">Total</th>
                                <th class="px-6 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            @foreach ($pastBookings as $booking)
                                @php
                                    $pastBadge = [
                                        'completed' => ['Selesai', 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20'],
                                        'cancelled' => ['Dibatalkan', 'bg-rose-400/10 text-rose-300 border-rose-400/20'],
                                    ][$booking->booking_status] ?? [$booking->booking_status, 'bg-white/5 text-slate-400 border-white/10'];
                                @endphp
                                <tr class="transition-colors duration-150 hover:bg-white/[0.02]">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                                                <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover">
                                            </div>
                                            <div>
                                                <a href="{{ route('customer.rentals.show', $booking) }}" class="text-sm font-semibold text-white hover:text-brand-300 transition-colors">{{ $booking->car->name }}</a>
                                                <p class="text-[10px] text-slate-500 font-mono">{{ $booking->car->plate_number }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-400">
                                        {{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-400">{{ $booking->total_days }} hari</td>
                                    <td class="px-6 py-4 text-xs font-display font-semibold text-slate-200">
                                        Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border {{ $pastBadge[1] }}">{{ $pastBadge[0] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Cards Mobile --}}
                <div class="sm:hidden divide-y divide-white/[0.05]">
                    @foreach ($pastBookings as $booking)
                        @php
                            $pastBadge = [
                                'completed' => ['Selesai', 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20'],
                                'cancelled' => ['Dibatalkan', 'bg-rose-400/10 text-rose-300 border-rose-400/20'],
                            ][$booking->booking_status] ?? [$booking->booking_status, 'bg-white/5 text-slate-400 border-white/10'];
                        @endphp
                        <a href="{{ route('customer.rentals.show', $booking) }}" class="flex items-center gap-3 px-5 py-4 transition-colors hover:bg-white/[0.02]">
                            <div class="w-10 h-10 rounded-lg bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                                <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-white truncate">{{ $booking->car->name }}</p>
                                <p class="text-[10px] text-slate-500">{{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }} · {{ $booking->total_days }} hari</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-xs font-display font-semibold text-slate-200">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                <span class="text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full border {{ $pastBadge[1] }}">{{ $pastBadge[0] }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Ulasan dan Rating --}}
    @php
        $topReviews = $reviews ?? \App\Models\Review::with(['user', 'car'])
            ->orderByDesc('rating')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(10)
            ->get();
    @endphp

    <section>
        <div class="mb-4 flex items-end justify-between">
            <div>
                <h2 class="font-display text-lg font-semibold text-white">Ulasan Pelanggan</h2>
                <p class="mt-0.5 text-xs text-slate-500">Rating terbaik & terbaru di posisi teratas</p>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-300 bg-brand-500/10 border border-brand-500/20 px-2.5 py-1 rounded-full">
                {{ $topReviews->count() }} ulasan
            </span>
        </div>

        <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
            <div class="divide-y divide-white/[0.05]">
                @forelse ($topReviews as $review)
                    @php
                        $reviewerName = $review->user->name ?? 'Customer';
                        $initial = strtoupper(mb_substr($reviewerName, 0, 1));
                        $carName = trim(($review->car->brand ?? '') . ' ' . ($review->car->name ?? 'Mobil'));
                    @endphp

                    <div class="px-5 py-5 sm:px-6 transition-colors duration-150 hover:bg-white/[0.02]">
                        <div class="flex items-center gap-3">
                            @if (!empty($review->user->avatar))
                                <img src="{{ asset('storage/' . $review->user->avatar) }}" alt="{{ $reviewerName }}" class="w-9 h-9 rounded-full object-cover border border-white/10 shrink-0">
                            @else
                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ $initial }}
                                </div>
                            @endif
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-sm">
                                <span class="font-bold text-white">{{ $reviewerName }}</span>
                                <span class="text-slate-600">·</span>
                                <span class="text-xs font-semibold text-brand-300">{{ $carName }}</span>
                            </div>
                        </div>

                        <div class="mt-2.5 flex items-center gap-3">
                            <div class="flex items-center text-sm tracking-wide leading-none">
                                <span class="text-amber-400">{{ str_repeat('★', (int) $review->rating) }}</span>
                                <span class="text-slate-700">{{ str_repeat('★', max(0, 5 - (int) $review->rating)) }}</span>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">
                                {{ $review->created_at ? $review->created_at->format('d/m/Y') : '-' }}
                            </span>
                        </div>

                        @if ($review->comment)
                            <p class="mt-2.5 text-sm text-slate-300 leading-relaxed">{{ $review->comment }}</p>
                        @else
                            <p class="mt-2 text-xs text-slate-600 italic">Tidak ada komentar tertulis.</p>
                        @endif
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <i data-lucide="message-square" class="w-8 h-8 mx-auto text-slate-600 mb-2"></i>
                        <p class="text-sm text-slate-500">Belum ada ulasan dari customer.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
