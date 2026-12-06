@extends('layout.presensi')
@section('title', 'Profil Mahasiswa - E-Presensi GPS')

@section('header')
<div class="appHeader text-light">
    <div class="left"></div>
    <div class="pageTitle">Profil Saya</div>
    <div class="right"></div>
</div>
@endsection

@section('content')
<div>
    <div class="hidden md:flex items-center justify-between mb-5">
        <div>
            <h1 class="mb-1 fw-bold" style="font-size: 22px; color: #0f172a;">Profil Mahasiswa</h1>
            <p class="mb-0 text-muted" style="font-size: 13px;">
                Informasi akun akademik, ringkasan kehadiran, dan pengaturan sesi Anda.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 ux-grid ux-grid-lg-12">
        <div class="lg:col-span-7 ux-lg-span-7 flex flex-col gap-4">
            <div class="ux-card p-4">
                <div class="d-flex align-items-center gap-3">
                    @if($karyawan->foto)
                        <img src="{{ asset('storage/uploads/karyawan/' . $karyawan->foto) }}"
                             alt="Foto profil {{ $karyawan->nama_lengkap }}"
                             style="width: 72px; height: 72px; border-radius: 50%; object-fit: cover; border: 2px solid #cbd5e1; flex-shrink: 0;">
                    @else
                        <img src="{{ asset('assets/img/sample/avatar/avatar1.jpg') }}"
                             alt="Foto profil default"
                             style="width: 72px; height: 72px; border-radius: 50%; object-fit: cover; border: 2px solid #cbd5e1; flex-shrink: 0;">
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="mb-0 fw-bold" style="font-size: 18px; color: #0f172a;">{{ $karyawan->nama_lengkap }}</h2>
                        <div class="text-muted mt-1" style="font-size: 13px;">{{ $karyawan->labelAkademik() }}</div>
                        <span class="ux-badge ux-badge-cuti mt-2">NIM: {{ $karyawan->nik }}</span>
                    </div>
                </div>
            </div>

            <div class="ux-card p-4">
                <h3 class="mb-3 fw-bold" style="font-size: 14px; color: #1e293b;">Informasi Akademik</h3>
                <div class="d-flex justify-content-between py-2" style="border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                    <span class="text-muted">NIM</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->nik }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                    <span class="text-muted">Angkatan (Cohort)</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->cohort ?? '-' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                    <span class="text-muted">Kelas</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->kelas ? 'Kelas '.$karyawan->kelas : 'Gabungan / Belum Diatur' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="font-size: 13px;">
                    <span class="text-muted">Nomor HP</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->no_hp ?? '-' }}</span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 ux-lg-span-5 flex flex-col gap-4">
            <div class="ux-card p-4">
                <h3 class="mb-3 fw-bold" style="font-size: 14px; color: #1e293b;">Ringkasan {{ $namaBulan }}</h3>
                <div class="grid grid-cols-2 gap-3 ux-grid-2-fixed">
                    <div class="ux-mini-stat">
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">TOTAL HADIR</div>
                        <div class="fw-bold mt-1" style="font-size: 18px; color: #1d4ed8;">{{ $rekapHadir }} Sesi</div>
                    </div>
                    <div class="ux-mini-stat">
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">TERLAMBAT</div>
                        <div class="fw-bold mt-1" style="font-size: 18px; color: #b91c1c;">{{ $rekapTerlambat }} Sesi</div>
                    </div>
                </div>
            </div>

            <div class="ux-card p-4">
                <h3 class="mb-3 fw-bold" style="font-size: 14px; color: #1e293b;">Aksi Cepat</h3>
                <a href="{{ route('jadwal.index') }}"
                   class="btn btn-outline-primary btn-block ux-btn-touch w-100 mb-2" style="font-size: 14px;">
                    <ion-icon name="book-outline"></ion-icon> Lihat Jadwal Kuliah
                </a>
                <a href="{{ route('presensi.histori') }}"
                   class="btn btn-outline-primary btn-block ux-btn-touch w-100 mb-2" style="font-size: 14px;">
                    <ion-icon name="calendar-outline"></ion-icon> Lihat Riwayat Presensi
                </a>
                <a href="{{ route('pengajuan.index') }}"
                   class="btn btn-outline-secondary btn-block ux-btn-touch w-100 mb-3" style="font-size: 14px;">
                    <ion-icon name="document-text-outline"></ion-icon> Riwayat Pengajuan Izin
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-block ux-btn-touch w-100" style="font-size: 14px;">
                        <ion-icon name="log-out-outline"></ion-icon> Keluar dari Akun
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
