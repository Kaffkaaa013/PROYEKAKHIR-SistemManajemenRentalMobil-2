@extends('layouts.dashboard')

@section('title', 'Pembayaran Sewa')
@section('page-title', 'Pembayaran Sewa #' . $booking->id)

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Pembayaran</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Pembayaran Sewa #{{ $booking->id }}</h1>
        <p class="mt-2 text-sm text-slate-400">Transfer sesuai nominal tagihan lalu unggah bukti pembayaran.</p>
    </div>

    <div class="rounded-2xl border border-white/[0.07] bg-ink-850 overflow-hidden">
        <div class="px-6 py-5 border-b border-white/[0.07]">
            <h2 class="font-display text-base font-semibold text-white">Detail Tagihan</h2>
        </div>

        <div class="p-6 space-y-6">
            {{-- Info Rekening & Nominal --}}
            <div class="p-4 rounded-xl bg-brand-500/10 border border-brand-500/20 text-sm text-slate-300 space-y-1.5">
                <div class="flex items-center gap-2 font-bold text-brand-200">
                    <i data-lucide="landmark" class="w-4 h-4"></i>
                    <span>Rekening Tujuan Transfer</span>
                </div>
                <p class="whitespace-pre-line text-slate-200">{{ \App\Models\Setting::get('bank_info') }}</p>
                <div class="pt-3 mt-1 border-t border-brand-500/20 flex justify-between items-center">
                    <span class="font-medium text-slate-400">Total Tagihan</span>
                    <span class="font-display text-xl font-bold text-brand-200">Rp {{ number_format($booking->total_price ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-sm text-rose-200">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('customer.payments.store', $booking->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <div>
                    <label for="payment_method" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Metode Pembayaran</label>
                    <select name="payment_method" id="payment_method" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                        <option value="">-- Pilih Metode Pembayaran --</option>
                        <option value="Transfer Bank" {{ old('payment_method') === 'Transfer Bank' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="QRIS / E-Wallet" {{ old('payment_method') === 'QRIS / E-Wallet' ? 'selected' : '' }}>QRIS / E-Wallet</option>
                    </select>
                </div>

                {{-- Kotak Kode QRIS --}}
                <div id="qrisBox" class="hidden p-5 rounded-xl bg-ink-800 border border-white/[0.08] text-center space-y-3">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-500/15 text-brand-200 text-[10px] font-bold uppercase tracking-wider">
                        <i data-lucide="qr-code" class="w-3.5 h-3.5"></i>
                        <span>Scan QRIS</span>
                    </div>
                    <div class="flex justify-center">
                        <img src="{{ \App\Models\Setting::qrisUrl() }}"
                             alt="QRIS Pembayaran"
                             class="w-60 max-w-full rounded-xl bg-white p-2">
                    </div>
                    <p class="text-xs text-slate-400">
                        Scan kode QR di atas menggunakan <strong>GoPay, OVO, DANA, ShopeePay,</strong> atau <strong>Mobile Banking</strong> sebesar
                        <strong class="text-slate-200">Rp {{ number_format($booking->total_price ?? 0, 0, ',', '.') }}</strong>.
                    </p>
                </div>

                <div>
                    <label for="proof_image" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                        Bukti Pembayaran <span class="text-slate-500 font-normal normal-case">(JPG, PNG, WEBP, PDF — Maks. 1 GB)</span>
                    </label>
                    <input type="file" name="proof_image" id="proof_image" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:bg-brand-600 file:text-white hover:file:bg-brand-500">
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold transition-colors cursor-pointer">
                        Kirim Bukti Pembayaran
                    </button>
                    <a href="{{ route('customer.payments.index') }}" class="px-5 py-2.5 rounded-xl border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold transition-colors">
                        Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const paymentSelect = document.getElementById('payment_method');
        const qrisBox = document.getElementById('qrisBox');

        function toggleQris() {
            if (paymentSelect.value === 'QRIS / E-Wallet') {
                qrisBox.classList.remove('hidden');
            } else {
                qrisBox.classList.add('hidden');
            }
        }

        paymentSelect.addEventListener('change', toggleQris);
        toggleQris();
    });
</script>
@endpush
