@extends('layouts.dashboard')

@section('title', 'Pengaturan Sistem')
@section('page-title', 'Pengaturan')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Konfigurasi</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Pengaturan Sistem</h1>
        <p class="mt-2 text-sm text-slate-400">Atur tenggat pembayaran, tarif sopir, ongkos antar, profil perusahaan, serta info rekening & QRIS.</p>
    </div>

    @if ($errors->any())
        <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs max-w-3xl">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    @php $inputCls = 'w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none'; @endphp
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-3xl">
        @csrf @method('PUT')

        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 space-y-4">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Pembayaran & Layanan</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Tenggat Bayar (menit) *</label>
                    <input type="number" name="payment_deadline_minutes" min="5" max="10080" required value="{{ old('payment_deadline_minutes', $settings['payment_deadline_minutes']) }}" class="{{ $inputCls }}">
                    <span class="text-[10px] text-slate-500">Booking tanpa bukti bayar dibatalkan otomatis setelah waktu ini.</span>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Tarif Jasa Sopir per Hari (Rp) *</label>
                    <input type="number" name="driver_fee_per_day" min="0" step="1000" required value="{{ old('driver_fee_per_day', (int) $settings['driver_fee_per_day']) }}" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Deposit / Jaminan (Rp)</label>
                    <input type="number" name="deposit_amount" min="0" step="10000" required value="{{ old('deposit_amount', (int) $settings['deposit_amount']) }}" class="{{ $inputCls }}">
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 space-y-4">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Denda Keterlambatan</h2>
            <div class="max-w-xs">
                <label class="block text-xs font-bold text-slate-300 mb-1.5">Tarif Cadangan per Hari (Rp) *</label>
                <input type="number" name="late_fee_per_day" min="0" step="1000" required value="{{ old('late_fee_per_day', (int) $settings['late_fee_per_day']) }}" class="{{ $inputCls }}">
            </div>
            <p class="text-[11px] text-slate-500">Tarif denda sebenarnya ditetapkan per mobil di menu Mobil. Angka ini hanya dipakai jika sebuah mobil belum punya tarif. Denda dihitung per hari (dibulatkan ke atas per 24 jam).</p>
        </div>

        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 space-y-4">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Ongkos Antar</h2>
            <p class="text-[11px] text-slate-500">Tarif Jabodetabek otomatis per wilayah. Nominal selalu dihitung ulang di server.</p>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead><tr class="text-left text-slate-500 uppercase tracking-wider text-[10px] font-bold"><th class="py-1.5 pr-3">Wilayah</th><th class="py-1.5 pr-3">Tarif (Rp)</th><th class="py-1.5">Aktif</th></tr></thead>
                    <tbody>
                        @foreach ($zones as $zone)
                            <tr class="border-t border-white/[0.05]">
                                <td class="py-2 pr-3 font-semibold text-slate-200">{{ $zone->name }}</td>
                                <td class="py-2 pr-3"><input type="number" name="zones[{{ $zone->id }}][fee]" min="0" step="5000" required value="{{ old("zones.{$zone->id}.fee", (int) $zone->fee) }}" class="w-36 px-3 py-1.5 rounded-lg bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none"></td>
                                <td class="py-2"><input type="checkbox" name="zones[{{ $zone->id }}][is_active]" value="1" @checked(old('zones') ? ! empty(old("zones.{$zone->id}.is_active")) : $zone->is_active) class="accent-brand-500"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-white/[0.07]">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Tambah Wilayah Baru</label>
                    <input type="text" name="new_zone_name" maxlength="80" value="{{ old('new_zone_name') }}" placeholder="Nama wilayah" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Tarif Wilayah Baru (Rp)</label>
                    <input type="number" name="new_zone_fee" min="0" step="5000" value="{{ old('new_zone_fee') }}" class="{{ $inputCls }}">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-white/[0.07]">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Luar Jabodetabek *</label>
                    <select name="outside_delivery_mode" class="{{ $inputCls }}">
                        <option value="manual" @selected(old('outside_delivery_mode', $settings['outside_delivery_mode']) === 'manual')>Menunggu konfirmasi/input Admin</option>
                        <option value="fixed" @selected(old('outside_delivery_mode', $settings['outside_delivery_mode']) === 'fixed')>Tarif tetap luar kota</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Tarif Tetap Luar Kota (Rp)</label>
                    <input type="number" name="outside_delivery_fee" min="0" step="5000" value="{{ old('outside_delivery_fee', (int) $settings['outside_delivery_fee']) }}" class="{{ $inputCls }}">
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 space-y-4">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Profil Perusahaan</h2>
            <p class="text-[11px] text-slate-500">Tampil di footer, form sewa (alamat kantor / titik penjemputan), dan halaman customer.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-xs font-bold text-slate-300 mb-1.5">Nama Perusahaan *</label>
                    <input type="text" name="company_name" required maxlength="100" value="{{ old('company_name', $settings['company_name']) }}" class="{{ $inputCls }}"></div>
                <div><label class="block text-xs font-bold text-slate-300 mb-1.5">Telepon *</label>
                    <input type="text" name="company_phone" required maxlength="30" value="{{ old('company_phone', $settings['company_phone']) }}" class="{{ $inputCls }}"></div>
                <div><label class="block text-xs font-bold text-slate-300 mb-1.5">Email *</label>
                    <input type="email" name="company_email" required maxlength="100" value="{{ old('company_email', $settings['company_email']) }}" class="{{ $inputCls }}"></div>
                <div><label class="block text-xs font-bold text-slate-300 mb-1.5">Jam Operasional</label>
                    <input type="text" name="company_hours" maxlength="100" value="{{ old('company_hours', $settings['company_hours']) }}" class="{{ $inputCls }}"></div>
                <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-300 mb-1.5">Alamat Kantor *</label>
                    <input type="text" name="company_address" required maxlength="255" value="{{ old('company_address', $settings['company_address']) }}" class="{{ $inputCls }}"></div>
            </div>
        </div>

        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 space-y-4">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Info Rekening & QRIS</h2>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1.5">Info Rekening (satu rekening per baris)</label>
                <textarea name="bank_info" rows="4" maxlength="1000" class="{{ $inputCls }}">{{ old('bank_info', $settings['bank_info']) }}</textarea>
            </div>
            <div class="flex items-center gap-4">
                <img src="{{ $settings['qris_url'] }}" alt="QRIS saat ini" class="w-24 h-24 object-contain bg-white rounded-xl p-1">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Ganti Gambar QRIS</label>
                    <input type="file" name="qris_image" accept="image/*" class="text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-brand-600 file:text-white">
                </div>
            </div>
        </div>

        <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Simpan Pengaturan</button>
    </form>
@endsection
