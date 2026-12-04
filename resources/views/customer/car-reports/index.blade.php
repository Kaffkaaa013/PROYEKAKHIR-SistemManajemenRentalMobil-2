@extends('layouts.dashboard')

@section('title', 'Laporan Masalah Mobil')
@section('page-title', 'Laporan Masalah Mobil')

@section('content')
    <div class="mb-8">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Laporan Masalah Mobil</h1>
        <p class="mt-1 text-sm text-slate-400">Laporkan kerusakan atau kebutuhan servis pada unit yang Anda sewa. Mobil otomatis disembunyikan dari customer lain sampai ditangani Admin.</p>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/[0.07] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/[0.07] text-[10px] uppercase text-slate-500 font-bold tracking-[0.15em]">
                    <tr>
                        <th class="px-5 py-3.5">Mobil</th>
                        <th class="px-5 py-3.5">Periode Sewa</th>
                        <th class="px-5 py-3.5">Status Sewa</th>
                        <th class="px-5 py-3.5">Laporan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.05]">
                    @forelse($bookings as $booking)
                        @php($report = $openReports->get($booking->car_id))
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5">
                                <div class="font-display font-semibold text-white">{{ $booking->car->brand ?? '—' }} {{ $booking->car->name ?? '—' }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">#{{ $booking->id }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-400 whitespace-nowrap">
                                {{ $booking->start_date?->format('d M Y') }} – {{ $booking->end_date?->format('d M Y') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border {{ $booking->booking_status === 'ongoing' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' }}">
                                    {{ $booking->booking_status === 'ongoing' ? 'Berlangsung' : 'Selesai' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($report)
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border bg-sky-400/10 text-sky-300 border-sky-400/20">
                                        Diproses
                                    </span>
                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ \App\Models\CarReport::ISSUE_TYPES[$report->issue_type] ?? $report->issue_type }} · {{ $report->created_at->format('d M Y') }}
                                    </div>
                                @else
                                    <span class="text-xs text-slate-600">Belum ada laporan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('customer.rentals.report-issue', $booking) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-lg transition-colors {{ $report ? 'border border-white/15 text-slate-400 hover:bg-white/5' : 'bg-amber-500 hover:bg-amber-400 text-ink-950' }}">
                                    <i data-lucide="{{ $report ? 'eye' : 'alert-triangle' }}" class="w-3.5 h-3.5"></i>
                                    {{ $report ? 'Detail' : 'Laporkan' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada booking yang bisa dilaporkan. Laporan masalah hanya tersedia untuk mobil yang sedang/selesai disewa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
