@extends('layouts.dashboard')

@section('title', 'Pengembalian')
@section('page-title', 'Pengembalian')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Pengembalian mobil</h1>
        <p class="mt-1 text-sm text-slate-400">Ajukan pengembalian unit kapan saja, pantau kondisi unit, dan rincian denda</p>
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
                    @php
                        $isCompleted = $booking->carReturn && $booking->carReturn->return_status === 'completed';
                        $rawNote = trim((string) ($booking->carReturn?->condition_description ?? ''));
                        $hasRequested = $rawNote !== '' && !in_array($rawNote, [
                            'Mobil diserahkan kepada penyewa dalam kondisi baik.',
                            'Mobil masih dalam masa sewa (ongoing).',
                        ], true);
                    @endphp
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors hover:bg-white/[0.02]">
                        <div class="flex items-center gap-4 min-w-0">
                            <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-16 h-12 rounded-lg object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-white truncate">
                                    {{ $booking->car->brand }} {{ $booking->car->name }}
                                    <span class="text-slate-600 font-mono text-xs">({{ $booking->car->plate_number }})</span>
                                </p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Batas kembali: <span class="text-slate-300 font-medium">{{ $booking->end_date->format('d M Y, H:i') }}</span>
                                </p>
                                @if ($rawNote !== '')
                                    <p class="text-xs text-slate-400 mt-1 truncate">{{ $rawNote }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 shrink-0 sm:justify-end">
                            @if ($isCompleted)
                                <div class="text-right">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>Sudah dikembalikan
                                    </span>
                                    <p class="text-xs font-medium mt-1 {{ $booking->carReturn->late_fee > 0 ? 'text-rose-300' : 'text-slate-500' }} tabular-nums">
                                        Denda: Rp {{ number_format($booking->carReturn->total_fine, 0, ',', '.') }}
                                    </p>
                                </div>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $hasRequested ? 'text-amber-300' : 'text-indigo-300' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $hasRequested ? 'bg-amber-400' : 'bg-indigo-400' }}"></span>
                                    {{ $hasRequested ? 'Menunggu konfirmasi Admin' : ($booking->booking_status === 'confirmed' ? 'Terkonfirmasi' : 'Sedang disewa') }}
                                </span>

                                <a href="{{ route('customer.rentals.show', $booking) }}"
                                   class="px-3 py-1.5 rounded-lg border border-white/10 hover:bg-white/5 text-xs font-semibold text-slate-300 transition-colors">
                                    Detail
                                </a>

                                <form action="{{ route('customer.rentals.request-return', $booking->id) }}" method="POST"
                                      onsubmit="return confirm('Ajukan pengembalian mobil sekarang?')">
                                    @csrf
                                    <input type="hidden" name="action" value="request_return">
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-xs font-bold text-white transition-colors cursor-pointer">
                                        Kembalikan Mobil
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection