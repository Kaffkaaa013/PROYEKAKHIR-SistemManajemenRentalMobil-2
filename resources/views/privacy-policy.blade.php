@extends('layouts.app')

@section('title', 'Kebijakan Privasi - RentCar')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="rounded-3xl border border-white/[0.08] bg-ink-850 p-8 sm:p-12">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Legal</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Kebijakan Privasi</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ date('d F Y') }}</p>
        <div class="mt-8 border-t border-white/[0.07] pt-8">
            @include('legal._privacy')
        </div>
    </div>
</div>
@endsection
