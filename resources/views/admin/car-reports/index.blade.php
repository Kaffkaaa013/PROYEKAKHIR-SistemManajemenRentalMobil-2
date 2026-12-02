@extends('layouts.dashboard')

@section('title', 'Laporan Mobil Bermasalah')
@section('page-title', 'Laporan Mobil Bermasalah')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Laporan Mobil Bermasalah</h1>
            <p class="mt-1 text-sm text-slate-500">Laporan dari Petugas. Mobil terlapor berstatus Maintenance sampai laporan diselesaikan.</p>
        </div>
        <div class="flex gap-2 text-xs font-bold">
            @foreach (['open' => 'Terbuka', 'resolved' => 'Selesai', 'all' => 'Semua'] as $key => $label)
                <a href="{{ route('admin.car-reports.index', ['status' => $key]) }}"
                   class="px-3.5 py-2 rounded-xl border {{ $status === $key ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($reports as $r)
            <div class="bg-white rounded-2xl border {{ $r->status === 'open' ? 'border-amber-200' : 'border-slate-100' }} p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-black text-slate-900">{{ $r->car->brand }} {{ $r->car->name }} <span class="font-mono text-xs text-slate-500">{{ $r->car->plate_number }}</span></p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ \App\Models\CarReport::ISSUE_TYPES[$r->issue_type] ?? $r->issue_type }} &middot; dilapor {{ $r->reporter->name ?? '-' }} &middot; {{ $r->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <span class="text-[10px] font-bold uppercase px-2.5 py-1 rounded-full {{ $r->status === 'open' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $r->status === 'open' ? 'Terbuka' : 'Selesai' }}</span>
                </div>
                <p class="mt-3 text-sm text-slate-700 whitespace-pre-line">{{ $r->description }}</p>

                @if ($r->status === 'open')
                    <form action="{{ route('admin.car-reports.resolve', $r) }}" method="POST" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <input type="text" name="resolution_note" maxlength="500" placeholder="Catatan penyelesaian (opsional)" class="flex-1 min-w-48 px-3.5 py-2 border border-slate-200 rounded-xl text-xs">
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl cursor-pointer">Tandai Selesai &amp; Aktifkan Mobil</button>
                    </form>
                @else
                    <p class="mt-3 text-[11px] text-slate-500">Diselesaikan {{ $r->resolver->name ?? '-' }} pada {{ $r->resolved_at?->format('d M Y H:i') }}{{ $r->resolution_note ? ' - ' . $r->resolution_note : '' }}</p>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-100 p-10 text-center text-sm text-slate-400">Tidak ada laporan.</div>
        @endforelse
    </div>
    <div class="mt-5">{{ $reports->links() }}</div>
@endsection
