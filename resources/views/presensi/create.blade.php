@extends('layout.presensi')
@section('title', 'Form Presensi Kuliah - E-Presensi GPS')
@section('hide_bottom_nav', true)

@section('header')
<div class="appHeader text-light">
    <div class="left">
        <a href="{{ route('dashboard') }}" class="headerButton" aria-label="Kembali ke Beranda">
            <ion-icon name="chevron-back-outline"></ion-icon>
        </a>
    </div>
    <div class="pageTitle">Presensi Kuliah</div>
    <div class="right">
        <span class="badge bg-white text-dark fw-semibold px-2 py-1" id="waktu-sekarang-mobile"
              style="font-size: 12px; font-variant-numeric: tabular-nums; border-radius: 8px;">--:--:--</span>
    </div>
</div>
@endsection

@section('content')
<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <div class="hidden md:flex items-center gap-2 mb-1">
                <a href="{{ route('dashboard') }}" class="text-muted small fw-semibold" style="text-decoration: none;">
                    &larr; Kembali ke Beranda
                </a>
            </div>
            <h1 class="mb-0 fw-bold" style="font-size: 20px; color: #0f172a;">Form Presensi GPS &amp; Selfie</h1>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($jadwalTerpilih && $sudahPresensiSesi)
                <span class="ux-badge ux-badge-disetujui">
                    <ion-icon name="checkmark-done-outline"></ion-icon> Sesi Sudah Presensi
                </span>
            @elseif($jadwalTerpilih && $bisaPresensiWaktu)
                <span class="ux-badge ux-badge-disetujui">
                    <ion-icon name="checkmark-circle-outline"></ion-icon> Sesi Sedang Dibuka
                </span>
            @endif
            <span class="ux-badge ux-badge-cuti">
                Maks. Radius Kampus {{ $radiusMaks }}m
            </span>
        </div>
    </div>

    {{-- Pilihan Sesi jika mahasiswa punya >1 jadwal hari ini --}}
    @if ($jadwalHariIni->count() > 1)
        <div class="ux-card p-3 mb-4">
            <div class="small fw-bold mb-2" style="color: #334155;">Pilih Sesi Kuliah Hari Ini:</div>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($jadwalHariIni as $sesi)
                    @php
                        $aktif = $jadwalTerpilih && $jadwalTerpilih->id === $sesi->id;
                        $sudah = $presensiHariIniMap->has($sesi->id);
                    @endphp
                    <a href="{{ route('presensi.index', ['jadwal_id' => $sesi->id]) }}"
                       class="btn btn-sm {{ $aktif ? 'btn-primary' : 'btn-outline-secondary' }}"
                       style="border-radius: 8px; font-size: 12px;">
                        {{ $sesi->ringkasanJam() }} &middot; {{ $sesi->mata_kuliah }}
                        @if ($sudah) &#10003; @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if (!$jadwalTerpilih)
        <div class="ux-card p-5 text-center mx-auto" style="max-width: 560px;">
            <ion-icon name="calendar-outline" style="font-size: 52px; color: #94a3b8;"></ion-icon>
            <h3 class="fw-bold mt-3 mb-1" style="font-size: 18px; color: #0f172a;">Tidak Ada Jadwal Kuliah Hari Ini</h3>
            <p class="text-muted mb-4" style="font-size: 13px;">
                @if (!$mahasiswa->cohort)
                    Akun Anda belum memiliki pengaturan Angkatan (Cohort) &amp; Kelas. Hubungi admin prodi terlebih dahulu.
                @else
                    Tidak ada sesi perkuliahan terjadwal untuk <strong>{{ $mahasiswa->labelAkademik() }}</strong> hari ini.
                @endif
            </p>
            <a href="{{ route('jadwal.index') }}" class="btn btn-primary ux-btn-touch">
                <ion-icon name="book-outline"></ion-icon> Lihat Jadwal Kuliah
            </a>
        </div>
    @elseif ($sudahPresensiSesi)
        <div class="ux-card p-5 text-center mx-auto" style="max-width: 540px;">
            <div class="mx-auto d-flex align-items-center justify-content-center mb-3"
                 style="width: 64px; height: 64px; border-radius: 50%; background: #dcfce7; color: #15803d;">
                <ion-icon name="checkmark-done-outline" style="font-size: 34px;"></ion-icon>
            </div>
            <h3 class="fw-bold mb-1" style="font-size: 18px; color: #15803d;">Presensi Sesi Tercatat!</h3>
            <p class="text-muted mb-3" style="font-size: 13px;">
                Anda sudah melakukan presensi untuk mata kuliah <strong>{{ $jadwalTerpilih->mata_kuliah }}</strong>.
            </p>
            <div class="grid grid-cols-2 gap-3 mb-4 ux-grid-2-fixed">
                <div class="ux-mini-stat">
                    <small class="text-muted d-block" style="font-size: 11px;">JAM PRESENSI</small>
                    <span class="fw-bold" style="font-size: 16px; color: #15803d;">
                        {{ \Carbon\Carbon::parse($presensiSesiIni->jam_in)->format('H:i') }} WIB
                    </span>
                </div>
                <div class="ux-mini-stat">
                    <small class="text-muted d-block" style="font-size: 11px;">STATUS</small>
                    <span class="fw-bold" style="font-size: 16px; color: {{ $presensiSesiIni->isTerlambat() ? '#b45309' : '#15803d' }};">
                        {{ $presensiSesiIni->isTerlambat() ? 'Terlambat' : 'Tepat Waktu' }}
                    </span>
                </div>
            </div>
            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-block ux-btn-touch">
                <ion-icon name="home-outline"></ion-icon> Kembali ke Beranda
            </a>
        </div>
    @elseif (!$bisaPresensiWaktu)
        <div class="ux-card p-5 text-center mx-auto" style="max-width: 560px;">
            <ion-icon name="time-outline" style="font-size: 52px; color: #d97706;"></ion-icon>
            <h3 class="fw-bold mt-3 mb-1" style="font-size: 18px; color: #0f172a;">
                {{ $statusWaktuSesi === 'belum_buka' ? 'Presensi Sesi Belum Dibuka' : 'Waktu Presensi Sesi Sudah Ditutup' }}
            </h3>
            <p class="text-muted mb-3" style="font-size: 13px;">
                <strong>{{ $jadwalTerpilih->mata_kuliah }}</strong> ({{ $jadwalTerpilih->ringkasanJam() }} WIB)<br>
                Presensi dibuka pukul <strong>{{ $jadwalTerpilih->waktuBukaPresensi()->format('H:i') }} WIB</strong>
                hingga <strong>{{ $jadwalTerpilih->selesaiCarbon()->format('H:i') }} WIB</strong>
                (batas tepat waktu {{ $jadwalTerpilih->batasTepatWaktu()->format('H:i') }} WIB).
            </p>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-primary ux-btn-touch">
                <ion-icon name="home-outline"></ion-icon> Kembali ke Beranda
            </a>
        </div>
    @else
        {{-- Banner Info Sesi Kuliah Aktif --}}
        <div class="ux-card p-3 mb-4" style="background: #eff6ff; border: 1px solid #bfdbfe;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold" style="font-size: 14px; color: #1e3a8a;">
                        @if ($jadwalTerpilih->pertemuan_ke)
                            Pertemuan {{ $jadwalTerpilih->pertemuan_ke }} &middot;
                        @endif
                        {{ $jadwalTerpilih->mata_kuliah }}
                    </div>
                    <div class="small" style="color: #1d4ed8;">
                        {{ $jadwalTerpilih->labelKelasLengkap() }} &middot;
                        Jam {{ $jadwalTerpilih->ringkasanJam() }} WIB &middot;
                        Dosen: {{ $jadwalTerpilih->daftarNamaDosen() }}
                    </div>
                </div>
                <span class="badge bg-white text-primary border border-primary-subtle px-2 py-1" style="font-size: 11px;">
                    Batas tepat waktu: {{ $jadwalTerpilih->batasTepatWaktu()->format('H:i') }} WIB
                </span>
            </div>
        </div>

        @if(session('error'))
            <div class="alert alert-danger mb-3 py-2 px-3" role="alert" style="border-radius: 12px; font-size: 13px;">
                <ion-icon name="warning-outline" style="vertical-align: -2px;"></ion-icon>
                {{ session('error') }}
            </div>
        @endif

        <div id="alert-gps" class="alert alert-warning mb-4 py-2 px-3" role="alert" style="border-radius: 12px; font-size: 13px;">
            <ion-icon name="location-outline" style="vertical-align: -2px;"></ion-icon>
            <strong>Mengambil lokasi GPS...</strong> Mohon izinkan akses lokasi di browser Anda.
        </div>

        <div id="alert-diluar-radius" class="alert alert-danger mb-4 py-2 px-3 d-none" role="alert" style="border-radius: 12px; font-size: 13px;">
            <ion-icon name="warning-outline" style="vertical-align: -2px;"></ion-icon>
            <strong>Di luar radius!</strong>
            <span id="alert-diluar-text">Anda berada di luar radius kampus. Silakan mendekat ke area kampus terlebih dahulu.</span>
        </div>

        <div id="alert-dalam-radius" class="alert alert-success mb-4 py-2 px-3 d-none" role="alert" style="border-radius: 12px; font-size: 13px;">
            <ion-icon name="checkmark-circle-outline" style="vertical-align: -2px;"></ion-icon>
            <strong>Lokasi valid!</strong> Anda berada dalam radius kampus.
            Jarak: <span id="jarak-text" class="fw-bold">-</span>m (maksimal {{ $radiusMaks }}m).
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6 ux-grid ux-grid-lg-2">
            {{-- KOLOM KIRI: Kamera Selfie --}}
            <div class="ux-card overflow-hidden flex flex-col">
                <div class="px-4 py-3 d-flex align-items-center justify-content-between"
                     style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <div class="d-flex align-items-center gap-2">
                        <ion-icon name="camera-outline" style="font-size: 18px; color: #1d4ed8;"></ion-icon>
                        <strong style="font-size: 14px; color: #0f172a;">1. Foto Selfie</strong>
                    </div>
                    <span id="badge-status-foto" class="ux-badge ux-badge-menunggu">Belum Diambil</span>
                </div>

                <div class="p-4 text-center flex-1 flex flex-col justify-content-center">
                    <div id="camera-preview" class="ux-camera-frame position-relative">
                        <video id="selfie-video" playsinline autoplay muted style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);"></video>
                    </div>
                    <canvas id="selfie-canvas" class="d-none"></canvas>
                    <div id="foto-hasil" class="d-none">
                        <div class="ux-camera-frame" style="border: 2px solid #16a34a;">
                            <img id="foto-preview-img" src="" alt="Preview selfie" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <p class="text-success small mt-2 mb-0 fw-semibold" style="font-size: 12px;">
                            <ion-icon name="checkmark-circle-outline" style="vertical-align: -2px;"></ion-icon>
                            Foto selfie berhasil diambil
                        </p>
                    </div>

                    <div class="mt-3 d-flex justify-content-center gap-2">
                        <button id="btn-ambil-foto" type="button" class="btn btn-primary ux-btn-touch px-4" style="font-size: 13px;">
                            <ion-icon name="camera"></ion-icon>
                            <span id="btn-ambil-foto-label">Ambil Foto</span>
                        </button>
                        <button id="btn-ulangi-foto" type="button" class="btn btn-outline-secondary ux-btn-touch px-4 d-none" style="font-size: 13px;">
                            <ion-icon name="refresh-outline"></ion-icon> Ulangi Foto
                        </button>
                    </div>

                    <p id="keterangan-kamera" class="text-muted mt-2 mb-0" style="font-size: 12px; line-height: 1.4;">
                        Pastikan wajah terlihat jelas di dalam bingkai sebelum mengambil foto.
                    </p>
                </div>
            </div>

            {{-- KOLOM KANAN: Lokasi Saat Ini --}}
            <div class="ux-card overflow-hidden flex flex-col">
                <div class="px-4 py-3 d-flex align-items-center justify-content-between gap-2"
                     style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <div class="d-flex align-items-center gap-2">
                        <ion-icon name="map-outline" style="font-size: 18px; color: #1d4ed8;"></ion-icon>
                        <strong style="font-size: 14px; color: #0f172a;">2. Lokasi Saat Ini</strong>
                    </div>
                    <button type="button" id="btn-pusatkan-lokasi" class="btn btn-outline-primary btn-sm"
                            style="font-size: 12px; border-radius: 8px; padding: 5px 10px; min-height: 34px;">
                        <ion-icon name="locate-outline" style="vertical-align: -2px;"></ion-icon> Pusatkan Lokasi
                    </button>
                </div>

                <div class="p-4 flex-1 flex flex-col justify-content-between">
                    <div id="map" class="ux-map-box h-72 w-full">
                        <div class="d-flex align-items-center justify-content-center h-100 text-muted" style="font-size: 13px;">
                            <div class="text-center">
                                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                Memuat peta...
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div id="info-jarak-box" class="ux-distance-bar">
                            <div class="d-flex align-items-center gap-2">
                                <ion-icon name="navigate-outline" style="font-size: 16px; flex-shrink: 0;"></ion-icon>
                                <span id="info-jarak-teks">
                                    Jarak Anda: <strong id="info-jarak-nilai">-</strong> dari titik kampus &bull; Maksimal {{ $radiusMaks }}m
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mt-2 ux-grid-2-fixed">
                            <div class="ux-mini-stat text-center py-2">
                                <div class="text-muted" style="font-size: 11px;">Latitude</div>
                                <div id="display-lat" class="fw-bold text-primary" style="font-size: 12px; font-variant-numeric: tabular-nums;">-</div>
                            </div>
                            <div class="ux-mini-stat text-center py-2">
                                <div class="text-muted" style="font-size: 11px;">Longitude</div>
                                <div id="display-lng" class="fw-bold text-primary" style="font-size: 12px; font-variant-numeric: tabular-nums;">-</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ux-card overflow-hidden mb-4">
            <div class="px-4 py-3 d-flex align-items-center justify-content-between"
                 style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                <div class="d-flex align-items-center gap-2">
                    <ion-icon name="qr-code-outline" style="font-size: 18px; color: #1d4ed8;"></ion-icon>
                    <strong style="font-size: 14px; color: #0f172a;">3. Verifikasi QR Presensi</strong>
                </div>
                <span id="badge-status-qr" class="ux-badge ux-badge-menunggu">Belum</span>
            </div>

            <div class="p-4">
                @if ($wajibQr)
                    <p class="text-muted mb-3" style="font-size: 13px; line-height: 1.5;">
                        Pindai QR yang ditampilkan dosen di kelas, atau masukkan kode 6 digit yang tertera.
                        Kode berubah setiap 30 detik.
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        <button id="btn-pindai-qr" type="button" class="btn btn-primary ux-btn-touch" style="font-size: 13px;">
                            <ion-icon name="scan-outline"></ion-icon> Pindai QR Kamera
                        </button>
                        <button id="btn-tutup-pindai" type="button" class="btn btn-outline-secondary ux-btn-touch d-none" style="font-size: 13px;">
                            <ion-icon name="close-outline"></ion-icon> Tutup Kamera
                        </button>
                    </div>

                    <div id="qr-panel-pindai" class="d-none mt-3">
                        <div class="mx-auto overflow-hidden rounded-3 bg-dark" style="max-width: 340px;">
                            <video id="qr-video" playsinline muted autoplay class="w-100 d-block"
                                   style="aspect-ratio: 4 / 3; object-fit: cover;"></video>
                        </div>
                        <canvas id="qr-canvas" class="d-none"></canvas>
                        <p id="qr-status-pindai" class="text-muted text-center mt-2 mb-0" style="font-size: 12px;">
                            Arahkan kamera ke QR Code pada layar dosen.
                        </p>
                    </div>

                    <div class="mt-3">
                        <label for="input-kode-qr" class="form-label fw-semibold mb-1"
                               style="font-size: 13px; color: #334155;">
                            Input Manual Kode 6 Digit
                        </label>
                        <input id="input-kode-qr" type="text" inputmode="numeric" pattern="[0-9]*"
                               maxlength="6" autocomplete="one-time-code" class="form-control"
                               placeholder="Contoh: 123456"
                               style="font-size: 20px; letter-spacing: .3rem; font-variant-numeric: tabular-nums; text-align: center; font-weight: 700;">
                    </div>

                    <div id="qr-terverifikasi" class="alert alert-success d-none mt-3 mb-0 py-2 px-3"
                         role="alert" style="border-radius: 12px; font-size: 13px;">
                        <ion-icon name="checkmark-circle-outline" style="vertical-align: -2px;"></ion-icon>
                        Token QR siap: <strong id="qr-terverifikasi-token">-</strong>
                    </div>
                @else
                    <p class="text-muted mb-0" style="font-size: 13px;">
                        Verifikasi QR sedang tidak diwajibkan. Presensi cukup menggunakan GPS dan foto selfie.
                    </p>
                @endif
            </div>
        </div>

        {{-- Checklist & Submit --}}
        <div class="ux-card p-4">
            <div class="d-flex align-items-center gap-3 pb-3 mb-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="d-flex align-items-center justify-content-center bg-primary text-white"
                     style="width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;">
                    <ion-icon name="person" style="font-size: 20px;"></ion-icon>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="fw-bold" style="font-size: 14px; color: #0f172a;">{{ $mahasiswa->nama_lengkap }}</div>
                    <small class="text-muted" style="font-size: 12px;">NIM: {{ $mahasiswa->nik }} &middot; {{ $mahasiswa->labelAkademik() }}</small>
                </div>
                <span class="badge bg-light text-dark border px-2 py-1 fw-semibold" id="waktu-sekarang"
                      style="font-size: 13px; font-variant-numeric: tabular-nums; border-radius: 8px;">--:--:--</span>
            </div>

            <form id="form-presensi" action="{{ route('presensi.store') }}" method="POST">
                @csrf
                <input type="hidden" name="jadwal_kuliah_id" value="{{ $jadwalTerpilih->id }}">
                <input type="hidden" name="foto"      id="input-foto"      value="">
                <input type="hidden" name="latitude"  id="input-latitude"  value="">
                <input type="hidden" name="longitude" id="input-longitude" value="">
                <input type="hidden" name="jarak"     id="input-jarak"     value="">
                <input type="hidden" name="qr_token"  id="input-qr-token"  value="">

                <div class="ux-checklist" aria-live="polite">
                    <div class="small fw-bold mb-2" style="font-size: 12px; color: #334155;">
                        Kelengkapan Syarat Presensi
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 ux-grid">
                        <div class="ux-checklist-item" style="border-top: 0; margin-top: 0; padding-top: 5px;">
                            <div class="d-flex align-items-center gap-2">
                                <span id="check-radius-badge" class="ux-check-badge is-fail">&times;</span>
                                <span style="color: #1e293b;">Berada dalam radius lokasi</span>
                            </div>
                            <small id="check-radius-detail" class="text-muted fw-semibold" style="font-size: 11px;">
                                Menunggu GPS...
                            </small>
                        </div>
                        <div class="ux-checklist-item" style="border-top: 0; margin-top: 0; padding-top: 5px;">
                            <div class="d-flex align-items-center gap-2">
                                <span id="check-foto-badge" class="ux-check-badge is-fail">&times;</span>
                                <span style="color: #1e293b;">Foto selfie sudah diambil</span>
                            </div>
                            <small id="check-foto-detail" class="text-muted fw-semibold" style="font-size: 11px;">
                                Belum diambil
                            </small>
                        </div>
                        <div class="ux-checklist-item" style="border-top: 0; margin-top: 0; padding-top: 5px;">
                            <div class="d-flex align-items-center gap-2">
                                <span id="check-qr-badge" class="ux-check-badge is-fail">&times;</span>
                                <span style="color: #1e293b;">Token QR presensi</span>
                            </div>
                            <small id="check-qr-detail" class="text-muted fw-semibold" style="font-size: 11px;">
                                @if ($wajibQr)
                                    Belum diisi
                                @else
                                    Tidak diwajibkan
                                @endif
                            </small>
                        </div>
                    </div>
                </div>

                <button type="submit" id="btn-submit" class="btn btn-primary btn-block ux-btn-touch w-100"
                        style="font-size: 15px;" disabled>
                    <ion-icon name="finger-print-outline"></ion-icon>
                    Presensi Hadir Sekarang
                </button>

                <p id="keterangan-btn" class="text-center text-muted mt-2 mb-0" style="font-size: 12px; line-height: 1.4;">
                    Menunggu lokasi GPS dan foto selfie untuk mengaktifkan tombol presensi.
                </p>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>

<script>
    const LAT_KAMPUS  = {{ $latKantor }};
    const LNG_KAMPUS  = {{ $lngKantor }};
    const RADIUS_MAKS = {{ $radiusMaks }};
    const WAJIB_QR    = {{ $wajibQr ? 'true' : 'false' }};

    let fotoSudahDiambil = false;
    let gpsSudahDapat    = false;
    let gpsError         = false;
    let jarakKeMeter     = null;
    let latUserAktif     = null;
    let lngUserAktif     = null;
    let qrSudahValid     = false;
    let streamSelfie     = null;
    let streamQr         = null;
    let animasiQr        = null;
    let pemindaiQrAktif  = false;

    function updateJam() {
        const now = new Date();
        const teksJam = [now.getHours(), now.getMinutes(), now.getSeconds()]
            .map((n) => String(n).padStart(2, '0')).join(':');
        const elMain = document.getElementById('waktu-sekarang');
        const elMob  = document.getElementById('waktu-sekarang-mobile');
        if (elMain) elMain.textContent = teksJam;
        if (elMob)  elMob.textContent  = teksJam;
    }
    setInterval(updateJam, 1000);
    updateJam();

    @if ($jadwalTerpilih && !$sudahPresensiSesi && $bisaPresensiWaktu)
    function hentikanKameraSelfie() {
        if (streamSelfie) {
            streamSelfie.getTracks().forEach(function (track) { track.stop(); });
            streamSelfie = null;
        }
        const video = document.getElementById('selfie-video');
        if (video) {
            video.srcObject = null;
        }
    }

    function mulaiKameraSelfie() {
        if (fotoSudahDiambil || pemindaiQrAktif) return;
        const video = document.getElementById('selfie-video');
        if (!video || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;

        hentikanKameraSelfie();

        navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'user',
                width: { ideal: 720 },
                height: { ideal: 960 },
            },
            audio: false,
        }).then(function (stream) {
            if (pemindaiQrAktif || fotoSudahDiambil) {
                stream.getTracks().forEach(function (track) { track.stop(); });
                return;
            }
            streamSelfie = stream;
            video.srcObject = stream;
            const playPromise = video.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {});
            }
        }).catch(function () {
            const ketKamera = document.getElementById('keterangan-kamera');
            if (ketKamera) {
                ketKamera.textContent = 'Kamera selfie tidak dapat diakses. Izinkan akses kamera di browser Anda.';
                ketKamera.className = 'text-danger mt-2 mb-0';
            }
        });
    }

    mulaiKameraSelfie();

    document.getElementById('btn-ambil-foto').addEventListener('click', function () {
        const video = document.getElementById('selfie-video');
        const canvas = document.getElementById('selfie-canvas');
        if (!video || !canvas || video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
            return;
        }

        const vw = video.videoWidth;
        const vh = video.videoHeight;
        const maxSisi = 960;
        let cw = vw;
        let ch = vh;

        if (vw >= vh && vw > maxSisi) {
            cw = maxSisi;
            ch = Math.round((vh * maxSisi) / vw);
        } else if (vh > vw && vh > maxSisi) {
            ch = maxSisi;
            cw = Math.round((vw * maxSisi) / vh);
        }

        canvas.width = cw;
        canvas.height = ch;

        const ctx = canvas.getContext('2d');
        ctx.save();
        ctx.translate(cw, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, cw, ch);
        ctx.restore();

        const dataUri = canvas.toDataURL('image/jpeg', 0.85);

        document.getElementById('input-foto').value = dataUri;
        document.getElementById('foto-preview-img').src = dataUri;
        document.getElementById('foto-hasil').classList.remove('d-none');
        document.getElementById('camera-preview').style.display = 'none';
        document.getElementById('btn-ambil-foto').classList.add('d-none');
        document.getElementById('btn-ulangi-foto').classList.remove('d-none');

        const badgeFoto = document.getElementById('badge-status-foto');
        badgeFoto.textContent = 'Sudah Diambil';
        badgeFoto.className = 'ux-badge ux-badge-disetujui';
        hentikanKameraSelfie();
        fotoSudahDiambil = true;
        sinkronkanStatusUI();
    });

    document.getElementById('btn-ulangi-foto').addEventListener('click', function () {
        document.getElementById('input-foto').value = '';
        document.getElementById('camera-preview').style.display = 'block';
        document.getElementById('foto-hasil').classList.add('d-none');
        document.getElementById('btn-ambil-foto').classList.remove('d-none');
        document.getElementById('btn-ulangi-foto').classList.add('d-none');

        const badgeFoto = document.getElementById('badge-status-foto');
        badgeFoto.textContent = 'Belum Diambil';
        badgeFoto.className = 'ux-badge ux-badge-menunggu';
        fotoSudahDiambil = false;
        mulaiKameraSelfie();
        sinkronkanStatusUI();
    });

    function perbaruiTampilanQr() {
        const badgeQr     = document.getElementById('badge-status-qr');
        const infoQr      = document.getElementById('qr-terverifikasi');
        const tokenQr     = document.getElementById('qr-terverifikasi-token');
        const inputQr     = document.getElementById('input-qr-token');
        const checkQrBadge  = document.getElementById('check-qr-badge');
        const checkQrDetail = document.getElementById('check-qr-detail');

        if (!WAJIB_QR) {
            if (badgeQr) {
                badgeQr.textContent = 'Opsional';
                badgeQr.className = 'ux-badge ux-badge-cuti';
            }
            if (checkQrBadge && checkQrDetail) {
                checkQrBadge.innerHTML = '&#10003;';
                checkQrBadge.className = 'ux-check-badge is-ok';
                checkQrDetail.textContent = 'Tidak diwajibkan';
                checkQrDetail.className = 'text-muted fw-semibold';
            }
            return;
        }

        if (qrSudahValid) {
            if (badgeQr) {
                badgeQr.textContent = 'Siap';
                badgeQr.className = 'ux-badge ux-badge-disetujui';
            }
            if (infoQr) {
                infoQr.classList.remove('d-none');
            }
            if (tokenQr && inputQr) {
                tokenQr.textContent = inputQr.value;
            }
            if (checkQrBadge && checkQrDetail) {
                checkQrBadge.innerHTML = '&#10003;';
                checkQrBadge.className = 'ux-check-badge is-ok';
                checkQrDetail.textContent = 'Token QR siap';
                checkQrDetail.className = 'text-success fw-semibold';
            }
        } else {
            if (badgeQr) {
                badgeQr.textContent = 'Belum';
                badgeQr.className = 'ux-badge ux-badge-menunggu';
            }
            if (infoQr) {
                infoQr.classList.add('d-none');
            }
            if (checkQrBadge && checkQrDetail) {
                checkQrBadge.innerHTML = '&times;';
                checkQrBadge.className = 'ux-check-badge is-fail';
                checkQrDetail.textContent = 'Belum diisi';
                checkQrDetail.className = 'text-muted fw-semibold';
            }
        }
    }

    function tandaiQrValid(token) {
        const inputQr = document.getElementById('input-qr-token');
        if (!inputQr) return;
        inputQr.value = token;
        qrSudahValid = true;
        perbaruiTampilanQr();
        sinkronkanStatusUI();
    }

    function kosongkanQr() {
        const inputQr = document.getElementById('input-qr-token');
        if (inputQr) inputQr.value = '';
        qrSudahValid = false;
        perbaruiTampilanQr();
        sinkronkanStatusUI();
    }

    function hentikanStreamQr() {
        pemindaiQrAktif = false;

        if (animasiQr) {
            cancelAnimationFrame(animasiQr);
            animasiQr = null;
        }

        if (streamQr) {
            streamQr.getTracks().forEach(function (track) { track.stop(); });
            streamQr = null;
        }

        const video = document.getElementById('qr-video');
        if (video) video.srcObject = null;
    }

    function pulihkanKameraSelfie() {
        const preview = document.getElementById('camera-preview');
        if (!preview) return;

        const btnAmbil = document.getElementById('btn-ambil-foto');
        const btnUlangi = document.getElementById('btn-ulangi-foto');

        preview.style.display = fotoSudahDiambil ? 'none' : 'block';

        if (fotoSudahDiambil) {
            if (btnAmbil) btnAmbil.classList.add('d-none');
            if (btnUlangi) btnUlangi.classList.remove('d-none');
        } else {
            if (btnAmbil) btnAmbil.classList.remove('d-none');
            if (btnUlangi) btnUlangi.classList.add('d-none');
        }

        if (!fotoSudahDiambil) {
            mulaiKameraSelfie();
        }
    }

    function tutupPemindaiQr() {
        hentikanStreamQr();

        const panelQr = document.getElementById('qr-panel-pindai');
        const btnPindai = document.getElementById('btn-pindai-qr');
        const btnTutup = document.getElementById('btn-tutup-pindai');

        if (panelQr) panelQr.classList.add('d-none');
        if (btnPindai) btnPindai.classList.remove('d-none');
        if (btnTutup) btnTutup.classList.add('d-none');

        pulihkanKameraSelfie();
    }

    window.addEventListener('pagehide', function () {
        hentikanStreamQr();
        hentikanKameraSelfie();
    });

    function pindaiBingkaiQr() {
        if (!pemindaiQrAktif) return;

        const video = document.getElementById('qr-video');
        const canvas = document.getElementById('qr-canvas');

        if (video && canvas && video.readyState === video.HAVE_ENOUGH_DATA && typeof jsQR === 'function') {
            const konteks = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            konteks.drawImage(video, 0, 0, canvas.width, canvas.height);

            const piksel = konteks.getImageData(0, 0, canvas.width, canvas.height);
            const hasil = jsQR(piksel.data, piksel.width, piksel.height, { inversionAttempts: 'dontInvert' });

            if (hasil && hasil.data) {
                const token = hasil.data.trim();
                const statusPindai = document.getElementById('qr-status-pindai');
                if (statusPindai) {
                    statusPindai.textContent = 'QR berhasil dipindai.';
                }
                tandaiQrValid(token);
                tutupPemindaiQr();
                return;
            }
        }

        animasiQr = requestAnimationFrame(pindaiBingkaiQr);
    }

    function bukaPemindaiQr() {
        if (!WAJIB_QR || pemindaiQrAktif) return;

        const panelQr = document.getElementById('qr-panel-pindai');
        const btnPindai = document.getElementById('btn-pindai-qr');
        const btnTutup = document.getElementById('btn-tutup-pindai');
        const statusPindai = document.getElementById('qr-status-pindai');
        const video = document.getElementById('qr-video');

        if (!panelQr || !video) return;

        const previewSelfie = document.getElementById('camera-preview');
        const btnAmbilFoto = document.getElementById('btn-ambil-foto');
        const btnUlangiFoto = document.getElementById('btn-ulangi-foto');

        if (previewSelfie) previewSelfie.style.display = 'none';
        if (btnAmbilFoto) btnAmbilFoto.classList.add('d-none');
        if (btnUlangiFoto) btnUlangiFoto.classList.add('d-none');

        hentikanKameraSelfie();

        panelQr.classList.remove('d-none');
        if (btnPindai) btnPindai.classList.add('d-none');
        if (btnTutup) btnTutup.classList.remove('d-none');
        if (statusPindai) statusPindai.textContent = 'Menyiapkan kamera...';

        navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
            audio: false,
        }).then(function (stream) {
            streamQr = stream;
            pemindaiQrAktif = true;
            video.srcObject = stream;
            const mainkan = video.play();
            if (mainkan && typeof mainkan.catch === 'function') {
                mainkan.catch(function () {});
            }
            if (statusPindai) statusPindai.textContent = 'Arahkan kamera ke QR Code pada layar dosen.';
            animasiQr = requestAnimationFrame(pindaiBingkaiQr);
        }).catch(function () {
            hentikanStreamQr();
            if (statusPindai) statusPindai.textContent = 'Kamera tidak dapat diakses. Izinkan akses kamera lalu coba lagi.';
            pulihkanKameraSelfie();
        });
    }

    const tombolPindai = document.getElementById('btn-pindai-qr');
    const tombolTutupPindai = document.getElementById('btn-tutup-pindai');
    const inputKodeQr = document.getElementById('input-kode-qr');

    if (tombolPindai) {
        tombolPindai.addEventListener('click', bukaPemindaiQr);
    }

    if (tombolTutupPindai) {
        tombolTutupPindai.addEventListener('click', tutupPemindaiQr);
    }

    if (inputKodeQr) {
        inputKodeQr.addEventListener('input', function () {
            const angka = this.value.replace(/\D/g, '').slice(0, 6);
            this.value = angka;
            if (angka.length === 6) {
                tandaiQrValid(angka);
            } else {
                kosongkanQr();
            }
        });
    }

    perbaruiTampilanQr();

    let mapLeaflet      = null;
    let markerMahasiswa = null;

    function ambilLokasiGPS() {
        const alertGps = document.getElementById('alert-gps');
        alertGps.className = 'alert alert-warning mb-4 py-2 px-3';
        alertGps.innerHTML = '<ion-icon name="location-outline" style="vertical-align: -2px;"></ion-icon> <strong>Mengambil lokasi GPS...</strong> Mohon izinkan akses lokasi di browser Anda.';

        if (!navigator.geolocation) {
            gpsError = true;
            gpsSudahDapat = false;
            alertGps.className = 'alert alert-danger mb-4 py-2 px-3';
            alertGps.textContent = 'Browser Anda tidak mendukung Geolocation. Gunakan browser modern.';
            sinkronkanStatusUI();
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function (position) {
                const latMhs = position.coords.latitude;
                const lngMhs = position.coords.longitude;

                latUserAktif = latMhs;
                lngUserAktif = lngMhs;
                gpsError = false;
                gpsSudahDapat = true;

                document.getElementById('input-latitude').value  = latMhs;
                document.getElementById('input-longitude').value = lngMhs;
                document.getElementById('display-lat').textContent = latMhs.toFixed(6);
                document.getElementById('display-lng').textContent = lngMhs.toFixed(6);

                alertGps.classList.add('d-none');
                jarakKeMeter = hitungJarakHaversineJS(latMhs, lngMhs, LAT_KAMPUS, LNG_KAMPUS);
                document.getElementById('input-jarak').value = jarakKeMeter.toFixed(2);

                initOrUpdateMap(latMhs, lngMhs);
                sinkronkanStatusUI();
            },
            function (error) {
                gpsError = true;
                gpsSudahDapat = false;
                alertGps.className = 'alert alert-danger mb-4 py-2 px-3';
                alertGps.innerHTML = `<ion-icon name="warning-outline" style="vertical-align: -2px;"></ion-icon> <strong>Gagal mendapatkan lokasi:</strong> ${error.message}. Mohon aktifkan GPS dan izinkan akses lokasi.`;
                sinkronkanStatusUI();
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    }

    ambilLokasiGPS();

    document.getElementById('btn-pusatkan-lokasi').addEventListener('click', function () {
        if (mapLeaflet && latUserAktif !== null && lngUserAktif !== null) {
            const bounds = L.latLngBounds([latUserAktif, lngUserAktif], [LAT_KAMPUS, LNG_KAMPUS]);
            mapLeaflet.fitBounds(bounds, { padding: [36, 36], maxZoom: 17 });
            mapLeaflet.invalidateSize();
            if (markerMahasiswa) markerMahasiswa.openPopup();
        }
        ambilLokasiGPS();
    });

    window.addEventListener('resize', function () {
        if (mapLeaflet) mapLeaflet.invalidateSize();
    });

    function initOrUpdateMap(latMhs, lngMhs) {
        const warnaMhs = (jarakKeMeter <= RADIUS_MAKS) ? '#16a34a' : '#dc2626';
        const ikonMhs = L.divIcon({
            html: `<div style="background:${warnaMhs}; width:16px; height:16px; border-radius:50%; border:3px solid white; box-shadow:0 0 6px rgba(0,0,0,0.6);"></div>`,
            className: '', iconSize: [16, 16], iconAnchor: [8, 8],
        });

        if (!mapLeaflet) {
            document.getElementById('map').innerHTML = '';
            mapLeaflet = L.map('map').setView([latMhs, lngMhs], 17);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap', maxZoom: 19 }).addTo(mapLeaflet);

            const ikonKampus = L.divIcon({
                html: '<div style="background:#1d4ed8; width:14px; height:14px; border-radius:50%; border:2px solid white; box-shadow:0 0 4px rgba(0,0,0,0.5);"></div>',
                className: '', iconSize: [14, 14], iconAnchor: [7, 7],
            });
            L.marker([LAT_KAMPUS, LNG_KAMPUS], { icon: ikonKampus }).addTo(mapLeaflet).bindPopup('<strong>Titik Pusat Kampus</strong>');
            L.circle([LAT_KAMPUS, LNG_KAMPUS], { color: '#1d4ed8', fillColor: '#1d4ed8', fillOpacity: 0.14, radius: RADIUS_MAKS }).addTo(mapLeaflet);
            markerMahasiswa = L.marker([latMhs, lngMhs], { icon: ikonMhs }).addTo(mapLeaflet).bindPopup('<strong>Posisi Anda</strong>');
        } else {
            markerMahasiswa.setLatLng([latMhs, lngMhs]);
            markerMahasiswa.setIcon(ikonMhs);
        }

        const bounds = L.latLngBounds([latMhs, lngMhs], [LAT_KAMPUS, LNG_KAMPUS]);
        mapLeaflet.fitBounds(bounds, { padding: [36, 36], maxZoom: 17 });
        setTimeout(() => { if (mapLeaflet) mapLeaflet.invalidateSize(); }, 200);
    }

    function hitungJarakHaversineJS(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const dLat = (lat2 - lat1) * (Math.PI / 180);
        const dLng = (lng2 - lng1) * (Math.PI / 180);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function sinkronkanStatusUI() {
        const elDalam           = document.getElementById('alert-dalam-radius');
        const elDiluar          = document.getElementById('alert-diluar-radius');
        const elDiluarText      = document.getElementById('alert-diluar-text');
        const infoJarakBox      = document.getElementById('info-jarak-box');
        const infoJarakNilai    = document.getElementById('info-jarak-nilai');
        const btnAmbilFoto      = document.getElementById('btn-ambil-foto');
        const btnAmbilFotoLabel = document.getElementById('btn-ambil-foto-label');
        const ketKamera         = document.getElementById('keterangan-kamera');
        const checkRadiusBadge  = document.getElementById('check-radius-badge');
        const checkRadiusDetail = document.getElementById('check-radius-detail');
        const checkFotoBadge    = document.getElementById('check-foto-badge');
        const checkFotoDetail   = document.getElementById('check-foto-detail');
        const btnSubmit         = document.getElementById('btn-submit');
        const keteranganBtn     = document.getElementById('keterangan-btn');

        const jarakBulat  = jarakKeMeter !== null ? Math.round(jarakKeMeter) : null;
        const dalamRadius = gpsSudahDapat && (jarakKeMeter !== null) && (jarakKeMeter <= RADIUS_MAKS);

        if (gpsSudahDapat && jarakBulat !== null) {
            infoJarakNilai.textContent = `${jarakBulat}m`;
            if (dalamRadius) {
                document.getElementById('jarak-text').textContent = jarakBulat;
                elDalam.classList.remove('d-none');
                elDiluar.classList.add('d-none');
                infoJarakBox.classList.remove('is-invalid');
                infoJarakBox.classList.add('is-valid');
                checkRadiusBadge.innerHTML = '&#10003;';
                checkRadiusBadge.className = 'ux-check-badge is-ok';
                checkRadiusDetail.textContent = `${jarakBulat}m / maks ${RADIUS_MAKS}m`;
                checkRadiusDetail.className = 'text-success fw-semibold';
            } else {
                elDiluarText.textContent = `Jarak Anda ${jarakBulat}m dari titik pusat kampus (maksimal ${RADIUS_MAKS}m). Silakan mendekat ke area kampus terlebih dahulu.`;
                elDiluar.classList.remove('d-none');
                elDalam.classList.add('d-none');
                infoJarakBox.classList.remove('is-valid');
                infoJarakBox.classList.add('is-invalid');
                checkRadiusBadge.innerHTML = '&times;';
                checkRadiusBadge.className = 'ux-check-badge is-fail';
                checkRadiusDetail.textContent = `${jarakBulat}m (di luar batas ${RADIUS_MAKS}m)`;
                checkRadiusDetail.className = 'text-danger fw-semibold';
            }
        } else {
            elDalam.classList.add('d-none');
            elDiluar.classList.add('d-none');
            infoJarakBox.classList.remove('is-valid', 'is-invalid');
            infoJarakNilai.textContent = '-';
            checkRadiusBadge.innerHTML = '&times;';
            checkRadiusBadge.className = gpsError ? 'ux-check-badge is-fail' : 'ux-check-badge is-wait';
            checkRadiusDetail.textContent = gpsError ? 'Gagal membaca GPS' : 'Menunggu GPS...';
            checkRadiusDetail.className = gpsError ? 'text-danger fw-semibold' : 'text-muted fw-semibold';
        }

        if (fotoSudahDiambil) {
            checkFotoBadge.innerHTML = '&#10003;';
            checkFotoBadge.className = 'ux-check-badge is-ok';
            checkFotoDetail.textContent = 'Sudah diambil';
            checkFotoDetail.className = 'text-success fw-semibold';
        } else {
            checkFotoBadge.innerHTML = '&times;';
            checkFotoBadge.className = 'ux-check-badge is-fail';
            checkFotoDetail.textContent = 'Belum diambil';
            checkFotoDetail.className = 'text-muted fw-semibold';
        }

        if (gpsSudahDapat && !dalamRadius) {
            btnAmbilFoto.classList.remove('btn-primary');
            btnAmbilFoto.classList.add('btn-warning', 'text-dark');
            btnAmbilFotoLabel.textContent = 'Ambil Foto (Di Luar Radius)';
            ketKamera.textContent = `Anda berada di luar radius kampus (${jarakBulat}m / maks ${RADIUS_MAKS}m). Foto pratinjau dapat diambil, namun presensi tidak dapat dilanjutkan sebelum masuk ke area kampus.`;
            ketKamera.className = 'text-danger mt-2 mb-0 fw-semibold';
        } else if (gpsError) {
            btnAmbilFoto.classList.remove('btn-warning', 'text-dark');
            btnAmbilFoto.classList.add('btn-primary');
            btnAmbilFotoLabel.textContent = 'Ambil Foto';
            ketKamera.textContent = 'Lokasi GPS belum tersedia. Aktifkan izin lokasi browser agar presensi dapat dilanjutkan.';
            ketKamera.className = 'text-danger mt-2 mb-0';
        } else {
            btnAmbilFoto.classList.remove('btn-warning', 'text-dark');
            btnAmbilFoto.classList.add('btn-primary');
            btnAmbilFotoLabel.textContent = 'Ambil Foto';
            ketKamera.textContent = 'Pastikan wajah terlihat jelas di dalam bingkai sebelum mengambil foto.';
            ketKamera.className = 'text-muted mt-2 mb-0';
        }

        const siapSubmit = fotoSudahDiambil && dalamRadius && (!WAJIB_QR || qrSudahValid);
        btnSubmit.disabled = !siapSubmit;

        if (gpsError) {
            keteranganBtn.textContent = 'Lokasi GPS gagal diambil. Aktifkan GPS, izinkan akses lokasi, lalu tekan "Pusatkan Lokasi".';
            keteranganBtn.className = 'text-center text-danger mt-2 mb-0 fw-semibold';
        } else if (!gpsSudahDapat) {
            keteranganBtn.textContent = fotoSudahDiambil
                ? 'Foto selfie sudah siap. Menunggu sinyal GPS untuk memverifikasi lokasi Anda...'
                : 'Ambil foto selfie dan tunggu sinyal GPS untuk memverifikasi lokasi Anda.';
            keteranganBtn.className = 'text-center text-muted mt-2 mb-0';
        } else if (!dalamRadius) {
            keteranganBtn.textContent = 'Anda berada di luar radius kampus. Silakan mendekat ke area kampus terlebih dahulu.';
            keteranganBtn.className = 'text-center text-danger mt-2 mb-0 fw-semibold';
        } else if (WAJIB_QR && !qrSudahValid) {
            keteranganBtn.textContent = 'Pindai QR dari dosen atau masukkan kode 6 digit untuk mengaktifkan tombol presensi.';
            keteranganBtn.className = 'text-center text-primary mt-2 mb-0 fw-semibold';
        } else if (!fotoSudahDiambil) {
            keteranganBtn.textContent = 'Lokasi Anda valid. Silakan ambil foto selfie untuk mengaktifkan tombol presensi.';
            keteranganBtn.className = 'text-center text-primary mt-2 mb-0 fw-semibold';
        } else {
            keteranganBtn.textContent = 'Semua syarat terpenuhi. Tekan tombol di atas untuk mengirim presensi.';
            keteranganBtn.className = 'text-center text-success mt-2 mb-0 fw-semibold';
        }
    }

    sinkronkanStatusUI();

    document.getElementById('form-presensi').addEventListener('submit', function (e) {
        const foto      = document.getElementById('input-foto').value;
        const latitude  = document.getElementById('input-latitude').value;
        const longitude = document.getElementById('input-longitude').value;
        const tokenQr   = document.getElementById('input-qr-token').value;
        if (!foto || !latitude || !longitude) {
            e.preventDefault();
            alert('Pastikan foto selfie sudah diambil dan GPS sudah aktif.');
            return false;
        }
        if (WAJIB_QR && !tokenQr) {
            e.preventDefault();
            alert('Pindai QR dari dosen atau masukkan kode 6 digit terlebih dahulu.');
            return false;
        }
        hentikanStreamQr();
        hentikanKameraSelfie();
        const btnSubmit = document.getElementById('btn-submit');
        btnSubmit.disabled  = true;
        btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
    });
    @endif
</script>
@endpush
