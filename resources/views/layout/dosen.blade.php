<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#B91C1C">
    <title>@yield('title', 'Portal Dosen') - E-Presensi Informatika</title>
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
                <a href="{{ route('dosen.dashboard') }}" class="pt-brand">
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

            <nav class="pt-nav-desktop" aria-label="Navigasi dosen">
                <a href="{{ route('dosen.dashboard') }}" class="pt-nav-link {{ request()->routeIs('dosen.dashboard') || request()->routeIs('dosen.jadwal.*') ? 'is-active' : '' }}">
                    Jadwal &amp; Kehadiran
                </a>
            </nav>

            <div class="pt-topbar-right">
                <div class="pt-user-chip">
                    <x-avatar-3x4 :src="null" :nama="$dosen->nama_lengkap" variant="topbar" />
                    <div class="pt-user-meta">
                        <div class="pt-user-name">{{ $dosen->nama_lengkap }}</div>
                        <div class="pt-user-role">Dosen</div>
                    </div>
                </div>
                <form action="{{ route('dosen.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="pt-logout-pill">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="pt-drawer-backdrop" id="pt-drawer-backdrop"></div>
    <aside class="pt-drawer" id="pt-drawer" aria-label="Menu navigasi dosen">
        <div class="pt-drawer-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <x-avatar-3x4 :src="null" :nama="$dosen->nama_lengkap" variant="drawer" />
                <div class="min-w-0">
                    <div class="fw-bold text-truncate" style="font-size: 13px; color: #111827;">{{ $dosen->labelNama() }}</div>
                    <div class="text-truncate" style="font-size: 11px; color: #6B7280;">NIDN/NIP: {{ $dosen->nidn_nip }}</div>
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
            <a href="{{ route('dosen.dashboard') }}" class="pt-drawer-link {{ request()->routeIs('dosen.dashboard') || request()->routeIs('dosen.jadwal.*') ? 'is-active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Jadwal &amp; Kehadiran</span>
            </a>
        </nav>

        <div class="pt-drawer-footer">
            <form action="{{ route('dosen.logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-semibold">Keluar</button>
            </form>
        </div>
    </aside>

    <section class="pt-hero-band">
        <div class="pt-hero-inner">
            <div>
                <div class="pt-hero-breadcrumb">
                    <span>Portal Dosen</span>
                    <span>/</span>
                    <span>@yield('heading', 'Jadwal Mengajar')</span>
                </div>
                <h1 class="pt-hero-title">@yield('heading', 'Jadwal Mengajar')</h1>
            </div>
            <span class="pt-hero-date">{{ $hariIni->format('d/m/Y') }}</span>
        </div>
    </section>

    <main class="pt-main-wrap">
        <div class="pt-panel">
            @yield('content')
        </div>
    </main>

    <footer class="pt-footer">
        &copy; {{ date('Y') }} Universitas Pertahanan RI &middot; Sistem Presensi Akademik Prodi Informatika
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
