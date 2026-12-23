<!doctype html>
<html lang="id">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#B91C1C">
    <title>@yield('title', 'E-Presensi GPS')</title>
    <meta name="description" content="Aplikasi Presensi Berbasis GPS dan Foto Selfie">
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/icon/192x192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-ux.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/portal-theme.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="manifest" href="{{ asset('assets/manifest.json') }}">
    @stack('styles')
</head>

@php
    $mhsUser = Auth::guard('karyawan')->user();
    $mhsFoto = ($mhsUser && $mhsUser->foto)
        ? asset('storage/uploads/karyawan/' . $mhsUser->foto)
        : null;
    $showBottomNav = !request()->routeIs('presensi.index') && !View::hasSection('hide_bottom_nav');
    $pageHeading = View::hasSection('heading')
        ? View::getSection('heading')
        : (request()->routeIs('dashboard') ? 'Beranda'
            : (request()->routeIs('jadwal.*') ? 'Jadwal Kuliah'
            : (request()->routeIs('presensi.index') ? 'Presensi Kamera & QR'
            : (request()->routeIs('presensi.histori') ? 'Riwayat Presensi'
            : (request()->routeIs('pengajuan.*') ? 'Pengajuan Izin'
            : (request()->routeIs('profil') ? 'Profil Saya' : 'Portal Mahasiswa'))))));
@endphp

<body class="pt-shell pt-shell--mahasiswa">
    <header class="pt-topbar">
        <div class="pt-topbar-inner">
            <div class="pt-topbar-left">
                <a href="{{ route('dashboard') }}" class="pt-brand">
                    <span class="pt-brand-logo-wrap">
                        <img src="{{ asset('assets/img/logo_unhan.png') }}" alt="Logo UNHAN RI" class="pt-brand-logo" onerror="this.style.display='none';">
                    </span>
                    <span class="pt-brand-divider" aria-hidden="true"></span>
                    <span class="pt-brand-text">
                        <span class="pt-brand-title">E-PRESENSI GPS</span>
                        <span class="pt-brand-subtitle">
                            <span class="pt-subtitle-mobile">UNHAN RI</span>
                            <span class="pt-subtitle-desktop">UNIVERSITAS PERTAHANAN RI</span>
                        </span>
                    </span>
                </a>
            </div>

            <nav class="pt-nav-desktop" aria-label="Navigasi mahasiswa">
                <a href="{{ route('dashboard') }}" class="pt-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">Beranda</a>
                <a href="{{ route('jadwal.index') }}" class="pt-nav-link {{ request()->routeIs('jadwal.*') ? 'is-active' : '' }}">Jadwal</a>
                <a href="{{ route('presensi.index') }}" class="pt-nav-link {{ request()->routeIs('presensi.index') ? 'is-active' : '' }}">Presensi</a>
                <a href="{{ route('presensi.histori') }}" class="pt-nav-link {{ request()->routeIs('presensi.histori') ? 'is-active' : '' }}">Riwayat</a>
                <a href="{{ route('pengajuan.index') }}" class="pt-nav-link {{ request()->routeIs('pengajuan.*') ? 'is-active' : '' }}">Pengajuan Izin</a>
                <a href="{{ route('profil') }}" class="pt-nav-link {{ request()->routeIs('profil') ? 'is-active' : '' }}">Profil</a>
            </nav>

            <div class="pt-topbar-right">
                @if ($mhsUser)
                    <a href="{{ route('profil') }}" class="pt-user-chip" aria-label="Profil Saya">
                        <x-avatar-3x4 :src="$mhsFoto" :nama="$mhsUser->nama_lengkap" variant="topbar" />
                        <div class="pt-user-meta">
                            <div class="pt-user-name">{{ $mhsUser->nama_lengkap }}</div>
                            <div class="pt-user-role">Mahasiswa</div>
                        </div>
                    </a>
                @endif
                <form action="{{ route('logout') }}" method="POST" class="m-0 pt-logout-form">
                    @csrf
                    <button type="submit" class="pt-logout-pill">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <section class="pt-hero-band">
        <div class="pt-hero-inner">
            <div>
                <div class="pt-hero-breadcrumb">
                    <span>Portal Mahasiswa</span>
                    <span>/</span>
                    <span>{{ $pageHeading }}</span>
                </div>
                <h1 class="pt-hero-title">{{ $pageHeading }}</h1>
            </div>
            <span class="pt-hero-date">
                {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d M Y') }}
            </span>
        </div>
    </section>

    <main id="appCapsule" class="pt-main-wrap {{ $showBottomNav ? 'pt-main-wrap--with-bottom-nav' : '' }}">
        <div class="pt-panel">
            @yield('content')
        </div>
    </main>

    @if ($showBottomNav)
        @include('layout.bottomNav')
    @endif

    <footer class="pt-footer pt-footer--desktop-only">
        &copy; {{ date('Y') }} Universitas Pertahanan RI &middot; Sistem Presensi Akademik Prodi Informatika
    </footer>

    @include('layout.script')

    @stack('scripts')

</body>

</html>
