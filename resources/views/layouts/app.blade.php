<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Klaimku') — PT Pukka Indonusa</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pukka.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --accent: #155EEF;
            --accent-deep: #123566;
            --bg-soft: #F4F6FA;
            --ink: #151923;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-slide-in { animation: slideIn .2s ease both; }
        .btn-hover { transition: transform .16s ease, box-shadow .16s ease, background-color .16s ease; }
        .btn-hover:hover { transform: translateY(-1px); }
        .sidebar-collapsed { width: 5.25rem !important; }
        .sidebar-collapsed .sidebar-text { display: none !important; }
        .sidebar-collapsed .sidebar-user-card { display: none !important; }
        .sidebar-collapsed .sidebar-nav-link { justify-content: center; padding-left: 0; padding-right: 0; }
        .sidebar-collapsed .sidebar-logo-wrap { justify-content: center; padding: 1rem 0.5rem; }
    </style>
    @stack('styles')
</head>
<body class="bg-[#F4F6FA] text-[#151923] antialiased min-h-screen flex flex-col">
    @php
        $user = auth()->user();
        $navItems = match($user?->role) {
            'karyawan' => [
                ['route' => 'karyawan.dashboard', 'label' => 'Ringkasan', 'match' => 'karyawan.dashboard', 'bi' => 'bi-grid-1x2'],
                ['route' => 'karyawan.claims.index', 'label' => 'Reimburse Saya', 'match' => ['karyawan.claims.index', 'karyawan.claims.show', 'karyawan.claims.edit'], 'bi' => 'bi-receipt'],
                ['route' => 'karyawan.claims.create', 'label' => 'Buat Pengajuan', 'match' => 'karyawan.claims.create', 'bi' => 'bi-plus-circle'],
                ['route' => 'karyawan.documents.index', 'label' => 'Dokumen Disetujui', 'match' => 'karyawan.documents.*', 'bi' => 'bi-file-earmark-check'],
                ['route' => 'profile.edit', 'label' => 'Profil Saya', 'match' => 'profile.*', 'bi' => 'bi-person-circle'],
            ],
            'atasan' => [
                ['route' => 'atasan.dashboard', 'label' => 'Ringkasan', 'match' => 'atasan.dashboard', 'bi' => 'bi-grid-1x2'],
                ['route' => 'atasan.claims.index', 'label' => 'Antrean Pemeriksaan', 'match' => ['atasan.claims.index', 'atasan.claims.show'], 'bi' => 'bi-inbox'],
                ['route' => 'atasan.history.index', 'label' => 'Riwayat Pemeriksaan', 'match' => 'atasan.history.*', 'bi' => 'bi-clock-history'],
                ['route' => 'atasan.documents.index', 'label' => 'Dokumen Disetujui', 'match' => 'atasan.documents.*', 'bi' => 'bi-file-earmark-check'],
                ['route' => 'profile.edit', 'label' => 'Profil Saya', 'match' => 'profile.*', 'bi' => 'bi-person-circle'],
            ],
            'finance' => [
                ['route' => 'finance.dashboard', 'label' => 'Ringkasan', 'match' => 'finance.dashboard', 'bi' => 'bi-grid-1x2'],
                ['route' => 'finance.claims.index', 'label' => 'Antrean Verifikasi', 'match' => ['finance.claims.index', 'finance.claims.show'], 'bi' => 'bi-shield-check'],
                ['route' => 'finance.ela.scanner', 'label' => 'Scan Bon (ELA)', 'match' => 'finance.ela.*', 'bi' => 'bi-search'],
                ['route' => 'finance.history.index', 'label' => 'Riwayat Verifikasi', 'match' => 'finance.history.*', 'bi' => 'bi-clock-history'],
                ['route' => 'finance.documents.index', 'label' => 'Dokumen Disetujui', 'match' => 'finance.documents.*', 'bi' => 'bi-file-earmark-check'],
                ['route' => 'profile.edit', 'label' => 'Profil Saya', 'match' => 'profile.*', 'bi' => 'bi-person-circle'],
            ],
            'admin' => [
                ['route' => 'admin.dashboard', 'label' => 'Ringkasan', 'match' => 'admin.dashboard', 'bi' => 'bi-grid-1x2'],
                ['route' => 'admin.users.index', 'label' => 'Manajemen Akun', 'match' => 'admin.users.*', 'bi' => 'bi-people'],
                ['route' => 'admin.reports.index', 'label' => 'Pantau Pengajuan', 'match' => ['admin.reports.*', 'admin.claims.*'], 'bi' => 'bi-bar-chart-line'],
                ['route' => 'admin.categories.index', 'label' => 'Kategori', 'match' => 'admin.categories.*', 'bi' => 'bi-tags'],
                ['route' => 'admin.rates.index', 'label' => 'Tarif', 'match' => 'admin.rates.*', 'bi' => 'bi-cash-stack'],
                ['route' => 'admin.holidays.index', 'label' => 'Hari Libur Nasional', 'match' => 'admin.holidays.*', 'bi' => 'bi-calendar-event'],
                ['route' => 'admin.audit.index', 'label' => 'Log Aktivitas', 'match' => 'admin.audit.*', 'bi' => 'bi-journal-text'],
                ['route' => 'admin.settings.index', 'label' => 'Pengaturan', 'match' => 'admin.settings.*', 'bi' => 'bi-sliders'],
                ['route' => 'profile.edit', 'label' => 'Profil Saya', 'match' => 'profile.*', 'bi' => 'bi-person-circle'],
            ],
            default => [],
        };

        $notifications = $user
            ? \App\Models\AppNotification::where('user_id', $user->id)->latest('created_at')->limit(6)->get()
            : collect();
        $unreadCount = $user
            ? \App\Models\AppNotification::where('user_id', $user->id)->whereNull('read_at')->count()
            : 0;
    @endphp

    <div class="flex flex-1 min-h-screen">
        <!-- Desktop Sidebar -->
        <aside id="desktop-sidebar" class="hidden lg:flex lg:flex-col w-72 bg-[#123566] text-white shrink-0 transition-ui">
            <div class="sidebar-logo-wrap p-5 border-b border-white/10 flex items-center gap-3">
                <img src="{{ asset('images/logo-pukka.png') }}" alt="Logo Resmi PT Pukka Indonusa"
                     class="w-11 h-11 rounded-xl bg-white p-1 object-contain shrink-0 shadow-xs">
                <div class="sidebar-text min-w-0">
                    <div class="font-extrabold text-lg tracking-tight leading-tight text-white">Klaimku</div>
                    <div class="text-[11px] font-semibold text-blue-200 uppercase tracking-wider truncate">PT Pukka Indonusa</div>
                </div>
            </div>

            <div class="sidebar-user-card mx-4 mt-4 p-3.5 rounded-xl bg-white/10 border border-white/10 flex items-center gap-3">
                @if($user?->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" alt="Foto Profil {{ $user->name }}" class="w-10 h-10 rounded-full object-cover border border-white/25 shrink-0">
                @else
                    <span class="w-10 h-10 rounded-full bg-[#155EEF] text-white text-xs font-bold flex items-center justify-center border border-white/20 shrink-0">
                        {{ strtoupper(substr($user?->name ?? 'U', 0, 2)) }}
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-blue-200">{{ $user?->roleLabel() }}</div>
                    <div class="text-sm font-bold text-white truncate mt-0.5">{{ $user?->name }}</div>
                    <div class="text-[11px] text-blue-100/90 mt-1 flex items-center gap-1.5 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md bg-white/15 text-white font-semibold">{{ $user?->division_code }}</span>
                        @if($user?->nik)
                            <span>NIK {{ $user->nik }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <nav class="flex-1 p-3.5 space-y-1 mt-1" aria-label="Menu Utama">
                @foreach($navItems as $item)
                    @php
                        $matches = (array) $item['match'];
                        $active = false;
                        foreach ($matches as $m) {
                            if (request()->routeIs($m)) { $active = true; break; }
                        }
                    @endphp
                    <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                       class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-ui {{ $active ? 'bg-[#155EEF] text-white shadow-sm' : 'text-blue-100/85 hover:bg-white/10 hover:text-white' }}">
                        <i class="bi {{ $item['bi'] }} text-base shrink-0"></i>
                        <span class="sidebar-text truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="p-3.5 border-t border-white/10">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Keluar"
                            class="sidebar-nav-link w-full py-2.5 px-3.5 rounded-xl bg-white/5 hover:bg-red-500/20 text-blue-100 hover:text-white text-sm font-semibold transition-ui flex items-center gap-3 cursor-pointer border-0">
                        <i class="bi bi-box-arrow-right text-base shrink-0"></i>
                        <span class="sidebar-text">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Mobile Offcanvas Sidebar (Bootstrap 5) -->
        <div class="offcanvas offcanvas-start bg-[#123566] text-white lg:hidden" tabindex="-1" id="mobileSidebarOffcanvas" aria-labelledby="mobileSidebarLabel" style="width: 280px;">
            <div class="offcanvas-header border-b border-white/10 px-4 py-4">
                <div class="flex items-center gap-3" id="mobileSidebarLabel">
                    <img src="{{ asset('images/logo-pukka.png') }}" alt="Logo Resmi PT Pukka Indonusa"
                         class="w-10 h-10 rounded-xl bg-white p-1 object-contain shrink-0">
                    <div>
                        <div class="font-extrabold text-base text-white leading-tight">Klaimku</div>
                        <div class="text-[11px] font-semibold text-blue-200 uppercase">PT Pukka Indonusa</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup Menu"></button>
            </div>
            <div class="offcanvas-body flex flex-col justify-between p-3.5">
                <div>
                    <div class="p-3 rounded-xl bg-white/10 border border-white/10 mb-3 flex items-center gap-3">
                        @if($user?->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="Foto Profil {{ $user->name }}" class="w-10 h-10 rounded-full object-cover border border-white/25 shrink-0">
                        @else
                            <span class="w-10 h-10 rounded-full bg-[#155EEF] text-white text-xs font-bold flex items-center justify-center border border-white/20 shrink-0">
                                {{ strtoupper(substr($user?->name ?? 'U', 0, 2)) }}
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-blue-200">{{ $user?->roleLabel() }}</div>
                            <div class="text-sm font-bold text-white truncate">{{ $user?->name }}</div>
                            <div class="text-[11px] text-blue-100 mt-0.5">{{ $user?->division_code }} @if($user?->nik)· {{ $user->nik }}@endif</div>
                        </div>
                    </div>
                    <nav class="space-y-1">
                        @foreach($navItems as $item)
                            @php
                                $matches = (array) $item['match'];
                                $active = false;
                                foreach ($matches as $m) {
                                    if (request()->routeIs($m)) { $active = true; break; }
                                }
                            @endphp
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-ui {{ $active ? 'bg-[#155EEF] text-white' : 'text-blue-100 hover:bg-white/10 hover:text-white' }}">
                                <i class="bi {{ $item['bi'] }} text-base"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="pt-4 border-t border-white/10 mt-4">
                    @csrf
                    <button type="submit" class="w-full py-2.5 px-3.5 rounded-xl bg-white/10 hover:bg-red-500/30 text-white text-sm font-semibold flex items-center justify-center gap-2 cursor-pointer border-0">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200/90 sticky top-0 z-30">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <!-- Mobile Offcanvas Trigger -->
                        <button type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebarOffcanvas" aria-controls="mobileSidebarOffcanvas"
                                class="lg:hidden w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#151923] flex items-center justify-center cursor-pointer">
                            <i class="bi bi-list text-lg"></i>
                        </button>
                        <!-- Desktop Sidebar Collapse Toggle -->
                        <button type="button" id="toggle-desktop-sidebar" title="Perkecil / Perluas Sidebar"
                                class="hidden lg:flex w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#151923] items-center justify-center cursor-pointer transition-ui">
                            <i class="bi bi-layout-sidebar text-base"></i>
                        </button>
                        <img src="{{ asset('images/logo-pukka.png') }}" alt="Logo PT Pukka Indonusa"
                             class="w-9 h-9 rounded-lg object-contain border border-slate-200 p-0.5 lg:hidden shrink-0">
                        <div class="min-w-0">
                            <h1 class="text-sm sm:text-base font-extrabold text-[#151923] leading-tight truncate m-0">@yield('heading', 'Portal Klaimku')</h1>
                            <p class="text-xs text-slate-500 hidden sm:block truncate m-0">@yield('subheading', 'Sistem Reimbursement PT Pukka Indonusa')</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        <!-- Realtime Date & Clock -->
                        <div id="realtime-clock-box"
                             class="flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-xl border border-slate-200 bg-[#F4F6FA] text-xs text-[#151923] shrink-0"
                             title="Tanggal &amp; Waktu Realtime">
                            <i class="bi bi-clock text-[#155EEF] text-sm shrink-0"></i>
                            <span id="realtime-date" class="hidden md:inline font-semibold text-slate-600"></span>
                            <span class="hidden md:inline text-slate-300">|</span>
                            <span id="realtime-time" class="font-extrabold tabular-nums text-[#151923]">--:--:--</span>
                        </div>

                        <!-- Notifications Dropdown (Bootstrap 5) -->
                        <div class="dropdown">
                            <button type="button" class="relative w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#151923] flex items-center justify-center cursor-pointer transition-ui"
                                    data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
                                <i class="bi bi-bell text-base"></i>
                                @if($unreadCount > 0)
                                    <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#155EEF] text-white text-[10px] font-bold flex items-center justify-center">
                                        {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                    </span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end shadow-lg border-slate-200 rounded-2xl p-0 overflow-hidden" style="width: 320px;">
                                <div class="px-4 py-3 bg-[#F4F6FA] border-b border-slate-200 flex items-center justify-between">
                                    <span class="text-xs font-extrabold text-[#151923]">Notifikasi</span>
                                    @if($unreadCount > 0)
                                        <form action="{{ route('notifications.read-all') }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="text-[11px] font-bold text-[#155EEF] hover:underline bg-transparent border-0 p-0 cursor-pointer">
                                                Tandai semua dibaca
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                    @forelse($notifications as $notif)
                                        <form action="{{ route('notifications.read', $notif) }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-ui border-0 bg-transparent cursor-pointer {{ $notif->read_at ? 'opacity-70' : 'bg-blue-50/40' }}">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-xs font-bold text-[#151923]">{{ $notif->title }}</span>
                                                    @if(!$notif->read_at)
                                                        <span class="w-2 h-2 rounded-full bg-[#155EEF] shrink-0"></span>
                                                    @endif
                                                </div>
                                                <p class="text-[11px] text-slate-600 mt-0.5 mb-0 line-clamp-2">{{ $notif->message }}</p>
                                                <div class="text-[10px] text-slate-400 mt-1">{{ $notif->created_at->diffForHumans() }}</div>
                                            </button>
                                        </form>
                                    @empty
                                        <div class="px-4 py-6 text-center text-xs text-slate-500">
                                            Belum ada notifikasi baru.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- Profile Dropdown (Bootstrap 5) -->
                        <div class="dropdown">
                            <button type="button" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl border border-transparent hover:border-slate-200 hover:bg-slate-50 transition-ui bg-transparent cursor-pointer"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                @if($user?->avatarUrl())
                                    <img src="{{ $user->avatarUrl() }}" alt="Foto Profil" class="w-8 h-8 rounded-full object-cover border border-slate-300">
                                @else
                                    <span class="w-8 h-8 rounded-full bg-[#155EEF] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($user?->name ?? 'U', 0, 2)) }}
                                    </span>
                                @endif
                                <div class="hidden sm:block text-left">
                                    <div class="text-xs font-bold text-[#151923] leading-tight">{{ $user?->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $user?->division_code }} · {{ $user?->roleLabel() }}</div>
                                </div>
                                <i class="bi bi-chevron-down text-xs text-slate-400 hidden sm:inline"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-slate-200 rounded-xl p-1.5" style="min-width: 210px;">
                                <li class="px-3 py-2 border-b border-slate-100 sm:hidden">
                                    <div class="text-xs font-bold text-[#151923]">{{ $user?->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $user?->roleLabel() }}</div>
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-lg text-xs font-semibold py-2 flex items-center gap-2" href="{{ route('profile.edit') }}">
                                        <i class="bi bi-person-circle text-slate-500"></i> Profil Saya
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="dropdown-item rounded-lg text-xs font-semibold py-2 text-red-600 flex items-center gap-2 cursor-pointer">
                                            <i class="bi bi-box-arrow-right"></i> Keluar
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @if(session('status'))
                    <div class="mb-5 rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-[#123566] font-semibold flex items-center gap-2.5 animate-slide-in" role="status">
                        <i class="bi bi-check-circle-fill text-[#155EEF]"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900 animate-slide-in" role="alert">
                        <div class="font-bold flex items-center gap-2 mb-1">
                            <i class="bi bi-exclamation-triangle-fill text-red-600"></i>
                            <span>Terdapat kesalahan pada data yang dikirim:</span>
                        </div>
                        <ul class="list-disc pl-5 space-y-0.5 text-xs mb-0">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-slate-200 bg-white py-3.5 px-4 sm:px-6 lg:px-8 text-xs text-slate-500 flex flex-wrap items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} PT Pukka Indonusa — Klaimku</span>
                <span>Sistem Reimbursement Internal Korporat</span>
            </footer>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.getElementById('toggle-desktop-sidebar');
            const sidebar = document.getElementById('desktop-sidebar');
            if (btn && sidebar) {
                if (localStorage.getItem('klaimku_sidebar_collapsed') === '1') {
                    sidebar.classList.add('sidebar-collapsed');
                }
                btn.addEventListener('click', () => {
                    sidebar.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('klaimku_sidebar_collapsed', sidebar.classList.contains('sidebar-collapsed') ? '1' : '0');
                });
            }

            const dateEl = document.getElementById('realtime-date');
            const timeEl = document.getElementById('realtime-time');
            if (dateEl || timeEl) {
                const dateFormatter = new Intl.DateTimeFormat('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                });
                const pad = (n) => String(n).padStart(2, '0');
                const updateRealtimeClock = () => {
                    const now = new Date();
                    if (dateEl) {
                        dateEl.textContent = dateFormatter.format(now);
                    }
                    if (timeEl) {
                        timeEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
                    }
                };
                updateRealtimeClock();
                setInterval(updateRealtimeClock, 1000);
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
