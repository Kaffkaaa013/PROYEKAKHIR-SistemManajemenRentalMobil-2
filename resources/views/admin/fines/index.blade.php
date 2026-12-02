@extends('layouts.dashboard')

@section('title', 'Denda')
@section('page-title', 'Denda')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Pelunasan denda</h1>
        <p class="mt-1 text-sm text-slate-400">Verifikasi pembayaran denda keterlambatan &amp; kerusakan</p>
    </div>

    <form method="GET" action="{{ route('admin.fines.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex gap-1 rounded-lg border border-white/[0.08] bg-ink-850 p-1">
            @foreach (['waiting' => 'Menunggu verifikasi', 'unpaid' => 'Belum dibayar', 'paid' => 'Lunas', 'all' => 'Semua'] as $value => $label)
                <a href="{{ route('admin.fines.index', array_filter(['status' => $value, 'search' => $search])) }}" class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ $status === $value ? 'bg-white/10 text-white' : 'text-slate-400 hover:text-slate-200' }}">{{ $label }}</a>
            @endforeach
        </div>
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, peminjam, atau mobil..."
               class="px-3 py-2 rounded-lg bg-ink-800 border border-white/10 text-xs text-slate-200 placeholder-slate-600 w-56 focus:border-brand-400 focus:outline-none">
        <button type="submit" class="px-3.5 py-2 bg-white text-ink-950 text-xs font-bold rounded-lg hover:bg-brand-300 transition-colors cursor-pointer">Cari</button>
        @if ($search)
            <a href="{{ route('admin.fines.index', ['status' => $status]) }}" class="text-xs font-medium text-slate-500 hover:text-slate-300 transition-colors">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-white/[0.06] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-white/[0.06] text-xs text-slate-500">
                    <tr>
                        <th class="text-left px-5 py-3 font-medium">Booking</th>
                        <th class="text-left px-5 py-3 font-medium">Customer</th>
                        <th class="text-right px-5 py-3 font-medium">Telat</th>
                        <th class="text-right px-5 py-3 font-medium">Kerusakan</th>
                        <th class="text-right px-5 py-3 font-medium">Total</th>
                        <th class="text-left px-5 py-3 font-medium">Bukti</th>
                        <th class="text-left px-5 py-3 font-medium">Status</th>
                        <th class="text-right px-5 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.04]">
                    @forelse ($fines as $fine)
                        @php
                            $statusDot = [
                                'paid' => 'bg-emerald-400',
                                'waiting' => 'bg-amber-400',
                                'unpaid' => 'bg-rose-400',
                            ][$fine->fine_status] ?? 'bg-slate-500';
                            $statusLabel = ['unpaid' => 'Belum dibayar', 'waiting' => 'Menunggu', 'paid' => 'Lunas'][$fine->fine_status] ?? $fine->fine_status;
                        @endphp
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.rentals.show', $fine->booking) }}" class="font-medium text-white hover:text-brand-300 transition-colors">#{{ $fine->booking_id }}</a>
                                <div class="text-[11px] text-slate-600 mt-0.5">{{ $fine->booking->car->brand }} {{ $fine->booking->car->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-300">{{ $fine->booking->user->name }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-400 tabular-nums">Rp {{ number_format($fine->late_fee, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-400 tabular-nums">Rp {{ number_format($fine->denda_kerusakan, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right font-medium text-rose-300 tabular-nums">Rp {{ number_format($fine->total_fine, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5">
                                @if ($fine->fine_proof_image)
                                    <a href="{{ \App\Services\PublicStorageService::url($fine->fine_proof_image) }}" target="_blank" class="text-brand-300 hover:text-brand-200 font-medium text-xs transition-colors">Lihat</a>
                                    <span class="text-[11px] text-slate-600">({{ $fine->fine_payment_method }})</span>
                                @else
                                    <span class="text-xs text-slate-600">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-300">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($fine->fine_status !== 'paid')
                                    <form action="{{ route('admin.fines.verify', $fine) }}" method="POST" class="inline">
                                        @csrf
                                        <button class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-lg transition-colors cursor-pointer">{{ $fine->fine_status === 'waiting' ? 'Verifikasi' : 'Tandai lunas' }}</button>
                                    </form>
                                @endif
                                @if ($fine->fine_status === 'waiting')
                                    <form action="{{ route('admin.fines.reject', $fine) }}" method="POST" class="inline">
                                        @csrf
                                        <button class="px-3 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-semibold rounded-lg transition-colors cursor-pointer">Tolak</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada data denda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $fines->links() }}</div>
@endsection
