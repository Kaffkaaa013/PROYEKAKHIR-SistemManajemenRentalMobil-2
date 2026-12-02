@extends('layouts.dashboard')

@section('title', 'Kelola Booking #' . $booking->id)
@section('page-title', 'Detail Booking #' . $booking->id)

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('admin.rentals.index') }}" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1 mb-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Booking
            </a>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Kelola Booking #{{ $booking->id }}</h1>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">No. Invoice: {{ $booking->display_invoice_number }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($booking->booking_status === 'confirmed')
                <form action="{{ route('admin.rentals.handover', $booking) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                    @csrf
                    @if ($booking->with_driver)
                        <select name="driver_id" required title="Wajib pilih sopir untuk booking dengan sopir" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                            <option value="">-- Pilih Sopir (Wajib) --</option>
                            @foreach (\App\Models\Driver::where('status', '!=', 'inactive')->orderBy('name')->get() as $drv)
                                <option value="{{ $drv->id }}" @selected($booking->driver_id === $drv->id)>
                                    {{ $drv->name }} ({{ $drv->status }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                    <input type="number" name="odometer_start" required min="0" placeholder="Odometer Awal (km) *" class="w-36 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                    <select name="fuel_level_start" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                        <option value="">-- BBM Awal * --</option>
                        <option value="full">Full</option>
                        <option value="3/4">3/4</option>
                        <option value="1/2">1/2</option>
                        <option value="1/4">1/4</option>
                        <option value="empty">Empty</option>
                    </select>
                    <input type="file" name="handover_photo" required accept="image/*" title="Foto Serah Terima (Wajib)" class="text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer">
                        Serahkan Mobil (Mulai Sewa)
                    </button>
                </form>
            @endif

            @if (in_array($booking->booking_status, ['pending', 'confirmed'], true))
                <form action="{{ route('admin.rentals.cancel', $booking) }}" method="POST" onsubmit="return confirm('Batalkan booking ini?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-xl border border-rose-200 cursor-pointer">
                        Batalkan Booking
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- Info Customer & Mobil --}}
            <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Informasi Sewa</h2>
                    <span class="text-xs font-bold uppercase px-3 py-1 rounded-full {{ $booking->booking_status === 'cancelled' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-800' }}">
                        {{ $booking->booking_status }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-3.5 rounded-xl bg-slate-50">
                        <span class="text-slate-400 uppercase font-bold block mb-1">Penyewa</span>
                        <p class="font-bold text-sm text-slate-900">{{ $booking->user->name }}</p>
                        <p class="text-slate-600">{{ $booking->user->email }}</p>
                        <p class="text-slate-600">{{ $booking->user->phone }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50">
                        <span class="text-slate-400 uppercase font-bold block mb-1">Unit Mobil</span>
                        <p class="font-bold text-sm text-slate-900">{{ $booking->car->brand }} {{ $booking->car->name }}</p>
                        <p class="text-slate-600 font-mono">{{ $booking->car->plate_number }}</p>
                        <p class="text-slate-600">Rp {{ number_format($booking->car->price_per_day, 0, ',', '.') }} / hari</p>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4 pt-2 text-xs">
                    <div>
                        <span class="text-slate-400 block">Mulai</span>
                        <span class="font-bold text-slate-800">{{ $booking->start_date->format('d M Y, H:i') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Batas Kembali</span>
                        <span class="font-bold text-slate-800">{{ $booking->end_date->format('d M Y, H:i') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Total ({{ $booking->total_days }} hari)</span>
                        <span class="font-black text-[#0f2557]">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100 text-xs">
                    <div>
                        <span class="text-slate-400 block">Peminjam</span>
                        <span class="font-bold text-slate-800">{{ $booking->borrower_name ?? $booking->user->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Kontak Peminjam</span>
                        <span class="font-bold text-slate-800">{{ $booking->borrower_phone ?? $booking->user->phone ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Layanan</span>
                        <span class="font-bold text-slate-800">{{ $booking->with_driver ? 'Dengan Sopir (+Rp ' . number_format($booking->driver_fee, 0, ',', '.') . ')' : 'Lepas Kunci' }}</span>
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 text-xs space-y-1">
                    <span class="text-slate-400 block">Pengambilan</span>
                    <span class="font-bold text-slate-800">
                        {{ $booking->pickup_type === 'delivery' ? 'Diantar ke Lokasi' . ($booking->delivery_zone ? ' - ' . $booking->delivery_zone : '') : 'Di Kantor' }}
                    </span>
                    <span class="block text-slate-600">{{ $booking->pickup_type === 'delivery' ? $booking->delivery_address : $booking->pickup_location }}</span>
                    <span class="block text-slate-600">
                        Ongkos antar:
                        @if ($booking->isAwaitingDeliveryFee())
                            <strong class="text-amber-600">menunggu konfirmasi Admin</strong>
                        @else
                            <strong>Rp {{ number_format($booking->delivery_fee, 0, ',', '.') }}</strong>
                        @endif
                    </span>
                    @if ($booking->denda_per_hari)
                        <span class="block text-slate-600">Tarif denda keterlambatan: <strong class="text-rose-600">Rp {{ number_format($booking->denda_per_hari, 0, ',', '.') }} / hari</strong></span>
                    @endif
                </div>

                @if ($booking->delivery_area === 'luar_jabodetabek' && $booking->booking_status === 'pending' && auth()->user()->isAdmin())
                    <form action="{{ route('admin.rentals.delivery-fee', $booking) }}" method="POST" class="p-4 rounded-xl border border-amber-200 bg-amber-50 flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label for="delivery_fee" class="block text-xs font-bold text-amber-900 uppercase mb-1">Tetapkan Ongkos Antar Luar Jabodetabek (Rp)</label>
                            <input type="number" name="delivery_fee" id="delivery_fee" min="0" step="1000" required
                                value="{{ old('delivery_fee', (int) $booking->delivery_fee ?: '') }}"
                                class="px-3.5 py-2.5 border border-amber-300 rounded-xl text-sm bg-white">
                            @error('delivery_fee') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl cursor-pointer">
                            {{ $booking->isAwaitingDeliveryFee() ? 'Konfirmasi Ongkos' : 'Perbarui Ongkos' }}
                        </button>
                    </form>
                @elseif ($booking->isAwaitingDeliveryFee())
                    <p class="text-[11px] text-amber-700">Ongkos antar luar Jabodetabek menunggu penetapan Admin sebelum customer dapat membayar.</p>
                @endif

                @if ($booking->payment_deadline && $booking->booking_status === 'pending')
                    <p class="text-[11px] text-amber-700">Tenggat bayar: {{ $booking->payment_deadline->format('d M Y, H:i') }}</p>
                @endif
            </div>

            {{-- Form Pengembalian Mobil (Hanya aktif selama Ongoing & belum selesai) atau Ringkasan Final (Terkunci) --}}
            @if ($booking->booking_status === 'ongoing' && ($booking->carReturn?->return_status ?? 'pending') !== 'completed')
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

                <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm">
                    <h2 class="text-sm font-bold text-indigo-900 uppercase tracking-wider mb-4">Proses Pengembalian Mobil</h2>

                    {{-- Badge notifikasi jika customer sudah mengisi/memperbarui catatan --}}
                    @if ($customerCondition !== '')
                        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 flex items-center gap-2.5 text-xs text-amber-800">
                            <i data-lucide="bell-ring" class="w-4 h-4 text-amber-600 shrink-0"></i>
                            <span>
                                <strong>Catatan kondisi mobil telah diisi/diperbarui oleh Customer.</strong> Anda masih dapat menyesuaikan catatan di bawah sebelum menekan <em>Selesaikan Pengembalian</em>.
                            </span>
                        </div>
                    @endif

                    <form action="{{ route('admin.rentals.return', $booking) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="odometer_end" class="block text-xs font-bold text-slate-700 uppercase mb-1">Odometer Akhir (km) <span class="text-rose-500">*</span></label>
                                <input type="number" name="odometer_end" id="odometer_end" required min="{{ (int) ($booking->odometer_start ?? 0) }}"
                                    value="{{ old('odometer_end', $booking->odometer_start ?? 0) }}"
                                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm">
                                @if ($booking->odometer_start !== null)
                                    <p class="text-[11px] text-slate-500 mt-1">Odometer awal: {{ number_format($booking->odometer_start, 0, ',', '.') }} km</p>
                                @endif
                                @error('odometer_end') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="fuel_level_end" class="block text-xs font-bold text-slate-700 uppercase mb-1">Level BBM Akhir <span class="text-rose-500">*</span></label>
                                <select name="fuel_level_end" id="fuel_level_end" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm bg-white">
                                    <option value="">-- Pilih Level BBM --</option>
                                    @foreach (['full' => 'Full', '3/4' => '3/4', '1/2' => '1/2', '1/4' => '1/4', 'empty' => 'Empty'] as $val => $lbl)
                                        <option value="{{ $val }}" @selected(old('fuel_level_end', $booking->fuel_level_start) === $val)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                @if ($booking->fuel_level_start)
                                    <p class="text-[11px] text-slate-500 mt-1">BBM awal: {{ strtoupper($booking->fuel_level_start) }}</p>
                                @endif
                                @error('fuel_level_end') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="actual_return_date" class="block text-xs font-bold text-slate-700 uppercase mb-1">Tanggal Pengembalian Aktual *</label>
                                <input type="datetime-local" name="actual_return_date" id="actual_return_date"
                                    min="{{ $booking->start_date->format('Y-m-d\TH:i') }}"
                                    data-end="{{ $booking->end_date->format('Y-m-d\TH:i') }}" data-rate="{{ $ratePerDay ?? 0 }}"
                                    value="{{ old('actual_return_date', now()->format('Y-m-d\TH:i')) }}" required
                                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm">
                            </div>
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-100 text-xs text-rose-800">
                                <span class="block font-bold uppercase text-[11px]">Tarif denda mobil ini</span>
                                <span class="text-sm font-black">Rp {{ number_format($ratePerDay, 0, ',', '.') }} / hari</span>
                                <span id="lateFeePreview" class="block mt-1 text-[11px]"></span>
                                <span class="block text-[10px] text-rose-600/80">Dihitung otomatis oleh sistem dari selisih hari setelah {{ $booking->end_date->format('d M Y H:i') }}.</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="odometer_end" class="block text-xs font-bold text-slate-700 uppercase mb-1">Odometer Akhir (km) <span class="text-rose-500">*</span></label>
                                <input type="number" name="odometer_end" id="odometer_end" required min="{{ (int) ($booking->odometer_start ?? 0) }}"
                                    value="{{ old('odometer_end', $booking->odometer_start ?? 0) }}"
                                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm">
                                @if ($booking->odometer_start !== null)
                                    <p class="text-[11px] text-slate-500 mt-1">Odometer awal: {{ number_format($booking->odometer_start, 0, ',', '.') }} km</p>
                                @endif
                                @error('odometer_end') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="fuel_level_end" class="block text-xs font-bold text-slate-700 uppercase mb-1">Level BBM Akhir <span class="text-rose-500">*</span></label>
                                <select name="fuel_level_end" id="fuel_level_end" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm bg-white">
                                    <option value="">-- Pilih Level BBM --</option>
                                    @foreach (['full' => 'Full', '3/4' => '3/4', '1/2' => '1/2', '1/4' => '1/4', 'empty' => 'Empty'] as $val => $lbl)
                                        <option value="{{ $val }}" @selected(old('fuel_level_end', $booking->fuel_level_start) === $val)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                @if ($booking->fuel_level_start)
                                    <p class="text-[11px] text-slate-500 mt-1">BBM awal: {{ strtoupper($booking->fuel_level_start) }}</p>
                                @endif
                                @error('fuel_level_end') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="denda_kerusakan" class="block text-xs font-bold text-slate-700 uppercase mb-1">Denda Kerusakan (Rp)</label>
                                <input type="number" name="denda_kerusakan" id="denda_kerusakan" min="0" step="1000"
                                    value="{{ old('denda_kerusakan', (int) ($existingReturn->denda_kerusakan ?? 0)) }}"
                                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm">
                                @error('denda_kerusakan') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="catatan_kerusakan" class="block text-xs font-bold text-slate-700 uppercase mb-1">Keterangan Kerusakan <span class="text-slate-400 normal-case font-normal">(wajib jika ada denda)</span></label>
                                <textarea name="catatan_kerusakan" id="catatan_kerusakan" rows="2" maxlength="1000"
                                    placeholder="Contoh: Lecet bumper depan, spion kiri patah."
                                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm resize-none">{{ old('catatan_kerusakan', $existingReturn->catatan_kerusakan ?? '') }}</textarea>
                                @error('catatan_kerusakan') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="condition_description" class="block text-xs font-bold text-slate-700 uppercase mb-1">Kondisi Mobil Saat Kembali *</label>
                            <textarea name="condition_description" id="condition_description" rows="3" required
                                placeholder="Contoh: Mobil diserahkan kembali dalam kondisi baik, bersih, bensin full, bodi mulus tanpa lecet."
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm resize-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">{{ $prefilledCondition }}</textarea>
                            @error('condition_description')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Penanda merah di atas tombol jika customer meminta pengembalian atau pembatalan --}}
                        @if ($customerCondition !== '')
                            <p class="text-xs font-bold text-rose-600">
                                *Permintaan pengembalian mobil oleh customer.
                            </p>
                        @endif

                        @if ($hasCancelRequest)
                            <p class="text-xs font-bold text-rose-600">
                                *Permintaan untuk pembatalan
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer">
                                Selesaikan Pengembalian
                            </button>

                            @if ($hasCancelRequest)
                                <button type="button"
                                    onclick="if (confirm('Yakin ingin membatalkan booking ini? Uang booking tidak akan dikembalikan.')) { document.getElementById('admin-cancel-ongoing-form').submit(); }"
                                    class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer">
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

                <div class="bg-white rounded-2xl border {{ $isCancelledByCustomer ? 'border-rose-200' : 'border-slate-100' }} p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">
                            {{ $isCancelledByCustomer ? 'Status Pembatalan Sewa' : 'Catatan Pengembalian' }}
                        </h2>
                        @if ($isCancelledByCustomer)
                            <span class="text-[11px] font-bold uppercase px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700">
                                Dibatalkan (Cancelled)
                            </span>
                        @else
                            <span class="text-[11px] font-bold uppercase px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                                Selesai (Terkunci)
                            </span>
                        @endif
                    </div>

                    @if ($isCancelledByCustomer)
                        <p class="text-xs font-bold text-rose-600 mb-3">
                            *Booking dibatalkan oleh customer saat masa sewa berjalan (uang yang digunakan untuk booking tidak kembali).
                        </p>
                    @endif

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs mb-3">
                        <div>
                            <span class="text-slate-400 block">Status</span>
                            <span class="font-bold uppercase">{{ $booking->booking_status === 'cancelled' ? 'CANCELLED' : $booking->carReturn->return_status }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Kembali Aktual</span>
                            <span class="font-bold">{{ $booking->carReturn->actual_return_date ? $booking->carReturn->actual_return_date->format('d M Y H:i') : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Denda Telat ({{ $booking->carReturn->late_days }} hari)</span>
                            <span class="font-bold {{ $booking->carReturn->late_fee > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                Rp {{ number_format($booking->carReturn->late_fee, 0, ',', '.') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Denda Kerusakan</span>
                            <span class="font-bold">Rp {{ number_format($booking->carReturn->denda_kerusakan ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Total Denda</span>
                            <span class="font-black text-rose-600">Rp {{ number_format($booking->carReturn->total_fine, 0, ',', '.') }}</span>
                        </div>
                        @if ($booking->carReturn->hasFine())
                            <div>
                                <span class="text-slate-400 block">Status Denda</span>
                                <span class="font-bold uppercase">{{ $booking->carReturn->fine_status }}</span>
                                <a href="{{ route('admin.fines.index', ['status' => 'all']) }}" class="block text-blue-600 hover:underline">Kelola denda</a>
                            </div>
                        @endif
                    </div>
                    @if ($booking->carReturn->catatan_kerusakan)
                        <p class="text-xs text-rose-700 pb-2"><strong>Keterangan Kerusakan:</strong> {{ $booking->carReturn->catatan_kerusakan }}</p>
                    @endif
                    @if ($cleanReturnCondition !== '')
                        <p class="text-xs text-slate-600 pt-3 border-t border-slate-100">
                            <strong class="text-slate-800">{{ $isCancelledByCustomer ? 'Catatan:' : 'Kondisi Mobil Saat Kembali:' }}</strong> {{ $cleanReturnCondition }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Panel Verifikasi Pembayaran & Ulasan Customer --}}
        <div class="space-y-6">
            {{-- Panel Verifikasi Pembayaran --}}
            <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Pembayaran</h2>
                @if ($booking->payment)
                    <div class="space-y-2.5 text-xs mb-4">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Metode</span>
                            <span class="font-bold">{{ $booking->payment->payment_method }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nominal</span>
                            <span class="font-bold">Rp {{ number_format($booking->payment->amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status</span>
                            <span class="font-bold uppercase {{ $booking->payment->payment_status === 'verified' ? 'text-emerald-600' : ($booking->payment->payment_status === 'rejected' ? 'text-rose-600' : 'text-amber-600') }}">
                                {{ $booking->payment->payment_status }}
                            </span>
                        </div>
                    </div>

                    @if ($booking->payment->proof_image)
                        <a href="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" target="_blank" class="block mb-4">
                            <img src="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" alt="Bukti Bayar" class="w-full h-44 object-cover rounded-xl border border-slate-200">
                        </a>
                    @else
                        <div class="p-4 rounded-xl bg-slate-50 text-center text-xs text-slate-400 mb-4">Belum ada foto bukti transfer.</div>
                    @endif

                    @if ($booking->payment->payment_status === 'pending')
                        <div class="grid grid-cols-2 gap-2">
                            <form action="{{ route('admin.payments.verify', $booking->payment) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl cursor-pointer">
                                    Verify
                                </button>
                            </form>
                            <form action="{{ route('admin.payments.reject', $booking->payment) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-xl border border-rose-200 cursor-pointer">
                                    Reject
                                </button>
                            </form>
                        </div>
                    @endif
                @else
                    <p class="text-xs text-slate-400">Belum ada catatan pembayaran.</p>
                @endif
            </div>

            {{-- Panel Ulasan Customer (Muncul otomatis jika customer sudah memberikan ulasan) --}}
            @if ($booking->review)
                <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Ulasan Customer</h2>
                        <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full">
                            {{ $booking->review->rating }}/5
                        </span>
                    </div>

                    <div class="text-amber-500 text-lg tracking-widest leading-none">
                        {{ str_repeat('★', (int) $booking->review->rating) }}<span class="text-slate-300">{{ str_repeat('★', max(0, 5 - (int) $booking->review->rating)) }}</span>
                    </div>

                    @if ($booking->review->comment)
                        <p class="mt-3 text-xs text-slate-600 leading-relaxed bg-slate-50 p-3.5 rounded-xl border border-slate-100">
                            "{{ $booking->review->comment }}"
                        </p>
                    @else
                        <p class="mt-2 text-xs text-slate-400 italic">Customer memberikan rating tanpa komentar tertulis.</p>
                    @endif

                    @if ($booking->review->created_at)
                        <p class="mt-3 text-[11px] text-slate-400">
                            Dikirim pada {{ $booking->review->created_at->format('d M Y, H:i') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Form tersembunyi untuk konfirmasi pembatalan booking ongoing oleh Admin / Petugas --}}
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
        if (!input || !out) return;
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
    })();
</script>
@endpush