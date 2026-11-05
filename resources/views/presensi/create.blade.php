@extends('layout.presensi')

@section('content')

{{-- =============================================
    HALAMAN FORM PRESENSI — GPS & SELFIE
    Menampilkan:
    1. Header dengan status presensi hari ini
    2. Preview Kamera Selfie (Webcam.js)
    3. Peta Lokasi Mini (Leaflet.js)
    4. Tombol Submit Presensi
============================================= --}}

<div class="appHeader bg-primary text-light">
    <div class="left">
        <a href="{{ route('dashboard') }}" class="headerButton goBack">
            <ion-icon name="chevron-back-outline"></ion-icon>
        </a>
    </div>
    <div class="pageTitle">Form Presensi</div>
    <div class="right"></div>
</div>

<div class="extraHeader">
    <h2 class="mb-0">
        @if($sudahAbsenPulang)
            <span class="badge bg-secondary">
                <ion-icon name="checkmark-done-outline"></ion-icon>
                Presensi Selesai
            </span>
        @elseif($sudahAbsenMasuk)
            <span class="badge bg-warning text-dark">
                <ion-icon name="log-out-outline"></ion-icon>
                Absen Pulang
            </span>
        @else
            <span class="badge bg-success">
                <ion-icon name="log-in-outline"></ion-icon>
                Absen Masuk
            </span>
        @endif
    </h2>
</div>

<div id="appCapsule" class="extra-header-active full-height">

    {{-- =============================================
        KONDISI: Sudah Absen Masuk & Pulang hari ini
        Tampilkan pesan selesai, sembunyikan seluruh form
    ============================================= --}}
    @if($sudahAbsenPulang)
    <div class="section mt-3">
        <div class="card text-center shadow-sm">
            <div class="card-body py-4">
                <div style="font-size: 60px;">✅</div>
                <h4 class="mt-2 text-success">Presensi Hari Ini Selesai!</h4>
                <p class="text-muted mb-3">
                    Anda sudah melakukan presensi masuk dan pulang hari ini.
                </p>
                <div class="row text-center">
                    <div class="col-6">
                        <small class="text-muted d-block">Jam Masuk</small>
                        <span class="fw-bold text-success">{{ $presensiHariIni->jam_in }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Jam Pulang</small>
                        <span class="fw-bold text-warning">{{ $presensiHariIni->jam_out }}</span>
                    </div>
                </div>
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-block w-100 mt-3">
                    <ion-icon name="home-outline"></ion-icon> Kembali ke Dashboard
                </a>
            </div>
        </div>
    </div>
    @else

    {{-- =============================================
        BANNER INFO JAM MASUK (hanya tampil saat mode Absen Pulang)
    ============================================= --}}
    @if($sudahAbsenMasuk && $presensiHariIni)
    <div class="alert alert-info mx-2 mt-2 py-2" role="alert">
        <ion-icon name="time-outline"></ion-icon>
        Anda masuk pukul <strong>{{ $presensiHariIni->jam_in }}</strong>.
        Sekarang lakukan presensi pulang.
    </div>
    @endif

    {{-- =============================================
        ALERT: Status GPS & Kamera
    ============================================= --}}
    <div id="alert-gps" class="alert alert-warning mx-2 mt-2 d-none" role="alert">
        <ion-icon name="location-outline"></ion-icon>
        <strong>Mengambil lokasi GPS...</strong> Mohon izinkan akses lokasi di browser Anda.
    </div>

    <div id="alert-diluar-radius" class="alert alert-danger mx-2 mt-2 d-none" role="alert">
        <ion-icon name="warning-outline"></ion-icon>
        <strong>Di luar radius!</strong> Anda berada terlalu jauh dari kantor. Presensi tidak dapat dilakukan.
    </div>

    <div id="alert-dalam-radius" class="alert alert-success mx-2 mt-2 d-none" role="alert">
        <ion-icon name="checkmark-circle-outline"></ion-icon>
        <strong>Lokasi valid!</strong> Anda berada dalam radius kantor.
        Jarak: <span id="jarak-text" class="fw-bold">-</span> meter.
    </div>

    {{-- =============================================
        SECTION 1: Preview Kamera Selfie
        Webcam.js akan merender <video> di dalam div#camera-preview
    ============================================= --}}
    <div class="section mt-2">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white py-2">
                <ion-icon name="camera-outline"></ion-icon>
                <strong class="ms-1">Foto Selfie</strong>
            </div>
            <div class="card-body p-2 text-center">

                {{-- Area live preview kamera --}}
                <div id="camera-preview" class="position-relative"
                     style="width:100%; max-width:360px; margin: 0 auto; border-radius: 12px; overflow: hidden; background: #000;">
                </div>

                {{-- Area hasil snapshot --}}
                <div id="foto-hasil" class="mt-2 d-none">
                    <p class="text-muted small mb-1">Preview Foto Selfie:</p>
                    <img id="foto-preview-img"
                         src=""
                         alt="Preview selfie"
                         style="width:100%; max-width:360px; border-radius:12px; border: 2px solid #198754;">
                </div>

                {{-- Tombol kamera --}}
                <div class="mt-2 d-flex justify-content-center gap-2">
                    <button id="btn-ambil-foto" type="button" class="btn btn-primary btn-sm">
                        <ion-icon name="camera"></ion-icon> Ambil Foto
                    </button>
                    <button id="btn-ulangi-foto" type="button" class="btn btn-secondary btn-sm d-none">
                        <ion-icon name="refresh-outline"></ion-icon> Ulangi
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =============================================
        SECTION 2: Peta Lokasi (Leaflet.js)
        Map akan menampilkan posisi karyawan & radius kantor
    ============================================= --}}
    <div class="section mt-2">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white py-2">
                <ion-icon name="map-outline"></ion-icon>
                <strong class="ms-1">Lokasi Saat Ini</strong>
            </div>
            <div class="card-body p-2">
                {{-- Container peta Leaflet --}}
                <div id="map" style="height: 220px; width: 100%; border-radius: 10px; background: #e9ecef;">
                    {{-- Akan diisi Leaflet.js --}}
                    <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                        <div class="text-center">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Memuat peta...
                        </div>
                    </div>
                </div>

                {{-- Info koordinat --}}
                <div class="row text-center mt-2 small">
                    <div class="col-6">
                        <span class="text-muted">Latitude:</span>
                        <span id="display-lat" class="fw-bold text-primary ms-1">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-muted">Longitude:</span>
                        <span id="display-lng" class="fw-bold text-primary ms-1">-</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =============================================
        SECTION 3: Info Karyawan & Tombol Submit
    ============================================= --}}
    <div class="section mt-2 mb-3">
        <div class="card shadow-sm">
            <div class="card-body">

                {{-- Info karyawan yang login --}}
                <div class="d-flex align-items-center mb-3">
                    <div class="avatar avatar-50 rounded me-2 bg-primary text-white d-flex align-items-center justify-content-center">
                        <ion-icon name="person" style="font-size: 24px;"></ion-icon>
                    </div>
                    <div>
                        <h6 class="mb-0">{{ Auth::guard('karyawan')->user()->nama_lengkap }}</h6>
                        <small class="text-muted">NIK: {{ Auth::guard('karyawan')->user()->nik }}</small>
                    </div>
                    <div class="ms-auto">
                        <span class="badge bg-light text-dark border" id="waktu-sekarang">--:--:--</span>
                    </div>
                </div>

                {{-- Form POST ke PresensiController --}}
                <form id="form-presensi" action="{{ route('presensi.store') }}" method="POST">
                    @csrf

                    {{-- Hidden input: akan diisi JavaScript --}}
                    <input type="hidden" name="foto"      id="input-foto"      value="">
                    <input type="hidden" name="latitude"  id="input-latitude"  value="">
                    <input type="hidden" name="longitude" id="input-longitude" value="">
                    <input type="hidden" name="jarak"     id="input-jarak"     value="">

                    {{-- Tampilkan error validasi dari controller --}}
                    @if(session('error'))
                        <div class="alert alert-danger alert-sm py-2 mb-2">
                            <ion-icon name="warning-outline"></ion-icon>
                            {{ session('error') }}
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success alert-sm py-2 mb-2">
                            <ion-icon name="checkmark-circle-outline"></ion-icon>
                            {{ session('success') }}
                        </div>
                    @endif

                    {{-- Tombol submit — dinonaktifkan sampai foto & GPS siap --}}
                    <button type="submit"
                            id="btn-submit"
                            class="btn btn-primary btn-block btn-lg w-100"
                            disabled>
                        <ion-icon name="finger-print-outline"></ion-icon>
                        @if($sudahAbsenMasuk)
                            Presensi Pulang Sekarang
                        @else
                            Presensi Masuk Sekarang
                        @endif
                    </button>

                    <p id="keterangan-btn" class="text-center text-muted small mt-2">
                        Ambil foto selfie dan tunggu GPS untuk mengaktifkan tombol.
                    </p>
                </form>
            </div>
        </div>
    </div>

</div>{{-- tutup div#appCapsule --}}

@endif{{-- tutup @else dari $sudahAbsenPulang --}}

@endsection


{{-- =============================================
    PUSH SCRIPT: Library dan Logic khusus halaman ini
    Ditempatkan di @push agar bisa dimasukkan ke layout via @stack('scripts')
    Karena layout 'presensi.blade.php' belum pakai @stack, kita tambahkan
    script langsung setelah @endsection, sebelum tag body layout ditutup.
============================================= --}}

@push('scripts')

{{-- Leaflet.js CSS & JS (CDN) --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

{{-- Webcam.js (CDN) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js"></script>

<script>
    // =============================================
    // KONFIGURASI TITIK PUSAT KANTOR
    // Koordinat kantor (Latitude & Longitude) — ganti dengan koordinat asli
    // Radius absensi dalam satuan METER
    // =============================================
    const LAT_KANTOR  = {{ $latKantor }};   // Latitude titik pusat kantor
    const LNG_KANTOR  = {{ $lngKantor }};   // Longitude titik pusat kantor
    const RADIUS_MAKS = {{ $radiusMaks }};  // Radius maksimum (meter)

    // =============================================
    // STATE: Menyimpan status foto dan GPS
    // =============================================
    let fotoSudahDiambil = false;  // Apakah snapshot sudah diambil?
    let gpsSudahDapat    = false;  // Apakah koordinat GPS sudah didapat?
    let jarakKeMeter     = null;   // Jarak karyawan ke kantor (meter)

    // =============================================
    // SECTION A: JAM DIGITAL
    // Update label jam setiap detik
    // =============================================
    function updateJam() {
        const now  = new Date();
        const jam  = String(now.getHours()).padStart(2, '0');
        const mnt  = String(now.getMinutes()).padStart(2, '0');
        const dtk  = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('waktu-sekarang').textContent = `${jam}:${mnt}:${dtk}`;
    }
    setInterval(updateJam, 1000);
    updateJam(); // Panggil langsung saat pertama load

    // =============================================
    // SECTION B: INISIALISASI WEBCAM.JS
    // Merender stream kamera langsung ke div#camera-preview
    // =============================================
    Webcam.set({
        width           : 360,    // Lebar area kamera (pixel)
        height          : 270,    // Tinggi area kamera (pixel)
        image_format    : 'jpeg', // Format output gambar
        jpeg_quality    : 85,     // Kualitas JPEG (0-100)
        force_flash     : false,  // Jangan gunakan Flash
        flip_horiz      : true,   // Mirror kamera (seperti selfie kamera depan)
    });

    // Pasang webcam ke div#camera-preview
    Webcam.attach('#camera-preview');

    // =============================================
    // SECTION C: AMBIL FOTO SELFIE
    // Saat tombol "Ambil Foto" ditekan, webcam.js
    // mengambil snapshot dan mengembalikan data URI (base64)
    // =============================================
    document.getElementById('btn-ambil-foto').addEventListener('click', function () {
        Webcam.snap(function (data_uri) {
            // data_uri adalah string base64 berformat: "data:image/jpeg;base64,..."
            // Kita simpan ke hidden input agar bisa dikirim ke controller
            document.getElementById('input-foto').value = data_uri;

            // Tampilkan preview gambar hasil snapshot
            document.getElementById('foto-preview-img').src = data_uri;
            document.getElementById('foto-hasil').classList.remove('d-none');

            // Ganti tampilan: sembunyikan preview live kamera, tampilkan hasil
            document.getElementById('camera-preview').style.display = 'none';
            document.getElementById('btn-ambil-foto').classList.add('d-none');
            document.getElementById('btn-ulangi-foto').classList.remove('d-none');

            // Matikan stream kamera untuk hemat baterai
            Webcam.freeze();

            fotoSudahDiambil = true;
            cekAktifkanTombolSubmit();
        });
    });

    // =============================================
    // SECTION D: ULANGI FOTO
    // Reset tampilan dan nyalakan kembali kamera
    // =============================================
    document.getElementById('btn-ulangi-foto').addEventListener('click', function () {
        // Bersihkan hidden input
        document.getElementById('input-foto').value = '';

        // Kembalikan tampilan kamera live
        document.getElementById('camera-preview').style.display = 'block';
        document.getElementById('foto-hasil').classList.add('d-none');
        document.getElementById('btn-ambil-foto').classList.remove('d-none');
        document.getElementById('btn-ulangi-foto').classList.add('d-none');

        // Nyalakan kembali stream kamera
        Webcam.unfreeze();

        fotoSudahDiambil = false;
        cekAktifkanTombolSubmit();
    });

    // =============================================
    // SECTION E: GEOLOCATION & LEAFLET MAP
    // HTML5 Geolocation API untuk mendapatkan koordinat karyawan
    // =============================================
    let mapLeaflet      = null; // Instance peta Leaflet
    let markerKaryawan  = null; // Marker posisi karyawan
    let markerKantor    = null; // Marker posisi kantor
    let lingkaranRadius = null; // Circle radius kantor

    // Tampilkan alert loading GPS
    document.getElementById('alert-gps').classList.remove('d-none');

    // Minta izin geolocation ke browser
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            // SUCCESS CALLBACK: GPS berhasil didapat
            function (position) {
                const latKaryawan = position.coords.latitude;
                const lngKaryawan = position.coords.longitude;
                const akurasi     = position.coords.accuracy; // dalam meter

                // Simpan koordinat ke hidden input form
                document.getElementById('input-latitude').value  = latKaryawan;
                document.getElementById('input-longitude').value = lngKaryawan;

                // Tampilkan koordinat di UI
                document.getElementById('display-lat').textContent = latKaryawan.toFixed(6);
                document.getElementById('display-lng').textContent = lngKaryawan.toFixed(6);

                // Sembunyikan alert loading GPS
                document.getElementById('alert-gps').classList.add('d-none');

                // Inisialisasi Peta Leaflet
                initMap(latKaryawan, lngKaryawan);

                // Hitung jarak & tampilkan alert status radius
                jarakKeMeter = hitungJarakHaversineJS(
                    latKaryawan, lngKaryawan,
                    LAT_KANTOR, LNG_KANTOR
                );
                document.getElementById('input-jarak').value = jarakKeMeter.toFixed(2);

                tampilkanStatusRadius(jarakKeMeter);
                gpsSudahDapat = true;
                cekAktifkanTombolSubmit();
            },

            // ERROR CALLBACK: GPS gagal atau ditolak user
            function (error) {
                document.getElementById('alert-gps').innerHTML =
                    `<ion-icon name="warning-outline"></ion-icon>
                    <strong>Gagal mendapatkan lokasi:</strong> ${error.message}.
                    Mohon aktifkan GPS dan izinkan akses lokasi.`;
                document.getElementById('alert-gps').classList.remove('d-none');
                document.getElementById('alert-gps').classList.remove('alert-warning');
                document.getElementById('alert-gps').classList.add('alert-danger');
            },

            // OPTIONS
            {
                enableHighAccuracy: true, // Gunakan GPS presisi tinggi
                timeout           : 10000, // Timeout 10 detik
                maximumAge        : 0,     // Jangan gunakan cache lokasi lama
            }
        );
    } else {
        // Browser tidak mendukung Geolocation
        document.getElementById('alert-gps').textContent =
            'Browser Anda tidak mendukung Geolocation. Gunakan browser modern.';
    }

    // =============================================
    // FUNGSI: Inisialisasi peta Leaflet.js
    // Menampilkan marker karyawan, marker kantor, dan lingkaran radius
    // =============================================
    function initMap(latKaryawan, lngKaryawan) {
        // Bersihkan loading spinner dari div#map
        document.getElementById('map').innerHTML = '';

        // Buat instance peta, terpusat di posisi karyawan
        mapLeaflet = L.map('map').setView([latKaryawan, lngKaryawan], 17);

        // Tile layer OpenStreetMap (gratis, tidak perlu API key)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom    : 19,
        }).addTo(mapLeaflet);

        // --- Marker Kantor (ikon biru) ---
        const ikonKantor = L.divIcon({
            html       : '<div style="background:#0d6efd; width:14px; height:14px; border-radius:50%; border:2px solid white; box-shadow:0 0 4px rgba(0,0,0,0.5);"></div>',
            className  : '',
            iconSize   : [14, 14],
            iconAnchor : [7, 7],
        });
        markerKantor = L.marker([LAT_KANTOR, LNG_KANTOR], { icon: ikonKantor })
            .addTo(mapLeaflet)
            .bindPopup('<strong>📍 Kantor</strong><br>Titik pusat presensi')
            .openPopup();

        // --- Lingkaran Radius Kantor ---
        lingkaranRadius = L.circle([LAT_KANTOR, LNG_KANTOR], {
            color      : '#0d6efd',
            fillColor  : '#0d6efd',
            fillOpacity: 0.15,
            radius     : RADIUS_MAKS, // dalam meter
        }).addTo(mapLeaflet);

        // --- Marker Karyawan (ikon hijau/merah berdasarkan radius) ---
        const warnaKaryawan = (jarakKeMeter <= RADIUS_MAKS) ? '#198754' : '#dc3545';
        const ikonKaryawan  = L.divIcon({
            html       : `<div style="background:${warnaKaryawan}; width:16px; height:16px; border-radius:50%; border:3px solid white; box-shadow:0 0 6px rgba(0,0,0,0.6);"></div>`,
            className  : '',
            iconSize   : [16, 16],
            iconAnchor : [8, 8],
        });
        markerKaryawan = L.marker([latKaryawan, lngKaryawan], { icon: ikonKaryawan })
            .addTo(mapLeaflet)
            .bindPopup('<strong>🧑 Posisi Anda</strong>');
    }

    // =============================================
    // FUNGSI: Haversine Formula (JavaScript — untuk preview UI)
    // CATATAN: Validasi ASLI tetap dilakukan di PHP (backend)
    // untuk mencegah bypass dari browser (CONTEXT.md §Validasi Jarak)
    //
    // Haversine Formula:
    //   a = sin²(Δlat/2) + cos(lat1) * cos(lat2) * sin²(Δlng/2)
    //   c = 2 * atan2(√a, √(1−a))
    //   d = R * c   (R = radius bumi ≈ 6371 km)
    // =============================================
    function hitungJarakHaversineJS(lat1, lng1, lat2, lng2) {
        const R    = 6371000; // Radius bumi dalam meter
        const dLat = toRad(lat2 - lat1); // Selisih latitude dalam radian
        const dLng = toRad(lng2 - lng1); // Selisih longitude dalam radian

        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);

        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        const d = R * c; // Jarak dalam meter

        return d;
    }

    // Konversi derajat ke radian
    function toRad(deg) {
        return deg * (Math.PI / 180);
    }

    // =============================================
    // FUNGSI: Tampilkan alert status radius
    // =============================================
    function tampilkanStatusRadius(jarak) {
        const elDalam  = document.getElementById('alert-dalam-radius');
        const elDiluar = document.getElementById('alert-diluar-radius');

        if (jarak <= RADIUS_MAKS) {
            document.getElementById('jarak-text').textContent = Math.round(jarak);
            elDalam.classList.remove('d-none');
            elDiluar.classList.add('d-none');
        } else {
            elDiluar.classList.remove('d-none');
            elDalam.classList.add('d-none');
        }
    }

    // =============================================
    // FUNGSI: Cek apakah tombol Submit bisa diaktifkan
    // Tombol aktif HANYA jika: foto sudah diambil DAN GPS sudah didapat
    // DAN karyawan berada dalam radius
    // =============================================
    function cekAktifkanTombolSubmit() {
        const btnSubmit = document.getElementById('btn-submit');
        const keterangan = document.getElementById('keterangan-btn');

        const dalamRadius = gpsSudahDapat && (jarakKeMeter <= RADIUS_MAKS);
        const siapSubmit  = fotoSudahDiambil && gpsSudahDapat && dalamRadius;

        btnSubmit.disabled = !siapSubmit;

        if (!fotoSudahDiambil && !gpsSudahDapat) {
            keterangan.textContent = 'Ambil foto selfie dan tunggu GPS untuk mengaktifkan tombol.';
        } else if (!fotoSudahDiambil) {
            keterangan.textContent = 'GPS sudah didapat. Sekarang ambil foto selfie.';
        } else if (!gpsSudahDapat) {
            keterangan.textContent = 'Foto sudah diambil. Menunggu GPS...';
        } else if (!dalamRadius) {
            keterangan.textContent = `Anda berada ${Math.round(jarakKeMeter)}m dari kantor. Harus dalam radius ${RADIUS_MAKS}m.`;
        } else {
            keterangan.textContent = 'Semua siap! Tekan tombol untuk presensi.';
            btnSubmit.classList.remove('btn-secondary');
            btnSubmit.classList.add('btn-primary');
        }
    }

    // =============================================
    // VALIDASI FORM SEBELUM SUBMIT
    // Pastikan semua hidden input terisi sebelum form dikirim
    // =============================================
    document.getElementById('form-presensi').addEventListener('submit', function (e) {
        const foto      = document.getElementById('input-foto').value;
        const latitude  = document.getElementById('input-latitude').value;
        const longitude = document.getElementById('input-longitude').value;

        if (!foto || !latitude || !longitude) {
            e.preventDefault();
            alert('Pastikan foto selfie sudah diambil dan GPS sudah aktif.');
            return false;
        }

        // Tampilkan loading state di tombol
        const btnSubmit = document.getElementById('btn-submit');
        btnSubmit.disabled  = true;
        btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
    });

</script>
@endpush
