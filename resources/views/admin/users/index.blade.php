@extends('layouts.dashboard')

@section('title', 'Manajemen Akun')
@section('page-title', 'Pengguna')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Pengguna</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Manajemen Akun</h1>
            <p class="mt-2 text-sm text-slate-400">Kelola akun admin, petugas, dan customer.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="px-5 py-2.5 bg-white text-ink-950 text-xs font-bold rounded-xl hover:bg-brand-300 transition-colors w-fit">+ Tambah Akun</a>
    </div>

    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, email, telepon..." class="px-3.5 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 placeholder-slate-600 w-64 focus:border-brand-400 focus:outline-none">
        <select name="role" class="px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
            <option value="">Semua Role</option>
            @foreach (['admin' => 'Admin', 'staff' => 'Petugas', 'customer' => 'Customer'] as $value => $label)
                <option value="{{ $value }}" {{ $role === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button class="px-4 py-2 bg-brand-600 text-white text-xs font-bold rounded-xl hover:bg-brand-500 transition-colors cursor-pointer">Filter</button>
    </form>

    <div class="rounded-2xl border border-white/[0.07] bg-ink-850 overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="border-b border-white/[0.07] text-[10px] uppercase text-slate-500 font-bold tracking-[0.15em]">
                <tr>
                    <th class="text-left px-5 py-3.5">Nama</th>
                    <th class="text-left px-5 py-3.5">Email</th>
                    <th class="text-left px-5 py-3.5">Telepon</th>
                    <th class="text-left px-5 py-3.5">Role</th>
                    <th class="text-right px-5 py-3.5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/[0.05]">
                @forelse ($users as $u)
                    <tr class="transition-colors hover:bg-white/[0.02]">
                        <td class="px-5 py-3.5 font-display font-semibold text-white">
                            {{ $u->name }}
                            @if ($u->isBlacklisted())
                                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-rose-400/10 text-rose-300 border border-rose-400/20 text-[10px] font-bold uppercase" title="{{ $u->blacklist_reason }}">Blacklist</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-400">{{ $u->email }}</td>
                        <td class="px-5 py-3.5 text-slate-400">{{ $u->phone ?? '-' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2 py-0.5 rounded-full font-bold uppercase text-[10px] border
                                {{ $u->role === 'admin' ? 'bg-amber-400/10 text-amber-300 border-amber-400/20' : ($u->role === 'staff' ? 'bg-sky-400/10 text-sky-300 border-sky-400/20' : 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20') }}">{{ $u->role }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <a href="{{ route('admin.users.edit', $u) }}" class="text-brand-300 font-bold hover:text-brand-200 mr-3">Edit</a>
                            @if ($u->id !== auth()->id())
                                <form action="{{ route('admin.users.toggle-blacklist', $u) }}" method="POST" class="inline mr-3" onsubmit="return confirm('{{ $u->isBlacklisted() ? 'Pulihkan akun ' . addslashes($u->name) . ' dari blacklist?' : 'Blacklist akun ' . addslashes($u->name) . '?' }}')">
                                    @csrf @method('PATCH')
                                    <button class="{{ $u->isBlacklisted() ? 'text-emerald-300' : 'text-amber-300' }} font-bold hover:underline cursor-pointer">
                                        {{ $u->isBlacklisted() ? 'Pulihkan' : 'Blacklist' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="inline" onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-300 font-bold hover:underline cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Tidak ada akun ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
