@extends('layouts.dashboard')

@section('title', 'Edit Mobil')
@section('page-title', 'Edit Mobil')

@section('content')
    <div class="mb-8">
        <a href="{{ route('admin.cars.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Mobil
        </a>
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Armada</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Edit {{ $car->brand }} {{ $car->name }}</h1>
    </div>

    <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 max-w-3xl">
        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        @php $inputCls = 'w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none'; @endphp
        <form action="{{ route('admin.cars.update', $car) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category_id" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Kategori *</label>
                    <select name="category_id" id="category_id" required class="{{ $inputCls }}">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $car->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Status *</label>
                    <select name="status" id="status" required class="{{ $inputCls }}">
                        <option value="available" {{ old('status', $car->status) === 'available' ? 'selected' : '' }}>Available</option>
                        <option value="unavailable" {{ old('status', $car->status) === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
                        <option value="maintenance" {{ old('status', $car->status) === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="brand" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Merek *</label>
                    <input type="text" name="brand" id="brand" value="{{ old('brand', $car->brand) }}" required class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nama Mobil *</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $car->name) }}" required class="{{ $inputCls }}">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="plate_number" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nomor Plat *</label>
                    <input type="text" name="plate_number" id="plate_number" value="{{ old('plate_number', $car->plate_number) }}" required class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="year" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Tahun *</label>
                    <input type="number" name="year" id="year" value="{{ old('year', $car->year) }}" required class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="seats" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Jumlah Kursi *</label>
                    <input type="number" name="seats" id="seats" value="{{ old('seats', $car->seats) }}" required class="{{ $inputCls }}">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="transmission" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Transmisi *</label>
                    <select name="transmission" id="transmission" required class="{{ $inputCls }}">
                        <option value="automatic" {{ old('transmission', $car->transmission) === 'automatic' ? 'selected' : '' }}>Automatic</option>
                        <option value="manual" {{ old('transmission', $car->transmission) === 'manual' ? 'selected' : '' }}>Manual</option>
                    </select>
                </div>
                <div>
                    <label for="price_per_day" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Harga per Hari (Rp) *</label>
                    <input type="number" name="price_per_day" id="price_per_day" value="{{ old('price_per_day', (int) $car->price_per_day) }}" required class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="denda_per_hari" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Denda per Hari (Rp) *</label>
                    <input type="number" name="denda_per_hari" id="denda_per_hari" value="{{ old('denda_per_hari', (int) $car->denda_per_hari) }}" required min="0" step="1000" placeholder="100000" class="{{ $inputCls }}">
                    <span class="text-[10px] text-slate-500">Dikenakan per hari keterlambatan pengembalian.</span>
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Deskripsi</label>
                <textarea name="description" id="description" rows="3" class="{{ $inputCls }} resize-none">{{ old('description', $car->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div>
                    <label for="image" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Ganti Foto Utama (Opsional)</label>
                    <input type="file" name="image" id="image" accept="image/*" class="w-full px-3 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-brand-600 file:text-white">
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-500 mb-1.5">Foto Saat Ini:</span>
                    <img src="{{ $car->image_url }}" alt="{{ $car->name }}" class="h-16 rounded-lg border border-white/[0.08] object-cover">
                </div>
            </div>

            <div>
                <label for="gallery" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Tambah Foto Galeri (Opsional)</label>
                <input type="file" name="gallery[]" id="gallery" accept="image/*" multiple class="w-full px-3 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white/10 file:text-slate-200">
                @if ($car->images->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($car->images as $img)
                            <img src="{{ \App\Services\PublicStorageService::url($img->image_path) }}" alt="Galeri" class="h-14 w-20 rounded-lg border border-white/[0.08] object-cover">
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-white/[0.07]">
                <h3 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Dokumen &amp; Legalitas</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="stnk_number" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">No. STNK</label>
                        <input type="text" name="stnk_number" id="stnk_number" value="{{ old('stnk_number', $car->stnk_number) }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label for="stnk_expiry" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Masa Berlaku STNK</label>
                        <input type="date" name="stnk_expiry" id="stnk_expiry" value="{{ old('stnk_expiry', $car->stnk_expiry?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label for="tax_due_date" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Jatuh Tempo Pajak</label>
                        <input type="date" name="tax_due_date" id="tax_due_date" value="{{ old('tax_due_date', $car->tax_due_date?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label for="insurance_expiry" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Masa Berlaku Asuransi</label>
                        <input type="date" name="insurance_expiry" id="insurance_expiry" value="{{ old('insurance_expiry', $car->insurance_expiry?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label for="next_service_date" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Jadwal Servis Berikutnya</label>
                        <input type="date" name="next_service_date" id="next_service_date" value="{{ old('next_service_date', $car->next_service_date?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                    </div>
                </div>
            </div>

            <div class="pt-3 flex justify-end gap-3">
                <a href="{{ route('admin.cars.index') }}" class="px-5 py-2.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-xl transition-colors">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Perbarui Mobil</button>
            </div>
        </form>
    </div>
@endsection
