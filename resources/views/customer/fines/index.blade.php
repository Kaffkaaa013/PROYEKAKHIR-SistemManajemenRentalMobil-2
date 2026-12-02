@extends('layouts.dashboard')

@section('title', 'Denda & Pelunasan')
@section('page-title', 'Denda')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Keuangan</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Denda & Pelunasan</h1>
        <p class="mt-2 text-sm text-slate-400">Rincian denda keterlambatan/kerusakan dari pengembalian mobil. Unggah bukti untuk diverifikasi petugas.</p>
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
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 mb-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
                <div>
                    <a href="{{ route('customer.rentals.show', $booking) }}" class="font-display text-sm font-semibold text-white hover:text-brand-300 transition-colors">
                        Booking #{{ $booking->id }} <span class="text-slate-500">·</span> {{ $booking->car->brand }} {{ $booking->car->name }}
                    </a>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $booking->start_date->format('d M Y H:i') }} → {{ $booking->end_date->format('d M Y H:i') }}</p>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full border w-fit
                    {{ $ret->fine_status === 'paid' ? 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' : ($ret->fine_status === 'waiting' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : 'bg-rose-400/10 text-rose-300 border-rose-400/20') }}">
                    {{ ['unpaid' => 'Belum Dibayar', 'waiting' => 'Menunggu Verifikasi', 'paid' => 'Lunas', 'none' => '-'][$ret->fine_status] }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Keterlambatan ({{ $ret->late_days }} hari)</span>
                    <span class="font-semibold text-slate-200">Rp {{ number_format($ret->late_fee, 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Kerusakan</span>
                    <span class="font-semibold text-slate-200">Rp {{ number_format($ret->denda_kerusakan, 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Sisa Tagihan</span>
                    <span class="font-display font-bold text-rose-300 text-sm">Rp {{ number_format($ret->fine_amount_due > 0 ? $ret->fine_amount_due : ($ret->fine_status === 'unpaid' ? $ret->total_fine : 0), 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Dibayar Pada</span>
                    <span class="font-semibold text-slate-200">{{ $ret->fine_paid_at ? $ret->fine_paid_at->format('d M Y H:i') : '-' }}</span>
                </div>
            </div>
            @if ($ret->condition_description)
                <p class="mt-4 text-xs text-slate-400"><strong class="text-slate-300">Catatan pemeriksaan:</strong> {{ $ret->condition_description }}</p>
            @endif

            @if ($ret->fine_status === 'unpaid')
                <div class="mt-5 pt-5 border-t border-white/[0.07] grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="p-3.5 rounded-xl bg-brand-500/10 border border-brand-500/20 text-xs text-slate-300 space-y-1">
                        <p class="font-bold text-brand-200 text-[10px] uppercase tracking-wider">Info Pembayaran</p>
                        <p class="whitespace-pre-line">{{ $bankInfo }}</p>
                        <img src="{{ $qrisUrl }}" alt="QRIS" class="mt-2 w-28 h-28 object-contain bg-white rounded-lg p-1.5">
                    </div>
                    <form action="{{ route('customer.fines.store', $booking) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Metode Pembayaran</label>
                            <select name="fine_payment_method" required class="w-full px-3 py-2.5 bg-ink-800 border border-white/10 rounded-xl text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="E-Wallet">E-Wallet / QRIS</option>
                                <option value="Tunai">Tunai</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Bukti Pembayaran Denda *</label>
                            <input type="file" name="fine_proof_image" accept="image/*" required
                                class="w-full px-2.5 py-2.5 bg-ink-800 border border-white/10 rounded-xl text-xs text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-brand-600 file:text-white hover:file:bg-brand-500">
                        </div>
                        <button type="submit" class="w-full py-3 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-xl cursor-pointer transition-colors">Kirim Bukti Pelunasan</button>
                    </form>
                </div>
            @elseif ($ret->fine_status === 'waiting')
                <div class="mt-5 pt-5 border-t border-white/[0.07] flex items-center gap-4">
                    @if ($ret->fine_proof_image)
                        <a href="{{ \App\Services\PublicStorageService::url($ret->fine_proof_image) }}" target="_blank" class="shrink-0">
                            <img src="{{ \App\Services\PublicStorageService::url($ret->fine_proof_image) }}" alt="Bukti" class="w-24 h-24 object-cover rounded-xl border border-white/[0.08] hover:opacity-90 transition-opacity">
                        </a>
                    @endif
                    <p class="text-xs text-amber-200">Bukti pelunasan sudah dikirim dan sedang diperiksa petugas.</p>
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-10 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl border border-white/[0.08] bg-ink-800">
                <i data-lucide="check-circle" class="w-6 h-6 text-emerald-300"></i>
            </div>
            <p class="font-display font-semibold text-white">Tidak ada denda</p>
            <p class="mt-1 text-xs text-slate-500">Anda tidak memiliki denda. Terima kasih telah mengembalikan mobil tepat waktu!</p>
        </div>
    @endforelse
@endsection
