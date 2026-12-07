<nav class="appBottomMenu" aria-label="Navigasi Utama">
    <a href="{{ route('dashboard') }}" class="item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="{{ request()->routeIs('dashboard') ? 'home' : 'home-outline' }}" role="img" class="md hydrated"
                aria-label="Beranda"></ion-icon>
            <strong>Beranda</strong>
        </div>
    </a>
    <a href="{{ route('jadwal.index') }}" class="item {{ request()->routeIs('jadwal.*') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="{{ request()->routeIs('jadwal.*') ? 'book' : 'book-outline' }}" role="img" class="md hydrated"
                aria-label="Jadwal"></ion-icon>
            <strong>Jadwal</strong>
        </div>
    </a>
    <a href="{{ route('presensi.index') }}" class="item" aria-label="Buka Form Presensi">
        <div class="col">
            <div class="action-button large">
                <ion-icon name="camera" role="img" class="md hydrated" aria-label="Presensi"></ion-icon>
            </div>
        </div>
    </a>
    <a href="{{ route('presensi.histori') }}" class="item {{ request()->routeIs('presensi.histori') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="{{ request()->routeIs('presensi.histori') ? 'calendar' : 'calendar-outline' }}" role="img" class="md hydrated"
                aria-label="Riwayat"></ion-icon>
            <strong>Riwayat</strong>
        </div>
    </a>
    <a href="{{ route('pengajuan.index') }}" class="item {{ request()->routeIs('pengajuan.*') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="{{ request()->routeIs('pengajuan.*') ? 'document-text' : 'document-text-outline' }}" role="img" class="md hydrated"
                aria-label="Izin"></ion-icon>
            <strong>Izin</strong>
        </div>
    </a>
    <a href="{{ route('profil') }}" class="item {{ request()->routeIs('profil') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="{{ request()->routeIs('profil') ? 'person' : 'person-outline' }}" role="img" class="md hydrated"
                aria-label="Profil"></ion-icon>
            <strong>Profil</strong>
        </div>
    </a>
</nav>
