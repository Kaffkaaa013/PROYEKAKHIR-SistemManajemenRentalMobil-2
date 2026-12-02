@extends('layouts.dashboard')

@section('title', 'Kelola Mobil')
@section('page-title', 'Kelola Mobil')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Armada</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Kelola Mobil</h1>
            <p class="mt-2 text-sm text-slate-400">Tambah, perbarui spesifikasi, harga sewa, atau status ketersediaan mobil.</p>
        </div>
        <a href="{{ route('admin.cars.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-ink-950 text-xs font-bold rounded-xl hover:bg-brand-300 transition-colors">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Tambah Mobil</span>
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-white/[0.07] text-[10px] font-bold text-slate-500 uppercase tracking-[0.15em]">
                        <th class="px-6 py-3.5">Mobil</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Plat & Tahun</th>
                        <th class="px-6 py-3.5">Harga / Hari</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.05] text-sm">
                    @forelse ($cars as $car)
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $car->image_url }}" alt="{{ $car->name }}" class="w-14 h-10 rounded-lg object-cover bg-ink-800 border border-white/[0.06] shrink-0">
                                    <div>
                                        <p class="font-display font-semibold text-white">{{ $car->brand }} {{ $car->name }}</p>
                                        <p class="text-xs text-slate-500">{{ ucfirst($car->transmission) }} · {{ $car->seats }} kursi</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-slate-300">{{ $car->category->name ?? '-' }}</td>
                            <td class="px-6 py-4 text-xs text-slate-400">
                                <span class="font-mono font-bold block text-slate-300">{{ $car->plate_number }}</span>
                                <span class="text-slate-500">{{ $car->year }}</span>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <span class="font-display font-bold text-slate-200">Rp {{ number_format($car->price_per_day, 0, ',', '.') }}</span>
                                <span class="block text-[10px] font-semibold text-rose-300">Denda Rp {{ number_format($car->lateFeePerDay(), 0, ',', '.') }}/hari</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border
                                    {{ $car->status === 'available' ? 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' : ($car->status === 'maintenance' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : 'bg-rose-400/10 text-rose-300 border-rose-400/20') }}">
                                    {{ $car->status }}
                                </span>
                                @if ($car->hasExpiredDocuments())
                                    <span class="mt-1 inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-rose-400/10 text-rose-300 border border-rose-400/20" title="{{ implode(', ', $car->expiredDocumentsList()) }}">
                                        Dokumen expired
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.cars.edit', $car) }}" class="inline-block px-3 py-1.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-lg transition-colors">
                                    Edit
                                </a>
                                <form action="{{ route('admin.cars.destroy', $car) }}" method="POST" class="inline" onsubmit="return confirm('Hapus mobil {{ $car->brand }} {{ $car->name }} dari katalog? Riwayat transaksi tetap tersimpan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada data mobil.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-white/[0.07]">
            {{ $cars->links() }}
        </div>
    </div>
@endsection
