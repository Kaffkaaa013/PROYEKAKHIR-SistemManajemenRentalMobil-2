@extends('layouts.app')

@section('title', 'Syarat & Ketentuan - RentCar')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 sm:p-12">
        <h1 class="text-3xl font-black text-[#0f2557] tracking-tight">Syarat & Ketentuan</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ date('d F Y') }}</p>

        @include('legal._terms')
    </div>
</div>
@endsection
