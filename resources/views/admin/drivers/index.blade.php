@extends('layouts.dashboard')

@section('title', 'Manajemen Driver')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Manajemen Driver</h1>
        <p class="text-sm text-slate-500">Kelola data sopir, nomor SIM, dan status penugasan.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 mb-4">Tambah Driver Baru</h2>
        <form action="{{ route('admin.drivers.store') }}" method="POST" class="grid grid-cols-1 gap-3 md:grid-cols-4">
            @csrf
            <input type="text" name="name" placeholder="Nama Driver *" required class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <input type="text" name="phone" placeholder="No. HP *" required class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <input type="text" name="license_number" placeholder="No. SIM *" required class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <select name="status" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="available">Available</option>
                <option value="on_duty">On Duty</option>
                <option value="inactive">Inactive</option>
            </select>
            <input type="date" name="joined_at" title="Tanggal Bergabung" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <input type="text" name="emergency_contact" placeholder="Kontak Darurat (opsional)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <input type="text" name="notes" placeholder="Catatan (opsional)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Tambah</button>
        </form>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            @foreach(['all' => 'Semua', 'available' => 'Available', 'on_duty' => 'On Duty', 'inactive' => 'Inactive'] as $key => $label)
                <a href="{{ route('admin.drivers.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}"
                   class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors {{ ($status ?? 'all') === $key ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <form action="{{ route('admin.drivers.index') }}" method="GET" class="flex items-center gap-2">
            @if(($status ?? 'all') !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama, HP, atau SIM..." class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm">
            <button type="submit" class="rounded-xl bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-900">Cari</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">No. HP</th>
                        <th class="px-5 py-3">No. SIM</th>
                        <th class="px-5 py-3">Bergabung</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Tugas Aktif</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($drivers as $driver)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-900">{{ $driver->name }}</div>
                                @if($driver->notes)
                                    <div class="text-xs text-slate-400 mt-0.5">{{ $driver->notes }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $driver->phone }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $driver->license_number }}</td>
                            <td class="px-5 py-3 text-slate-600 whitespace-nowrap">{{ $driver->joined_at?->format('d M Y') ?? '-' }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $driver->status === 'available' ? 'bg-emerald-100 text-emerald-700' : ($driver->status === 'on_duty' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $driver->status }}
                                </span>
                                @if($driver->resigned_at)
                                    <div class="mt-1 text-[11px] font-medium text-rose-600">Resign {{ $driver->resigned_at->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $driver->active_bookings_count }} booking</td>
                            <td class="px-5 py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" onclick="document.getElementById('edit-driver-{{ $driver->id }}').classList.toggle('hidden')" class="text-xs font-semibold text-blue-600 hover:underline">Edit</button>

                                @if($driver->status === 'available')
                                    <form action="{{ route('admin.drivers.toggle-status', $driver) }}" method="POST" class="inline" onsubmit="return confirm('Nonaktifkan driver {{ $driver->name }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold text-amber-600 hover:underline">Nonaktifkan</button>
                                    </form>
                                @elseif($driver->status === 'inactive')
                                    <form action="{{ route('admin.drivers.toggle-status', $driver) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold text-emerald-600 hover:underline">Aktifkan</button>
                                    </form>
                                @endif

                                <form action="{{ route('admin.drivers.destroy', $driver) }}" method="POST" class="inline" onsubmit="return confirm('Hapus driver ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <tr id="edit-driver-{{ $driver->id }}" class="hidden bg-slate-50/70">
                            <td colspan="7" class="px-5 py-4">
                                <form action="{{ route('admin.drivers.update', $driver) }}" method="POST" class="grid grid-cols-1 gap-3 md:grid-cols-4 items-center">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $driver->name }}" required placeholder="Nama Driver *" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <input type="text" name="phone" value="{{ $driver->phone }}" required placeholder="No. HP *" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <input type="text" name="license_number" value="{{ $driver->license_number }}" required placeholder="No. SIM *" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                        <option value="available" @selected($driver->status === 'available')>Available</option>
                                        <option value="on_duty" @selected($driver->status === 'on_duty')>On Duty</option>
                                        <option value="inactive" @selected($driver->status === 'inactive')>Inactive</option>
                                    </select>
                                    <input type="date" name="joined_at" value="{{ $driver->joined_at?->format('Y-m-d') }}" title="Tanggal Bergabung" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <input type="text" name="emergency_contact" value="{{ $driver->emergency_contact }}" placeholder="Kontak Darurat" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <input type="text" name="notes" value="{{ $driver->notes }}" placeholder="Catatan" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <div class="flex items-center gap-2">
                                        <button type="submit" class="rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700">Simpan</button>
                                        <button type="button" onclick="document.getElementById('edit-driver-{{ $driver->id }}').classList.add('hidden')" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada data driver.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $drivers->links() }}</div>
    </div>
</div>
@endsection
