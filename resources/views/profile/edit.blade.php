@extends('layouts.dashboard')

@section('title', 'Pengaturan Akun')
@section('page-title', 'Pengaturan Akun')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Akun</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Pengaturan Akun</h1>
        <p class="mt-2 text-sm text-slate-400">Perbarui informasi kontak, alamat, dan keamanan password akun Anda.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Card Edit Profil --}}
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-5 flex items-center gap-2">
                <i data-lucide="user-cog" class="w-4 h-4 text-brand-300"></i>
                Informasi Profil
            </h2>

            <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border @error('name') border-rose-400/60 @else border-white/10 @enderror text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Email</label>
                    <input type="email" value="{{ $user->email }}" disabled
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800/60 border border-white/[0.06] text-sm text-slate-500 cursor-not-allowed">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">No. Telepon / WhatsApp</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border @error('phone') border-rose-400/60 @else border-white/10 @enderror text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    @error('phone') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="address" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Alamat Lengkap</label>
                    <textarea name="address" id="address" rows="3"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border @error('address') border-rose-400/60 @else border-white/10 @enderror text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none resize-none">{{ old('address', $user->address) }}</textarea>
                    @error('address') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-brand-600 hover:bg-brand-500 text-white font-bold text-sm rounded-xl transition-colors cursor-pointer">
                    Simpan Perubahan Profil
                </button>
            </form>
        </div>

        {{-- Card Ganti Password --}}
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-5 flex items-center gap-2">
                <i data-lucide="key-round" class="w-4 h-4 text-amber-300"></i>
                Ganti Password
            </h2>

            <form action="{{ route('profile.password') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Password Saat Ini</label>
                    <input type="password" name="current_password" id="current_password" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border @error('current_password') border-rose-400/60 @else border-white/10 @enderror text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    @error('current_password') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Password Baru</label>
                    <input type="password" name="password" id="password" required placeholder="Minimal 8 karakter"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border @error('password') border-rose-400/60 @else border-white/10 @enderror text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    @error('password') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Ulangi Password Baru</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-white hover:bg-brand-300 text-ink-950 font-bold text-sm rounded-xl transition-colors cursor-pointer">
                    Perbarui Password
                </button>
            </form>
        </div>
    </div>
@endsection
