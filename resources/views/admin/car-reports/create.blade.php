@extends('layouts.dashboard')

@section('title', 'Lapor Mobil Bermasalah')
@section('page-title', 'Lapor Mobil Bermasalah')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Lapor Mobil Bermasalah</h1>
            <p class="mt-1 text-sm text-slate-400">Mobil otomatis berstatus <strong class="text-amber-300">Maintenance</strong> dan tidak tampil di halaman Customer.</p>
        </div>

        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.car-reports.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-white/10 bg-ink-850 hover:bg-ink-800 text-xs font-bold text-slate-200 transition-colors">
                Daftar Semua Laporan
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-xl border border-white/[0.07] bg-ink-850 p-6">
            @if ($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
                    <ul class="list-disc list-inside space-y-0.5">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
                </div>
            @endif

            @php $inputCls = 'w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none'; @endphp
            <form action="{{ route('admin.car-reports.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="car_id" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Mobil *</label>
                    <select name="car_id" id="car_id" required class="{{ $inputCls }}">
                        <option value="">-- Pilih Mobil --</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}" @selected((string) old('car_id', $selectedCarId) === (string) $car->id)>
                                {{ $car->brand }} {{ $car->name }} — {{ $car->plate_number }} ({{ $car->status }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="issue_type" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Jenis Masalah *</label>
                    <select name="issue_type" id="issue_type" required class="{{ $inputCls }}">
                        @foreach ($issueTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('issue_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="description" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Keterangan *</label>
                    <textarea name="description" id="description" rows="4" required minlength="5" maxlength="1000"
                        placeholder="Jelaskan masalah atau kebutuhan servis, mis. AC tidak dingin, ban kiri depan aus."
                        class="{{ $inputCls }} resize-none">{{ old('description') }}</textarea>
                </div>
                <button type="submit" onclick="return confirm('Kirim laporan? Mobil akan langsung berstatus Maintenance.')"
                    class="px-6 py-2.5 bg-amber-500 hover:bg-amber-400 text-ink-950 text-xs font-bold rounded-xl transition-colors cursor-pointer">Kirim Laporan ke Admin</button>
            </form>
        </div>

        <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-6 h-fit">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Laporan Saya</h2>
            @forelse ($myReports as $r)
                <div class="py-2.5 border-b border-white/[0.05] last:border-0 text-xs">
                    <div class="flex justify-between gap-2">
                        <strong class="text-slate-200">{{ $r->car->brand }} {{ $r->car->name }}</strong>
                        <span class="font-bold uppercase {{ $r->status === 'open' ? 'text-amber-300' : 'text-emerald-300' }}">{{ $r->status === 'open' ? 'Diproses' : 'Selesai' }}</span>
                    </div>
                    <p class="text-slate-500 mt-0.5">{{ \App\Models\CarReport::ISSUE_TYPES[$r->issue_type] ?? $r->issue_type }} · {{ $r->created_at->format('d M H:i') }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada laporan.</p>
            @endforelse
        </div>
    </div>
@endsection