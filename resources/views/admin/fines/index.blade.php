@extends('layouts.dashboard')

@section('title', 'Pelunasan Denda')
@section('page-title', 'Denda')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Keuangan</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Pelunasan Denda</h1>
        <p class="mt-2 text-sm text-slate-400">Verifikasi bukti pembayaran denda keterlambatan/kerusakan dari customer.</p>
    </div>

    <div class="mb-5 flex flex-wrap gap-2">
        @foreach (['waiting' => 'Menunggu Verifikasi', 'unpaid' => 'Belum Dibayar', 'paid' => 'Lunas', 'all' => 'Semua'] as $value => $label)
            <a href="{{ route('admin.fines.index', ['status' => $value]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ $status === $value ? 'bg-brand-600 text-white' : 'border border-white/10 text-slate-400 hover:text-slate-200 hover:border-white/20' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="border-b border-white/[0.07] text-slate-500 uppercase tracking-[0.15em] text-[10px] font-bold">
                    <tr>
                        <th class="text-left px-5 py-3.5">Booking</th>
                        <th class="text-left px-5 py-3.5">Customer</th>
                        <th class="text-right px-5 py-3.5">Telat</th>
                        <th class="text-right px-5 py-3.5">Kerusakan</th>
                        <th class="text-right px-5 py-3.5">Total</th>
                        <th class="text-left px-5 py-3.5">Bukti</th>
                        <th class="text-left px-5 py-3.5">Status</th>
                        <th class="text-right px-5 py-3.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.05]">
                    @forelse ($fines as $fine)
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.rentals.show', $fine->booking) }}" class="font-display font-semibold text-brand-300 hover:text-brand-200">#{{ $fine->booking_id }}</a>
                                <div class="text-slate-500">{{ $fine->booking->car->brand }} {{ $fine->booking->car->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-300">{{ $fine->booking->user->name }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-300">Rp {{ number_format($fine->late_fee, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-300">Rp {{ number_format($fine->denda_kerusakan, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right font-display font-bold text-rose-300">Rp {{ number_format($fine->total_fine, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5">
                                @if ($fine->fine_proof_image)
                                    <a href="{{ \App\Services\PublicStorageService::url($fine->fine_proof_image) }}" target="_blank" class="text-brand-300 hover:text-brand-200 font-semibold">Lihat</a>
                                    <span class="text-slate-500">({{ $fine->fine_payment_method }})</span>
                                @else
                                    <span class="text-slate-600">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border
                                    {{ $fine->fine_status === 'paid' ? 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' : ($fine->fine_status === 'waiting' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : 'bg-rose-400/10 text-rose-300 border-rose-400/20') }}">
                                    {{ ['unpaid' => 'Belum Dibayar', 'waiting' => 'Menunggu', 'paid' => 'Lunas'][$fine->fine_status] ?? $fine->fine_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($fine->fine_status !== 'paid')
                                    <form action="{{ route('admin.fines.verify', $fine) }}" method="POST" class="inline">
                                        @csrf
                                        <button class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-lg transition-colors cursor-pointer">{{ $fine->fine_status === 'waiting' ? 'Verifikasi' : 'Tandai Lunas (Tunai)' }}</button>
                                    </form>
                                @endif
                                @if ($fine->fine_status === 'waiting')
                                    <form action="{{ route('admin.fines.reject', $fine) }}" method="POST" class="inline">
                                        @csrf
                                        <button class="px-3 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 font-bold rounded-lg transition-colors cursor-pointer">Tolak</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">Tidak ada data denda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $fines->links() }}</div>
@endsection
