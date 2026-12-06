<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', 'Panel Admin') - E-Presensi Informatika</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous"
    >
    <style>
        :root {
            --panel-sidebar-width: 260px;
            --panel-ink: #172b4d;
            --panel-muted: #6b778c;
            --panel-border: #e8edf4;
            --panel-bg: #f5f7fb;
            --panel-blue: #206bc4;
        }

        body {
            min-height: 100vh;
            color: var(--panel-ink);
            background: var(--panel-bg);
        }

        .admin-sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1030;
            display: flex;
            width: var(--panel-sidebar-width);
            flex-direction: column;
            padding: 1.5rem 1rem;
            border-right: 1px solid var(--panel-border);
            background: #fff;
            overflow-y: auto;
        }

        .admin-brand {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: 0 .75rem 1.75rem;
            color: inherit;
            text-decoration: none;
        }

        .admin-brand-mark {
            display: grid;
            width: 2.5rem;
            height: 2.5rem;
            place-items: center;
            border-radius: .75rem;
            color: #fff;
            background: var(--panel-blue);
            font-weight: 700;
        }

        .admin-nav-label {
            padding: .5rem .75rem;
            color: #98a2b3;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .admin-nav-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .65rem .75rem;
            border-radius: .6rem;
            color: #52627a;
            font-weight: 600;
            text-decoration: none;
        }

        .admin-nav-link.active {
            color: var(--panel-blue);
            background: #eef5ff;
        }

        .admin-sidebar-footer {
            margin-top: auto;
            padding: 1rem .75rem 0;
            border-top: 1px solid var(--panel-border);
        }

        .admin-main {
            min-height: 100vh;
            margin-left: var(--panel-sidebar-width);
        }

        .admin-topbar {
            display: flex;
            min-height: 76px;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--panel-border);
            background: #fff;
        }

        .admin-content {
            max-width: 1440px;
            margin: 0 auto;
            padding: 2rem;
        }

        .admin-stat-card {
            height: 100%;
            border: 1px solid var(--panel-border);
            border-radius: .9rem;
            box-shadow: 0 .25rem 1rem rgba(31, 45, 61, .04);
        }

        .admin-stat-icon {
            display: grid;
            width: 2.75rem;
            height: 2.75rem;
            place-items: center;
            border-radius: .8rem;
            font-size: .9rem;
            font-weight: 700;
        }

        @media (max-width: 767.98px) {
            .admin-sidebar {
                position: static;
                width: 100%;
                padding: 1rem;
                border-right: 0;
                border-bottom: 1px solid var(--panel-border);
            }

            .admin-brand {
                padding: 0 .25rem 1rem;
            }

            .admin-nav-label {
                display: none;
            }

            .admin-sidebar-footer {
                margin-top: .5rem;
                padding: .75rem .25rem 0;
            }

            .admin-nav-link {
                display: inline-flex;
                margin-right: .25rem;
                padding: .55rem .7rem;
            }

            .admin-main {
                margin-left: 0;
            }

            .admin-topbar {
                min-height: 64px;
                padding: .85rem 1rem;
            }

            .admin-content {
                padding: 1.25rem 1rem;
            }
        }
    </style>
    @stack('styles')
</head>

<body>
    <aside class="admin-sidebar">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <span class="admin-brand-mark" aria-hidden="true">IF</span>
            <span>
                <span class="d-block fw-bold">E-Presensi</span>
                <span class="small text-secondary">Admin Prodi Informatika</span>
            </span>
        </a>

        <div class="admin-nav-label">Menu utama</div>
        <nav aria-label="Navigasi admin">
            <a
                href="{{ route('admin.dashboard') }}"
                class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
            >
                <span aria-hidden="true">▦</span>
                Dashboard
            </a>
            <a
                href="{{ route('admin.karyawan.index') }}"
                class="admin-nav-link {{ request()->routeIs('admin.karyawan.*') ? 'active' : '' }}"
                @if (request()->routeIs('admin.karyawan.*')) aria-current="page" @endif
            >
                <span aria-hidden="true">MH</span>
                Data Mahasiswa
            </a>
            <a
                href="{{ route('admin.dosen.index') }}"
                class="admin-nav-link {{ request()->routeIs('admin.dosen.*') ? 'active' : '' }}"
                @if (request()->routeIs('admin.dosen.*')) aria-current="page" @endif
            >
                <span aria-hidden="true">DS</span>
                Data Dosen
            </a>
            <a
                href="{{ route('admin.jadwal.index') }}"
                class="admin-nav-link {{ request()->routeIs('admin.jadwal.*') ? 'active' : '' }}"
                @if (request()->routeIs('admin.jadwal.*')) aria-current="page" @endif
            >
                <span aria-hidden="true">JD</span>
                Jadwal Kuliah
            </a>
            <a
                href="{{ route('admin.presensi.index') }}"
                class="admin-nav-link {{ request()->routeIs('admin.presensi.*') ? 'active' : '' }}"
                @if (request()->routeIs('admin.presensi.*')) aria-current="page" @endif
            >
                <span aria-hidden="true">PR</span>
                Monitoring Presensi
            </a>
            <a
                href="{{ route('admin.rekap.index') }}"
                class="admin-nav-link {{ request()->routeIs('admin.rekap.*') ? 'active' : '' }}"
                @if (request()->routeIs('admin.rekap.*')) aria-current="page" @endif
            >
                <span aria-hidden="true">RK</span>
                Rekap Bulanan
            </a>
            <a
                href="{{ route('admin.pengajuan.index') }}"
                class="admin-nav-link {{ request()->routeIs('admin.pengajuan.*') ? 'active' : '' }}"
                @if (request()->routeIs('admin.pengajuan.*')) aria-current="page" @endif
            >
                <span aria-hidden="true">IZ</span>
                Izin & Sakit
            </a>

            <div class="admin-nav-label mt-2">Pengaturan</div>
            <a
                href="{{ route('admin.pengaturan.edit') }}"
                class="admin-nav-link {{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}"
                @if (request()->routeIs('admin.pengaturan.*')) aria-current="page" @endif
            >
                <span aria-hidden="true">&#9881;</span>
                Lokasi Kampus
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <div class="small fw-semibold text-truncate">{{ $admin->name }}</div>
            <div class="small text-secondary text-truncate">{{ $admin->email }}</div>
            <form action="{{ route('admin.logout') }}" method="POST" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <span class="small text-secondary">Panel Admin Prodi Informatika</span>
                <h1 class="h5 fw-bold mb-0">@yield('heading', 'Dashboard')</h1>
            </div>
            <div class="text-end">
                <div class="small fw-semibold">{{ $admin->name }}</div>
                <div class="small text-secondary">{{ $hariIni->format('d/m/Y') }}</div>
            </div>
        </header>

        <main class="admin-content">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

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
