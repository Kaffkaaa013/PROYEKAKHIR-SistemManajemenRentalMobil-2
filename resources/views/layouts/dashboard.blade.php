<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') - RentCar</title>

    {{-- Google Fonts: Inter (body) + Space Grotesk (display) --}}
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

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        h1, h2, h3.font-display, .font-display { font-family: 'Space Grotesk', 'Inter', system-ui, sans-serif; }
        ::selection { background: rgba(14, 165, 233, 0.35); }
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(0.7); cursor: pointer; }

        /* Scrollbar tipis senada tema gelap */
        #dashboardSidebar nav {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.12) transparent;
        }
        #dashboardSidebar nav::-webkit-scrollbar { width: 5px; }
        #dashboardSidebar nav::-webkit-scrollbar-track { background: transparent; }
        #dashboardSidebar nav::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.12);
            border-radius: 999px;
        }
        #dashboardSidebar nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.22);
        }
        @include('components.dark-theme')
    </style>

    @stack('styles')
</head>
<body class="font-sans antialiased bg-ink-950 text-slate-200 min-h-screen">
    @php
        $authUser = Auth::user();
        // Menu dikelompokkan per bagian agar perbedaan hak akses tiap role jelas.
        $operational = [
            ['admin.rentals.index', 'Booking & Pengembalian', ['admin.rentals.*'], 'clipboard-list'],
            ['admin.car-reports.create', 'Lapor Mobil Bermasalah', ['admin.car-reports.create', 'admin.car-reports.store'], 'wrench'],
            ['admin.payments.index', 'Pembayaran', ['admin.payments.*'], 'credit-card'],
            ['admin.fines.index', 'Denda', ['admin.fines.*'], 'alert-circle'],
        ];

        if ($authUser->isAdmin()) {
            $navGroups = [
                'Ringkasan' => [['admin.dashboard', 'Dashboard', ['admin.dashboard'], 'layout-dashboard']],
                'Operasional Pelanggan' => $operational,
                'Data Master' => [
                    ['admin.cars.index', 'Mobil', ['admin.cars.*'], 'car'],
                    ['admin.categories.index', 'Kategori', ['admin.categories.*'], 'folder-tree'],
                    ['admin.drivers.index', 'Driver', ['admin.drivers.*'], 'user-round'],
                    ['admin.car-reports.index', 'Mobil Bermasalah', ['admin.car-reports.index', 'admin.car-reports.resolve'], 'alert-triangle'],
                ],
                'Administrasi' => [
                    ['admin.users.index', 'Pengguna', ['admin.users.*'], 'users'],
                    ['admin.reviews.index', 'Ulasan', ['admin.reviews.*'], 'star'],
                    ['admin.reports.index', 'Laporan Keuangan', ['admin.reports.*'], 'bar-chart-3'],
                    ['admin.activity-logs.index', 'Log Aktivitas', ['admin.activity-logs.*'], 'history'],
                    ['admin.settings.edit', 'Pengaturan', ['admin.settings.*'], 'settings'],
                ],
            ];
            $roleLabel = 'Administrator';
            $roleDesc = 'Akses penuh ke seluruh sistem';
            $roleIcon = 'shield-check';
            $roleCard = 'bg-amber-400/10 border-amber-400/25 text-amber-200';
        } elseif ($authUser->isStaff()) {
            $navGroups = [
                'Ringkasan' => [['staff.dashboard', 'Dashboard', ['staff.dashboard'], 'layout-dashboard']],
                'Operasional Pelanggan' => $operational,
            ];
            $roleLabel = 'Petugas';
            $roleDesc = 'Melayani pelanggan: booking, pembayaran, denda';
            $roleIcon = 'headset';
            $roleCard = 'bg-sky-400/10 border-sky-400/25 text-sky-200';
        } else {
            $navGroups = [
                'Menu Utama' => [
                    ['customer.dashboard', 'Dashboard', ['customer.dashboard'], 'layout-dashboard'],
                    ['customer.rentals.create', 'Sewa Mobil', ['customer.rentals.create'], 'plus-circle'],
                    ['customer.rentals.index', 'Booking Saya', ['customer.rentals.index', 'customer.rentals.show', 'customer.reviews.*'], 'clipboard-list'],
                    ['customer.payments.index', 'Pembayaran', ['customer.payments.*'], 'credit-card'],
                    ['customer.fines.index', 'Denda', ['customer.fines.*'], 'alert-circle'],
                    ['customer.car-reports.index', 'Laporan Masalah', ['customer.car-reports.*', 'customer.rentals.report-issue*'], 'alert-triangle'],
                ],
            ];
            $roleLabel = 'Pelanggan';
            $roleDesc = 'Sewa dan kelola pesanan Anda';
            $roleIcon = 'user';
            $roleCard = 'bg-emerald-400/10 border-emerald-400/25 text-emerald-200';
        }

        $roleBadge = $authUser->isAdmin() ? 'bg-amber-400/15 text-amber-300' : ($authUser->isStaff() ? 'bg-sky-400/15 text-sky-300' : 'bg-emerald-400/15 text-emerald-300');
        $unreadCount = $authUser->unreadNotifications()->count();
    @endphp

    {{-- Sensor Hover sepanjang tepi kiri layar (Desktop) --}}
    <div id="sidebarHoverEdge" class="fixed inset-y-0 left-0 z-40 w-4 hidden lg:block bg-transparent"></div>

    {{-- Tab Panah Kanan di tepi kiri layar saat Sidebar tersembunyi (Desktop) --}}
    <div id="sidebarArrowTab"
         title="Arahkan mouse ke tepi kiri untuk membuka menu"
         class="fixed left-0 top-1/2 -translate-y-1/2 z-40 hidden lg:flex items-center justify-center w-7 h-14 rounded-r-xl bg-ink-850/95 border border-l-0 border-white/15 text-brand-400 hover:text-white hover:bg-brand-600 shadow-lg shadow-black/50 backdrop-blur-md transition-all duration-300 ease-out cursor-pointer">
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
    </div>

    {{-- Mobile Sidebar Backdrop --}}
    <div id="sidebarBackdrop" onclick="toggleMobileSidebar(false)" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden lg:hidden"></div>

    {{-- Sidebar (Auto-geser ke kiri saat mouse keluar, muncul ke kanan saat mouse ke tepi kiri) --}}
    <aside id="dashboardSidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-ink-900 border-r border-white/10 flex flex-col transform -translate-x-full transition-transform duration-300 ease-out">
        {{-- Logo Header --}}
        <div class="h-16 px-5 border-b border-white/5 flex items-center justify-between shrink-0">
            <a href="{{ route('homepage') }}" class="flex items-center gap-2.5 group">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center text-white shadow-lg shadow-brand-500/25 group-hover:shadow-brand-500/40 transition-shadow">
                    <i data-lucide="car" class="w-5 h-5"></i>
                </div>
                <span class="text-xl font-display font-bold text-white tracking-tight">Rent<span class="text-brand-400">Car</span></span>
            </a>

            <button type="button" onclick="toggleMobileSidebar(false)" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:text-white hover:bg-white/5" aria-label="Tutup Menu">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        {{-- Penanda Role --}}
        <div class="mx-3 mt-3 px-3 py-2.5 rounded-xl border flex items-start gap-2.5 {{ $roleCard }}">
            <i data-lucide="{{ $roleIcon }}" class="w-4 h-4 mt-0.5 shrink-0"></i>
            <div class="min-w-0">
                <span class="block text-xs font-extrabold uppercase tracking-wide">{{ $roleLabel }}</span>
                <span class="block text-[11px] leading-snug opacity-80">{{ $roleDesc }}</span>
            </div>
        </div>

        {{-- Navigation Links --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
            @php $isHomeActive = request()->routeIs('homepage'); @endphp
            <a href="{{ route('homepage') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ $isHomeActive ? 'bg-brand-500/15 text-brand-300 font-semibold border border-brand-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                <i data-lucide="home" class="w-4 h-4 shrink-0 {{ $isHomeActive ? 'text-brand-300' : 'text-slate-500' }}"></i>
                <span>Beranda</span>
            </a>

            @foreach ($navGroups as $groupLabel => $groupItems)
                <div class="pt-3 pb-1 px-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">{{ $groupLabel }}</span>
                </div>
                @foreach ($groupItems as [$navRoute, $navLabel, $navPatterns, $navIcon])
                    @php $isActive = request()->routeIs(...$navPatterns); @endphp
                    <a href="{{ route($navRoute) }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ $isActive ? 'bg-brand-500/15 text-brand-300 font-semibold border border-brand-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                        <i data-lucide="{{ $navIcon }}" class="w-4 h-4 shrink-0 {{ $isActive ? 'text-brand-300' : 'text-slate-500' }}"></i>
                        <span class="truncate">{{ $navLabel }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        {{-- Sidebar Footer: Profil --}}
        <div class="p-3 border-t border-white/5 shrink-0">
            <a href="{{ route('profile.edit') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-colors {{ request()->routeIs('profile.*') ? 'bg-brand-500/15 text-brand-300 font-semibold border border-brand-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                <i data-lucide="user-cog" class="w-4 h-4 shrink-0 {{ request()->routeIs('profile.*') ? 'text-brand-300' : 'text-slate-500' }}"></i>
                <span>Profil Saya</span>
            </a>
        </div>
    </aside>

    {{-- Content Wrapper (Full width karena sidebar auto-hide) --}}
    <div class="flex flex-col min-h-screen">
        {{-- Topbar --}}
        <header class="bg-ink-900/80 backdrop-blur-xl border-b border-white/5 sticky top-0 z-30 h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleMobileSidebar(true)" class="lg:hidden p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-colors" aria-label="Buka Menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <h2 class="font-display text-base sm:text-lg font-bold text-white truncate">@yield('title', 'Dashboard')</h2>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('notifications.index') }}" title="Notifikasi" class="relative p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-colors">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    @if($unreadCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                    @endif
                </a>

                <a href="{{ route('profile.edit') }}" title="Edit Profil" class="flex items-center gap-2.5 text-right group hover:bg-white/5 px-2 py-1 rounded-xl transition-colors">
                    <div class="hidden sm:block">
                        <span class="block text-xs font-bold text-white leading-tight group-hover:text-brand-300">{{ $authUser->name }}</span>
                        <span class="inline-block text-[10px] font-semibold uppercase px-1.5 py-0.5 rounded {{ $roleBadge }}">
                            {{ $roleLabel }}
                        </span>
                    </div>
                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center font-bold text-sm">
                        {{ strtoupper(substr($authUser->name, 0, 1)) }}
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" title="Keluar Akun" class="w-9 h-9 flex items-center justify-center text-slate-500 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </header>

        {{-- Flash Notifications --}}
        @if (session('success'))
            <div id="flashSuccess" class="bg-emerald-600 text-white px-4 py-3 shadow-md">
                <div class="max-w-7xl mx-auto flex items-center justify-between text-sm font-medium">
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="document.getElementById('flashSuccess').remove()" class="text-white/80 hover:text-white">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div id="flashError" class="bg-rose-600 text-white px-4 py-3 shadow-md">
                <div class="max-w-7xl mx-auto flex items-start justify-between gap-3 text-sm font-medium">
                    <div class="flex items-start gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div>
                            <span>{{ session('error') }}</span>
                            @if (session('blocking_bookings'))
                                <p class="mt-2 text-xs font-bold uppercase tracking-wider text-white/80">Pesanan terdampak:</p>
                                <ul class="mt-1 list-disc pl-5 space-y-0.5 text-xs font-normal">
                                    @foreach (session('blocking_bookings') as $item)
                                        <li><a href="{{ $item['url'] }}" class="underline font-semibold hover:text-white">{{ $item['label'] }}</a></li>
                                    @endforeach
                                </ul>
                                <p class="mt-1.5 text-xs font-normal text-white/80">Buka pesanan tersebut lalu gunakan <strong>Ganti Unit Pengganti</strong> atau batalkan pesanan sebelum menandai mobil bermasalah.</p>
                            @endif
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('flashError').remove()" class="text-white/80 hover:text-white shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        @endif

        @if (session('warning'))
            <div id="flashWarning" class="bg-amber-500 text-ink-950 px-4 py-3 shadow-md">
                <div class="max-w-7xl mx-auto flex items-center justify-between text-sm font-semibold">
                    <div class="flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                        <span>{{ session('warning') }}</span>
                    </div>
                    <button type="button" onclick="document.getElementById('flashWarning').remove()" class="opacity-70 hover:opacity-100">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        @endif

        {{-- Main Content --}}
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow w-full">
            @yield('content')
        </main>

        {{-- Footer Mini --}}
        <footer class="bg-ink-900 border-t border-white/5 py-4 text-center text-xs text-slate-500 mt-auto">
            <p>&copy; {{ date('Y') }} RentCar - Sistem Manajemen Rental Mobil. All rights reserved.</p>
        </footer>
    </div>

    @stack('scripts')

    <script>
        function toggleMobileSidebar(open) {
            const sidebar = document.getElementById('dashboardSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('dashboardSidebar');
            const hoverEdge = document.getElementById('sidebarHoverEdge');
            const arrowTab = document.getElementById('sidebarArrowTab');
            let hideTimer = null;

            function isDesktop() {
                return window.innerWidth >= 1024;
            }

            function showHoverSidebar() {
                if (!isDesktop()) return;
                clearTimeout(hideTimer);
                sidebar.classList.remove('-translate-x-full');
                sidebar.classList.add('translate-x-0', 'shadow-2xl', 'shadow-black/70');
                arrowTab.classList.add('opacity-0', '-translate-x-full', 'pointer-events-none');
            }

            function hideHoverSidebar() {
                if (!isDesktop()) return;
                clearTimeout(hideTimer);
                hideTimer = setTimeout(() => {
                    sidebar.classList.add('-translate-x-full');
                    sidebar.classList.remove('translate-x-0', 'shadow-2xl', 'shadow-black/70');
                    arrowTab.classList.remove('opacity-0', '-translate-x-full', 'pointer-events-none');
                }, 150);
            }

            // Muncul saat mouse mepet ke tepi kiri atau menyentuh panah kanan
            hoverEdge.addEventListener('mouseenter', showHoverSidebar);
            arrowTab.addEventListener('mouseenter', showHoverSidebar);
            sidebar.addEventListener('mouseenter', showHoverSidebar);

            // Menghilang bergeser ke kiri saat mouse keluar dari area sidebar
            sidebar.addEventListener('mouseleave', hideHoverSidebar);
            hoverEdge.addEventListener('mouseleave', (e) => {
                if (!sidebar.contains(e.relatedTarget)) {
                    hideHoverSidebar();
                }
            });

            // Reset state saat ukuran layar berubah
            window.addEventListener('resize', () => {
                if (isDesktop()) {
                    document.getElementById('sidebarBackdrop').classList.add('hidden');
                    sidebar.classList.add('-translate-x-full');
                    sidebar.classList.remove('translate-x-0', 'shadow-2xl', 'shadow-black/70');
                    arrowTab.classList.remove('opacity-0', '-translate-x-full', 'pointer-events-none');
                }
            });

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>