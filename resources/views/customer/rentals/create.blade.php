@extends('layouts.dashboard')

@section('title', 'Form Sewa Mobil')
@section('page-title', 'Sewa Mobil')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Formulir Pemesanan Mobil</h1>
        <p class="mt-1 text-sm text-slate-500">Pilih unit mobil, tentukan tanggal & jam sewa, lalu pilih layanan. Sistem otomatis mengecek ketersediaan jadwal.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
            @if ($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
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
                    <label for="car_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pilih Mobil *</label>
                    <select name="car_id" id="car_id" required onchange="updateEstimate()"
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-medium focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Armada Mobil --</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}"
                                data-price="{{ (float) $car->price_per_day }}"
                                data-late-fee="{{ $car->lateFeePerDay() }}"
                                data-name="{{ $car->brand }} {{ $car->name }}"
                                {{ (old('car_id', $selectedCar?->id) == $car->id) ? 'selected' : '' }}>
                                {{ $car->brand }} {{ $car->name }} ({{ $car->category->name ?? '-' }} &middot; {{ ucfirst($car->transmission) }}) - Rp {{ number_format($car->price_per_day, 0, ',', '.') }}/hari
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Data Peminjam (terkunci, mengikuti profil) --}}
                @php $profilePhone = trim((string) auth()->user()->phone); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="borrower_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Peminjam</label>
                        <input type="text" id="borrower_name" value="{{ auth()->user()->name }}" readonly tabindex="-1"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-medium bg-slate-100 text-slate-600 cursor-not-allowed focus:outline-none">
                    </div>
                    <div>
                        <label for="borrower_phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nomor Kontak Peminjam</label>
                        <input type="tel" id="borrower_phone" value="{{ $profilePhone }}" readonly tabindex="-1" placeholder="Belum diisi di profil"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-medium bg-slate-100 text-slate-600 cursor-not-allowed focus:outline-none">
                    </div>
                    <p class="sm:col-span-2 text-[11px] text-slate-400 -mt-2">
                        Data ini diambil dari profil Anda dan tidak bisa diubah di sini.
                        <a href="{{ route('profile.edit') }}" class="text-blue-600 font-semibold hover:underline">Ubah di Profil Saya</a>
                    </p>
                    @if ($profilePhone === '')
                        <div class="sm:col-span-2 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                            Nomor telepon di profil Anda masih kosong. Lengkapi dulu di <a href="{{ route('profile.edit') }}" class="font-bold underline">Profil Saya</a> sebelum memesan.
                        </div>
                    @endif
                </div>

                {{-- Tanggal & Jam --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal & Jam Pinjam *</label>
                        <input type="datetime-local" name="start_date" id="start_date" min="{{ now()->format('Y-m-d\TH:i') }}"
                            value="{{ old('start_date', now()->addHour()->minute(0)->format('Y-m-d\TH:i')) }}" required onchange="updateEstimate()"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-medium focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20">
                    </div>
                    <div>
                        <label for="end_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal & Jam Kembali *</label>
                        <input type="datetime-local" name="end_date" id="end_date" min="{{ now()->format('Y-m-d\TH:i') }}"
                            value="{{ old('end_date', now()->addDay()->addHour()->minute(0)->format('Y-m-d\TH:i')) }}" required onchange="updateEstimate()"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-medium focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20">
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 -mt-3">Durasi dihitung per 24 jam dan dibulatkan ke atas (minimal 1 hari).</p>

                {{-- Info Jadwal Terpesan untuk Mobil Terpilih --}}
                <div id="bookedDatesBox" class="hidden p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                    <strong class="font-bold block mb-1">Waktu sudah terpesan untuk mobil ini:</strong>
                    <ul id="bookedDatesList" class="list-disc list-inside space-y-0.5"></ul>
                </div>

                {{-- Layanan Sewa --}}
                <div>
                    <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Layanan Sewa *</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3.5 border border-slate-200 rounded-xl cursor-pointer has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/60">
                            <input type="radio" name="service_type" value="self_drive" class="mt-0.5" onchange="updateEstimate()" {{ old('service_type', 'self_drive') === 'self_drive' ? 'checked' : '' }}>
                            <span>
                                <span class="block text-sm font-bold text-slate-800">Lepas Kunci</span>
                                <span class="block text-xs text-slate-500">Anda mengemudi sendiri. Tanpa biaya tambahan.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 border border-slate-200 rounded-xl cursor-pointer has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/60">
                            <input type="radio" name="service_type" value="with_driver" class="mt-0.5" onchange="updateEstimate()" {{ old('service_type') === 'with_driver' ? 'checked' : '' }}>
                            <span>
                                <span class="block text-sm font-bold text-slate-800">Dengan Sopir (Driver)</span>
                                <span class="block text-xs text-slate-500">Ditemani sopir profesional. <strong class="text-blue-700">+Rp {{ number_format($driverFeePerDay, 0, ',', '.') }}/hari</strong></span>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Metode Pengambilan & Ongkos Antar --}}
                @php
                    $oldPickup = old('pickup_type', 'office');
                    $oldArea = old('delivery_area', 'jabodetabek');
                @endphp
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="pickup_type" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Metode Pengambilan *</label>
                            <select name="pickup_type" id="pickup_type" required onchange="updateEstimate()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500">
                                <option value="office" {{ $oldPickup === 'office' ? 'selected' : '' }}>Di Kantor</option>
                                <option value="delivery" {{ $oldPickup === 'delivery' ? 'selected' : '' }}>Diantar ke Lokasi</option>
                            </select>
                        </div>
                        <div>
                            <label for="pickup_location" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Titik Penjemputan</label>
                            {{-- Tanpa atribut name: nilai final selalu ditentukan server. --}}
                            <input type="text" id="pickup_location" value="{{ $officeAddress }}" readonly tabindex="-1"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-100 text-slate-600 cursor-not-allowed focus:outline-none">
                            <span id="pickup-hint" class="text-[11px] text-slate-400">Terkunci ke alamat kantor. Biaya pengantaran Rp 0.</span>
                        </div>
                    </div>

                    <div id="delivery-box" class="{{ $oldPickup === 'delivery' ? '' : 'hidden' }} space-y-4 p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                        <div>
                            <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Area Pengantaran *</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 p-3 border border-slate-200 bg-white rounded-xl cursor-pointer has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/60">
                                    <input type="radio" name="delivery_area" value="jabodetabek" class="mt-0.5" onchange="updateEstimate()" {{ $oldArea === 'jabodetabek' ? 'checked' : '' }}>
                                    <span><span class="block text-sm font-bold text-slate-800">Dalam Jabodetabek</span><span class="block text-xs text-slate-500">Tarif otomatis sesuai wilayah.</span></span>
                                </label>
                                <label class="flex items-start gap-3 p-3 border border-slate-200 bg-white rounded-xl cursor-pointer has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/60">
                                    <input type="radio" name="delivery_area" value="luar_jabodetabek" class="mt-0.5" onchange="updateEstimate()" {{ $oldArea === 'luar_jabodetabek' ? 'checked' : '' }}>
                                    <span>
                                        <span class="block text-sm font-bold text-slate-800">Luar Jabodetabek</span>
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
                            <label for="delivery_zone_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Wilayah Pengantaran *</label>
                            <select name="delivery_zone_id" id="delivery_zone_id" onchange="updateEstimate()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Pilih Wilayah --</option>
                                @foreach ($deliveryZones as $zone)
                                    <option value="{{ $zone->id }}" data-fee="{{ (float) $zone->fee }}" {{ (string) old('delivery_zone_id') === (string) $zone->id ? 'selected' : '' }}>
                                        {{ $zone->name }} - Rp {{ number_format($zone->fee, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="delivery_address" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Pengantaran *</label>
                            <textarea name="delivery_address" id="delivery_address" rows="2" placeholder="Masukkan alamat lengkap pengantaran mobil..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:ring-2 focus:ring-blue-500">{{ old('delivery_address') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Pengingat dokumen: hanya Lepas Kunci. Dokumen TIDAK diunggah/disimpan, cukup diverifikasi petugas saat serah terima. --}}
                    <div id="doc-reminder" class="sm:col-span-2 p-3.5 rounded-xl bg-blue-50/70 border border-blue-100 text-xs text-slate-600">
                        <p class="font-bold text-blue-800 mb-0.5">Dokumen yang dibawa saat pengambilan (Lepas Kunci)</p>
                        <p>Bawa <strong>KTP</strong> dan <strong>SIM A asli</strong>. Petugas akan memeriksanya langsung saat serah terima. Anda tidak perlu mengunggah foto dokumen, dan kami tidak menyimpannya.</p>
                    </div>

                    <div>
                        <label for="payment_method" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Metode Pembayaran *</label>
                        <select name="payment_method" id="payment_method" required onchange="updateEstimate()"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-medium focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20">
                            <option value="Transfer Bank" {{ old('payment_method') === 'Transfer Bank' ? 'selected' : '' }}>Transfer Bank</option>
                            <option value="E-Wallet" {{ old('payment_method') === 'E-Wallet' ? 'selected' : '' }}>E-Wallet (QRIS / GoPay / OVO)</option>
                            <option value="Tunai" {{ old('payment_method') === 'Tunai' ? 'selected' : '' }}>Tunai di Lokasi</option>
                        </select>
                    </div>

                    <div id="proof-box">
                        <p id="proof-pending-note" class="hidden mb-2 text-[11px] text-amber-700">Ongkos luar kota menunggu Admin, bukti bayar diunggah setelah nominal final.</p>
                        <label for="proof_image" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Bukti Pembayaran <span class="text-slate-400 font-normal lowercase">(opsional, bisa menyusul)</span></label>
                        <input type="file" name="proof_image" id="proof_image" accept="image/*"
                            class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Catatan Tambahan</label>
                    <textarea name="notes" id="notes" rows="2" maxlength="500" placeholder="Contoh: Titik penjemputan atau permintaan khusus."
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 resize-none">{{ old('notes') }}</textarea>
                </div>

                {{-- Persetujuan denda keterlambatan (tarif sesuai mobil terpilih) --}}
                <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-100">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="late_fee_accepted" value="1" required {{ old('late_fee_accepted') ? 'checked' : '' }}
                            class="mt-0.5 w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                        <span class="text-xs text-slate-700 leading-relaxed">
                            Saya memahami dan menyetujui denda keterlambatan sebesar
                            <strong id="lateFeeInline" class="text-rose-700">Rp 0</strong> <strong>per hari</strong>
                            untuk mobil yang dipilih, dihitung dari selisih hari setelah batas waktu kembali.
                        </span>
                    </label>
                    @error('late_fee_accepted')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="terms_accepted" value="1" required {{ old('terms_accepted') ? 'checked' : '' }}
                            class="mt-0.5 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-xs text-slate-600 leading-relaxed">
                            Saya menyetujui <a href="{{ route('privacy') }}" data-legal-open="privacy" class="text-blue-600 font-semibold hover:underline">Kebijakan Privasi</a> dan
                            <a href="{{ route('terms') }}" data-legal-open="terms" class="text-blue-600 font-semibold hover:underline">Syarat &amp; Ketentuan</a> yang berlaku.
                        </span>
                    </label>
                    @error('terms_accepted')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <a href="{{ route('customer.rentals.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">Batal</a>
                    <button type="submit" @disabled($profilePhone === '') class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        Buat Pesanan Sekarang
                    </button>
                </div>
            </form>
        </div>

        {{-- Ringkasan Estimasi Biaya --}}
        <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm h-fit">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Ringkasan Biaya</h2>
            <div class="space-y-3 text-sm border-b border-slate-100 pb-4">
                <div class="flex justify-between">
                    <span class="text-slate-500">Mobil</span>
                    <span id="summaryCar" class="font-bold text-slate-800 text-right">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Harga / Hari</span>
                    <span id="summaryPrice" class="font-semibold text-slate-700">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Durasi Sewa</span>
                    <span id="summaryDays" class="font-semibold text-slate-700">0 hari</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal Mobil</span>
                    <span id="summaryCarTotal" class="font-semibold text-slate-700">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Biaya Sopir</span>
                    <span id="summaryDriver" class="font-semibold text-slate-700">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Ongkos Antar</span>
                    <span id="summaryDelivery" class="font-semibold text-slate-700 text-right">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Deposit (dikembalikan)</span>
                    <span id="summaryDeposit" class="font-semibold text-slate-700">Rp {{ number_format($depositAmount, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="pt-4 flex justify-between items-center">
                <span class="text-xs font-bold uppercase text-slate-500">Estimasi Total</span>
                <span id="summaryTotal" class="text-xl font-black text-[#0f2557]">Rp 0</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-400">Total final dihitung ulang oleh sistem saat pesanan dibuat.</p>
            <p id="summaryPendingNote" class="hidden mt-2 text-[11px] text-amber-700 font-semibold">Belum termasuk ongkos antar luar Jabodetabek (menunggu konfirmasi Admin).</p>

            <div class="mt-4 p-3.5 rounded-xl bg-rose-50 border border-rose-100 text-xs text-rose-800">
                <p class="font-bold uppercase tracking-wide text-[11px]">Denda Keterlambatan</p>
                <p class="mt-0.5"><strong id="summaryLateFee" class="text-sm">Rp 0</strong> <strong>/ hari</strong> <span id="summaryLateCar" class="text-rose-600"></span></p>
                <p class="mt-1 text-[11px] text-rose-700/80">Dihitung per hari keterlambatan (dibulatkan ke atas per 24 jam) sejak batas waktu kembali.</p>
            </div>

            <div class="mt-5 p-3.5 rounded-xl bg-blue-50/70 border border-blue-100 text-xs text-slate-600 space-y-1">
                <p class="font-bold text-blue-800">Info Rekening Transfer:</p>
                <p class="whitespace-pre-line">{{ $bankInfo }}</p>
                <p class="pt-1 text-slate-500">Batas pembayaran: <strong>{{ $deadlineMinutes >= 60 ? round($deadlineMinutes / 60, 1) . ' jam' : $deadlineMinutes . ' menit' }}</strong> setelah pesanan dibuat. Pesanan yang tidak dibayar akan dibatalkan otomatis.</p>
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

        // Pengingat KTP & SIM hanya tampil untuk Lepas Kunci
        const docReminder = document.getElementById('doc-reminder');
        if (docReminder) {
            docReminder.classList.toggle('hidden', withDriver);
        }

        // Bukti pembayaran tidak diperlukan untuk pembayaran Tunai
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

        // Durasi per 24 jam dibulatkan ke atas, minimal 1 hari (sama dengan aturan di server)
        let days = 0;
        if (startVal && endVal) {
            const diffMs = new Date(endVal) - new Date(startVal);
            days = diffMs > 0 ? Math.max(1, Math.ceil(diffMs / (1000 * 60 * 60 * 24))) : 0;
        }

        const carTotal = price * days;
        const driverTotal = withDriver ? DRIVER_FEE_PER_DAY * days : 0;

        // Metode pengambilan & ongkos antar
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

        // Tarif denda per hari mengikuti mobil terpilih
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
