@extends('layouts.app')

@section('title', 'Lupa Password - RentalMobil')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md rounded-2xl border border-white/[0.08] bg-ink-850 p-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Akun</p>
        <h1 class="mt-2 font-display text-2xl font-semibold text-white">Lupa Password</h1>
        <p class="mt-1 text-sm text-slate-500">Masukkan email Anda untuk menerima tautan reset password.</p>

        @if (session('status'))
            <div class="mt-4 rounded-xl border border-emerald-400/20 bg-emerald-400/10 p-3 text-xs font-semibold text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-xl bg-ink-800 border border-white/10 px-3.5 py-2.5 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                @error('email') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="w-full rounded-xl bg-white py-2.5 text-sm font-bold text-ink-950 hover:bg-brand-300 transition-colors">
                Kirim Tautan Reset
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-slate-500">
            Ingat password Anda? <a href="{{ route('login') }}" class="font-semibold text-brand-300 hover:text-brand-200 transition-colors">Kembali ke Login</a>
        </p>
    </div>
</div>
@endsection
