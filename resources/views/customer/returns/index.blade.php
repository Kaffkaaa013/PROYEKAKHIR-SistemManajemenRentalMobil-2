@extends('layouts.dashboard')

@section('title', 'Pengembalian Mobil')
@section('page-title', 'Pengembalian Mobil')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Operasional</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Pengembalian Mobil</h1>
        <p class="mt-2 text-sm text-slate-400">Pantau batas pengembalian, kondisi unit, dan denda keterlambatan.</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
        @if ($bookings->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-white/[0.08] bg-ink-800">
                    <i data-lucide="car" class="w-6 h-6 text-slate-500"></i>
                </div>
                <p class="font-display font-semibold text-white">Belum ada pengembalian</p>
                <p class="mt-1 text-xs text-slate-500">Data muncul setelah Anda menyewa mobil.</p>
            </div>
        @else
            <div class="divide-y divide-white/[0.05]">
                @foreach ($bookings as $booking)
                    <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors hover:bg-white/[0.02]">
                        <div class="flex items-center gap-4">
                            <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-16 h-12 rounded-xl object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                            <div>
                                <p class="text-sm font-display font-semibold text-white">{{ $booking->car->brand }} {{ $booking->car->name }} <span class="text-slate-500 font-mono text-xs">({{ $booking->car->plate_number }})</span></p>
                                <p class="text-xs text-slate-500 mt-0.5">Batas Kembali: <strong class="text-slate-300">{{ $booking->end_date->format('d M Y') }}</strong></p>
                                @if ($booking->carReturn && $booking->carReturn->condition_description)
                                    <p class="text-xs text-slate-400 mt-1">{{ $booking->carReturn->condition_description }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            @if ($booking->carReturn && $booking->carReturn->return_status === 'completed')
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border bg-emerald-400/10 text-emerald-300 border-emerald-400/20">Sudah Dikembalikan</span>
                                <p class="text-xs font-bold mt-1.5 {{ $booking->carReturn->late_fee > 0 ? 'text-rose-300' : 'text-slate-400' }}">
                                    Denda: Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}
                                </p>
                            @else
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border bg-indigo-400/10 text-indigo-300 border-indigo-400/20">Sedang Disewa</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
