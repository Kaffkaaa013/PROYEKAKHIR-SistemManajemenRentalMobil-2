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
        <form action="{{ route('admin.drivers.store') }}" method="POST" class="grid grid-cols-1 gap-3 md:grid-cols-5">
            @csrf
            <input type="text" name="name" placeholder="Nama Driver *" required class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <input type="text" name="phone" placeholder="No. HP *" required class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <input type="text" name="license_number" placeholder="No. SIM *" required class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <select name="status" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="available">Available</option>
                <option value="on_duty">On Duty</option>
                <option value="inactive">Inactive</option>
            </select>
            <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Tambah</button>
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
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Tugas Aktif</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($drivers as $driver)
                        <tr>
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $driver->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $driver->phone }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $driver->license_number }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $driver->status === 'available' ? 'bg-emerald-100 text-emerald-700' : ($driver->status === 'on_duty' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $driver->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $driver->active_bookings_count }} booking</td>
                            <td class="px-5 py-3 text-right">
                                <form action="{{ route('admin.drivers.destroy', $driver) }}" method="POST" class="inline" onsubmit="return confirm('Hapus driver ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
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
