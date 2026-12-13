@extends('layouts.dashboard')

@section('title', 'Kelola Booking #' . $booking->id)
@section('page-title', 'Detail Booking #' . $booking->id)

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <a href="{{ route('admin.rentals.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Booking
            </a>
            <h1 class="font-display text-3xl font-semibold text-white tracking-tight">Kelola Booking #{{ $booking->id }}</h1>
            <p class="mt-1.5 text-sm text-slate-400">Invoice <span class="font-mono text-brand-300">{{ $booking->display_invoice_number }}</span></p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($booking->booking_status === 'confirmed')
                <form action="{{ route('admin.rentals.handover', $booking) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                    @csrf
                    @if ($booking->with_driver)
                        <select name="driver_id" required title="Wajib pilih sopir untuk booking dengan sopir" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-xs font-medium text-slate-200 focus:border-brand-400 focus:outline-none">
                            <option value="">-- Pilih Sopir (Wajib) --</option>
                            @foreach ($drivers as $drv)
                                <option value="{{ $drv->id }}" @selected($booking->driver_id === $drv->id)>
                                    {{ $drv->name }} ({{ $drv->status }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                    <input type="number" name="odometer_start" required min="0" placeholder="Odometer Awal (km) *" class="w-36 rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-xs font-medium text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
                    <select name="fuel_level_start" required class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-xs font-medium text-slate-200 focus:border-brand-400 focus:outline-none">
                        <option value="">-- BBM Awal * --</option>
                        <option value="full">Full</option>
                        <option value="3/4">3/4</option>
                        <option value="1/2">1/2</option>
                        <option value="1/4">1/4</option>
                        <option value="empty">Empty</option>
                    </select>
                    <input type="file" name="handover_photo" required accept="image/*" title="Foto Serah Terima (Wajib)" class="text-xs text-slate-400 file:mr-2 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-indigo-500">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                        {{ ($booking->payment && $booking->payment->isCash() && $booking->payment->payment_status !== 'verified') ? 'Terima Pembayaran Tunai & Serah Terima Unit' : 'Serahkan Mobil' }}
                    </button>
                </form>
            @endif

            @if (in_array($booking->booking_status, ['pending', 'confirmed'], true))
                <form action="{{ route('admin.rentals.cancel', $booking) }}" method="POST" onsubmit="return confirm('Batalkan booking ini?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                        Batalkan Booking
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- Info Sewa --}}
            <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 space-y-5">
                <div class="flex items-center justify-between border-b border-white/[0.07] pb-4">
                    <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Informasi Sewa</h2>
                    @php
                        $statusBadge = [
                            'pending' => ['pending', 'bg-amber-400/10 text-amber-300 border-amber-400/20'],
                            'confirmed' => ['confirmed', 'bg-brand-400/10 text-brand-300 border-brand-400/20'],
                            'ongoing' => ['ongoing', 'bg-indigo-400/10 text-indigo-300 border-indigo-400/20'],
                            'completed' => ['completed', 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20'],
                            'cancelled' => ['cancelled', 'bg-rose-400/10 text-rose-300 border-rose-400/20'],
                        ][$booking->booking_status] ?? [$booking->booking_status, 'bg-white/5 text-slate-400 border-white/10'];
                        if ($booking->is_overdue) {
                            $statusBadge = ['overdue', 'bg-rose-500/15 text-rose-300 border-rose-400/40'];
                        }
                    @endphp
                    <span class="text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full border {{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-xl bg-ink-800/60 border border-white/[0.06]">
                        <span class="text-slate-500 uppercase font-bold text-[10px] tracking-wider block mb-1.5">Penyewa</span>
                        <p class="font-display font-semibold text-white text-sm">{{ $booking->user->name }}</p>
                        <p class="text-slate-400 mt-0.5">{{ $booking->user->email }}</p>
                        <p class="text-slate-400">{{ $booking->user->phone }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-ink-800/60 border border-white/[0.06]">
                        <span class="text-slate-500 uppercase font-bold text-[10px] tracking-wider block mb-1.5">Unit Mobil</span>
                        <p class="font-display font-semibold text-white text-sm">{{ $booking->car->brand }} {{ $booking->car->name }}</p>
                        <p class="text-slate-400 font-mono">{{ $booking->car->plate_number }}</p>
                        <p class="text-slate-400 mt-0.5">Rp {{ number_format($booking->car->price_per_day, 0, ',', '.') }} / hari</p>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4 pt-1 text-xs">
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Mulai</span>
                        <span class="font-semibold text-slate-200">{{ $booking->start_date->format('d M Y, H:i') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Batas Kembali</span>
                        <span class="font-semibold text-slate-200">{{ $booking->end_date->format('d M Y, H:i') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Total ({{ $booking->total_days }} hari)</span>
                        <span class="font-display font-bold text-white">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-white/[0.07] text-xs">
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Peminjam</span>
                        <span class="font-semibold text-slate-200">{{ $booking->borrower_name ?? $booking->user->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Kontak Peminjam</span>
                        <span class="font-semibold text-slate-200">{{ $booking->borrower_phone ?? $booking->user->phone ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Layanan</span>
                        <span class="font-semibold text-slate-200">{{ $booking->with_driver ? 'Dengan Sopir (+Rp ' . number_format($booking->driver_fee, 0, ',', '.') . ')' : 'Lepas Kunci' }}</span>
                        @if ($booking->with_driver && $booking->driver)
                            <span class="block text-slate-400 mt-0.5">Sopir terjadwal: <strong class="text-slate-300">{{ $booking->driver->name }}</strong></span>
                        @endif
                    </div>
                </div>
                <div class="pt-4 border-t border-white/[0.07] text-xs space-y-1.5">
                    <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Pengambilan</span>
                    <span class="font-semibold text-slate-200">
                        {{ $booking->pickup_type === 'delivery' ? 'Diantar ke Lokasi' . ($booking->delivery_zone ? ' — ' . $booking->delivery_zone : '') : 'Di Kantor' }}
                    </span>
                    <span class="block text-slate-400">{{ $booking->pickup_type === 'delivery' ? $booking->delivery_address : $booking->pickup_location }}</span>
                    <span class="block text-slate-400">
                        Ongkos antar:
                        @if ($booking->isAwaitingDeliveryFee())
                            <strong class="text-amber-300">menunggu konfirmasi Admin</strong>
                        @else
                            <strong class="text-slate-200">Rp {{ number_format($booking->delivery_fee, 0, ',', '.') }}</strong>
                        @endif
                    </span>
                    @if ($booking->denda_per_hari)
                        <span class="block text-slate-400">Tarif denda keterlambatan: <strong class="text-rose-300">Rp {{ number_format($booking->denda_per_hari, 0, ',', '.') }} / hari</strong></span>
                    @endif
                </div>

                @if ($booking->delivery_area === 'luar_jabodetabek' && $booking->booking_status === 'pending' && auth()->user()->isAdmin())
                    <form action="{{ route('admin.rentals.delivery-fee', $booking) }}" method="POST" class="p-4 rounded-xl border border-amber-400/20 bg-amber-400/5 flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label for="delivery_fee" class="block text-xs font-bold text-amber-200 uppercase tracking-wider mb-1">Ongkos Antar Luar Jabodetabek (Rp)</label>
                            <input type="number" name="delivery_fee" id="delivery_fee" min="0" step="1000" required
                                value="{{ old('delivery_fee', (int) $booking->delivery_fee ?: '') }}"
                                class="px-3.5 py-2.5 rounded-xl bg-ink-800 border border-amber-400/30 text-sm text-slate-200">
                            @error('delivery_fee') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="px-4 py-2.5 bg-amber-500 hover:bg-amber-400 text-ink-950 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                            {{ $booking->isAwaitingDeliveryFee() ? 'Konfirmasi Ongkos' : 'Perbarui Ongkos' }}
                        </button>
                    </form>
                @elseif ($booking->isAwaitingDeliveryFee())
                    <p class="text-[11px] text-amber-300">Ongkos antar luar Jabodetabek menunggu penetapan Admin sebelum customer dapat membayar.</p>
                @endif

                @if ($booking->expired_at && $booking->booking_status === 'pending')
                    <p class="text-[11px] text-amber-300">Batas auto-cancel: {{ $booking->expired_at->format('d M Y, H:i') }}</p>
                @endif

                @if ($booking->payment && $booking->payment->isCash() && $booking->payment->payment_status !== 'verified' && in_array($booking->booking_status, ['pending', 'confirmed'], true))
                    <p class="text-[11px] text-brand-300">Pembayaran Tunai: status bayar tetap belum dibayar sampai tombol "Terima Pembayaran Tunai &amp; Serah Terima Unit" ditekan.</p>
                @endif

                @if ($booking->is_overdue)
                    <p class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-200"><strong>OVERDUE</strong> — melewati batas kembali {{ $booking->end_date->format('d M Y H:i') }}. Unit tetap terkunci sampai dikembalikan.</p>
                @endif

                {{-- Status Konfirmasi Kondisi Serah Terima dari Customer --}}
                @if ($booking->handover_dispute_note)
                    <div class="p-4 rounded-xl bg-amber-400/10 border border-amber-400/30 text-xs text-amber-200 space-y-1">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-amber-300">Laporan Masalah Kondisi Serah Terima (Customer)</span>
                        <p>{{ $booking->handover_dispute_note }}</p>
                    </div>
                @elseif ($booking->handover_acknowledged_at)
                    <div class="p-3.5 rounded-xl bg-emerald-400/10 border border-emerald-400/20 text-xs text-emerald-200">
                        <strong>Kondisi Serah Terima Dikonfirmasi Sesuai</strong> oleh customer pada {{ $booking->handover_acknowledged_at->format('d M Y, H:i') }}.
                    </div>
                @elseif ($booking->booking_status === 'ongoing')
                    <p class="text-[11px] text-slate-500">Menunggu konfirmasi kondisi awal serah terima dari customer.</p>
                @endif
            </div>

            {{-- Unit Pengganti (Reassign Car) --}}
            @if (in_array($booking->booking_status, ['pending', 'confirmed'], true))
                <div id="reassign-car" class="rounded-2xl border {{ $blockingOverdue ? 'border-rose-500/40 bg-rose-500/[0.05]' : 'border-white/[0.07] bg-ink-850' }} p-6">
                    <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-2">Ganti Unit Pengganti</h2>
                    @if ($blockingOverdue)
                        <p class="mb-3 text-xs text-rose-200">
                            Unit ini masih dibawa penyewa sebelumnya (<a class="underline" href="{{ route('admin.rentals.show', $blockingOverdue) }}">#{{ $blockingOverdue->id }} {{ $blockingOverdue->borrower_name ?? $blockingOverdue->user->name }}</a>)
                            yang terlambat mengembalikan. Pindahkan pesanan ini ke unit lain agar tidak terbengkalai.
                        </p>
                    @else
                        <p class="mb-3 text-xs text-slate-400">Pindahkan pesanan ke mobil lain. Hanya mobil yang kosong pada jadwal pesanan ini yang ditampilkan; harga dan tarif denda tetap.</p>
                    @endif
                    @if ($replacementCars->isEmpty())
                        <p class="text-xs text-amber-300">Tidak ada mobil lain yang kosong pada jadwal ini.</p>
                    @else
                        <form action="{{ route('admin.rentals.reassign-car', $booking) }}" method="POST" class="flex flex-wrap items-end gap-3" onsubmit="return confirm('Ganti unit untuk pesanan ini?')">
                            @csrf
                            <select name="car_id" required class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2.5 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                                <option value="">-- Pilih unit pengganti --</option>
                                @foreach ($replacementCars as $rc)
                                    <option value="{{ $rc->id }}">{{ $rc->brand }} {{ $rc->name }} ({{ $rc->plate_number }}) · {{ $rc->category->name ?? '-' }} · Rp {{ number_format($rc->price_per_day, 0, ',', '.') }}/hari</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-4 py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Ganti Unit</button>
                        </form>
                        @error('car_id') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                    @endif
                </div>
            @endif

            {{-- Form Pengembalian --}}
            @if (in_array($booking->booking_status, ['confirmed', 'ongoing'], true) && ($booking->carReturn?->return_status ?? 'pending') !== 'completed')
                @php
                    $existingReturn = $booking->carReturn;
                    $defaultTemplates = [
                        'Mobil diserahkan kepada penyewa dalam kondisi baik.',
                        'Mobil masih dalam masa sewa (ongoing).',
                    ];
                    $rawCondition = $existingReturn ? trim((string) $existingReturn->condition_description) : '';
                    $hasCancelRequest = $booking->cancel_requested_at !== null;
                    $customerCondition = ($rawCondition !== '' && !in_array($rawCondition, $defaultTemplates, true))
                        ? $rawCondition
                        : '';
                    $prefilledCondition = old('condition_description', $customerCondition);
                    $ratePerDay = $booking->denda_per_hari > 0 ? (float) $booking->denda_per_hari : $booking->car->lateFeePerDay();
                @endphp

                <div class="rounded-2xl border border-indigo-400/20 bg-ink-850 p-6">
                    <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Proses Pengembalian Mobil</h2>

                    @if ($errors->any())
                        <div class="mb-4 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-200 space-y-1">
                            <p class="font-bold text-rose-300">Gagal memproses pengembalian:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($customerCondition !== '')
                        <div class="mb-4 p-3.5 rounded-xl bg-amber-400/10 border border-amber-400/20 flex items-center gap-2.5 text-xs text-amber-200">
                            <i data-lucide="bell-ring" class="w-4 h-4 text-amber-300 shrink-0"></i>
                            <span>
                                <strong>Catatan kondisi mobil telah diisi/diperbarui oleh Customer.</strong> Anda masih dapat menyesuaikan sebelum menekan <em>Selesaikan Pengembalian</em>.
                            </span>
                        </div>
                    @endif

                    <form action="{{ route('admin.rentals.return', $booking) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="odometer_end" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Odometer Akhir (km) <span class="text-rose-400">*</span></label>
                                <input type="number" name="odometer_end" id="odometer_end" required min="{{ (int) ($booking->odometer_start ?? 0) }}"
                                    value="{{ old('odometer_end', $booking->odometer_start ?? 0) }}"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                @if ($booking->odometer_start !== null)
                                    <p class="text-[11px] text-slate-500 mt-1">Odometer awal: {{ number_format($booking->odometer_start, 0, ',', '.') }} km</p>
                                @endif
                                @error('odometer_end') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="fuel_level_end" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Level BBM Akhir <span class="text-rose-400">*</span></label>
                                <select name="fuel_level_end" id="fuel_level_end" required class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                    <option value="">-- Pilih Level BBM --</option>
                                    @foreach (['full' => 'Full', '3/4' => '3/4', '1/2' => '1/2', '1/4' => '1/4', 'empty' => 'Empty'] as $val => $lbl)
                                        <option value="{{ $val }}" @selected(old('fuel_level_end', $booking->fuel_level_start ?? 'full') === $val)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                @if ($booking->fuel_level_start)
                                    <p class="text-[11px] text-slate-500 mt-1">BBM awal: {{ strtoupper($booking->fuel_level_start) }}</p>
                                @endif
                                @error('fuel_level_end') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="actual_return_date" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Tanggal Pengembalian Aktual *</label>
                                <input type="datetime-local" name="actual_return_date" id="actual_return_date"
                                    min="{{ now()->format('Y-m-d\TH:i') }}"
                                    data-end="{{ $booking->end_date->format('Y-m-d\TH:i') }}" data-rate="{{ $ratePerDay ?? 0 }}"
                                    value="{{ old('actual_return_date', now()->format('Y-m-d\TH:i')) }}" required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                @error('actual_return_date') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="p-3.5 rounded-xl bg-rose-400/5 border border-rose-400/20 text-xs text-slate-300">
                                <span class="block font-bold uppercase text-[10px] text-rose-300 tracking-wider">Tarif denda mobil ini</span>
                                <span class="font-display text-sm font-bold text-white">Rp {{ number_format($ratePerDay, 0, ',', '.') }} / hari</span>
                                <span id="lateFeePreview" class="block mt-1 text-[11px] text-slate-400"></span>
                                <span class="block text-[10px] text-slate-500 mt-1">Dihitung otomatis dari selisih hari setelah {{ $booking->end_date->format('d M Y H:i') }}.</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="denda_kerusakan" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Denda Kerusakan (Rp)</label>
                                <input type="number" name="denda_kerusakan" id="denda_kerusakan" min="0" step="1000"
                                    value="{{ old('denda_kerusakan', (int) ($existingReturn->denda_kerusakan ?? 0)) }}"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                @error('denda_kerusakan') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="catatan_kerusakan" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Keterangan Kerusakan <span class="text-slate-500 normal-case font-normal">(wajib jika ada denda)</span></label>
                                <textarea name="catatan_kerusakan" id="catatan_kerusakan" rows="2" maxlength="1000"
                                    placeholder="Contoh: Lecet bumper depan, spion kiri patah."
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 placeholder-slate-600 resize-none focus:border-brand-400 focus:outline-none">{{ old('catatan_kerusakan', $existingReturn->catatan_kerusakan ?? '') }}</textarea>
                                @error('catatan_kerusakan') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="return_photo" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">
                                Foto Bukti Kerusakan / Pengembalian
                                <span id="returnPhotoRequiredMark" class="text-rose-400 hidden">*</span>
                                <span class="text-slate-500 normal-case font-normal">(wajib jika ada denda kerusakan · JPG/PNG/WEBP, maks. 2MB)</span>
                            </label>
                            <input type="file" name="return_photo" id="return_photo" accept="image/jpeg,image/png,image/webp"
                                class="w-full rounded-xl bg-ink-800 border border-white/10 px-3.5 py-2 text-xs text-slate-300 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-500 focus:border-brand-400 focus:outline-none">
                            @error('return_photo') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="condition_description" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Kondisi Mobil Saat Kembali *</label>
                            <textarea name="condition_description" id="condition_description" rows="3" required
                                placeholder="Contoh: Mobil diserahkan kembali dalam kondisi baik, bersih, bensin full, bodi mulus tanpa lecet."
                                class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 placeholder-slate-600 resize-none focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">{{ $prefilledCondition }}</textarea>
                            @error('condition_description')
                                <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($customerCondition !== '')
                            <p class="text-xs font-bold text-rose-300">
                                *Permintaan pengembalian mobil oleh customer.
                            </p>
                        @endif

                        @if ($hasCancelRequest)
                            <p class="text-xs font-bold text-rose-300">
                                *Permintaan untuk pembatalan
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                Selesaikan Pengembalian
                            </button>

                            @if ($hasCancelRequest)
                                <button type="button"
                                    onclick="if (confirm('Yakin ingin membatalkan booking ini? Uang booking tidak akan dikembalikan.')) { document.getElementById('admin-cancel-ongoing-form').submit(); }"
                                    class="px-6 py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                    Batalkan Booking
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            @elseif ($booking->carReturn)
                @php
                    $rawReturnCondition = trim((string) $booking->carReturn->condition_description);
                    $isCancelledByCustomer = $booking->booking_status === 'cancelled'
                        && str_contains($rawReturnCondition, '[PERMINTAAN_PEMBATALAN]');
                    $cleanReturnCondition = trim(str_replace(
                        [
                            '[PERMINTAAN_PEMBATALAN] Customer mengajukan permintaan pembatalan sewa (uang booking tidak dikembalikan).',
                            '[PERMINTAAN_PEMBATALAN] Customer membatalkan sewa (uang booking tidak dikembalikan).',
                            '[PERMINTAAN_PEMBATALAN]',
                        ],
                        '',
                        $rawReturnCondition
                    ));
                @endphp

                <div class="rounded-2xl border {{ $isCancelledByCustomer ? 'border-rose-400/20' : 'border-white/[0.07]' }} bg-ink-850 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">
                            {{ $isCancelledByCustomer ? 'Status Pembatalan Sewa' : 'Catatan Pengembalian' }}
                        </h2>
                        @if ($isCancelledByCustomer)
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-rose-400/10 text-rose-300 border border-rose-400/20">
                                Dibatalkan
                            </span>
                        @else
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-emerald-400/10 text-emerald-300 border border-emerald-400/20">
                                Selesai (Terkunci)
                            </span>
                        @endif
                    </div>

                    @if ($isCancelledByCustomer)
                        <p class="text-xs font-bold text-rose-300 mb-3">
                            *Booking dibatalkan oleh customer saat masa sewa berjalan (uang yang digunakan untuk booking tidak kembali).
                        </p>
                    @endif

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs mb-3">
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Status</span>
                            <span class="font-semibold text-slate-200 uppercase">{{ $booking->booking_status === 'cancelled' ? 'CANCELLED' : $booking->carReturn->return_status }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Kembali Aktual</span>
                            <span class="font-semibold text-slate-200">{{ $booking->carReturn->actual_return_date ? $booking->carReturn->actual_return_date->format('d M Y H:i') : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Denda Telat ({{ $booking->carReturn->late_days }} hari)</span>
                            <span class="font-semibold {{ $booking->carReturn->late_fee > 0 ? 'text-rose-300' : 'text-emerald-300' }}">
                                Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Denda Kerusakan</span>
                            <span class="font-semibold text-slate-200">Rp {{ number_format($booking->carReturn->denda_kerusakan ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Total Denda</span>
                            <span class="font-display font-bold text-rose-300">Rp {{ number_format($booking->carReturn->total_fine, 0, ',', '.') }}</span>
                        </div>
                        @if ($booking->carReturn->hasFine())
                            <div>
                                <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Status Denda</span>
                                <span class="font-semibold text-slate-200 uppercase">{{ $booking->carReturn->fine_status }}</span>
                                <a href="{{ route('admin.fines.index', ['status' => 'all']) }}" class="block text-brand-300 hover:text-brand-200 mt-0.5">Kelola denda</a>
                            </div>
                        @endif
                    </div>
                    @if ($booking->carReturn->catatan_kerusakan)
                        <p class="text-xs text-rose-300 pb-2"><strong>Keterangan Kerusakan:</strong> {{ $booking->carReturn->catatan_kerusakan }}</p>
                    @endif
                    @if ($cleanReturnCondition !== '')
                        <p class="text-xs text-slate-400 pt-3 border-t border-white/[0.07]">
                            <strong class="text-slate-200">{{ $isCancelledByCustomer ? 'Catatan:' : 'Kondisi Mobil Saat Kembali:' }}</strong> {{ $cleanReturnCondition }}
                        </p>
                    @endif
                    @if ($booking->carReturn->return_photo)
                        <div class="pt-3 mt-3 border-t border-white/[0.07]">
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-2">Foto Bukti Pengembalian / Kerusakan</span>
                            <a href="{{ \App\Services\PublicStorageService::url($booking->carReturn->return_photo) }}" target="_blank" class="inline-block group">
                                <img src="{{ \App\Services\PublicStorageService::url($booking->carReturn->return_photo) }}" alt="Bukti Pengembalian" class="h-36 w-auto object-cover rounded-xl border border-white/[0.08] transition-opacity group-hover:opacity-90">
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Kolom Kanan --}}
        <div class="space-y-6">
            {{-- Panel Pembayaran --}}
            <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
                <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Pembayaran</h2>
                @if ($booking->payment)
                    <div class="space-y-2.5 text-xs mb-4">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Metode</span>
                            <span class="font-semibold text-slate-200">{{ $booking->payment->payment_method }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nominal</span>
                            <span class="font-display font-semibold text-slate-200">Rp {{ number_format($booking->payment->amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status</span>
                            <span class="font-bold uppercase {{ $booking->payment->payment_status === 'verified' ? 'text-emerald-300' : ($booking->payment->payment_status === 'rejected' ? 'text-rose-300' : 'text-amber-300') }}">
                                {{ $booking->payment->payment_status }}
                            </span>
                        </div>
                    </div>

                    @if ($booking->payment->proof_image)
                        <a href="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" target="_blank" class="block mb-4 group">
                            <img src="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" alt="Bukti Bayar" class="w-full h-44 object-cover rounded-xl border border-white/[0.08] transition-opacity group-hover:opacity-90">
                        </a>
                    @elseif ($booking->payment->isCash())
                        <div class="p-4 rounded-xl bg-ink-800/60 border border-white/[0.06] text-center text-xs text-slate-400 mb-4">Pembayaran tunai — tidak ada bukti transfer. Uang diterima saat serah terima unit.</div>
                    @else
                        <div class="p-4 rounded-xl bg-ink-800/60 border border-white/[0.06] text-center text-xs text-slate-500 mb-4">Belum ada foto bukti transfer.</div>
                    @endif

                    @if ($booking->payment->payment_status === 'pending' && $booking->booking_status === 'pending')
                        <div class="grid grid-cols-2 gap-2">
                            <form action="{{ route('admin.payments.verify', $booking->payment) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                    {{ $booking->payment->isCash() ? 'Setujui Pesanan' : 'Verify' }}
                                </button>
                            </form>
                            <form action="{{ route('admin.payments.reject', $booking->payment) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full py-2 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                    Reject
                                </button>
                            </form>
                        </div>
                    @endif
                @else
                    <p class="text-xs text-slate-500">Belum ada catatan pembayaran.</p>
                @endif
            </div>

            {{-- Panel Ulasan Customer --}}
            @if ($booking->review)
                <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Ulasan Customer</h2>
                        <span class="text-xs font-bold text-amber-300 bg-amber-400/10 border border-amber-400/20 px-2.5 py-0.5 rounded-full">
                            {{ $booking->review->rating }}/5
                        </span>
                    </div>

                    <div class="text-amber-400 text-lg tracking-widest leading-none">
                        {{ str_repeat('★', (int) $booking->review->rating) }}<span class="text-slate-700">{{ str_repeat('★', max(0, 5 - (int) $booking->review->rating)) }}</span>
                    </div>

                    @if ($booking->review->comment)
                        <p class="mt-3 text-xs text-slate-300 leading-relaxed bg-ink-800/60 p-3.5 rounded-xl border border-white/[0.06]">
                            "{{ $booking->review->comment }}"
                        </p>
                    @else
                        <p class="mt-2 text-xs text-slate-500 italic">Customer memberikan rating tanpa komentar tertulis.</p>
                    @endif

                    @if ($booking->review->created_at)
                        <p class="mt-3 text-[11px] text-slate-600">
                            Dikirim pada {{ $booking->review->created_at->format('d M Y, H:i') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Form tersembunyi untuk pembatalan booking ongoing oleh Admin --}}
    @if ($booking->booking_status === 'ongoing' && $booking->cancel_requested_at)
        <form id="admin-cancel-ongoing-form" action="{{ route('admin.rentals.cancel', $booking) }}" method="POST" class="hidden">
            @csrf
        </form>
    @endif
@endsection

@push('scripts')
<script>
    // Pratinjau saja; denda final dihitung ulang oleh server saat pengembalian disimpan.
    (function () {
        const input = document.getElementById('actual_return_date');
        const out = document.getElementById('lateFeePreview');
        if (input && out) {
            function render() {
                const end = new Date(input.dataset.end);
                const actual = new Date(input.value);
                const rate = parseFloat(input.dataset.rate || 0);
                if (isNaN(actual) || actual <= end) { out.textContent = 'Tepat waktu: denda keterlambatan Rp 0'; return; }
                const days = Math.max(1, Math.ceil((actual - end) / 86400000));
                out.textContent = 'Terlambat ' + days + ' hari = Rp ' + (days * rate).toLocaleString('id-ID') + ' (pratinjau)';
            }
            input.addEventListener('input', render);
            render();
        }

        // wajibkan unggah foto jika kerusakan > 0
        const damageInput = document.getElementById('denda_kerusakan');
        const photoInput = document.getElementById('return_photo');
        const requiredMark = document.getElementById('returnPhotoRequiredMark');
        if (damageInput && photoInput) {
            function togglePhotoRequired() {
                const hasDamage = parseFloat(damageInput.value || 0) > 0;
                photoInput.required = hasDamage;
                if (requiredMark) {
                    requiredMark.classList.toggle('hidden', !hasDamage);
                }
            }
            damageInput.addEventListener('input', togglePhotoRequired);
            togglePhotoRequired();
        }
    })();
</script>
@endpush