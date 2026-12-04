@extends('layouts.dashboard')

@section('title', 'Form Sewa Mobil')
@section('page-title', 'Sewa Mobil')

@section('content')
    @if (($unpaidFine ?? 0) > 0)
        @if ($unpaidFine > $fineBlockThreshold)
            <div class="mb-5 p-4 rounded-xl bg-rose-500/15 border border-rose-500/40 text-sm text-rose-200">
                <strong>Pemesanan diblokir.</strong> Tunggakan denda Anda Rp {{ number_format($unpaidFine, 0, ',', '.') }} melebihi batas Rp {{ number_format($fineBlockThreshold, 0, ',', '.') }}.
                <a href="{{ route('customer.fines.index') }}" class="underline font-semibold">Lunasi denda terlebih dahulu</a>.
            </div>
        @else
            <div class="mb-5 p-4 rounded-xl bg-amber-400/15 border border-amber-400/40 text-sm text-amber-200">
                <strong>Peringatan:</strong> Anda masih memiliki tunggakan denda Rp {{ number_format($unpaidFine, 0, ',', '.') }}.
                <a href="{{ route('customer.fines.index') }}" class="underline font-semibold">Lihat &amp; lunasi</a>.
            </div>
        @endif
    @endif
    <div class="mb-8">
        <h1 class=" font-display text-2xl font-semibold text-white tracking-tight">Pemesanan Mobil</h1>
        <p class="mt-1 text-sm text-slate-400">Pilih unit, tentukan jadwal, lalu pilih layanan. Sistem mengecek ketersediaan otomatis.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-xl border border-white/[0.07] bg-ink-850 p-6">
            @if ($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
                    <strong class="font-bold block mb-1">Periksa kembali data Anda:</strong>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('customer.rentals.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div>
                    <label for="car_id" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Pilih Mobil *</label>
                    <select name="car_id" id="car_id" required onchange="updateEstimate()"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm font-medium text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                        <option value="">-- Pilih Armada Mobil --</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}"
                                data-price="{{ (float) $car->price_per_day }}"
                                data-late-fee="{{ $car->lateFeePerDay() }}"
                                data-name="{{ $car->brand }} {{ $car->name }}"
                                {{ (old('car_id', $selectedCar?->id) == $car->id) ? 'selected' : '' }}>
                                {{ $car->brand }} {{ $car->name }} ({{ $car->category->name ?? '-' }} · {{ ucfirst($car->transmission) }}) — Rp {{ number_format($car->price_per_day, 0, ',', '.') }}/hari
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Data Peminjam --}}
                @php $profilePhone = trim((string) auth()->user()->phone); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="borrower_name" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nama Peminjam</label>
                        <input type="text" id="borrower_name" value="{{ auth()->user()->name }}" readonly tabindex="-1"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/[0.06] text-sm font-medium text-slate-500 cursor-not-allowed focus:outline-none">
                    </div>
                    <div>
                        <label for="borrower_phone" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nomor Kontak Peminjam</label>
                        <input type="tel" id="borrower_phone" value="{{ $profilePhone }}" readonly tabindex="-1" placeholder="Belum diisi di profil"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/[0.06] text-sm font-medium text-slate-500 cursor-not-allowed focus:outline-none">
                    </div>
                    <p class="sm:col-span-2 text-[11px] text-slate-500 -mt-2">
                        Data ini diambil dari profil Anda.
                        <a href="{{ route('profile.edit') }}" class="text-brand-300 font-semibold hover:text-brand-200">Ubah di Profil Saya</a>
                    </p>
                    @if ($profilePhone === '')
                        <div class="sm:col-span-2 p-3 rounded-xl bg-amber-400/10 border border-amber-400/20 text-xs text-amber-200">
                            Nomor telepon di profil masih kosong. Lengkapi dulu di <a href="{{ route('profile.edit') }}" class="font-bold underline">Profil Saya</a> sebelum memesan.
                        </div>
                    @endif
                </div>

                {{-- Tanggal & Jam --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Tanggal & Jam Pinjam *</label>
                        <input type="datetime-local" name="start_date" id="start_date" min="{{ now()->format('Y-m-d\TH:i') }}"
                            value="{{ old('start_date', now()->addHour()->minute(0)->format('Y-m-d\TH:i')) }}" required onchange="updateEstimate()"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    </div>
                    <div>
                        <label for="end_date" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Tanggal & Jam Kembali *</label>
                        <input type="datetime-local" name="end_date" id="end_date" min="{{ now()->format('Y-m-d\TH:i') }}"
                            value="{{ old('end_date', now()->addDay()->addHour()->minute(0)->format('Y-m-d\TH:i')) }}" required onchange="updateEstimate()"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    </div>
                </div>
                <p class="text-[11px] text-slate-500 -mt-3">Durasi dihitung per 24 jam dan dibulatkan ke atas (minimal 1 hari).</p>

                {{-- Info Jadwal Terpesan --}}
                <div id="bookedDatesBox" class="hidden p-3.5 rounded-xl bg-amber-400/10 border border-amber-400/20 text-xs text-amber-200">
                    <strong class="font-bold block mb-1">Waktu sudah terpesan untuk mobil ini:</strong>
                    <ul id="bookedDatesList" class="list-disc list-inside space-y-0.5"></ul>
                </div>

                {{-- Layanan Sewa --}}
                <div>
                    <span class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Layanan Sewa *</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-white/10 bg-ink-800 cursor-pointer transition-colors has-[:checked]:border-brand-400 has-[:checked]:bg-brand-500/10">
                            <input type="radio" name="service_type" value="self_drive" class="mt-0.5 accent-brand-500" onchange="updateEstimate()" {{ old('service_type', 'self_drive') === 'self_drive' ? 'checked' : '' }}>
                            <span>
                                <span class="block text-sm font-bold text-slate-200">Lepas Kunci</span>
                                <span class="block text-xs text-slate-500">Anda mengemudi sendiri. Tanpa biaya tambahan.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-white/10 bg-ink-800 cursor-pointer transition-colors has-[:checked]:border-brand-400 has-[:checked]:bg-brand-500/10">
                            <input type="radio" name="service_type" value="with_driver" class="mt-0.5 accent-brand-500" onchange="updateEstimate()" {{ old('service_type') === 'with_driver' ? 'checked' : '' }}>
                            <span>
                                <span class="block text-sm font-bold text-slate-200">Dengan Sopir (Driver)</span>
                                <span class="block text-xs text-slate-500">Ditemani sopir profesional. <strong class="text-brand-300">+Rp {{ number_format($driverFeePerDay, 0, ',', '.') }}/hari</strong></span>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Pengambilan --}}
                @php
                    $oldPickup = old('pickup_type', 'office');
                    $oldArea = old('delivery_area', 'jabodetabek');
                @endphp
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="pickup_type" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Metode Pengambilan *</label>
                            <select name="pickup_type" id="pickup_type" required onchange="updateEstimate()" class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                <option value="office" {{ $oldPickup === 'office' ? 'selected' : '' }}>Di Kantor</option>
                                <option value="delivery" {{ $oldPickup === 'delivery' ? 'selected' : '' }}>Diantar ke Lokasi</option>
                            </select>
                        </div>
                        <div>
                            <label for="pickup_location" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Titik Penjemputan</label>
                            <input type="text" id="pickup_location" value="{{ $officeAddress }}" readonly tabindex="-1"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/[0.06] text-sm text-slate-500 cursor-not-allowed focus:outline-none">
                            <span id="pickup-hint" class="text-[11px] text-slate-500">Terkunci ke alamat kantor. Biaya pengantaran Rp 0.</span>
                        </div>
                    </div>

                    <div id="delivery-box" class="{{ $oldPickup === 'delivery' ? '' : 'hidden' }} space-y-4 p-4 rounded-xl border border-white/[0.08] bg-ink-800/50">
                        <div>
                            <span class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Area Pengantaran *</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 p-3 rounded-xl border border-white/10 bg-ink-800 cursor-pointer transition-colors has-[:checked]:border-brand-400 has-[:checked]:bg-brand-500/10">
                                    <input type="radio" name="delivery_area" value="jabodetabek" class="mt-0.5 accent-brand-500" onchange="updateEstimate()" {{ $oldArea === 'jabodetabek' ? 'checked' : '' }}>
                                    <span><span class="block text-sm font-bold text-slate-200">Dalam Jabodetabek</span><span class="block text-xs text-slate-500">Tarif otomatis sesuai wilayah.</span></span>
                                </label>
                                <label class="flex items-start gap-3 p-3 rounded-xl border border-white/10 bg-ink-800 cursor-pointer transition-colors has-[:checked]:border-brand-400 has-[:checked]:bg-brand-500/10">
                                    <input type="radio" name="delivery_area" value="luar_jabodetabek" class="mt-0.5 accent-brand-500" onchange="updateEstimate()" {{ $oldArea === 'luar_jabodetabek' ? 'checked' : '' }}>
                                    <span>
                                        <span class="block text-sm font-bold text-slate-200">Luar Jabodetabek</span>
                                        <span class="block text-xs text-slate-500">
                                            @if ($outsideDeliveryMode === 'fixed')
                                                Tarif luar kota Rp {{ number_format($outsideDeliveryFee, 0, ',', '.') }}.
                                            @else
                                                Ongkos menunggu konfirmasi Admin sebelum pembayaran.
                                            @endif
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div id="zone-box">
                            <label for="delivery_zone_id" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Wilayah Pengantaran *</label>
                            <select name="delivery_zone_id" id="delivery_zone_id" onchange="updateEstimate()" class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                <option value="">-- Pilih Wilayah --</option>
                                @foreach ($deliveryZones as $zone)
                                    <option value="{{ $zone->id }}" data-fee="{{ (float) $zone->fee }}" {{ (string) old('delivery_zone_id') === (string) $zone->id ? 'selected' : '' }}>
                                        {{ $zone->name }} — Rp {{ number_format($zone->fee, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="delivery_address" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Alamat Pengantaran *</label>
                            <textarea name="delivery_address" id="delivery_address" rows="2" placeholder="Masukkan alamat lengkap pengantaran mobil..." class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">{{ old('delivery_address') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Pengingat dokumen --}}
                    <div id="doc-reminder" class="sm:col-span-2 p-3.5 rounded-xl bg-brand-500/10 border border-brand-500/20 text-xs text-slate-300">
                        <p class="font-bold text-brand-200 mb-0.5">Dokumen yang dibawa saat pengambilan (Lepas Kunci)</p>
                        <p>Bawa <strong>KTP</strong> dan <strong>SIM A asli</strong>. Petugas memeriksanya langsung saat serah terima. Tidak perlu mengunggah foto dokumen.</p>
                    </div>

                    <div>
                        <label for="payment_method" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Metode Pembayaran *</label>
                        <select name="payment_method" id="payment_method" required onchange="updateEstimate()"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm font-medium text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                            <option value="Transfer Bank" {{ old('payment_method') === 'Transfer Bank' ? 'selected' : '' }}>Transfer Bank</option>
                            <option value="E-Wallet" {{ old('payment_method') === 'E-Wallet' ? 'selected' : '' }}>E-Wallet (QRIS / GoPay / OVO)</option>
                            <option value="Tunai" {{ old('payment_method') === 'Tunai' ? 'selected' : '' }}>Tunai di Lokasi</option>
                        </select>
                    </div>

                    <div id="proof-box">
                        <p id="proof-pending-note" class="hidden mb-2 text-[11px] text-amber-300">Ongkos luar kota menunggu Admin, bukti bayar diunggah setelah nominal final.</p>
                        <label for="proof_image" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Bukti Pembayaran <span class="text-slate-500 font-normal normal-case">(opsional, bisa menyusul)</span></label>
                        <input type="file" name="proof_image" id="proof_image" accept="image/*"
                            class="w-full px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-brand-600 file:text-white hover:file:bg-brand-500">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Catatan Tambahan</label>
                    <textarea name="notes" id="notes" rows="2" maxlength="500" placeholder="Contoh: Titik penjemputan atau permintaan khusus."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none resize-none">{{ old('notes') }}</textarea>
                </div>

                {{-- Persetujuan denda --}}
                <div class="p-3.5 rounded-xl bg-rose-400/5 border border-rose-400/20">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="late_fee_accepted" value="1" required {{ old('late_fee_accepted') ? 'checked' : '' }}
                            class="mt-0.5 w-4 h-4 rounded border-white/20 bg-ink-800 text-rose-500 accent-rose-500">
                        <span class="text-xs text-slate-300 leading-relaxed">
                            Saya memahami dan menyetujui denda keterlambatan sebesar
                            <strong id="lateFeeInline" class="text-rose-300">Rp 0</strong> <strong>per hari</strong>
                            untuk mobil yang dipilih, dihitung dari selisih hari setelah batas waktu kembali.
                        </span>
                    </label>
                    @error('late_fee_accepted')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="flex items-start gap-2.5 cursor-pointer p-3.5 rounded-xl bg-white/[0.03] border border-white/10">
                        <input type="checkbox" name="terms_accepted" value="1" required {{ old('terms_accepted') ? 'checked' : '' }}
                            class="mt-0.5 w-4 h-4 rounded border-white/20 bg-ink-800 accent-brand-500">
                        <span class="text-xs text-slate-300 leading-relaxed">
                            Saya menyetujui <a href="{{ route('privacy') }}" data-legal-open="privacy" class="text-brand-300 font-semibold hover:text-brand-200">Kebijakan Privasi</a> dan
                            <a href="{{ route('terms') }}" data-legal-open="terms" class="text-brand-300 font-semibold hover:text-brand-200">Syarat &amp; Ketentuan</a> yang berlaku.
                        </span>
                    </label>
                    @error('terms_accepted')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <a href="{{ route('customer.rentals.index') }}" class="px-5 py-2.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-xl transition-colors">Batal</a>
                    <button type="submit" @disabled($profilePhone === '') class="px-6 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        Buat Pesanan Sekarang
                    </button>
                </div>
            </form>
        </div>

        {{-- Ringkasan Estimasi --}}
        <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-6 h-fit">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-5">Ringkasan Biaya</h2>
            <div class="space-y-3 text-sm border-b border-white/[0.07] pb-4">
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Mobil</span>
                    <span id="summaryCar" class="font-semibold text-slate-200 text-right text-xs">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Harga / Hari</span>
                    <span id="summaryPrice" class="font-semibold text-slate-300">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Durasi Sewa</span>
                    <span id="summaryDays" class="font-semibold text-slate-300">0 hari</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal Mobil</span>
                    <span id="summaryCarTotal" class="font-semibold text-slate-300">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Biaya Sopir</span>
                    <span id="summaryDriver" class="font-semibold text-slate-300">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Ongkos Antar</span>
                    <span id="summaryDelivery" class="font-semibold text-slate-300 text-right">Rp 0</span>
                </div>
                <div class="flex justify-between {{ $depositAmount > 0 ? '' : 'hidden' }}">
                    <span class="text-slate-500">Deposit (dikembalikan)</span>
                    <span id="summaryDeposit" class="font-semibold text-slate-300">Rp {{ number_format($depositAmount, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="pt-4 flex justify-between items-center">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Estimasi Total</span>
                <span id="summaryTotal" class="font-display text-2xl font-bold text-white">Rp 0</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-600">Total final dihitung ulang sistem saat pesanan dibuat.</p>
            <p id="summaryPendingNote" class="hidden mt-2 text-[11px] text-amber-300 font-semibold">Belum termasuk ongkos antar luar Jabodetabek (menunggu konfirmasi Admin).</p>

            <div class="mt-4 p-3.5 rounded-xl bg-rose-400/5 border border-rose-400/20 text-xs text-slate-300">
                <p class="font-bold uppercase tracking-wide text-[10px] text-rose-300">Denda Keterlambatan</p>
                <p class="mt-1"><strong id="summaryLateFee" class="font-display text-sm text-white">Rp 0</strong> <strong class="text-rose-300">/ hari</strong> <span id="summaryLateCar" class="text-rose-400/80"></span></p>
                <p class="mt-1 text-[11px] text-slate-500">Dihitung per hari keterlambatan sejak batas waktu kembali.</p>
            </div>

            <div class="mt-4 p-3.5 rounded-xl bg-brand-500/10 border border-brand-500/20 text-xs text-slate-300 space-y-1">
                <p class="font-bold text-brand-200 text-[10px] uppercase tracking-wider">Rekening Transfer</p>
                <p class="whitespace-pre-line">{{ $bankInfo }}</p>
                <p class="pt-1 text-slate-500">Batas pembayaran: <strong>{{ $deadlineMinutes >= 60 ? round($deadlineMinutes / 60, 1) . ' jam' : $deadlineMinutes . ' menit' }}</strong> setelah pesanan dibuat.</p>
            </div>
        </div>
    </div>
    <x-legal-modal />
@endsection

@push('scripts')
<script>
    const bookedDates = @json($bookedDates);
    const DRIVER_FEE_PER_DAY = {{ (float) $driverFeePerDay }};
    const DEPOSIT_AMOUNT = {{ (float) $depositAmount }};
    const OUTSIDE_MODE = @json($outsideDeliveryMode);
    const OUTSIDE_FEE = {{ (float) $outsideDeliveryFee }};
    // Hanya untuk tampilan estimasi. Server menghitung ulang semua nominal saat pesanan dibuat.

    function formatRupiah(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    function updateEstimate() {
        const carSelect = document.getElementById('car_id');
        const option = carSelect.options[carSelect.selectedIndex];
        const carId = carSelect.value;
        const price = parseFloat(option?.dataset?.price || 0);
        const carName = option?.dataset?.name || '-';

        const startVal = document.getElementById('start_date').value;
        const endVal = document.getElementById('end_date').value;
        const withDriver = document.querySelector('input[name="service_type"]:checked')?.value === 'with_driver';

        const docReminder = document.getElementById('doc-reminder');
        if (docReminder) {
            docReminder.classList.toggle('hidden', withDriver);
        }

        const isCash = document.getElementById('payment_method').value === 'Tunai';
        const proofBox = document.getElementById('proof-box');
        const proofInput = document.getElementById('proof_image');
        if (proofBox && proofInput) {
            proofBox.classList.toggle('hidden', isCash);
            proofInput.disabled = isCash;
            if (isCash) {
                proofInput.value = '';
            }
        }

        let days = 0;
        if (startVal && endVal) {
            const diffMs = new Date(endVal) - new Date(startVal);
            days = diffMs > 0 ? Math.max(1, Math.ceil(diffMs / (1000 * 60 * 60 * 24))) : 0;
        }

        const carTotal = price * days;
        const driverTotal = withDriver ? DRIVER_FEE_PER_DAY * days : 0;

        const isDelivery = document.getElementById('pickup_type').value === 'delivery';
        document.getElementById('delivery-box').classList.toggle('hidden', !isDelivery);
        document.getElementById('pickup_location').classList.toggle('opacity-60', isDelivery);
        document.getElementById('pickup-hint').textContent = isDelivery
            ? 'Mobil diantar ke alamat pengantaran di bawah.'
            : 'Terkunci ke alamat kantor. Biaya pengantaran Rp 0.';
        const area = document.querySelector('input[name="delivery_area"]:checked')?.value;
        const isOutside = isDelivery && area === 'luar_jabodetabek';
        document.getElementById('zone-box').classList.toggle('hidden', !isDelivery || isOutside);
        const zoneSel = document.getElementById('delivery_zone_id');
        zoneSel.disabled = !isDelivery || isOutside;

        let deliveryFee = 0;
        let deliveryLabel = 'Rp 0';
        let pendingFee = false;
        if (isDelivery && !isOutside) {
            deliveryFee = parseFloat(zoneSel.options[zoneSel.selectedIndex]?.dataset?.fee || 0);
            deliveryLabel = zoneSel.value ? formatRupiah(deliveryFee) : 'Pilih wilayah';
        } else if (isOutside) {
            if (OUTSIDE_MODE === 'fixed') {
                deliveryFee = OUTSIDE_FEE;
                deliveryLabel = formatRupiah(deliveryFee);
            } else {
                pendingFee = true;
                deliveryLabel = 'Menunggu konfirmasi Admin';
            }
        }
        document.getElementById('summaryDelivery').textContent = deliveryLabel;
        document.getElementById('summaryPendingNote').classList.toggle('hidden', !pendingFee);
        document.getElementById('proof-pending-note').classList.toggle('hidden', !pendingFee);

        const lateFee = parseFloat(option?.dataset?.lateFee || 0);
        document.getElementById('summaryLateFee').textContent = formatRupiah(lateFee);
        document.getElementById('lateFeeInline').textContent = formatRupiah(lateFee);
        document.getElementById('summaryLateCar').textContent = carId ? '(' + carName + ')' : '';

        document.getElementById('summaryCar').textContent = carName;
        document.getElementById('summaryPrice').textContent = formatRupiah(price);
        document.getElementById('summaryDays').textContent = days + ' hari';
        document.getElementById('summaryCarTotal').textContent = formatRupiah(carTotal);
        document.getElementById('summaryDriver').textContent = formatRupiah(driverTotal);
        document.getElementById('summaryTotal').textContent = formatRupiah(carTotal + driverTotal + deliveryFee);

        const box = document.getElementById('bookedDatesBox');
        const list = document.getElementById('bookedDatesList');
        list.innerHTML = '';

        if (carId && bookedDates[carId] && bookedDates[carId].length > 0) {
            bookedDates[carId].forEach(item => {
                const li = document.createElement('li');
                li.textContent = `${item.start} s/d ${item.end}`;
                list.appendChild(li);
            });
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', updateEstimate);
</script>
@endpush
