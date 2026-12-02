@extends('layouts.dashboard')

@section('title', 'Booking')
@section('page-title', 'Booking')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Booking</h1>
            <p class="mt-1 text-sm text-slate-400">Kelola sewa, serah terima, dan pengembalian</p>
        </div>
        <a href="{{ route('admin.rentals.create') }}" class="inline-flex w-fit items-center gap-1.5 px-4 py-2 bg-white text-ink-950 text-sm font-semibold rounded-lg hover:bg-brand-300 transition-colors">
            <i data-lucide="plus" class="w-4 h-4"></i>Buat booking
        </a>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.rentals.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex gap-1 rounded-lg border border-white/[0.08] bg-ink-850 p-1">
            <a href="{{ route('admin.rentals.index', array_filter(['search' => $search, 'date' => $date])) }}" class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ !$status ? 'bg-white/10 text-white' : 'text-slate-400 hover:text-slate-200' }}">Semua</a>
            @foreach (['pending' => 'Pending', 'confirmed' => 'Dikonfirmasi', 'ongoing' => 'Berjalan', 'completed' => 'Selesai', 'cancelled' => 'Batal'] as $st => $label)
                <a href="{{ route('admin.rentals.index', array_filter(['status' => $st, 'search' => $search, 'date' => $date])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ $status === $st ? 'bg-white/10 text-white' : 'text-slate-400 hover:text-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, HP, atau mobil..."
               class="px-3 py-2 rounded-lg bg-ink-800 border border-white/10 text-xs text-slate-200 placeholder-slate-600 w-56 focus:border-brand-400 focus:outline-none">
        <input type="date" name="date" value="{{ $date }}" title="Booking aktif pada tanggal ini"
               class="px-3 py-2 rounded-lg bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
        <button type="submit" class="px-3.5 py-2 bg-white text-ink-950 text-xs font-bold rounded-lg hover:bg-brand-300 transition-colors cursor-pointer">Filter</button>
        @if ($search || $date)
            <a href="{{ route('admin.rentals.index', $status ? ['status' => $status] : []) }}" class="text-xs font-medium text-slate-500 hover:text-slate-300 transition-colors">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-white/[0.06] text-xs text-slate-500">
                        <th class="px-5 py-3 font-medium">Booking / Customer</th>
                        <th class="px-5 py-3 font-medium">Mobil</th>
                        <th class="px-5 py-3 font-medium">Jadwal</th>
                        <th class="px-5 py-3 font-medium">Total</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.04] text-sm">
                    @forelse ($bookings as $booking)
                        @php
                            $statusDot = [
                                'pending' => 'bg-amber-400',
                                'confirmed' => 'bg-brand-400',
                                'ongoing' => 'bg-indigo-400',
                                'completed' => 'bg-emerald-400',
                                'cancelled' => 'bg-rose-400',
                            ][$booking->booking_status] ?? 'bg-slate-500';
                            $statusLabel = [
                                'pending' => 'Pending',
                                'confirmed' => 'Dikonfirmasi',
                                'ongoing' => 'Berjalan',
                                'completed' => 'Selesai',
                                'cancelled' => 'Batal',
                            ][$booking->booking_status] ?? $booking->booking_status;
                        @endphp
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.rentals.show', $booking) }}" class="font-medium text-white hover:text-brand-300 transition-colors">#{{ $booking->id }} · {{ $booking->user->name }}</a>
                                <p class="text-[11px] text-slate-600 mt-0.5">{{ $booking->user->phone }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-sm text-slate-200">{{ $booking->car->brand }} {{ $booking->car->name }}</p>
                                <p class="text-[11px] font-mono text-slate-600">{{ $booking->car->plate_number }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-400">
                                <p class="text-slate-300">{{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }}</p>
                                <p class="text-slate-600">{{ $booking->total_days }} hari</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-medium text-slate-200 tabular-nums">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                @if ($booking->carReturn && $booking->carReturn->late_fee > 0)
                                    <span class="block text-[11px] text-rose-300/90">+ denda Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-300">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.rentals.show', $booking) }}" class="inline-block px-3 py-1.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-medium rounded-lg transition-colors">
                                    Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada data booking.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3.5 border-t border-white/[0.06]">
            {{ $bookings->withQueryString()->links() }}
        </div>
    </div>
@endsection
