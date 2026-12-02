@extends('layouts.dashboard')

@section('title', $user ? 'Edit Akun' : 'Tambah Akun')
@section('page-title', $user ? 'Edit Akun' : 'Tambah Akun')

@section('content')
    <div class="mb-8">
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke daftar akun
        </a>
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Pengguna</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">{{ $user ? 'Edit Akun: ' . $user->name : 'Tambah Akun Baru' }}</h1>
    </div>

    <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 max-w-xl">
        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        @php $inputCls = 'w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none'; @endphp
        <form action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST" class="space-y-4">
            @csrf
            @if ($user) @method('PUT') @endif

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nama *</label>
                <input type="text" name="name" required maxlength="100" value="{{ old('name', $user->name ?? '') }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Email *</label>
                <input type="email" name="email" required maxlength="100" value="{{ old('email', $user->email ?? '') }}" class="{{ $inputCls }}">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Telepon</label>
                    <input type="text" name="phone" maxlength="20" value="{{ old('phone', $user->phone ?? '') }}" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Role *</label>
                    <select name="role" required class="{{ $inputCls }}">
                        @foreach (['admin' => 'Admin', 'staff' => 'Petugas (Staff)', 'customer' => 'Customer'] as $value => $label)
                            <option value="{{ $value }}" {{ old('role', $user->role ?? 'customer') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Alamat</label>
                <textarea name="address" rows="2" maxlength="500" class="{{ $inputCls }} resize-none">{{ old('address', $user->address ?? '') }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Password {{ $user ? '(kosongkan jika tidak diubah)' : '*' }}</label>
                    <input type="password" name="password" {{ $user ? '' : 'required' }} minlength="8" autocomplete="new-password" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" autocomplete="new-password" class="{{ $inputCls }}">
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-3">
                <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-xl transition-colors">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
@endsection
