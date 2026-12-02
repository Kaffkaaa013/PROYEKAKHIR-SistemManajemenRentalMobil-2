@extends('layouts.dashboard')

@section('title', 'Lapor Mobil Bermasalah')
@section('page-title', 'Lapor Mobil Bermasalah')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Lapor Mobil Bermasalah / Butuh Servis</h1>
        <p class="mt-1 text-sm text-slate-500">Laporan diteruskan ke Admin. Mobil otomatis berstatus <strong>Maintenance</strong> dan tidak tampil/tidak bisa disewa di halaman Customer.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
            @if ($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                    <ul class="list-disc list-inside space-y-0.5">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
                </div>
            @endif

            <form action="{{ route('admin.car-reports.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="car_id" class="block text-xs font-bold text-slate-700 uppercase mb-1">Mobil *</label>
                    <select name="car_id" id="car_id" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm">
                        <option value="">-- Pilih Mobil --</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}" @selected((string) old('car_id', $selectedCarId) === (string) $car->id)>
                                {{ $car->brand }} {{ $car->name }} - {{ $car->plate_number }} ({{ $car->status }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="issue_type" class="block text-xs font-bold text-slate-700 uppercase mb-1">Jenis Masalah *</label>
                    <select name="issue_type" id="issue_type" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm">
                        @foreach ($issueTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('issue_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="description" class="block text-xs font-bold text-slate-700 uppercase mb-1">Keterangan *</label>
                    <textarea name="description" id="description" rows="4" required minlength="5" maxlength="1000"
                        placeholder="Jelaskan masalah atau kebutuhan servis, mis. AC tidak dingin, ban kiri depan aus."
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm resize-none">{{ old('description') }}</textarea>
                </div>
                <button type="submit" onclick="return confirm('Kirim laporan? Mobil akan langsung berstatus Maintenance.')"
                    class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl cursor-pointer">Kirim Laporan ke Admin</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm h-fit">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-3">Laporan Saya</h2>
            @forelse ($myReports as $r)
                <div class="py-2.5 border-b border-slate-100 last:border-0 text-xs">
                    <div class="flex justify-between gap-2">
                        <strong>{{ $r->car->brand }} {{ $r->car->name }}</strong>
                        <span class="font-bold uppercase {{ $r->status === 'open' ? 'text-amber-600' : 'text-emerald-600' }}">{{ $r->status === 'open' ? 'Diproses' : 'Selesai' }}</span>
                    </div>
                    <p class="text-slate-500 mt-0.5">{{ \App\Models\CarReport::ISSUE_TYPES[$r->issue_type] ?? $r->issue_type }} &middot; {{ $r->created_at->format('d M H:i') }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada laporan.</p>
            @endforelse
        </div>
    </div>
@endsection
