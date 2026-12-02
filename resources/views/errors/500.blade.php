@extends('layouts.app')

@section('title', 'Terjadi Kesalahan - RentCar')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4 py-16">
    <div class="text-center max-w-md">
        <div class="font-display text-8xl font-bold bg-gradient-to-br from-rose-400 to-rose-600 bg-clip-text text-transparent">500</div>
        <h1 class="mt-4 font-display text-2xl font-bold text-white">Terjadi Kesalahan</h1>
        <p class="mt-2 text-sm text-slate-400">Maaf, terjadi kendala pada server kami. Tim kami sudah diberi tahu. Silakan coba beberapa saat lagi.</p>
        <div class="mt-8 flex items-center justify-center gap-3">
            <a href="{{ url()->previous() }}" class="px-5 py-2.5 rounded-xl bg-white/5 border border-white/10 text-sm font-semibold text-slate-200 hover:bg-white/10 transition-colors">Kembali</a>
            <a href="{{ route('homepage') }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-brand-500 to-brand-600 text-sm font-bold text-white shadow-lg shadow-brand-500/25 hover:from-brand-400 hover:to-brand-500 transition-all">Ke Beranda</a>
        </div>
    </div>
</div>
@endsection
