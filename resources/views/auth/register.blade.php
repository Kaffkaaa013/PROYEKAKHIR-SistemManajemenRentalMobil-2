<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full bg-ink-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Daftar Akun Baru - RentCar Rental Mobil</title>

    {{-- Google Fonts: Inter + Space Grotesk --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    {{-- Tailwind CSS CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['"Space Grotesk"', 'Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        ink: {
                            950: '#070B14',
                            900: '#0B0F1A',
                            850: '#101623',
                            800: '#151C2E',
                            700: '#1E2740',
                            600: '#2A3554',
                        },
                        brand: {
                            300: '#7DD3FC',
                            400: '#38BDF8',
                            500: '#0EA5E9',
                            600: '#0284C7',
                            700: '#0369A1',
                        }
                    }
                }
            }
        }
    </script>

    {{-- Lucide Icons CDN --}}
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .font-display { font-family: 'Space Grotesk', 'Inter', system-ui, sans-serif; }
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(0.7); cursor: pointer; }
        @include('components.dark-theme')
    </style>
</head>
<body class="min-h-screen flex flex-col py-10 sm:px-6 lg:px-8 bg-ink-950 relative overflow-x-hidden overflow-y-auto">
    {{-- Glow dekoratif (terkunci di background agar tidak memblokir scroll halaman) --}}
    <div class="fixed inset-0 pointer-events-none overflow-hidden">
        <div class="absolute -top-40 left-1/4 w-[480px] h-[480px] bg-brand-500/15 rounded-full blur-[120px]"></div>
        <div class="absolute -bottom-32 -right-24 w-[380px] h-[380px] bg-brand-400/10 rounded-full blur-[100px]"></div>
    </div>

    <div class="my-auto w-full relative z-10">
        <div class="sm:mx-auto sm:w-full sm:max-w-xl px-4">
            {{-- Logo Brand --}}
            <a href="{{ route('homepage') }}" class="flex items-center justify-center gap-2.5 mb-2 group">
                <div class="w-11 h-11 rounded-2xl bg-brand-500 flex items-center justify-center text-white group-hover:bg-brand-400 transition-colors">
                    <i data-lucide="car" class="w-6 h-6"></i>
                </div>
                <span class="text-3xl font-display font-semibold text-white tracking-tight">Rent<span class="text-brand-400">Car</span></span>
            </a>

            <h2 class="mt-4 text-center font-display text-2xl font-bold text-white tracking-tight">
                Buat Akun Customer Baru
            </h2>
            <p class="mt-1 text-center text-sm text-slate-500">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="font-semibold text-brand-300 hover:text-brand-200 transition-colors">
                    Masuk di sini
                </a>
            </p>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-xl px-4">
            {{-- Card Form Register --}}
            <div class="bg-ink-850 py-8 px-6 sm:px-10 rounded-3xl border border-white/[0.08]">
                {{-- Alert Error Global jika ada --}}
                @if ($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-sm flex items-start gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5 text-rose-400"></i>
                        <div>
                            <strong class="font-semibold block mb-0.5">Pendaftaran belum berhasil</strong>
                            <ul class="list-disc list-inside space-y-0.5 text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form action="{{ route('register') }}" method="POST" class="space-y-4">
                    @csrf

                    {{-- Input Nama Lengkap --}}
                    <div>
                        <label for="name" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="user" class="w-4 h-4"></i>
                            </div>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                value="{{ old('name') }}"
                                required
                                placeholder="Contoh: Budi Santoso"
                                class="block w-full pl-10 pr-3.5 py-2.5 border @error('name') border-rose-300 bg-rose-400/10 @else border-white/10 @enderror rounded-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition-all font-medium"
                            >
                        </div>
                        @error('name')
                            <p class="mt-1 text-xs text-rose-400 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Grid 2 Kolom: Email & No. HP --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Input Email --}}
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                                Alamat Email <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="mail" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    value="{{ old('email') }}"
                                    required
                                    placeholder="nama@email.com"
                                    class="block w-full pl-10 pr-3.5 py-2.5 border @error('email') border-rose-300 bg-rose-400/10 @else border-white/10 @enderror rounded-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition-all font-medium"
                                >
                            </div>
                            @error('email')
                                <p class="mt-1 text-xs text-rose-400 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Input Nomor Telepon/WhatsApp (Hanya Angka) --}}
                        <div>
                            <label for="phone" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                                No. Telepon / WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="phone" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="tel"
                                    name="phone"
                                    id="phone"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="20"
                                    value="{{ old('phone') }}"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    required
                                    placeholder="081234567890"
                                    class="block w-full pl-10 pr-3.5 py-2.5 border @error('phone') border-rose-300 bg-rose-400/10 @else border-white/10 @enderror rounded-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition-all font-medium"
                                >
                            </div>
                            @error('phone')
                                <p class="mt-1 text-xs text-rose-400 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Input Alamat (Teks Putih & Bisa Diperpanjang / Scroll) --}}
                    <div>
                        <label for="address" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                            Alamat Domisili <span class="text-slate-400 font-normal lowercase">(opsional)</span>
                        </label>
                        <div class="relative">
                            <div class="absolute top-3 left-3.5 flex items-start pointer-events-none text-slate-400">
                                <i data-lucide="map-pin" class="w-4 h-4"></i>
                            </div>
                            <textarea
                                name="address"
                                id="address"
                                rows="2"
                                style="color: #ffffff;"
                                placeholder="Jl. Merdeka No. 123, Sleman, Yogyakarta"
                                class="block w-full pl-10 pr-3.5 py-2.5 border border-white/10 rounded-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition-all font-medium resize-y overflow-y-auto"
                            >{{ old('address') }}</textarea>
                        </div>
                        @error('address')
                            <p class="mt-1 text-xs text-rose-400 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Grid 2 Kolom: Password & Konfirmasi Password --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Input Password --}}
                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                                Password <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    required
                                    placeholder="Minimal 8 karakter"
                                    class="block w-full pl-10 pr-10 py-2.5 border @error('password') border-rose-300 bg-rose-400/10 @else border-white/10 @enderror rounded-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition-all font-medium"
                                >
                                <button
                                    type="button"
                                    onclick="togglePasswordVisibility('password', 'eyeIcon1', 'eyeOffIcon1')"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-300 cursor-pointer"
                                >
                                    <i data-lucide="eye" id="eyeIcon1" class="w-4 h-4"></i>
                                    <i data-lucide="eye-off" id="eyeOffIcon1" class="w-4 h-4 hidden"></i>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1 text-xs text-rose-400 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Konfirmasi Password --}}
                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                                Ulangi Password <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="password"
                                    name="password_confirmation"
                                    id="password_confirmation"
                                    required
                                    placeholder="Ulangi password di atas"
                                    class="block w-full pl-10 pr-10 py-2.5 border border-white/10 rounded-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition-all font-medium"
                                >
                                <button
                                    type="button"
                                    onclick="togglePasswordVisibility('password_confirmation', 'eyeIcon2', 'eyeOffIcon2')"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-300 cursor-pointer"
                                >
                                    <i data-lucide="eye" id="eyeIcon2" class="w-4 h-4"></i>
                                    <i data-lucide="eye-off" id="eyeOffIcon2" class="w-4 h-4 hidden"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Ketentuan Layanan --}}
                    <div class="pt-2">
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Dengan mendaftar, Anda menyetujui <span class="text-brand-300 font-medium">Ketentuan Layanan</span> dan <span class="text-brand-300 font-medium">Kebijakan Privasi</span> penyewaan mobil RentCar.
                        </p>
                    </div>

                    {{-- Tombol Submit Daftar --}}
                    <div class="pt-2">
                        <button
                            type="submit"
                            class="w-full py-3.5 px-4 bg-white hover:bg-brand-300 active:scale-[0.99] text-ink-950 font-bold text-sm rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <i data-lucide="user-plus" class="w-4 h-4"></i>
                            <span>Daftar Akun Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Kembali ke Beranda --}}
            <div class="mt-6 text-center">
                <a href="{{ route('homepage') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-brand-300 transition-colors">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Halaman Utama</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        function togglePasswordVisibility(fieldId, iconId, offIconId) {
            const field = document.getElementById(fieldId);
            const eye = document.getElementById(iconId);
            const eyeOff = document.getElementById(offIconId);

            if (field.type === 'password') {
                field.type = 'text';
                eye.classList.add('hidden');
                eyeOff.classList.remove('hidden');
            } else {
                field.type = 'password';
                eye.classList.remove('hidden');
                eyeOff.classList.add('hidden');
            }
        }
    </script>
</body>
</html>