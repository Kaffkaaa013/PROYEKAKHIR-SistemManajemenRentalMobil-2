{{-- Navbar - Navigasi utama website (tema dark premium) --}}
<style>
    .nav-link { position: relative; }
    .nav-link::after {
        content: '';
        position: absolute;
        left: 0; bottom: -4px;
        width: 100%; height: 2px;
        background: #38BDF8;
        border-radius: 999px;
        transform: scaleX(0);
        transform-origin: left;
        transition: transform .25s cubic-bezier(.4,0,.2,1);
    }
    .nav-link:hover::after { transform: scaleX(1); }
</style>
<nav class="bg-ink-950/80 backdrop-blur-xl border-b border-white/[0.06] sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20">
            {{-- Logo: Icon Mobil + RentCar --}}
            <a href="{{ route('homepage') }}" class="flex items-center gap-2.5 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center text-white shadow-lg shadow-brand-500/25 group-hover:shadow-brand-500/40 transition-shadow">
                    <i data-lucide="car" class="w-5 h-5"></i>
                </div>
                <span class="text-2xl font-display font-bold text-white tracking-tight">Rent<span class="text-brand-400">Car</span></span>
            </a>

            {{-- Desktop Navigation Links --}}
            <div class="hidden md:flex items-center gap-8">
                <a href="{{ route('homepage') }}" class="nav-link {{ request()->routeIs('homepage') ? 'text-white font-semibold' : 'text-slate-400 hover:text-white font-medium transition-colors' }}">
                    Beranda
                </a>
                <a href="{{ route('homepage') }}#katalog" class="nav-link text-slate-400 hover:text-white font-medium transition-colors">
                    Armada
                </a>
                <a href="{{ route('homepage') }}#keunggulan" class="nav-link text-slate-400 hover:text-white font-medium transition-colors">
                    Layanan
                </a>
                <a href="{{ route('homepage') }}#tentang" class="nav-link text-slate-400 hover:text-white font-medium transition-colors">
                    Tentang
                </a>
                <a href="{{ route('homepage') }}#kontak" class="nav-link text-slate-400 hover:text-white font-medium transition-colors">
                    Kontak
                </a>
            </div>

            {{-- Desktop Actions: Search Icon, Login, Daftar / User Profile --}}
            <div class="hidden md:flex items-center gap-3">
                <a href="#katalog" title="Cari Mobil" class="w-10 h-10 flex items-center justify-center text-slate-400 hover:text-white hover:bg-white/5 rounded-full transition-colors">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </a>

                @auth
                    {{-- Profil Pengguna Masuk --}}
                    <div class="flex items-center gap-3 pl-3 border-l border-white/10">
                        {{-- Tombol Dashboard --}}
                        <a href="{{ route('dashboard') }}" class="px-4 py-2 text-xs font-bold text-brand-300 bg-brand-500/10 hover:bg-brand-500/20 border border-brand-500/20 rounded-full transition-colors flex items-center gap-1.5">
                            <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                            Dashboard
                        </a>

                        <div class="flex items-center gap-2">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center font-bold text-sm">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <div class="text-left leading-tight">
                                <span class="block text-xs font-bold text-white truncate max-w-[120px]">{{ Auth::user()->name }}</span>
                                <span class="inline-block text-[10px] font-semibold uppercase px-1.5 py-0.2 rounded {{ Auth::user()->isAdmin() ? 'bg-amber-400/15 text-amber-300' : (Auth::user()->isStaff() ? 'bg-sky-400/15 text-sky-300' : 'bg-emerald-400/15 text-emerald-300') }}">
                                    {{ Auth::user()->role }}
                                </span>
                            </div>
                        </div>

                        {{-- Tombol Logout --}}
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button
                                type="submit"
                                title="Keluar Akun"
                                class="w-9 h-9 flex items-center justify-center text-slate-500 hover:text-rose-400 hover:bg-rose-500/10 rounded-full transition-colors cursor-pointer"
                            >
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                @else
                    {{-- Tombol Login: Outline Pill --}}
                    <a href="{{ route('login') }}" class="px-5 py-2 text-sm font-semibold text-slate-200 border border-white/15 rounded-full hover:border-brand-400/60 hover:text-white transition-all duration-200">
                        Masuk
                    </a>
                    {{-- Tombol Daftar: Solid Pill --}}
                    <a href="{{ route('register') }}" class="px-5 py-2 text-sm font-semibold text-ink-950 bg-white rounded-full hover:bg-brand-300 transition-colors duration-200">
                        Daftar
                    </a>
                @endauth
            </div>

            {{-- Mobile Menu Hamburger Button --}}
            <button
                type="button"
                id="mobileMenuBtn"
                onclick="toggleMobileMenu()"
                class="md:hidden p-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/5 transition-colors focus:outline-none"
                aria-label="Toggle Navigation"
            >
                <i data-lucide="menu" id="menuOpenIcon" class="w-6 h-6"></i>
                <i data-lucide="x" id="menuCloseIcon" class="w-6 h-6 hidden"></i>
            </button>
        </div>
    </div>

    {{-- Mobile Dropdown Menu --}}
    <div id="mobileMenu" class="hidden md:hidden bg-ink-900 border-t border-white/5 shadow-2xl transition-all">
        <div class="px-5 py-4 space-y-3">
            <a href="{{ route('homepage') }}" class="block py-2 border-b border-white/5 {{ request()->routeIs('homepage') ? 'font-semibold text-white' : 'font-medium text-slate-400 hover:text-white' }}">Beranda</a>
            <a href="{{ route('homepage') }}#katalog" class="block font-medium text-slate-400 hover:text-white py-2 border-b border-white/5" onclick="closeMobileMenu()">Daftar Mobil</a>
            <a href="{{ route('homepage') }}#keunggulan" class="block font-medium text-slate-400 hover:text-white py-2 border-b border-white/5" onclick="closeMobileMenu()">Keunggulan</a>
            <a href="{{ route('homepage') }}#tentang" class="block font-medium text-slate-400 hover:text-white py-2 border-b border-white/5" onclick="closeMobileMenu()">Tentang Kami</a>
            <a href="{{ route('homepage') }}#kontak" class="block font-medium text-slate-400 hover:text-white py-2" onclick="closeMobileMenu()">Kontak</a>

            @auth
                <div class="pt-3 border-t border-white/5 space-y-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-brand-300 py-2">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        Dashboard
                    </a>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center font-bold text-sm">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <div>
                                <span class="block text-sm font-bold text-white">{{ Auth::user()->name }}</span>
                                <span class="inline-block text-[10px] font-semibold uppercase px-1.5 py-0.2 rounded {{ Auth::user()->isAdmin() ? 'bg-amber-400/15 text-amber-300' : (Auth::user()->isStaff() ? 'bg-sky-400/15 text-sky-300' : 'bg-emerald-400/15 text-emerald-300') }}">
                                    {{ Auth::user()->role }}
                                </span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 rounded-full transition-colors">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="pt-3 flex gap-3 border-t border-white/5">
                    <a href="{{ route('login') }}" class="flex-1 text-center py-2.5 text-sm font-semibold text-slate-200 border border-white/15 rounded-full hover:bg-white/5">
                        Login
                    </a>
                    <a href="{{ route('register') }}" class="flex-1 text-center py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-brand-500 to-brand-600 rounded-full shadow-lg">
                        Daftar
                    </a>
                </div>
            @endauth
        </div>
    </div>
</nav>

<script>
    function toggleMobileMenu() {
        const menu = document.getElementById('mobileMenu');
        const openIcon = document.getElementById('menuOpenIcon');
        const closeIcon = document.getElementById('menuCloseIcon');
        const isHidden = menu.classList.contains('hidden');

        if (isHidden) {
            menu.classList.remove('hidden');
            openIcon.classList.add('hidden');
            closeIcon.classList.remove('hidden');
        } else {
            menu.classList.add('hidden');
            openIcon.classList.remove('hidden');
            closeIcon.classList.add('hidden');
        }
    }

    function closeMobileMenu() {
        const menu = document.getElementById('mobileMenu');
        const openIcon = document.getElementById('menuOpenIcon');
        const closeIcon = document.getElementById('menuCloseIcon');
        menu.classList.add('hidden');
        openIcon.classList.remove('hidden');
        closeIcon.classList.add('hidden');
    }
</script>
