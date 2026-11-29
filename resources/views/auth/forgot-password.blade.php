@extends('layouts.app')

@section('title', 'Lupa Password - RentalMobil')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900">Lupa Password</h1>
        <p class="mt-1 text-sm text-slate-500">Masukkan email Anda untuk menerima tautan reset password.</p>

        @if (session('status'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none">
                @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="w-full rounded-xl bg-blue-600 py-2.5 text-sm font-bold text-white hover:bg-blue-700">
                Kirim Tautan Reset
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-slate-500">
            Ingat password Anda? <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:underline">Kembali ke Login</a>
        </p>
    </div>
</div>
@endsection
