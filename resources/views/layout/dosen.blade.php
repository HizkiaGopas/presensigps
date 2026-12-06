<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', 'Portal Dosen') - E-Presensi Informatika</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous"
    >
    <style>
        :root {
            --dosen-sidebar-width: 260px;
            --dosen-ink: #172b4d;
            --dosen-border: #e8edf4;
            --dosen-bg: #f5f7fb;
            --dosen-teal: #0f766e;
        }
        body { min-height: 100vh; color: var(--dosen-ink); background: var(--dosen-bg); }
        .dosen-sidebar {
            position: fixed; inset: 0 auto 0 0; z-index: 1030;
            display: flex; width: var(--dosen-sidebar-width); flex-direction: column;
            padding: 1.5rem 1rem; border-right: 1px solid var(--dosen-border); background: #fff;
        }
        .dosen-brand { display: flex; align-items: center; gap: .75rem; padding: 0 .75rem 1.75rem; color: inherit; text-decoration: none; }
        .dosen-brand-mark {
            display: grid; width: 2.5rem; height: 2.5rem; place-items: center;
            border-radius: .75rem; color: #fff; background: var(--dosen-teal); font-weight: 700;
        }
        .dosen-nav-link {
            display: flex; align-items: center; gap: .75rem; padding: .65rem .75rem;
            border-radius: .6rem; color: #52627a; font-weight: 600; text-decoration: none;
        }
        .dosen-nav-link.active { color: var(--dosen-teal); background: #f0fdfa; }
        .dosen-sidebar-footer { margin-top: auto; padding: 1rem .75rem 0; border-top: 1px solid var(--dosen-border); }
        .dosen-main { min-height: 100vh; margin-left: var(--dosen-sidebar-width); }
        .dosen-topbar {
            display: flex; min-height: 76px; align-items: center; justify-content: space-between;
            gap: 1rem; padding: 1rem 2rem; border-bottom: 1px solid var(--dosen-border); background: #fff;
        }
        .dosen-content { max-width: 1440px; margin: 0 auto; padding: 2rem; }
        .dosen-stat-card { height: 100%; border: 1px solid var(--dosen-border); border-radius: .9rem; box-shadow: 0 .25rem 1rem rgba(31, 45, 61, .04); }
        @media (max-width: 767.98px) {
            .dosen-sidebar { position: static; width: 100%; padding: 1rem; border-right: 0; border-bottom: 1px solid var(--dosen-border); }
            .dosen-main { margin-left: 0; }
            .dosen-topbar { min-height: 64px; padding: .85rem 1rem; }
            .dosen-content { padding: 1.25rem 1rem; }
        }
    </style>
    @stack('styles')
</head>

<body>
    <aside class="dosen-sidebar">
        <a href="{{ route('dosen.dashboard') }}" class="dosen-brand">
            <span class="dosen-brand-mark" aria-hidden="true">DS</span>
            <span>
                <span class="d-block fw-bold">Portal Dosen</span>
                <span class="small text-secondary">Monitoring Kehadiran</span>
            </span>
        </a>

        <nav aria-label="Navigasi dosen">
            <a href="{{ route('dosen.dashboard') }}"
               class="dosen-nav-link {{ request()->routeIs('dosen.dashboard') || request()->routeIs('dosen.jadwal.*') ? 'active' : '' }}">
                <span aria-hidden="true">▦</span>
                Jadwal &amp; Kehadiran
            </a>
        </nav>

        <div class="dosen-sidebar-footer">
            <div class="small fw-semibold text-truncate">{{ $dosen->labelNama() }}</div>
            <div class="small text-secondary text-truncate">NIDN/NIP: {{ $dosen->nidn_nip }}</div>
            <form action="{{ route('dosen.logout') }}" method="POST" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="dosen-main">
        <header class="dosen-topbar">
            <div>
                <span class="small text-secondary">Prodi Informatika &middot; Read-Only Monitoring</span>
                <h1 class="h5 fw-bold mb-0">@yield('heading', 'Jadwal Mengajar')</h1>
            </div>
            <div class="text-end">
                <div class="small fw-semibold">{{ $dosen->nama_lengkap }}</div>
                <div class="small text-secondary">{{ $hariIni->format('d/m/Y') }}</div>
            </div>
        </header>

        <main class="dosen-content">
            @yield('content')
        </main>
    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
    ></script>
    @stack('scripts')
</body>

</html>
