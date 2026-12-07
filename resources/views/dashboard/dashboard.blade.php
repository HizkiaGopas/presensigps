@extends('layout.presensi')
@section('title', 'Beranda - E-Presensi GPS')

@section('content')
@php
    $tanggalHariIniId = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d M Y');
    $jumlahSesiHariIni = $sesiHariIni->count();
    $jumlahSelesaiHariIni = $sesiHariIni->filter(fn ($s) => $s['presensi'] !== null)->count();
@endphp

@if (session('success'))
    <div class="alert alert-success mb-4" role="alert" style="border-radius: 12px; font-size: 13px;">
        <ion-icon name="checkmark-circle-outline" style="vertical-align: -2px;"></ion-icon>
        {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger mb-4" role="alert" style="border-radius: 12px; font-size: 13px;">
        <ion-icon name="alert-circle-outline" style="vertical-align: -2px;"></ion-icon>
        {{ session('error') }}
    </div>
@endif

{{-- Header Halaman Desktop --}}
<div class="hidden md:flex items-center justify-between mb-6">
    <div>
        <h1 class="mb-1 fw-bold" style="font-size: 22px; color: #0f172a;">Beranda Presensi Kuliah</h1>
        <p class="mb-0 text-muted" style="font-size: 13px;">
            Pantau jadwal kuliah hari ini, ringkasan kehadiran, dan lakukan presensi per mata kuliah.
        </p>
    </div>
    <span class="ux-shift-pill">
        <ion-icon name="calendar-outline"></ion-icon>
        {{ $tanggalHariIniId }}
    </span>
</div>

{{-- Grid Responsif 2 Kolom di Desktop (12 kolom) --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 ux-grid ux-grid-lg-12">

    {{-- KOLOM KIRI (lg:col-span-5) --}}
    <div class="lg:col-span-5 ux-lg-span-5 flex flex-col gap-4">

        {{-- Kartu Profil Ringkas Mahasiswa --}}
        <div class="ux-home-hero-card">
            <div class="d-flex align-items-center gap-3">
                @if($karyawan->foto)
                    <img src="{{ asset('storage/uploads/karyawan/' . $karyawan->foto) }}"
                         alt="Foto profil {{ $karyawan->nama_lengkap }}" class="ux-avatar">
                @else
                    <img src="{{ asset('assets/img/sample/avatar/avatar1.jpg') }}"
                         alt="Foto profil default" class="ux-avatar">
                @endif
                <div class="min-w-0 flex-1">
                    <div style="font-size: 12px; color: rgba(255,255,255,0.78);">Selamat datang,</div>
                    <h2 class="mb-0 text-white fw-bold text-truncate" style="font-size: 18px; line-height: 1.25;">
                        {{ $karyawan->nama_lengkap }}
                    </h2>
                    <span class="d-inline-block mt-1" style="font-size: 12px; color: rgba(255,255,255,0.88);">
                        {{ $karyawan->labelAkademik() }} &middot; NIM {{ $karyawan->nik }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Kartu Ringkasan Hari Ini --}}
        <div class="ux-card p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 pb-3" style="border-bottom: 1px solid #f1f5f9;">
                <div>
                    <div class="text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.04em; color: #64748b;">
                        Ringkasan Hari Ini
                    </div>
                    <div id="home-jam-digital" class="ux-clock-display mt-1">--:--:--</div>
                    <div class="text-muted mt-1" style="font-size: 12px;">
                        <ion-icon name="calendar-outline" style="vertical-align: -2px;"></ion-icon>
                        {{ $tanggalHariIniId }}
                    </div>
                </div>
                <div class="text-right">
                    <span class="ux-shift-pill">
                        <ion-icon name="school-outline"></ion-icon>
                        {{ $karyawan->cohort ?? 'Prodi Informatika' }}
                    </span>
                    <div class="mt-1 fw-semibold" style="font-size: 12px; color: #1e293b;">
                        {{ $jumlahSesiHariIni }} Sesi Kuliah
                    </div>
                    <div class="text-muted" style="font-size: 11px;">
                        {{ $jumlahSelesaiHariIni }}/{{ $jumlahSesiHariIni }} sudah presensi
                    </div>
                </div>
            </div>

            {{-- Jadwal Kuliah Hari Ini --}}
            <div class="mt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold" style="font-size: 13px; color: #1e293b;">Jadwal Kuliah Hari Ini</span>
                    <a href="{{ route('jadwal.index') }}" class="small fw-semibold" style="font-size: 12px; color: #1d4ed8;">
                        Jadwal Mingguan &rarr;
                    </a>
                </div>

                @if (!$karyawan->cohort)
                    <div class="alert alert-warning mb-0 py-2 px-3" style="font-size: 12px; border-radius: 10px;">
                        Angkatan (Cohort) Anda belum diatur. Hubungi admin prodi agar jadwal kuliah muncul.
                    </div>
                @elseif ($sesiHariIni->isEmpty())
                    <div class="text-center py-3 rounded" style="background: #f8fafc;">
                        <p class="text-muted mb-0" style="font-size: 12px;">Tidak ada jadwal kuliah reguler hari ini.</p>
                    </div>
                @else
                    <div class="flex flex-col gap-2">
                        @foreach ($sesiHariIni as $item)
                            @php
                                $jadwal = $item['jadwal'];
                                $presensi = $item['presensi'];
                            @endphp
                            <div class="p-3 rounded border" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0 flex-1">
                                        <div class="fw-bold text-truncate" style="font-size: 13px; color: #0f172a;">
                                            {{ $jadwal->mata_kuliah }}
                                        </div>
                                        <div class="text-muted" style="font-size: 11px;">
                                            {{ $jadwal->ringkasanJam() }} WIB &middot; {{ $jadwal->daftarNamaDosen() }}
                                        </div>
                                    </div>
                                    @if ($presensi)
                                        <span class="ux-badge {{ $presensi->isTerlambat() ? 'ux-badge-izin' : 'ux-badge-disetujui' }}">
                                            {{ $presensi->isTerlambat() ? 'Terlambat' : 'Hadir' }}
                                        </span>
                                    @elseif ($item['bisa_presensi'])
                                        <a href="{{ route('presensi.index', ['jadwal_id' => $jadwal->id]) }}"
                                           class="btn btn-primary btn-sm" style="font-size: 11px; border-radius: 8px; padding: 4px 10px;">
                                            Presensi
                                        </a>
                                    @elseif ($item['status_waktu'] === 'belum_buka')
                                        <span class="ux-badge ux-badge-menunggu">Akan Datang</span>
                                    @else
                                        <span class="ux-badge ux-badge-ditolak">Terlewat</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Kartu Aksi Presensi Sesi --}}
        <div class="ux-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0 fw-bold" style="font-size: 14px; color: #1e293b;">Aksi Presensi Sesi</h3>
                @if ($sesiAktif && $sesiAktif['bisa_presensi'])
                    <span class="ux-badge ux-badge-disetujui">Sesi Buka</span>
                @endif
            </div>

            @if ($sesiAktif && $sesiAktif['bisa_presensi'])
                <a href="{{ route('presensi.index', ['jadwal_id' => $sesiAktif['jadwal']->id]) }}"
                   class="ux-action-btn ux-action-btn--primary-in">
                    <div class="d-flex justify-content-between align-items-center">
                        <ion-icon name="camera-outline" style="font-size: 26px;"></ion-icon>
                        <span class="badge" style="background: rgba(255,255,255,0.22); color: #fff; font-size: 10px;">
                            {{ $sesiAktif['jadwal']->ringkasanJam() }}
                        </span>
                    </div>
                    <div class="mt-2">
                        <div class="fw-bold" style="font-size: 15px; line-height: 1.2;">Presensi Hadir Kuliah</div>
                        <div style="font-size: 12px; opacity: 0.92;">{{ $sesiAktif['jadwal']->mata_kuliah }}</div>
                    </div>
                </a>
            @else
                <a href="{{ route('presensi.index', $sesiAktif ? ['jadwal_id' => $sesiAktif['jadwal']->id] : []) }}" class="ux-action-btn ux-action-btn--done">
                    <div class="d-flex justify-content-between align-items-center">
                        <ion-icon name="time-outline" style="font-size: 24px; color: #475569;"></ion-icon>
                        <span class="ux-badge ux-badge-menunggu">Lihat Status</span>
                    </div>
                    <div class="mt-2">
                        <div class="fw-bold" style="font-size: 14px; color: #0f172a;">Buka Halaman Presensi</div>
                        <div style="font-size: 11px; color: #64748b;">
                            Presensi dibuka 15 menit sebelum jam kuliah dimulai.
                        </div>
                    </div>
                </a>
            @endif
        </div>
    </div>

    {{-- KOLOM KANAN (lg:col-span-7) --}}
    <div class="lg:col-span-7 ux-lg-span-7 flex flex-col gap-4">

        {{-- Kartu Rekap Bulan Ini --}}
        <div class="ux-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0 fw-bold" style="font-size: 14px; color: #1e293b;">Rekap {{ $namaBulan }}</h3>
                <a href="{{ route('pengajuan.index') }}" class="small fw-semibold" style="font-size: 12px; color: #1d4ed8;">
                    Ajukan Izin &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 ux-grid-2-fixed ux-rekap-4col">
                <div class="ux-rekap-card">
                    <div class="ux-rekap-icon" style="background: #dbeafe; color: #1d4ed8;">
                        <ion-icon name="checkmark-circle-outline"></ion-icon>
                    </div>
                    <div>
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">Hadir</div>
                        <div class="fw-bold" style="font-size: 15px; color: #0f172a;">{{ $rekapHadir }} Sesi</div>
                    </div>
                </div>
                <div class="ux-rekap-card">
                    <div class="ux-rekap-icon" style="background: #fee2e2; color: #b91c1c;">
                        <ion-icon name="alarm-outline"></ion-icon>
                    </div>
                    <div>
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">Terlambat</div>
                        <div class="fw-bold" style="font-size: 15px; color: #0f172a;">{{ $rekapTerlambat }} Sesi</div>
                    </div>
                </div>
                <div class="ux-rekap-card">
                    <div class="ux-rekap-icon" style="background: #fef3c7; color: #b45309;">
                        <ion-icon name="document-text-outline"></ion-icon>
                    </div>
                    <div>
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">Izin</div>
                        <div class="fw-bold" style="font-size: 15px; color: #0f172a;">{{ $rekapIzin }} Hari</div>
                    </div>
                </div>
                <div class="ux-rekap-card">
                    <div class="ux-rekap-icon" style="background: #ffe4e6; color: #be123c;">
                        <ion-icon name="medkit-outline"></ion-icon>
                    </div>
                    <div>
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">Sakit</div>
                        <div class="fw-bold" style="font-size: 15px; color: #0f172a;">{{ $rekapSakit }} Hari</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kartu Statistik Kehadiran --}}
        <div class="ux-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h3 class="mb-0 fw-bold" style="font-size: 14px; color: #1e293b;">Statistik Kehadiran</h3>
                    <p class="mb-0 text-muted" style="font-size: 12px;">
                        Persentase kedisiplinan bulan {{ $namaBulan }}
                    </p>
                </div>
                <span class="ux-badge ux-badge-cuti">
                    Target {{ $targetHariKerja }} sesi kuliah
                </span>
            </div>

            <div class="flex flex-col gap-3">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 13px;">
                        <span class="fw-semibold" style="color: #1e293b;">Kehadiran Sesi</span>
                        <span class="fw-bold" style="color: #1d4ed8;">
                            {{ $rekapHadir }}/{{ $targetHariKerja }} sesi ({{ $persenKehadiran }}%)
                        </span>
                    </div>
                    <div class="ux-progress-track" role="progressbar" aria-valuenow="{{ $persenKehadiran }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="ux-progress-fill bg-blue-600" style="width: {{ $persenKehadiran }}%; background-color: #2563eb;"></div>
                    </div>
                </div>

                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 13px;">
                        <span class="fw-semibold" style="color: #1e293b;">Ketepatan Waktu (&le; +15 Menit)</span>
                        <span class="fw-bold" style="color: #15803d;">
                            @if($rekapHadir > 0)
                                {{ $tepatWaktu }}/{{ $rekapHadir }} tepat waktu ({{ $persenTepatWaktu }}%)
                            @else
                                Belum ada presensi (0%)
                            @endif
                        </span>
                    </div>
                    <div class="ux-progress-track" role="progressbar" aria-valuenow="{{ $persenTepatWaktu }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="ux-progress-fill bg-emerald-600" style="width: {{ $persenTepatWaktu }}%; background-color: #059669;"></div>
                    </div>
                </div>

                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 13px;">
                        <span class="fw-semibold" style="color: #1e293b;">Izin / Sakit</span>
                        <span class="fw-bold" style="color: #b45309;">
                            {{ $rekapIzin }} Izin &middot; {{ $rekapSakit }} Sakit ({{ $persenIzinSakit }}%)
                        </span>
                    </div>
                    <div class="ux-progress-track" role="progressbar" aria-valuenow="{{ $persenIzinSakit }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="ux-progress-fill bg-amber-500" style="width: {{ $persenIzinSakit }}%; background-color: #f59e0b;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Riwayat Bulan Ini --}}
        <div class="ux-card ux-tabs-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0 fw-bold" style="font-size: 14px; color: #1e293b;">Riwayat Presensi Bulan Ini</h3>
                <a href="{{ route('presensi.histori') }}" class="small fw-semibold" style="font-size: 12px; color: #1d4ed8;">
                    Lihat Semua &rarr;
                </a>
            </div>

            @if($presensiList->count() > 0)
                <ul class="listview image-listview">
                    @foreach($presensiList as $item)
                        @php $terlambat = $item->isTerlambat(); @endphp
                        <li>
                            <div class="item px-1">
                                <div class="icon-box {{ $terlambat ? 'bg-danger' : 'bg-primary' }}">
                                    <ion-icon name="{{ $terlambat ? 'alarm-outline' : 'checkmark-done-outline' }}" role="img" class="md hydrated"></ion-icon>
                                </div>
                                <div class="in">
                                    <div>
                                        <div class="fw-semibold" style="font-size: 13px; color: #0f172a;">
                                            {{ $item->jadwalKuliah->mata_kuliah ?? 'Presensi Harian' }}
                                        </div>
                                        <small class="text-muted" style="font-size: 12px;">
                                            {{ \Carbon\Carbon::parse($item->tgl_presensi)->locale('id')->translatedFormat('l, d M Y') }}
                                            &middot;
                                            Pukul {{ $item->jam_in ? \Carbon\Carbon::parse($item->jam_in)->format('H:i') : '-' }} WIB
                                        </small>
                                    </div>
                                    @if($terlambat)
                                        <span class="ux-badge ux-badge-ditolak">Terlambat</span>
                                    @else
                                        <span class="ux-badge ux-badge-disetujui">Hadir</span>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="text-center py-4">
                    <ion-icon name="calendar-outline" style="font-size: 42px; color: #cbd5e1;"></ion-icon>
                    <p class="text-muted mt-2 mb-0" style="font-size: 13px;">Belum ada data presensi bulan ini.</p>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    function updateHomeClock() {
        var el = document.getElementById('home-jam-digital');
        if (!el) return;
        var now = new Date();
        var jam = String(now.getHours()).padStart(2, '0');
        var mnt = String(now.getMinutes()).padStart(2, '0');
        var dtk = String(now.getSeconds()).padStart(2, '0');
        el.textContent = jam + ':' + mnt + ':' + dtk;
    }
    updateHomeClock();
    setInterval(updateHomeClock, 1000);
</script>
@endpush
@endsection
