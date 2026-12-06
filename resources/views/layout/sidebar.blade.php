@php
    $sidebarUser = Auth::guard('karyawan')->user();
@endphp

<!-- Desktop Fixed Left Sidebar (>= 768px) -->
<aside class="ux-sidebar hidden md:flex md:flex-col md:fixed md:inset-y-0 md:left-0 w-64 bg-blue-900 text-white z-40 shadow-xl"
       aria-label="Navigasi Sidebar">
    {{-- Brand / Nama Aplikasi --}}
    <div class="ux-sidebar-brand">
        <div class="d-flex align-items-center gap-2">
            <div class="d-flex align-items-center justify-content-center"
                 style="width: 38px; height: 38px; border-radius: 10px; background: rgba(255,255,255,0.16);">
                <ion-icon name="location-outline" style="font-size: 20px; color: #ffffff;"></ion-icon>
            </div>
            <div>
                <div class="fw-bold" style="font-size: 15px; line-height: 1.2;">E-Presensi GPS</div>
                <div style="font-size: 11px; color: rgba(255,255,255,0.72);">Portal Mahasiswa</div>
            </div>
        </div>
    </div>

    {{-- Info Singkat Mahasiswa --}}
    @if($sidebarUser)
        <div class="ux-sidebar-user">
            <div class="d-flex align-items-center gap-2">
                @if($sidebarUser->foto)
                    <img src="{{ asset('storage/uploads/karyawan/' . $sidebarUser->foto) }}"
                         alt="Foto {{ $sidebarUser->nama_lengkap }}"
                         style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.6); flex-shrink: 0;">
                @else
                    <img src="{{ asset('assets/img/sample/avatar/avatar1.jpg') }}"
                         alt="Avatar default"
                         style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.6); flex-shrink: 0;">
                @endif
                <div class="min-w-0 flex-1">
                    <div class="fw-bold text-truncate" style="font-size: 13px; color: #ffffff;">
                        {{ $sidebarUser->nama_lengkap }}
                    </div>
                    <div class="text-truncate" style="font-size: 11px; color: rgba(255,255,255,0.78);">
                        {{ $sidebarUser->labelAkademik() }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Menu Navigasi --}}
    <nav class="ux-sidebar-nav">
        <a href="{{ route('dashboard') }}"
           class="ux-sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
            <ion-icon name="{{ request()->routeIs('dashboard') ? 'home' : 'home-outline' }}"></ion-icon>
            <span>Beranda</span>
        </a>

        <a href="{{ route('jadwal.index') }}"
           class="ux-sidebar-link {{ request()->routeIs('jadwal.*') ? 'is-active' : '' }}">
            <ion-icon name="{{ request()->routeIs('jadwal.*') ? 'book' : 'book-outline' }}"></ion-icon>
            <span>Jadwal Kuliah</span>
        </a>

        <a href="{{ route('presensi.index') }}"
           class="ux-sidebar-link {{ request()->routeIs('presensi.index') ? 'is-active' : '' }}">
            <ion-icon name="{{ request()->routeIs('presensi.index') ? 'camera' : 'camera-outline' }}"></ion-icon>
            <span>Presensi Kamera</span>
        </a>

        <a href="{{ route('presensi.histori') }}"
           class="ux-sidebar-link {{ request()->routeIs('presensi.histori') ? 'is-active' : '' }}">
            <ion-icon name="{{ request()->routeIs('presensi.histori') ? 'calendar' : 'calendar-outline' }}"></ion-icon>
            <span>Riwayat</span>
        </a>

        <a href="{{ route('pengajuan.index') }}"
           class="ux-sidebar-link {{ request()->routeIs('pengajuan.*') ? 'is-active' : '' }}">
            <ion-icon name="{{ request()->routeIs('pengajuan.*') ? 'document-text' : 'document-text-outline' }}"></ion-icon>
            <span>Pengajuan Izin</span>
        </a>

        <a href="{{ route('profil') }}"
           class="ux-sidebar-link {{ request()->routeIs('profil') ? 'is-active' : '' }}">
            <ion-icon name="{{ request()->routeIs('profil') ? 'person' : 'person-outline' }}"></ion-icon>
            <span>Profil</span>
        </a>
    </nav>

    {{-- Tombol Logout --}}
    <div class="ux-sidebar-footer">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="ux-sidebar-logout">
                <ion-icon name="log-out-outline" style="font-size: 18px;"></ion-icon>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
