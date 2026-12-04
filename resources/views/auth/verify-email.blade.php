@extends('layouts.dashboard')

@section('title', 'Verifikasi Email')
@section('page-title', 'Verifikasi Email')

@section('content')
    <div class="max-w-lg mx-auto">
        <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-8 text-center">
            <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500/15 border border-brand-500/25">
                <i data-lucide="mail-check" class="h-7 w-7 text-brand-300"></i>
            </div>
            <h1 class="font-display text-xl font-semibold text-white tracking-tight">Verifikasi Email Anda</h1>
            <p class="mt-2 text-sm text-slate-400 leading-relaxed">
                Kami telah mengirim tautan verifikasi ke <span class="text-slate-200 font-semibold">{{ auth()->user()->email }}</span>.
                Klik tautan tersebut untuk mengaktifkan akun dan mulai menyewa mobil.
            </p>
            <p class="mt-2 text-xs text-slate-500">Tidak melihat email? Periksa folder spam atau kirim ulang di bawah.</p>

            @if (session('success'))
                <p class="mt-4 rounded-lg bg-emerald-400/10 border border-emerald-400/20 px-4 py-2.5 text-xs font-medium text-emerald-300">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="mt-4 rounded-lg bg-rose-400/10 border border-rose-400/20 px-4 py-2.5 text-xs font-medium text-rose-300">{{ session('error') }}</p>
            @endif

            <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
                @csrf
                <button type="submit" class="w-full py-2.5 bg-white text-ink-950 text-sm font-bold rounded-lg hover:bg-brand-300 transition-colors cursor-pointer">
                    Kirim Ulang Email Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="text-xs font-medium text-slate-500 hover:text-slate-300 transition-colors cursor-pointer">
                    Keluar &amp; gunakan email lain
                </button>
            </form>
        </div>
    </div>
@endsection
