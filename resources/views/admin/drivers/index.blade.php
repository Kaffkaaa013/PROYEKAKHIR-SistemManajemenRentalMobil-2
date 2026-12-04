@extends('layouts.dashboard')

@section('title', 'Manajemen Driver')
@section('page-title', 'Manajemen Driver')

@section('content')
<div class="space-y-6">
    <div class="mb-2">
        <h1 class=" font-display text-2xl font-semibold text-white tracking-tight">Manajemen Driver</h1>
        <p class="mt-1 text-sm text-slate-400">Kelola data sopir, nomor SIM, dan status penugasan.</p>
    </div>

    <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-6">
        <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Tambah Driver Baru</h2>
        <form action="{{ route('admin.drivers.store') }}" method="POST" class="grid grid-cols-1 gap-3 md:grid-cols-4">
            @csrf
            <input type="text" name="name" placeholder="Nama Driver *" required class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
            <input type="text" name="phone" placeholder="No. HP *" required class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
            <input type="text" name="license_number" placeholder="No. SIM *" required class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
            <select name="status" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                <option value="available">Available</option>
                <option value="on_duty">On Duty</option>
                <option value="inactive">Inactive</option>
            </select>
            <input type="date" name="joined_at" title="Tanggal Bergabung" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
            <input type="text" name="emergency_contact" placeholder="Kontak Darurat (opsional)" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
            <input type="text" name="notes" placeholder="Catatan (opsional)" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
            <button type="submit" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-bold text-white hover:bg-brand-500 transition-colors cursor-pointer">Tambah</button>
        </form>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            @foreach(['all' => 'Semua', 'available' => 'Available', 'on_duty' => 'On Duty', 'inactive' => 'Inactive'] as $key => $label)
                <a href="{{ route('admin.drivers.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}"
                   class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-colors {{ ($status ?? 'all') === $key ? 'bg-white text-ink-950' : 'border border-white/10 text-slate-400 hover:text-slate-200 hover:border-white/20' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <form action="{{ route('admin.drivers.index') }}" method="GET" class="flex items-center gap-2">
            @if(($status ?? 'all') !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama, HP, atau SIM..." class="rounded-xl bg-ink-800 border border-white/10 px-3 py-1.5 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:outline-none">
            <button type="submit" class="rounded-xl bg-white px-3.5 py-1.5 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">Cari</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/[0.07] bg-ink-850">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/[0.07] text-[10px] uppercase text-slate-500 font-bold tracking-[0.15em]">
                    <tr>
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">No. HP</th>
                        <th class="px-5 py-3.5">No. SIM</th>
                        <th class="px-5 py-3.5">Bergabung</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Tugas Aktif</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.05]">
                    @forelse($drivers as $driver)
                        <tr class="transition-colors hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5">
                                <div class="font-display font-semibold text-white">{{ $driver->name }}</div>
                                @if($driver->notes)
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $driver->notes }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-400">{{ $driver->phone }}</td>
                            <td class="px-5 py-3.5 text-slate-400">{{ $driver->license_number }}</td>
                            <td class="px-5 py-3.5 text-slate-400 whitespace-nowrap">{{ $driver->joined_at?->format('d M Y') ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border
                                    {{ $driver->status === 'available' ? 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20' : ($driver->status === 'on_duty' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : 'bg-white/5 text-slate-400 border-white/10') }}">
                                    {{ $driver->status }}
                                </span>
                                @if($driver->resigned_at)
                                    <div class="mt-1 text-[11px] font-medium text-rose-300">Resign {{ $driver->resigned_at->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-400">
                                @if($driver->activeBookings->isEmpty())
                                    <span class="text-slate-600">—</span>
                                @else
                                    <div class="space-y-1.5">
                                        @foreach($driver->activeBookings as $activeBooking)
                                            <a href="{{ route('admin.rentals.show', $activeBooking) }}" class="flex items-center gap-2 group">
                                                <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded border {{ $activeBooking->booking_status === 'ongoing' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : 'bg-sky-400/10 text-sky-300 border-sky-400/20' }}">
                                                    {{ $activeBooking->booking_status === 'ongoing' ? 'Ongoing' : 'Confirmed' }}
                                                </span>
                                                <span class="text-xs text-slate-300 group-hover:text-brand-300 transition-colors">
                                                    #{{ $activeBooking->id }} · {{ $activeBooking->car?->name ?? '—' }} · {{ $activeBooking->start_date?->format('d/m') }}–{{ $activeBooking->end_date?->format('d/m') }}
                                                    @if($activeBooking->user) · {{ $activeBooking->user->name }} @endif
                                                </span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <button type="button" onclick="document.getElementById('edit-driver-{{ $driver->id }}').classList.toggle('hidden')" class="text-xs font-bold text-brand-300 hover:text-brand-200">Edit</button>

                                @if($driver->status === 'available')
                                    <form action="{{ route('admin.drivers.toggle-status', $driver) }}" method="POST" class="inline" onsubmit="return confirm('Nonaktifkan driver {{ $driver->name }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-bold text-amber-300 hover:text-amber-200">Nonaktifkan</button>
                                    </form>
                                @elseif($driver->status === 'inactive')
                                    <form action="{{ route('admin.drivers.toggle-status', $driver) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-bold text-emerald-300 hover:text-emerald-200">Aktifkan</button>
                                    </form>
                                @endif

                                <form action="{{ route('admin.drivers.destroy', $driver) }}" method="POST" class="inline" onsubmit="return confirm('Hapus driver ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-rose-300 hover:text-rose-200">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <tr id="edit-driver-{{ $driver->id }}" class="hidden bg-ink-800/40">
                            <td colspan="7" class="px-5 py-4">
                                <form action="{{ route('admin.drivers.update', $driver) }}" method="POST" class="grid grid-cols-1 gap-3 md:grid-cols-4 items-center">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $driver->name }}" required placeholder="Nama Driver *" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                    <input type="text" name="phone" value="{{ $driver->phone }}" required placeholder="No. HP *" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                    <input type="text" name="license_number" value="{{ $driver->license_number }}" required placeholder="No. SIM *" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                    <select name="status" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                        <option value="available" @selected($driver->status === 'available')>Available</option>
                                        <option value="on_duty" @selected($driver->status === 'on_duty')>On Duty</option>
                                        <option value="inactive" @selected($driver->status === 'inactive')>Inactive</option>
                                    </select>
                                    <input type="date" name="joined_at" value="{{ $driver->joined_at?->format('Y-m-d') }}" title="Tanggal Bergabung" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                    <input type="text" name="emergency_contact" value="{{ $driver->emergency_contact }}" placeholder="Kontak Darurat" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                    <input type="text" name="notes" value="{{ $driver->notes }}" placeholder="Catatan" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-sm text-slate-200 focus:border-brand-400 focus:outline-none">
                                    <div class="flex items-center gap-2">
                                        <button type="submit" class="rounded-xl bg-brand-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-brand-500 transition-colors cursor-pointer">Simpan</button>
                                        <button type="button" onclick="document.getElementById('edit-driver-{{ $driver->id }}').classList.add('hidden')" class="rounded-xl border border-white/15 px-3 py-2 text-xs font-bold text-slate-300 hover:bg-white/5 transition-colors">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada data driver.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $drivers->links() }}</div>
    </div>
</div>
@endsection
