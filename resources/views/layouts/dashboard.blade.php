<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') - RentCar</title>

    {{-- Google Fonts: Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        navy: {
                            800: '#152544',
                            900: '#0f1f3d',
                            950: '#0a1428',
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
    </style>

    @stack('styles')
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen">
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
                    ['admin.car-reports.index', 'Laporan Servis', ['admin.car-reports.index', 'admin.car-reports.resolve'], 'alert-triangle'],
                ],
                'Administrasi' => [
                    ['admin.users.index', 'Pengguna', ['admin.users.*'], 'users'],
                    ['admin.reports.index', 'Laporan', ['admin.reports.*'], 'bar-chart-3'],
                    ['admin.activity-logs.index', 'Log Aktivitas', ['admin.activity-logs.*'], 'history'],
                    ['admin.settings.edit', 'Pengaturan', ['admin.settings.*'], 'settings'],
                ],
            ];
            $roleLabel = 'Administrator';
            $roleDesc = 'Akses penuh ke seluruh sistem';
            $roleIcon = 'shield-check';
            $roleCard = 'bg-amber-50 border-amber-200 text-amber-900';
        } elseif ($authUser->isStaff()) {
            $navGroups = [
                'Ringkasan' => [['staff.dashboard', 'Dashboard', ['staff.dashboard'], 'layout-dashboard']],
                'Operasional Pelanggan' => $operational,
            ];
            $roleLabel = 'Petugas';
            $roleDesc = 'Melayani pelanggan: booking, pembayaran, denda';
            $roleIcon = 'headset';
            $roleCard = 'bg-sky-50 border-sky-200 text-sky-900';
        } else {
            $navGroups = [
                'Menu Utama' => [
                    ['customer.dashboard', 'Dashboard', ['customer.dashboard'], 'layout-dashboard'],
                    ['customer.rentals.create', 'Sewa Mobil', ['customer.rentals.create'], 'plus-circle'],
                    ['customer.rentals.index', 'Booking Saya', ['customer.rentals.index', 'customer.rentals.show', 'customer.reviews.*'], 'clipboard-list'],
                    ['customer.payments.index', 'Pembayaran', ['customer.payments.*'], 'credit-card'],
                    ['customer.fines.index', 'Denda', ['customer.fines.*'], 'alert-circle'],
                ],
            ];
            $roleLabel = 'Pelanggan';
            $roleDesc = 'Sewa dan kelola pesanan Anda';
            $roleIcon = 'user';
            $roleCard = 'bg-emerald-50 border-emerald-200 text-emerald-900';
        }

        $roleBadge = $authUser->isAdmin() ? 'bg-amber-100 text-amber-800' : ($authUser->isStaff() ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800');
        $unreadCount = $authUser->unreadNotifications()->count();
    @endphp

    {{-- Mobile Sidebar Backdrop --}}
    <div id="sidebarBackdrop" onclick="toggleSidebar(false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 hidden lg:hidden"></div>

    {{-- Sidebar --}}
    <aside id="dashboardSidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out">
        {{-- Logo Header --}}
        <div class="h-16 px-5 border-b border-slate-100 flex items-center justify-between shrink-0">
            <a href="{{ route('homepage') }}" class="flex items-center gap-2.5 group">
                <div class="w-9 h-9 rounded-xl bg-blue-600/10 flex items-center justify-center text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-all">
                    <i data-lucide="car" class="w-5 h-5"></i>
                </div>
                <span class="text-xl font-extrabold text-[#0f2557] tracking-tight">Rent<span class="text-blue-600">Car</span></span>
            </a>
            <button type="button" onclick="toggleSidebar(false)" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100" aria-label="Tutup Menu">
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
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ $isHomeActive ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50 font-medium' }}">
                <i data-lucide="home" class="w-4 h-4 shrink-0 {{ $isHomeActive ? 'text-blue-600' : 'text-slate-400' }}"></i>
                <span>Beranda</span>
            </a>

            @foreach ($navGroups as $groupLabel => $groupItems)
                <div class="pt-3 pb-1 px-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $groupLabel }}</span>
                </div>
                @foreach ($groupItems as [$navRoute, $navLabel, $navPatterns, $navIcon])
                    @php $isActive = request()->routeIs(...$navPatterns); @endphp
                    <a href="{{ route($navRoute) }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ $isActive ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50 font-medium' }}">
                        <i data-lucide="{{ $navIcon }}" class="w-4 h-4 shrink-0 {{ $isActive ? 'text-blue-600' : 'text-slate-400' }}"></i>
                        <span class="truncate">{{ $navLabel }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        {{-- Sidebar Footer: Profil --}}
        <div class="p-3 border-t border-slate-100 shrink-0">
            <a href="{{ route('profile.edit') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-colors {{ request()->routeIs('profile.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50 font-medium' }}">
                <i data-lucide="user-cog" class="w-4 h-4 shrink-0 {{ request()->routeIs('profile.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                <span>Profil Saya</span>
            </a>
        </div>
    </aside>

    {{-- Right Content Wrapper --}}
    <div class="lg:pl-64 flex flex-col min-h-screen">
        {{-- Topbar --}}
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30 h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar(true)" class="lg:hidden p-2 rounded-xl text-slate-600 hover:text-blue-600 hover:bg-slate-100 transition-colors" aria-label="Buka Menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <h2 class="text-base sm:text-lg font-bold text-[#0f2557] truncate">@yield('title', 'Dashboard')</h2>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('notifications.index') }}" title="Notifikasi" class="relative p-2 rounded-xl text-slate-500 hover:text-blue-600 hover:bg-slate-50 transition-colors">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    @if($unreadCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                    @endif
                </a>

                <a href="{{ route('profile.edit') }}" title="Edit Profil" class="flex items-center gap-2.5 text-right group hover:bg-slate-50 px-2 py-1 rounded-xl transition-colors">
                    <div class="hidden sm:block">
                        <span class="block text-xs font-bold text-slate-800 leading-tight group-hover:text-blue-600">{{ $authUser->name }}</span>
                        <span class="inline-block text-[10px] font-semibold uppercase px-1.5 py-0.5 rounded {{ $roleBadge }}">
                            {{ $roleLabel }}
                        </span>
                    </div>
                    <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm">
                        {{ strtoupper(substr($authUser->name, 0, 1)) }}
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" title="Keluar Akun" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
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
                <div class="max-w-7xl mx-auto flex items-center justify-between text-sm font-medium">
                    <div class="flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="document.getElementById('flashError').remove()" class="text-white/80 hover:text-white">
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
        <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-400 mt-auto">
            <p>&copy; {{ date('Y') }} RentCar - Sistem Manajemen Rental Mobil. All rights reserved.</p>
        </footer>
    </div>

    @stack('scripts')

    <script>
        function toggleSidebar(open) {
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
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
