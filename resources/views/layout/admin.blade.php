<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#B91C1C">
    <title>@yield('title', 'Panel Admin') - E-Presensi Informatika</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous"
    >
    <link rel="stylesheet" href="{{ asset('assets/css/portal-theme.css') }}">
    <style>
        .admin-stat-icon {
            display: inline-flex;
            width: 44px;
            height: 44px;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
        }
    </style>
    @stack('styles')
</head>

<body class="pt-shell">
    <header class="pt-topbar">
        <div class="pt-topbar-inner">
            <div class="pt-topbar-left">
                <button type="button" class="pt-hamburger" id="pt-drawer-open" aria-label="Buka menu navigasi">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" y1="6" x2="20" y2="6" />
                        <line x1="4" y1="12" x2="20" y2="12" />
                        <line x1="4" y1="18" x2="20" y2="18" />
                    </svg>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="pt-brand">
                    <span class="pt-brand-logo-wrap">
                        <img src="{{ asset('assets/img/logo_unhan.png') }}" alt="Logo UNHAN RI" class="pt-brand-logo" onerror="this.style.display='none';">
                    </span>
                    <span class="pt-brand-divider" aria-hidden="true"></span>
                    <span class="pt-brand-text">
                        <span class="pt-brand-title">E-PRESENSI GPS</span>
                        <span class="pt-brand-subtitle">UNIVERSITAS PERTAHANAN RI</span>
                    </span>
                </a>
            </div>

            <nav class="pt-nav-desktop" aria-label="Navigasi admin">
                <a href="{{ route('admin.dashboard') }}" class="pt-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">Dashboard</a>

                <div class="pt-nav-dropdown">
                    <button type="button" class="pt-nav-link pt-nav-dropdown-btn {{ request()->routeIs('admin.karyawan.*') || request()->routeIs('admin.dosen.*') ? 'is-active' : '' }}">
                        <span>Data Master</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="pt-nav-dropdown-menu">
                        <a href="{{ route('admin.karyawan.index') }}" class="pt-nav-dropdown-item {{ request()->routeIs('admin.karyawan.*') ? 'is-active' : '' }}">Data Mahasiswa</a>
                        <a href="{{ route('admin.dosen.index') }}" class="pt-nav-dropdown-item {{ request()->routeIs('admin.dosen.*') ? 'is-active' : '' }}">Data Dosen</a>
                    </div>
                </div>

                <a href="{{ route('admin.jadwal.index') }}" class="pt-nav-link {{ request()->routeIs('admin.jadwal.*') ? 'is-active' : '' }}">Jadwal</a>
                <a href="{{ route('admin.presensi.index') }}" class="pt-nav-link {{ request()->routeIs('admin.presensi.*') ? 'is-active' : '' }}">Monitoring</a>
                <a href="{{ route('admin.rekap.index') }}" class="pt-nav-link {{ request()->routeIs('admin.rekap.*') ? 'is-active' : '' }}">Rekap</a>
                <a href="{{ route('admin.pengajuan.index') }}" class="pt-nav-link {{ request()->routeIs('admin.pengajuan.*') ? 'is-active' : '' }}">Izin</a>
                <a href="{{ route('admin.pengaturan.edit') }}" class="pt-nav-link {{ request()->routeIs('admin.pengaturan.*') ? 'is-active' : '' }}">Pengaturan</a>
            </nav>

            <div class="pt-topbar-right">
                <div class="pt-user-chip">
                    <x-avatar-3x4 :src="null" :nama="$admin->name" variant="topbar" />
                    <div class="pt-user-meta">
                        <div class="pt-user-name">{{ $admin->name }}</div>
                        <div class="pt-user-role">Admin Prodi</div>
                    </div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="pt-logout-pill">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="pt-drawer-backdrop" id="pt-drawer-backdrop"></div>
    <aside class="pt-drawer" id="pt-drawer" aria-label="Menu navigasi admin">
        <div class="pt-drawer-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <x-avatar-3x4 :src="null" :nama="$admin->name" variant="drawer" />
                <div class="min-w-0">
                    <div class="fw-bold text-truncate" style="font-size: 13px; color: #111827;">{{ $admin->name }}</div>
                    <div class="text-truncate" style="font-size: 11px; color: #6B7280;">{{ $admin->email }}</div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-light border" id="pt-drawer-close" aria-label="Tutup menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <nav class="pt-drawer-nav">
            <a href="{{ route('admin.dashboard') }}" class="pt-drawer-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.karyawan.index') }}" class="pt-drawer-link {{ request()->routeIs('admin.karyawan.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Data Mahasiswa</span>
            </a>
            <a href="{{ route('admin.dosen.index') }}" class="pt-drawer-link {{ request()->routeIs('admin.dosen.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Data Dosen</span>
            </a>
            <a href="{{ route('admin.jadwal.index') }}" class="pt-drawer-link {{ request()->routeIs('admin.jadwal.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Jadwal Kuliah</span>
            </a>
            <a href="{{ route('admin.presensi.index') }}" class="pt-drawer-link {{ request()->routeIs('admin.presensi.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <span>Monitoring Presensi</span>
            </a>
            <a href="{{ route('admin.rekap.index') }}" class="pt-drawer-link {{ request()->routeIs('admin.rekap.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                <span>Rekap Bulanan</span>
            </a>
            <a href="{{ route('admin.pengajuan.index') }}" class="pt-drawer-link {{ request()->routeIs('admin.pengajuan.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>Izin &amp; Sakit</span>
            </a>
            <a href="{{ route('admin.pengaturan.edit') }}" class="pt-drawer-link {{ request()->routeIs('admin.pengaturan.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span>Lokasi Kampus</span>
            </a>
        </nav>

        <div class="pt-drawer-footer">
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-semibold">Keluar</button>
            </form>
        </div>
    </aside>

    <section class="pt-hero-band">
        <div class="pt-hero-inner">
            <div>
                <div class="pt-hero-breadcrumb">
                    <span>Panel Admin Prodi Informatika</span>
                    <span>/</span>
                    <span>@yield('heading', 'Dashboard')</span>
                </div>
                <h1 class="pt-hero-title">@yield('heading', 'Dashboard')</h1>
            </div>
            <span class="pt-hero-date">{{ $hariIni->format('d/m/Y') }}</span>
        </div>
    </section>

    <main class="pt-main-wrap">
        <div class="pt-panel">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="pt-footer">
        &copy; {{ date('Y') }} Universitas Pertahanan RI &middot; Panel Admin Prodi Informatika
    </footer>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
    ></script>
    <script>
        (function () {
            var openBtn = document.getElementById('pt-drawer-open');
            var closeBtn = document.getElementById('pt-drawer-close');
            var drawer = document.getElementById('pt-drawer');
            var backdrop = document.getElementById('pt-drawer-backdrop');

            function toggleDrawer(open) {
                if (!drawer || !backdrop) return;
                drawer.classList.toggle('is-open', open);
                backdrop.classList.toggle('is-open', open);
            }

            if (openBtn) openBtn.addEventListener('click', function () { toggleDrawer(true); });
            if (closeBtn) closeBtn.addEventListener('click', function () { toggleDrawer(false); });
            if (backdrop) backdrop.addEventListener('click', function () { toggleDrawer(false); });
        })();
    </script>
    @stack('scripts')
</body>

</html>
