@extends('layouts.dashboard')

@section('title', 'Denda')
@section('page-title', 'Denda')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Denda &amp; pelunasan</h1>
        <p class="mt-1 text-sm text-slate-400">Rincian denda keterlambatan/kerusakan — unggah bukti untuk diverifikasi petugas</p>
    </div>

    @if ($errors->any())
        <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    @forelse ($bookings as $booking)
        @php $ret = $booking->carReturn; @endphp
        <div class="rounded-xl border border-white/[0.06] bg-ink-850 p-5 mb-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div class="min-w-0">
                    <a href="{{ route('customer.rentals.show', $booking) }}" class="text-sm font-medium text-white hover:text-brand-300 transition-colors truncate">
                        Booking #{{ $booking->id }} <span class="text-slate-600">·</span> {{ $booking->car->brand }} {{ $booking->car->name }}
                    </a>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $booking->start_date->format('d M Y H:i') }} → {{ $booking->end_date->format('d M Y H:i') }}</p>
                </div>
                @php
                    $fineDot = [
                        'paid' => 'bg-emerald-400',
                        'waiting' => 'bg-amber-400',
                        'unpaid' => 'bg-rose-400',
                    ][$ret->fine_status] ?? 'bg-slate-500';
                    $fineLabel = ['unpaid' => 'Belum dibayar', 'waiting' => 'Menunggu verifikasi', 'paid' => 'Lunas', 'none' => '—'][$ret->fine_status];
                @endphp
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-300 shrink-0">
                    <span class="h-1.5 w-1.5 rounded-full {{ $fineDot }}"></span>{{ $fineLabel }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-slate-500 block mb-0.5">Keterlambatan ({{ $ret->late_days }} hari)</span>
                    <span class="font-medium text-slate-200 tabular-nums">Rp {{ number_format($ret->late_fee, 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block mb-0.5">Kerusakan</span>
                    <span class="font-medium text-slate-200 tabular-nums">Rp {{ number_format($ret->denda_kerusakan, 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block mb-0.5">Sisa tagihan</span>
                    <span class="font-semibold text-rose-300 tabular-nums">Rp {{ number_format($ret->fine_amount_due > 0 ? $ret->fine_amount_due : ($ret->fine_status === 'unpaid' ? $ret->total_fine : 0), 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block mb-0.5">Dibayar pada</span>
                    <span class="font-medium text-slate-200">{{ $ret->fine_paid_at ? $ret->fine_paid_at->format('d M Y H:i') : '—' }}</span>
                </div>
            </div>
            @if ($ret->condition_description)
                <p class="mt-3 text-xs text-slate-400"><span class="text-slate-500">Catatan pemeriksaan:</span> {{ $ret->condition_description }}</p>
            @endif

            @if ($ret->fine_status === 'unpaid')
                <div class="mt-4 pt-4 border-t border-white/[0.06] grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="p-3.5 rounded-lg bg-brand-500/10 border border-brand-500/20 text-xs text-slate-300 space-y-1">
                        <p class="font-semibold text-brand-200 text-[11px]">Info pembayaran</p>
                        <p class="whitespace-pre-line">{{ $bankInfo }}</p>
                        <img src="{{ $qrisUrl }}" alt="QRIS" class="mt-2 w-28 h-28 object-contain bg-white rounded-lg p-1.5">
                    </div>
                    <form action="{{ route('customer.fines.store', $booking) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1.5">Metode pembayaran</label>
                            <select name="fine_payment_method" required class="w-full px-3 py-2 bg-ink-800 border border-white/10 rounded-lg text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="E-Wallet">E-Wallet / QRIS</option>
                                <option value="Tunai">Tunai</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1.5">Bukti pembayaran denda *</label>
                            <input type="file" name="fine_proof_image" accept="image/*" required
                                class="w-full px-2.5 py-2 bg-ink-800 border border-white/10 rounded-lg text-xs text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white/10 file:text-slate-200">
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-lg cursor-pointer transition-colors">Kirim bukti pelunasan</button>
                    </form>
                </div>
            @elseif ($ret->fine_status === 'waiting')
                <div class="mt-4 pt-4 border-t border-white/[0.06] flex items-center gap-4">
                    @if ($ret->fine_proof_image)
                        <a href="{{ \App\Services\PublicStorageService::url($ret->fine_proof_image) }}" target="_blank" class="shrink-0">
                            <img src="{{ \App\Services\PublicStorageService::url($ret->fine_proof_image) }}" alt="Bukti" class="w-20 h-20 object-cover rounded-lg border border-white/[0.08] hover:opacity-90 transition-opacity">
                        </a>
                    @endif
                    <p class="text-xs text-amber-200/90">Bukti pelunasan sudah dikirim dan sedang diperiksa petugas.</p>
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-xl border border-white/[0.06] bg-ink-850 p-10 text-center">
            <p class="text-sm font-medium text-slate-300">Tidak ada denda</p>
            <p class="mt-1 text-xs text-slate-500">Anda tidak memiliki denda. Terima kasih telah mengembalikan mobil tepat waktu.</p>
        </div>
    @endforelse
@endsection
