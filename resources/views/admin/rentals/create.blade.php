@extends('layouts.dashboard')

@section('title', 'Buat Booking (Admin)')
@section('page-title', 'Buat Booking')

@section('content')
    <div class="mb-8">
        <a href="{{ route('admin.rentals.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Booking
        </a>
        <h1 class=" font-display text-2xl font-semibold text-white tracking-tight">Buat Booking Atas Nama Customer</h1>
    </div>

    <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-6 max-w-2xl">
        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        @php $inputCls = 'w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none'; @endphp
        <form action="{{ route('admin.rentals.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="user_id" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Customer *</label>
                <select name="user_id" id="user_id" required class="{{ $inputCls }}">
                    <option value="">-- Pilih Customer --</option>
                    @foreach ($customers as $customer)
                        @php $fine = (float) ($fineTotals[$customer->id] ?? 0); @endphp
                        <option value="{{ $customer->id }}" data-fine="{{ $fine }}" {{ old('user_id') == $customer->id ? 'selected' : '' }}>
                            {{ $customer->name }} ({{ $customer->email }}){{ $fine > 0 ? ' — denda Rp ' . number_format($fine, 0, ',', '.') : '' }}
                        </option>
                    @endforeach
                </select>
                @error('user_id') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                <div id="fineNotice" class="hidden mt-2 p-3 rounded-xl text-xs font-semibold"></div>
            </div>

            <div>
                <label for="car_id" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Mobil *</label>
                <select name="car_id" id="car_id" required class="{{ $inputCls }}">
                    <option value="">-- Pilih Mobil --</option>
                    @foreach ($cars as $car)
                        <option value="{{ $car->id }}" {{ old('car_id', $selectedCarId) == $car->id ? 'selected' : '' }}>
                            {{ $car->brand }} {{ $car->name }} ({{ $car->plate_number }}) — Rp {{ number_format($car->price_per_day, 0, ',', '.') }}/hari
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="borrower_name" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nama Peminjam *</label>
                    <input type="text" name="borrower_name" id="borrower_name" maxlength="100" required value="{{ old('borrower_name') }}" class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="borrower_phone" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Kontak Peminjam *</label>
                    <input type="text" name="borrower_phone" id="borrower_phone" maxlength="20" required value="{{ old('borrower_phone') }}" class="{{ $inputCls }}">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Tanggal & Jam Pinjam *</label>
                    <input type="datetime-local" name="start_date" id="start_date" value="{{ old('start_date', now()->addHour()->minute(0)->format('Y-m-d\TH:i')) }}" required class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Tanggal & Jam Kembali *</label>
                    <input type="datetime-local" name="end_date" id="end_date" value="{{ old('end_date', now()->addDay()->addHour()->minute(0)->format('Y-m-d\TH:i')) }}" required class="{{ $inputCls }}">
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input type="checkbox" name="with_driver" value="1" {{ old('with_driver') ? 'checked' : '' }} class="accent-brand-500">
                Dengan Sopir <span class="text-xs text-slate-500">(+Rp {{ number_format($driverFeePerDay, 0, ',', '.') }}/hari)</span>
            </label>
            @error('with_driver') <p class="text-xs text-rose-400 -mt-3">{{ $message }}</p> @enderror

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="payment_method" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Metode Pembayaran *</label>
                    <select name="payment_method" id="payment_method" required class="{{ $inputCls }}">
                        <option value="Tunai">Tunai</option>
                        <option value="Transfer Bank">Transfer Bank</option>
                        <option value="E-Wallet">E-Wallet</option>
                    </select>
                </div>
                <div>
                    <label for="payment_status" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Status Pembayaran Awal *</label>
                    <select name="payment_status" id="payment_status" required class="{{ $inputCls }}">
                        <option value="verified">Langsung Lunas (Verified)</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="notes" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Catatan</label>
                <textarea name="notes" id="notes" rows="2" class="{{ $inputCls }} resize-none">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-2 flex justify-end gap-3">
                <a href="{{ route('admin.rentals.index') }}" class="px-5 py-2.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-xl transition-colors">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Simpan Booking</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const select = document.getElementById('user_id');
        const box = document.getElementById('fineNotice');
        const limit = {{ (float) $fineBlockThreshold }};
        const rupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
        function render() {
            const fine = parseFloat(select.selectedOptions[0]?.dataset.fine || 0);
            if (!fine) { box.className = 'hidden'; return; }
            if (fine > limit) {
                box.className = 'mt-2 p-3 rounded-xl text-xs font-semibold bg-rose-500/15 border border-rose-500/40 text-rose-200';
                box.textContent = 'Customer menunggak denda ' + rupiah(fine) + ' (> ' + rupiah(limit) + '). Pemesanan akan DIBLOKIR sampai denda dilunasi.';
            } else {
                box.className = 'mt-2 p-3 rounded-xl text-xs font-semibold bg-amber-400/15 border border-amber-400/40 text-amber-200';
                box.textContent = 'Peringatan: customer masih menunggak denda ' + rupiah(fine) + '.';
            }
        }
        select.addEventListener('change', render);
        render();
    })();
</script>
@endpush
