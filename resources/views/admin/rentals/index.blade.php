@extends('layouts.dashboard')

@section('title', 'Kelola Booking & Pengembalian')
@section('page-title', 'Booking & Pengembalian')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Operasional</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Booking & Pengembalian</h1>
            <p class="mt-2 text-sm text-slate-400">Kelola seluruh transaksi sewa, serah terima, dan pencatatan pengembalian.</p>
        </div>
        <a href="{{ route('admin.rentals.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-ink-950 text-xs font-bold rounded-xl hover:bg-brand-300 transition-colors">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Buat Booking</span>
        </a>
    </div>

    {{-- Filter Status --}}
    <div class="flex flex-wrap gap-2 mb-5">
        <a href="{{ route('admin.rentals.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ !$status ? 'bg-white text-ink-950' : 'border border-white/10 text-slate-400 hover:text-slate-200 hover:border-white/20' }}">Semua</a>
        @foreach (['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'] as $st)
            <a href="{{ route('admin.rentals.index', ['status' => $st]) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider transition-colors {{ $status === $st ? 'bg-brand-600 text-white' : 'border border-white/10 text-slate-400 hover:text-slate-200 hover:border-white/20' }}">
                {{ $st }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-white/[0.07] text-[10px] font-bold text-slate-500 uppercase tracking-[0.15em]">
                        <th class="px-6 py-3.5">ID / Customer</th>
                        <th class="px-6 py-3.5">Mobil</th>
                        <th class="px-6 py-3.5">Jadwal Sewa</th>
                        <th class="px-6 py-3.5">Total Biaya</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.05] text-sm">
                    @forelse ($bookings as $booking)
                        @php
                            $statusMap = [
                                'pending' => 'bg-amber-400/10 text-amber-300 border-amber-400/20',
                                'confirmed' => 'bg-brand-400/10 text-brand-300 border-brand-400/20',
                                'ongoing' => 'bg-indigo-400/10 text-indigo-300 border-indigo-400/20',
                                'completed' => 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20',
                                'cancelled' => 'bg-rose-400/10 text-rose-300 border-rose-400/20',
                            ];
                        @endphp
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-6 py-4">
                                <p class="font-display font-semibold text-white text-sm">#{{ $booking->id }} · {{ $booking->user->name }}</p>
                                <p class="text-xs text-slate-500">{{ $booking->user->phone }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-200 text-xs">{{ $booking->car->brand }} {{ $booking->car->name }}</p>
                                <p class="text-[11px] font-mono text-slate-500">{{ $booking->car->plate_number }}</p>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-400">
                                <p class="font-semibold text-slate-300">{{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}</p>
                                <p class="text-slate-500">{{ $booking->total_days }} hari</p>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <p class="font-display font-bold text-slate-200">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                @if ($booking->carReturn && $booking->carReturn->late_fee > 0)
                                    <span class="block text-[10px] text-rose-300">+ Denda Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border {{ $statusMap[$booking->booking_status] ?? 'bg-white/5 text-slate-400 border-white/10' }}">
                                    {{ $booking->booking_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.rentals.show', $booking) }}" class="inline-block px-3.5 py-1.5 border border-white/15 text-slate-200 hover:bg-white/10 text-xs font-bold rounded-lg transition-colors">
                                    Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada data booking.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-white/[0.07]">
            {{ $bookings->withQueryString()->links() }}
        </div>
    </div>
@endsection
