@extends('layouts.dashboard')

@section('title', 'Pengembalian')
@section('page-title', 'Pengembalian')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Pengembalian mobil</h1>
        <p class="mt-1 text-sm text-slate-400">Batas pengembalian, kondisi unit, dan denda</p>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
        @if ($bookings->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="text-sm font-medium text-slate-300">Belum ada pengembalian</p>
                <p class="mt-1 text-xs text-slate-500">Data muncul setelah Anda menyewa mobil.</p>
            </div>
        @else
            <div class="divide-y divide-white/[0.04]">
                @foreach ($bookings as $booking)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors hover:bg-white/[0.02]">
                        <div class="flex items-center gap-4 min-w-0">
                            <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-16 h-12 rounded-lg object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-white truncate">{{ $booking->car->brand }} {{ $booking->car->name }} <span class="text-slate-600 font-mono text-xs">({{ $booking->car->plate_number }})</span></p>
                                <p class="text-xs text-slate-500 mt-0.5">Batas kembali: <span class="text-slate-300 font-medium">{{ $booking->end_date->format('d M Y') }}</span></p>
                                @if ($booking->carReturn && $booking->carReturn->condition_description)
                                    <p class="text-xs text-slate-400 mt-1 truncate">{{ $booking->carReturn->condition_description }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            @if ($booking->carReturn && $booking->carReturn->return_status === 'completed')
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>Sudah dikembalikan
                                </span>
                                <p class="text-xs font-medium mt-1.5 {{ $booking->carReturn->late_fee > 0 ? 'text-rose-300' : 'text-slate-500' }} tabular-nums">
                                    Denda: Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}
                                </p>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-400"></span>Sedang disewa
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
