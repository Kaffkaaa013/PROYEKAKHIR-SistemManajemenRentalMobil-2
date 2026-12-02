@extends('layouts.dashboard')

@section('title', 'Verifikasi Pembayaran')
@section('page-title', 'Verifikasi Pembayaran')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Keuangan</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Verifikasi Pembayaran</h1>
        <p class="mt-2 text-sm text-slate-400">Periksa bukti transfer dan konfirmasi pembayaran agar booking siap diserahkan.</p>
    </div>

    <div class="flex flex-wrap gap-2 mb-5">
        <a href="{{ route('admin.payments.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ !$status ? 'bg-white text-ink-950' : 'border border-white/10 text-slate-400 hover:text-slate-200 hover:border-white/20' }}">Semua</a>
        @foreach (['pending', 'verified', 'rejected'] as $st)
            <a href="{{ route('admin.payments.index', ['status' => $st]) }}"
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
                        <th class="px-6 py-3.5">Booking & Customer</th>
                        <th class="px-6 py-3.5">Metode & Jumlah</th>
                        <th class="px-6 py-3.5">Bukti Bayar</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.05] text-sm">
                    @forelse ($payments as $payment)
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.rentals.show', $payment->booking) }}" class="font-display font-semibold text-brand-300 hover:text-brand-200">
                                    #{{ $payment->booking_id }} · {{ $payment->booking->user->name ?? '-' }}
                                </a>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $payment->booking->car->brand ?? '' }} {{ $payment->booking->car->name ?? '' }}</p>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <p class="font-display font-semibold text-slate-200">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                                <p class="text-slate-500">{{ $payment->payment_method }}</p>
                            </td>
                            <td class="px-6 py-4">
                                @if ($payment->proof_image)
                                    <a href="{{ \App\Services\PublicStorageService::url($payment->proof_image) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-300 hover:text-brand-200">
                                        <i data-lucide="image" class="w-4 h-4"></i> Lihat Bukti
                                    </a>
                                @else
                                    <span class="text-xs text-slate-500">Belum diunggah</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border
                                    {{ $payment->payment_status === 'verified' ? 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' : ($payment->payment_status === 'rejected' ? 'bg-rose-400/10 text-rose-300 border-rose-400/20' : 'bg-amber-400/10 text-amber-300 border-amber-400/20') }}">
                                    {{ $payment->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                @if ($payment->payment_status === 'pending')
                                    <form action="{{ route('admin.payments.verify', $payment) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-lg transition-colors cursor-pointer">Verify</button>
                                    </form>
                                    <form action="{{ route('admin.payments.reject', $payment) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-lg transition-colors cursor-pointer">Reject</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.rentals.show', $payment->booking) }}" class="px-3 py-1.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-lg transition-colors">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada data pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-white/[0.07]">
            {{ $payments->withQueryString()->links() }}
        </div>
    </div>
@endsection
