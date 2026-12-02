@extends('layouts.app')

@section('title', 'Reset Password - RentalMobil')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md rounded-2xl border border-white/[0.08] bg-ink-850 p-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Akun</p>
        <h1 class="mt-2 font-display text-2xl font-semibold text-white">Reset Password</h1>
        <p class="mt-1 text-sm text-slate-500">Buat password baru untuk akun Anda.</p>

        <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email', $email) }}" required
                    class="w-full rounded-xl bg-ink-800 border border-white/10 px-3.5 py-2.5 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                @error('email') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Password Baru</label>
                <input type="password" name="password" id="password" required
                    class="w-full rounded-xl bg-ink-800 border border-white/10 px-3.5 py-2.5 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                @error('password') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required
                    class="w-full rounded-xl bg-ink-800 border border-white/10 px-3.5 py-2.5 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
            </div>

            <button type="submit" class="w-full rounded-xl bg-white py-2.5 text-sm font-bold text-ink-950 hover:bg-brand-300 transition-colors">
                Simpan Password Baru
            </button>
        </form>
    </div>
</div>
@endsection
