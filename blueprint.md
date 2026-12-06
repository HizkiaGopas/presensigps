# 🏛️ BLUEPRINT ARSITEKTUR & SPESIFIKASI LENGKAP SISTEM: E-PRESENSI GPS & JADWAL KULIAH PRODI INFORMATIKA

> **Tentang Dokumen Ini:**  
> Dokumen ini adalah spesifikasi teknis menyeluruh (*master blueprint*) dari seluruh aplikasi **E-Presensi Berbasis GPS, Foto Selfie, dan Integrasi Jadwal Kuliah Mingguan Prodi Informatika**. Seluruh komponen—mulai dari arsitektur multi-auth 3 peran, skema basis data, parser PDF jadwal berbasis koordinat, validasi geolokasi Haversine, UI/tombol/CSS responsif, hingga test suite otomatis—dijelaskan secara rinci agar sistem dapat dipahami, diaudit, dikembangkan lanjut, atau dibangun ulang secara utuh.

---

## 📑 DAFTAR ISI
1. [Latar Belakang Masalah, Domain Akademik, & Solusi](#1-latar-belakang-masalah-domain-akademik--solusi)
2. [Arsitektur & Tumpukan Teknologi (Tech Stack)](#2-arsitektur--tumpukan-teknologi-tech-stack)
3. [Skema Basis Data & Aturan Validasi (Data Modeling)](#3-skema-basis-data--aturan-validasi-data-modeling)
4. [Arsitektur Multi-Auth (3 Guard Terisolasi) & Middleware](#4-arsitektur-multi-auth-3-guard-terisolasi--middleware)
5. [Peta Rute Web Lengkap (57 Endpoint)](#5-peta-rute-web-lengkap-57-endpoint)
6. [Struktur Folder & Tanggung Jawab File](#6-struktur-folder--tanggung-jawab-file)
7. [Spesifikasi Lengkap UI, Tombol, Input Form, & CSS Responsif](#7-spesifikasi-lengkap-ui-tombol-input-form--css-responsif)
   - [7.1 Portal Mahasiswa (Mobile-First + Desktop Sidebar)](#71-portal-mahasiswa-mobile-first--desktop-sidebar)
   - [7.2 Panel Admin / Staff Prodi (Desktop Panel)](#72-panel-admin--staff-prodi-desktop-panel)
   - [7.3 Portal Dosen (Read-Only Monitoring)](#73-portal-dosen-read-only-monitoring)
8. [Algoritma Kunci & Bedah Logika Backend](#8-algoritma-kunci--bedah-logika-backend)
   - [8.1 Parser PDF Jadwal Mingguan Berbasis Koordinat (X, Y)](#81-parser-pdf-jadwal-mingguan-berbasis-koordinat-x-y)
   - [8.2 Aturan Presensi Per Sesi Kuliah, Jendela Waktu, & Toleransi](#82-aturan-presensi-per-sesi-kuliah-jendela-waktu--toleransi)
   - [8.3 Formula Haversine Server-Side & Pengaturan Lokasi Kampus](#83-formula-haversine-server-side--pengaturan-lokasi-kampus)
   - [8.4 Penangkapan Foto Selfie (Webcam.js) & Strict Base64 Decode](#84-penangkapan-foto-selfie-webcamjs--strict-base64-decode)
   - [8.5 Import Daftar Mahasiswa Excel/CSV & Normalisasi Cohort/Kelas](#85-import-daftar-mahasiswa-excelcsv--normalisasi-cohortkelas)
   - [8.6 Mesin Rekap Kehadiran & Integrasi Izin/Sakit](#86-mesin-rekap-kehadiran--integrasi-izinsakit)
   - [8.7 Deteksi Benturan Tanggal Pengajuan Izin](#87-deteksi-benturan-tanggal-pengajuan-izin)
   - [8.8 Service Worker PWA & Strategi Keamanan Caching](#88-service-worker-pwa--strategi-keamanan-caching)
   - [8.9 Mesin Ekspor Laporan Excel & PDF](#89-mesin-ekspor-laporan-excel--pdf)
9. [Pengujian Otomatis (Automated Test Suite)](#9-pengujian-otomatis-automated-test-suite)
10. [Panduan Instalasi Lokal, Docker, & Checklist Produksi](#10-panduan-instalasi-lokal-docker--checklist-produksi)

---

## 1. LATAR BELAKANG MASALAH, DOMAIN AKADEMIK, & SOLUSI

### Konteks Operasional Prodi Informatika
Aplikasi ini melayani **1 program studi (Prodi Informatika)** yang memiliki **4 angkatan aktif** dengan struktur kelas dan jadwal kuliah mingguan (*mapping mingguan*) yang berbeda-beda:
* **Cohort-7:** Terbagi menjadi `KELAS A`, `KELAS B`, `KELAS C`, `KELAS D`.
* **Cohort-6:** Terbagi menjadi `KELAS A`, `KELAS B`, `KELAS C`, `KELAS D`.
* **Cohort-5:** Kelas tunggal / gabungan (`kelas = NULL`).
* **Cohort-4:** Kelas tunggal / gabungan (`kelas = NULL`).

Jadwal disusun terpusat setiap minggu oleh **Staff Prodi** dalam format Excel lalu didistribusikan dalam bentuk **PDF Rencana Jadwal Mapping Mingguan** (contoh: `#MINGGU KE-9`), sehingga pengelolaan jadwal dipusatkan pada **Admin / Staff Prodi** (*Single Source of Truth*), sementara **Dosen** memiliki akun *read-only* untuk memantau daftar hadir mahasiswa di mata kuliah yang diajarnya.

### Masalah yang Diselesaikan
1. **Mencegah "Titip Absen" antar mahasiswa:** Setiap presensi mewajibkan foto selfie *live* melalui `Webcam.js` (tidak dapat memilih gambar dari galeri) dan validasi koordinat GPS *real-time* menggunakan rumus **Haversine** di backend PHP terhadap koordinat titik kampus.
2. **Presensi Akurat Per Sesi Mata Kuliah:** Dalam satu hari, satu kelas dapat memiliki hingga 4 sesi kuliah berbeda (mis. `08:00`, `10:00`, `13:20`, `15:00`). Sistem memvalidasi kehadiran **1x per sesi mata kuliah** sesuai jadwal `cohort` + `kelas` mahasiswa, bukan 1x/hari dengan jam statis `08:30`.
3. **Efisiensi Input Jadwal & Data Mahasiswa:** Admin dapat mengimpor PDF jadwal mingguan dengan layar **pratinjau interaktif (editable)** serta mengimpor daftar mahasiswa massal dari Excel/CSV.
4. **Transparansi bagi Dosen Pengampu:** Dosen login via NIDN/NIP untuk memantau siapa saja mahasiswa yang *Hadir Tepat Waktu*, *Terlambat (+menit)*, *Izin/Sakit (Disetujui Admin)*, atau *Belum Hadir*, beserta ekspor daftar hadir sesi ke Excel/PDF.

---

## 2. ARSITEKTUR & TUMPUKAN TEKNOLOGI (TECH STACK)

Aplikasi menggunakan arsitektur **Monolith MVC (Laravel 13 + Blade)** tanpa SPA framework (tanpa React/Vue/Livewire/Inertia).

* **Backend & Runtime:**
  * **PHP:** `^8.3` (lingkungan aktif: PHP `8.4.10`)
  * **Framework:** Laravel `^13.17`
  * **Basis Data:** MySQL (`DB_CONNECTION=mysql`, database `presensigps` di `.env`) untuk produksi/lokal; SQLite `:memory:` di `phpunit.xml` untuk pengujian otomatis.
* **Dependensi PHP Utama (`composer.json`):**
  * `smalot/pdfparser` (`v2.14.0`): Mengekstrak teks dan matriks koordinat `(X, Y)` per halaman PDF jadwal via `getDataTm()`.
  * `maatwebsite/excel` (`v4.0.6`, di atas `phpoffice/phpspreadsheet 5.10.0`): Ekspor laporan `.xlsx` (Monitoring, Rekap Bulanan, Template Mahasiswa, Daftar Hadir Sesi Dosen) dan Import daftar mahasiswa `.xlsx`/`.xls`/`.csv`.
  * `barryvdh/laravel-dompdf`: Merender view Blade menjadi dokumen PDF cetak A4.
  * `laravel/tinker`, `laravel/pail`, `laravel/pint`, `laravel/boost` (dev).
* **Frontend & UI:**
  * **Portal Mahasiswa:** Blade + Mobilekit (`public/assets/css/style.css`) + custom responsive layer (`public/assets/css/mobile-ux.css`) + Tailwind Play CDN (`preflight: false`) + jQuery `3.4.1` + Bootstrap JS + Ionicons `5.0.0`.
  * **Panel Admin & Portal Dosen:** Blade + Bootstrap `5.3.3` CDN + desain sidebar tetap responsif.
  * **Kamera & Peta:** `webcam.js 1.0.26` (`360x270`, JPEG quality `85`, `flip_horiz: true`), `leaflet.js 1.9.4` + tile OpenStreetMap, dan HTML5 Geolocation API (`enableHighAccuracy: true`, `timeout: 10000`, `maximumAge: 0`).
* **PWA & Reverse Proxy:**
  * `public/manifest.json`, `public/assets/manifest.json`, `public/sw.js`, `public/service-worker.js`, `public/offline.html`.
  * `$middleware->trustProxies(at: '*');` di `bootstrap/app.php` agar berjalan mulus di belakang Cloudflare Tunnel / reverse proxy HTTPS.

---

## 3. SKEMA BASIS DATA & ATURAN VALIDASI (DATA MODELING)

Terdapat **8 tabel domain** (ditambah tabel bawaan Laravel `cache`, `jobs`, `password_reset_tokens`, `sessions`):

```
┌─────────────────────────┐          ┌─────────────────────────┐
│         users           │          │    pengaturan_kantor    │
├─────────────────────────┤          ├─────────────────────────┤
│ PK id (BIGINT)          │          │ PK id = 1 (BIGINT)      │
│    name (VARCHAR 255)   │          │    lat_kantor (DEC 10,7)│
│ UQ email (VARCHAR 255)  │          │    lng_kantor (DEC 10,7)│
│    password             │          │    radius_maks (INT)    │
└─────────────────────────┘          └─────────────────────────┘

┌─────────────────────────┐          ┌─────────────────────────┐
│        karyawan         │ 1      * │        presensi         │
│  (Entitas Mahasiswa)    ├──────────┤                         │
├─────────────────────────┤          ├─────────────────────────┤
│ PK nik (VARCHAR 20)     │          │ PK id (BIGINT AI)       │
│    nama_lengkap (100)   │          │ FK nik -> karyawan.nik  │
│    jabatan (100, null)  │          │ FK jadwal_kuliah_id     │
│ IX cohort (30, null)    │          │    tgl_presensi (DATE)  │
│ IX kelas (10, null)     │          │    jam_in / jam_out     │
│    no_hp (20, null)     │          │    foto_in / foto_out   │
│    foto (255, null)     │          │    lokasi_in/lokasi_out │
│    password             │          │ UQ (nik, jadwal_kuliah) │
└───────────┬─────────────┘          └───────────┬─────────────┘
            │ 1                                  │ *
            │                                    │
            │ *                                  │ 1
┌───────────┴─────────────┐          ┌───────────┴─────────────┐
│     pengajuan_izin      │          │      jadwal_kuliah      │
├─────────────────────────┤          ├─────────────────────────┤
│ PK id (BIGINT AI)       │          │ PK id (BIGINT AI)       │
│ FK nik -> karyawan.nik  │          │ IX minggu_ke (SMALLINT) │
│    tgl_mulai (DATE)     │          │    tahun_akademik (20)  │
│    tgl_selesai (DATE)   │          │ IX tanggal (DATE)       │
│    jenis (izin|sakit|   │          │ IX cohort (30)          │
│          cuti)          │          │ IX kelas (10, null)     │
│    keterangan (TEXT)    │          │    jam_mulai / selesai  │
│    lampiran (255, null) │          │    pertemuan_ke         │
│    status (default:     │          │    mata_kuliah (200)    │
│      'disetujui')       │          │    dosen_pengampu (200) │
│    alasan_tolak (TEXT)  │          │    buka_sebelum_menit   │
└─────────────────────────┘          │    toleransi_terlambat  │
                                     │    sumber_file (255)    │
                                     └───────────┬─────────────┘
                                                 │ *
┌─────────────────────────┐          ┌───────────┴─────────────┐
│          dosen          │ 1      * │   jadwal_kuliah_dosen   │
├─────────────────────────┤          ├─────────────────────────┤
│ PK id (BIGINT AI)       │◄─────────┤ FK jadwal_kuliah_id     │
│ UQ nidn_nip (30)        │          │ FK dosen_id             │
│    nama_lengkap (120)   │          │ UQ (jadwal_kuliah_id,   │
│    gelar_atau_jabatan   │          │     dosen_id)           │
│    alias_pdf (120, null)│          └─────────────────────────┘
│ UQ email (150, null)    │
│    no_hp (20, null)     │
│    password             │
└─────────────────────────┘
```

### Rincian Skema & Migrasi
Seluruh migrasi memakai penjagaan `Schema::hasTable()` / `Schema::hasColumn()` / `Schema::hasIndex()`:
1. **`karyawan`** *(tetap memakai nama tabel `karyawan` & PK `nik` demi kompatibilitas migrasi, direpresentasikan di UI sebagai Mahasiswa & NIM)*:
   * `nik` (`VARCHAR(20)`, Primary Key, non-incrementing) = **NIM**
   * `nama_lengkap` (`VARCHAR(100)`), `jabatan` (`VARCHAR(100)` nullable), `cohort` (`VARCHAR(30)` nullable, index), `kelas` (`VARCHAR(10)` nullable, index), `no_hp` (`VARCHAR(20)` nullable), `foto` (`VARCHAR(255)` nullable), `password` (hashed), `remember_token`, `timestamps`.
2. **`dosen`**:
   * `id` (PK), `nidn_nip` (`VARCHAR(30)`, unique — kredensial login utama), `nama_lengkap` (`VARCHAR(120)`), `gelar_atau_jabatan` (`VARCHAR(120)` nullable), `alias_pdf` (`VARCHAR(120)` nullable), `email` (`VARCHAR(150)` nullable, unique), `no_hp` (`VARCHAR(20)` nullable), `password` (hashed), `remember_token`, `timestamps`.
3. **`jadwal_kuliah` & `jadwal_kuliah_dosen`**:
   * `jadwal_kuliah`: `minggu_ke`, `tahun_akademik`, `tanggal`, `cohort`, `kelas` (`A`–`D` atau `NULL`), `jam_mulai`, `jam_selesai`, `pertemuan_ke`, `mata_kuliah`, `dosen_pengampu`, `buka_sebelum_menit` (default `15`), `toleransi_terlambat_menit` (default `15`), `sumber_file`, index komposit `(['tanggal', 'cohort', 'kelas'])`.
   * `jadwal_kuliah_dosen`: pivot `N:M` (`cascadeOnDelete`, `UNIQUE(jadwal_kuliah_id, dosen_id)`) untuk mendukung *team-teaching* (`&`).
4. **`presensi`**:
   * `id` (PK AI), `nik` (FK → `karyawan.nik` cascade), `jadwal_kuliah_id` (FK nullable → `jadwal_kuliah.id` cascade), `tgl_presensi`, `jam_in`, `jam_out`, `foto_in`, `foto_out`, `lokasi_in`, `lokasi_out`, `timestamps`.
   * **Constraint unik:** `UNIQUE(nik, jadwal_kuliah_id)` (`presensi_nik_jadwal_unique`) menggantikan constraint harian lama `presensi_nik_tgl_presensi_unique`, sehingga mahasiswa bisa absen di beberapa mata kuliah berbeda dalam hari yang sama namun ditolak jika absen ganda pada sesi yang sama.
5. **`pengajuan_izin`**:
   * `id`, `nik` (FK → `karyawan.nik` cascade), `tgl_mulai`, `tgl_selesai`, `jenis` (`izin|sakit|cuti`), `keterangan`, `lampiran` (nullable), `status` (default `'disetujui'`), `alasan_tolak` (nullable), index `['nik', 'tgl_mulai']` dan `['status', 'tgl_mulai']`.
6. **`pengaturan_kantor`**:
   * Singleton (`id = 1`), `lat_kantor` (`DECIMAL(10,7)` nullable), `lng_kantor` (`DECIMAL(10,7)` nullable), `radius_maks` (`UNSIGNED INT` nullable).
7. **`users`**:
   * Akun administrator/Staff Prodi bawaan Laravel (`id`, `name`, `email` unique, `password`, `remember_token`, `timestamps`). Seeder `DatabaseSeeder` membuat `admin@example.com` dengan password acak 32 karakter jika belum ada (idempoten).

---

## 4. ARSITEKTUR MULTI-AUTH (3 GUARD TERISOLASI) & MIDDLEWARE

Dikonfigurasi di `config/auth.php` dan `bootstrap/app.php`:

```
Request Masuk
 ├── URL /panel atau /panel/*  ──► Guard 'web'      (Model User, Login Email + Password)
 ├── URL /dosen atau /dosen/*  ──► Guard 'dosen'    (Model Dosen, Login NIDN/NIP + Password)
 └── URL lainnya (/dashboard,  ──► Guard 'karyawan' (Model Karyawan, Login NIM/nik + Password)
     /jadwal, /presensi, /pengajuan, /profil)
```

* **Redirect Tamu (`redirectGuestsTo`):**
  * `panel` / `panel/*` → `route('admin.login')` (`/panel/login`)
  * `dosen` / `dosen/*` → `route('dosen.login')` (`/dosen/login`)
  * Lainnya → `url('/')`
* **Redirect Pengguna Terautentikasi (`redirectUsersTo`):**
  * `panel` / `panel/*` → `route('admin.dashboard')` (`/panel`)
  * `dosen` / `dosen/*` → `route('dosen.dashboard')` (`/dosen`)
  * Lainnya → `route('dashboard')` (`/dashboard`)
* **Perlindungan Brute-Force:** `POST /panel/login` dan `POST /dosen/login` dilindungi `throttle:5,1` (maksimal 5 percobaan per menit).
* **Isolasi Sesi Saat Logout:**
  * `AuthController::logoutAdmin()` & `DosenAuthController::logout()` memanggil `Auth::guard(...)->logout()`, `$request->session()->regenerate()`, dan `$request->session()->regenerateToken()` (**tidak** memanggil `invalidate()`) agar logout di satu portal tidak mengeluarkan sesi portal lain pada browser yang sama.
  * `AuthController::logout()` (Mahasiswa) memanggil `$request->session()->invalidate()` dan `regenerateToken()`.
* **View Composers (`AppServiceProvider`):**
  * `Carbon::setLocale('id')` aktif secara global.
  * `['layout.admin', 'admin.*']` otomatis menerima `$admin` dan `$hariIni`.
  * `['layout.dosen', 'dosen.*']` otomatis menerima `$dosen` dan `$hariIni`.

---

## 5. PETA RUTE WEB LENGKAP (57 ENDPOINT)

Seluruh rute didefinisikan di `routes/web.php`:

### A. Autentikasi Mahasiswa & Umum
| Rute URL | Method | Nama Rute | Middleware | Aksi |
| :--- | :--- | :--- | :--- | :--- |
| `/` | GET | - | - | Redirect `dashboard` jika guard `karyawan` login, else `view('auth.login')` |
| `/proseslogin` | POST | `proseslogin` | - | `AuthController@proseslogin` |
| `/logout` | POST | `logout` | - | `AuthController@logout` |

### B. Portal Mahasiswa (`middleware('auth:karyawan')`)
| Rute URL | Method | Nama Rute | Pengendali |
| :--- | :--- | :--- | :--- |
| `/dashboard` | GET | `dashboard` | `DashboardController@index` |
| `/jadwal` | GET | `jadwal.index` | `JadwalMahasiswaController@index` |
| `/profil` | GET | `profil` | `DashboardController@profil` |
| `/presensi` | GET | `presensi.index` | `PresensiController@index` |
| `/presensi` | POST | `presensi.store` | `PresensiController@store` |
| `/presensi/histori` | GET | `presensi.histori` | `PresensiController@histori` |
| `/pengajuan` | GET | `pengajuan.index` | `PengajuanIzinController@index` |
| `/pengajuan/create` | GET | `pengajuan.create` | `PengajuanIzinController@create` |
| `/pengajuan` | POST | `pengajuan.store` | `PengajuanIzinController@store` |

### C. Portal Dosen (`/dosen/*`)
| Rute URL | Method | Nama Rute | Middleware | Pengendali |
| :--- | :--- | :--- | :--- | :--- |
| `/dosen/login` | GET | `dosen.login` | `guest:dosen` | `DosenAuthController@formLogin` |
| `/dosen/login` | POST | `dosen.login.proses` | `guest:dosen`, `throttle:5,1` | `DosenAuthController@prosesLogin` |
| `/dosen` | GET | `dosen.dashboard` | `auth:dosen` | `DosenDashboardController@index` |
| `/dosen/jadwal/{jadwal}` | GET | `dosen.jadwal.show` | `auth:dosen` | `DosenDashboardController@show` |
| `/dosen/jadwal/{jadwal}/export/excel` | GET | `dosen.jadwal.export.excel` | `auth:dosen` | `DosenDashboardController@exportExcel` |
| `/dosen/jadwal/{jadwal}/export/pdf` | GET | `dosen.jadwal.export.pdf` | `auth:dosen` | `DosenDashboardController@exportPdf` |
| `/dosen/logout` | POST | `dosen.logout` | `auth:dosen` | `DosenAuthController@logout` |

### D. Panel Admin / Staff Prodi (`/panel/*`)
| Rute URL | Method | Nama Rute | Middleware | Pengendali |
| :--- | :--- | :--- | :--- | :--- |
| `/panel/login` | GET | `admin.login` | `guest:web` | `AuthController@formLoginAdmin` |
| `/panel/login` | POST | `admin.login.proses` | `guest:web`, `throttle:5,1` | `AuthController@prosesLoginAdmin` |
| `/panel/logout` | POST | `admin.logout` | `auth:web` | `AuthController@logoutAdmin` |
| `/panel` | GET | `admin.dashboard` | `auth:web` | `AdminDashboardController@index` |
| `/panel/karyawan/template` | GET | `admin.karyawan.template` | `auth:web` | `KaryawanController@template` *(didaftarkan sebelum resource)* |
| `/panel/karyawan/import` | POST | `admin.karyawan.import` | `auth:web` | `KaryawanController@import` *(didaftarkan sebelum resource)* |
| `/panel/karyawan` | RESOURCE (except `show`) | `admin.karyawan.*` | `auth:web` | `KaryawanController` |
| `/panel/dosen` | RESOURCE (except `show`) | `admin.dosen.*` | `auth:web` | `AdminDosenController` |
| `/panel/jadwal/import` | GET | `admin.jadwal.import` | `auth:web` | `AdminJadwalController@importForm` *(sebelum resource)* |
| `/panel/jadwal/import/preview` | POST | `admin.jadwal.import.preview` | `auth:web` | `AdminJadwalController@importPreview` |
| `/panel/jadwal/import/store` | POST | `admin.jadwal.import.store` | `auth:web` | `AdminJadwalController@importStore` |
| `/panel/jadwal` | RESOURCE (except `show`) | `admin.jadwal.*` | `auth:web` | `AdminJadwalController` |
| `/panel/presensi` | GET | `admin.presensi.index` | `auth:web` | `AdminPresensiController@index` |
| `/panel/presensi/export/excel` | GET | `admin.presensi.export.excel` | `auth:web` | `AdminPresensiController@exportExcel` |
| `/panel/presensi/export/pdf` | GET | `admin.presensi.export.pdf` | `auth:web` | `AdminPresensiController@exportPdf` |
| `/panel/rekap` | GET | `admin.rekap.index` | `auth:web` | `AdminRekapController@index` |
| `/panel/rekap/export/excel` | GET | `admin.rekap.export.excel` | `auth:web` | `AdminRekapController@exportExcel` |
| `/panel/rekap/export/pdf` | GET | `admin.rekap.export.pdf` | `auth:web` | `AdminRekapController@exportPdf` |
| `/panel/pengajuan-izin` | GET | `admin.pengajuan.index` | `auth:web` | `AdminPengajuanIzinController@index` |
| `/panel/pengajuan-izin/{pengajuan}/tolak` | POST | `admin.pengajuan.tolak` | `auth:web` | `AdminPengajuanIzinController@tolak` |
| `/panel/pengajuan-izin/{pengajuan}/setujui` | POST | `admin.pengajuan.setujui` | `auth:web` | `AdminPengajuanIzinController@setujui` |
| `/panel/pengaturan` | GET | `admin.pengaturan.edit` | `auth:web` | `AdminPengaturanController@edit` |
| `/panel/pengaturan` | PUT | `admin.pengaturan.update` | `auth:web` | `AdminPengaturanController@update` |

---

## 6. STRUKTUR FOLDER & TANGGUNG JAWAB FILE

```
presensigps/
├── app/
│   ├── Exports/
│   │   ├── DosenSesiPresensiExport.php      # Ekspor Excel daftar hadir 1 sesi untuk Dosen
│   │   ├── MahasiswaTemplateExport.php      # Template Excel import daftar mahasiswa
│   │   ├── MonitoringPresensiExport.php     # Ekspor Excel monitoring presensi harian/sesi
│   │   └── RekapPresensiExport.php          # Ekspor Excel rekap bulanan akademik
│   ├── Http/Controllers/
│   │   ├── AuthController.php               # Login/logout Mahasiswa (karyawan) & Admin (web)
│   │   ├── DosenAuthController.php          # Login/logout Dosen via NIDN/NIP (dosen)
│   │   ├── DashboardController.php          # Beranda & profil Mahasiswa + jadwal hari ini
│   │   ├── JadwalMahasiswaController.php    # Halaman jadwal kuliah mingguan Mahasiswa
│   │   ├── PresensiController.php           # Form presensi sesi, Haversine, decode base64, histori
│   │   ├── PengajuanIzinController.php      # Pengajuan izin/sakit/cuti Mahasiswa + cek overlap
│   │   ├── DosenDashboardController.php     # Dashboard jadwal mengajar & detail kelas (403 guard)
│   │   ├── AdminDashboardController.php     # Statistik harian & tabel sesi hari ini Admin
│   │   ├── KaryawanController.php           # CRUD Mahasiswa + filter Cohort/Kelas + import Excel
│   │   ├── AdminDosenController.php         # CRUD Master Dosen + alias pencocokan PDF
│   │   ├── AdminJadwalController.php        # CRUD Jadwal + alur import PDF -> preview -> store
│   │   ├── AdminPresensiController.php      # Monitoring harian/sesi + ekspor Excel/PDF
│   │   ├── AdminRekapController.php         # Rekap bulanan akademik + ekspor Excel/PDF
│   │   ├── AdminPengajuanIzinController.php # Daftar izin + tolak (alasan) + setujui ulang
│   │   └── AdminPengaturanController.php    # Pengaturan singleton koordinat & radius kampus
│   ├── Imports/
│   │   └── MahasiswaImport.php              # Import Excel/CSV mahasiswa + normalisasi & laporan error
│   ├── Models/
│   │   ├── Dosen.php                        # Authenticatable NIDN/NIP + normalisasi/matching PDF
│   │   ├── JadwalKuliah.php                 # Scope per mahasiswa/dosen + logika window & batas telat
│   │   ├── Karyawan.php                     # Authenticatable NIM + labelAkademik + filterCohortKelas
│   │   ├── PengajuanIzin.php                # Izin/sakit/cuti + accessor jumlah_hari
│   │   ├── PengaturanKantor.php             # Singleton titik pusat kampus & radius
│   │   ├── Presensi.php                     # Presensi sesi + isTerlambat() & terlambatMenit()
│   │   └── User.php                         # Authenticatable Admin
│   ├── Providers/
│   │   └── AppServiceProvider.php           # Locale 'id' + View composer Admin & Dosen
│   └── Services/
│       ├── PdfJadwalParserService.php       # Ekstraktor jadwal PDF berbasis koordinat (X, Y)
│       └── RekapKehadiranService.php        # Agregasi daftar hadir sesi & rekap bulanan (0 N+1)
├── database/
│   ├── migrations/                          # 13 file migrasi (0001..2026_12_06_000004)
│   └── seeders/DatabaseSeeder.php           # Seeder akun awal administrator
├── public/
│   ├── assets/
│   │   ├── css/                             # inc/bootstrap/bootstrap.min.css, style.css, mobile-ux.css
│   │   ├── img/                             # favicon.png, icon/*.png (72..512), avatar1.jpg, vector4.png
│   │   ├── js/                              # lib/{jquery-3.4.1,popper,bootstrap}.min.js, base.js
│   │   └── manifest.json                    # Manifest aset
│   ├── manifest.json, sw.js, service-worker.js, offline.html
│   └── storage/                             # Symlink ke storage/app/public
├── resources/views/
│   ├── layout/                              # admin.blade.php, dosen.blade.php, presensi.blade.php,
│   │                                        # sidebar.blade.php, bottomNav.blade.php, script.blade.php
│   ├── auth/                                # login.blade.php (Mahasiswa), loginadmin.blade.php
│   ├── dashboard/dashboard.blade.php        # Beranda Mahasiswa
│   ├── jadwal/index.blade.php               # Jadwal kuliah mingguan Mahasiswa
│   ├── presensi/{create,histori}.blade.php  # Form kamera+peta & riwayat presensi
│   ├── pengajuan/{index,create}.blade.php   # Daftar & formulir pengajuan izin/sakit/cuti
│   ├── profil/index.blade.php               # Profil akademik & ringkasan bulan ini
│   ├── admin/
│   │   ├── dashboard.blade.php
│   │   ├── karyawan/{index,create,edit}.blade.php
│   │   ├── dosen/{index,create,edit}.blade.php
│   │   ├── jadwal/{index,import,preview,create,edit,_form}.blade.php
│   │   ├── presensi/{index,pdf}.blade.php
│   │   ├── rekap/{index,pdf}.blade.php
│   │   ├── pengajuan/index.blade.php
│   │   └── pengaturan/edit.blade.php
│   └── dosen/
│       ├── auth/login.blade.php
│       ├── dashboard.blade.php
│       └── jadwal/{show,pdf}.blade.php
├── storage/app/public/uploads/
│   ├── absensi/                             # Foto selfie presensi (.jpg)
│   ├── lampiran_izin/                       # Bukti izin/sakit (.jpg/.png/.pdf)
│   └── jadwal_pdf/                          # Arsip PDF jadwal mingguan yang diunggah Admin
└── tests/
    ├── Unit/PdfJadwalParserServiceTest.php  # + Unit/ExampleTest.php
    └── Feature/                             # 13 file Feature Test (total 104 tests)
```

---

## 7. SPESIFIKASI LENGKAP UI, TOMBOL, INPUT FORM, & CSS RESPONSIF

### 7.1 Portal Mahasiswa (Mobile-First + Desktop Sidebar)

#### Layout & Navigasi (`layout/presensi.blade.php`, `sidebar.blade.php`, `bottomNav.blade.php`, `mobile-ux.css`)
* **Desktop (`>= 768px`):** Sidebar kiri tetap (`w-64 bg-blue-900`, `.ux-sidebar`) menampilkan identitas mahasiswa (`nama_lengkap`, `labelAkademik()`) dan 6 menu: **Beranda** (`dashboard`), **Jadwal Kuliah** (`jadwal.index`), **Presensi Kamera** (`presensi.index`), **Riwayat** (`presensi.histori`), **Pengajuan Izin** (`pengajuan.index`), **Profil** (`profil`), serta tombol **Keluar** (`POST /logout`).
* **Mobile (`< 768px`):** Header gradien biru sticky (`.ux-mobile-header`) dan **App Bottom Menu** 5 item (`Beranda`, `Jadwal`, tombol bulat tengah **Kamera** ke `/presensi`, `Izin`, `Profil`). Pada halaman `/presensi` (`@section('hide_bottom_nav', true)`), bottom nav disembunyikan agar fokus ke kamera & peta.
* **Offline Listener (`layout/script.blade.php`):** Mendengarkan event `window.addEventListener('offline', ...)` dan menampilkan popup bila `Swal` tersedia, melengkapi toast online/offline di `base.js`.

#### A. Login Mahasiswa (`/`, `auth/login.blade.php`)
* Ilustrasi `assets/img/sample/photo/vector4.png`, input **NIM** (`name="nik"`, tombol clear input `.clear-input`), input **Kata Sandi** (`name="password"`), tombol **Masuk** (`POST /proseslogin`), serta link menuju **Portal Dosen** (`/dosen/login`).

#### B. Beranda Mahasiswa (`/dashboard`, `dashboard/dashboard.blade.php`)
* **Kolom Kiri:**
  * Kartu Profil Hero (`.ux-home-hero-card`): Foto profil (atau `avatar1.jpg`), nama lengkap, `labelAkademik()`, dan `NIM`.
  * Kartu Ringkasan Hari Ini: Jam digital real-time `#home-jam-digital` (`HH:MM:SS` diperbarui tiap 1 detik), tanggal format Indonesia, pill angkatan, jumlah sesi kuliah hari ini, dan **daftar Jadwal Kuliah Hari Ini** per mata kuliah dengan badge status (`Hadir`, `Terlambat`, `Akan Datang`, `Terlewat`) atau tombol langsung **`Presensi`** ke `/presensi?jadwal_id={id}`, serta link **`Jadwal Mingguan →`**.
  * Kartu Aksi Presensi Sesi: Jika ada `$sesiAktif` yang sedang buka & belum dipresensi, tampil tombol hijau besar **`Presensi Hadir Kuliah`**; jika tidak, tombol netral **`Buka Halaman Presensi`**.
* **Kolom Kanan:**
  * Kartu Rekap Bulan Ini (`grid-cols-2 sm:grid-cols-4`): 4 kartu ringkas (**Hadir** dalam sesi, **Terlambat** dalam sesi, **Izin** dalam hari, **Sakit** dalam hari) + link **`Ajukan Izin →`**.
  * Kartu Statistik Kehadiran: 3 *progress bar* (`Kehadiran Sesi` terhadap `$targetHariKerja` = jumlah sesi jadwal milik `(cohort, kelas)` dari awal bulan s/d hari ini, `Ketepatan Waktu <= +15 Menit`, dan `Izin / Sakit`).
  * Kartu Riwayat Presensi Bulan Ini: Daftar sesi yang sudah dihadiri bulan ini + link **`Lihat Semua →`** ke `/presensi/histori`.

#### C. Halaman Jadwal Kuliah Mingguan (`/jadwal`, `jadwal/index.blade.php`)
* Filter `minggu_ke` (otomatis default ke minggu berjalan jika ada, atau `minggu_ke` terbaru yang pernah diimpor) dan `tanggal` spesifik.
* Peringatan kuning jika `$mahasiswa->cohort` belum diatur Admin.
* Mengelompokkan sesi per tanggal (`Senin`–`Jum'at`) dengan badge `Hari Ini`, jam sesi, pertemuan ke-, nama MK, dosen pengampu, badge status waktu/kehadiran, dan tombol **`Presensi Sesi Ini`** ketika sesi sedang buka.

#### D. Halaman Form Presensi Kamera & GPS (`/presensi`, `presensi/create.blade.php`)
* **Pemilih Sesi:** Jika mahasiswa memiliki `> 1` sesi hari ini, tampil daftar tombol pemilih sesi di bagian atas; default otomatis memilih sesi yang sedang terbuka dan belum dipresensi (`?jadwal_id=...` dapat dipilih langsung).
* **4 Kondisi Tampilan:**
  1. Tidak ada jadwal hari ini (`!$jadwalTerpilih`) → kartu informasi kosong + tombol ke `/jadwal`.
  2. Sudah presensi pada sesi ini (`$sudahPresensiSesi`) → kartu konfirmasi hijau berisi jam presensi & status (`Tepat Waktu` / `Terlambat`).
  3. Di luar jam sesi (`!$bisaPresensiWaktu`) → kartu informasi jam buka (`jam_mulai - 15m`) hingga tutup (`jam_selesai`) & batas tepat waktu (`jam_mulai + 15m`).
  4. Sesi aktif (`$bisaPresensiWaktu && !$sudahPresensiSesi`):
     * Banner biru informasi sesi aktif (`Pertemuan`, `Mata Kuliah`, `Cohort/Kelas`, `Jam`, `Dosen`, `Batas tepat waktu`).
     * Alert GPS dinamis (`#alert-gps`, `#alert-diluar-radius`, `#alert-dalam-radius`).
     * **Panel 1 — Foto Selfie (`Webcam.js`):** Stream kamera `#camera-preview` (`360x270`), tombol **`Ambil Foto`** (berubah jadi peringatan kuning *"Ambil Foto (Di Luar Radius)"* jika GPS di luar radius), tombol **`Ulangi Foto`**, badge `#badge-status-foto`.
     * **Panel 2 — Lokasi Saat Ini (`Leaflet.js`):** Container `#map` (`h-72`), tombol **`Pusatkan Lokasi`** (`fitBounds` + `invalidateSize()` + re-trigger `getCurrentPosition`), marker biru titik kampus + lingkaran radius biru, marker hijau/merah posisi mahasiswa, bar jarak `#info-jarak-box`, dan kotak angka `Latitude`/`Longitude` (6 desimal).
     * **Checklist Real-Time & Submit:** 2 badge checklist (`Berada dalam radius lokasi` dan `Foto selfie sudah diambil`). Tombol **`Presensi Hadir Sekarang`** (`#btn-submit`) tetap `disabled` hingga `fotoSudahDiambil && dalamRadius`, lalu mencegah *double-submit* dengan menampilkan spinner *"Memproses..."* saat form dikirim ke `POST /presensi`.

#### E. Riwayat (`/presensi/histori`), Pengajuan (`/pengajuan`, `/pengajuan/create`), & Profil (`/profil`)
* **`presensi/histori`:** Filter `bulan` (`Presensi::daftarBulan()`) & `tahun` (tahun ini s/d `-3`), kartu per sesi menampilkan nama MK, tanggal format Indonesia (`l, d M Y`), jam presensi, jam sesi jadwal, dan badge `Hadir`/`Terlambat`.
* **`pengajuan` & `pengajuan/create`:** Daftar riwayat pengajuan (grid 2 kolom di desktop, badge `IZIN`/`SAKIT`/`CUTI` & `Disetujui`/`Menunggu`/`Ditolak`, tautan lampiran, kotak alasan penolakan) dan form tambah pengajuan (`jenis`, `tgl_mulai`, `tgl_selesai`, `keterangan` max 500, `lampiran` `jpg,jpeg,png,pdf` max `2048` KB).
* **`profil`:** Identitas `NIM`, `Cohort`, `Kelas`, `No. HP`, ringkasan Hadir/Terlambat bulan ini, aksi cepat (`Lihat Jadwal Kuliah`, `Lihat Riwayat Presensi`, `Riwayat Pengajuan Izin`), dan tombol **`Keluar dari Akun`**.

---

### 7.2 Panel Admin / Staff Prodi (Desktop Panel)

* **Login Admin (`/panel/login`):** Email + Password + checkbox `remember`, link cepat ke Login Mahasiswa & Portal Dosen.
* **Sidebar Admin (`layout/admin.blade.php`):** Menu Utama (**Dashboard**, **Data Mahasiswa**, **Data Dosen**, **Jadwal Kuliah**, **Monitoring Presensi**, **Rekap Bulanan**, **Izin & Sakit**) dan Pengaturan (**Lokasi Kampus**), plus tombol **Keluar**.
* **Dashboard (`/panel`):** 4 kartu statistik (**Total mahasiswa** + jumlah dosen, **Sesi kuliah hari ini**, **Sudah hadir**, **Terlambat**) serta tabel **Jadwal Kuliah Hari Ini** lengkap dengan tombol **`Import Jadwal PDF`**, **`Kelola Jadwal`**, dan **`Lihat Kehadiran`** per sesi.
* **Data Mahasiswa (`/panel/karyawan`):**
  * Pencarian `cari` (NIM/Nama) + filter `cohort` & `kelas` (`_null` untuk Gabungan), pagination **10 baris/halaman**.
  * Tombol **`Unduh Template Excel`** (`/panel/karyawan/template`), **`Import Excel/CSV`** (modal unggah file `.xlsx/.xls/.csv` max 5 MB, input `default_password` min 8 karakter opsional, checkbox `update_existing`), dan **`+ Tambah Mahasiswa`**.
  * Form Create/Edit: `nik` (NIM, readonly pada edit), `nama_lengkap`, `cohort` (`Cohort-4`..`Cohort-7`), `kelas` (`A`..`D` atau Gabungan/`null`), `no_hp`, `password` (`min:8`, `confirmed`, opsional saat edit).
* **Data Dosen (`/panel/dosen`):**
  * Pencarian berdasarkan `nidn_nip`, `nama_lengkap`, atau `alias_pdf`, pagination **10 baris/halaman**.
  * Form Create/Edit: `nidn_nip` (unique, dipakai login dosen), `nama_lengkap`, `gelar_atau_jabatan`, `alias_pdf` (kata kunci pencocokan PDF, pisahkan koma; default ke `nama_lengkap` bila kosong), `email` (opsional, unique), `no_hp`, `password` (`min:8`, `confirmed`, opsional saat edit).
* **Jadwal Kuliah & Import PDF (`/panel/jadwal`):**
  * Filter `minggu_ke`, `tanggal`, `cohort`, `kelas`, `dosen_id`, pagination **20 baris/halaman**.
  * **Import PDF (`/panel/jadwal/import`):** Unggah `.pdf` max 10 MB → disimpan ke `storage/app/public/uploads/jadwal_pdf/` → diurai ke layar **Pratinjau (`/panel/jadwal/import/preview`)**.
  * **Layar Pratinjau:** Menampilkan jumlah halaman & sesi terbaca, input global `minggu_ke`, `tahun_akademik`, checkbox `replace_existing` (mengganti jadwal lama pada Minggu & Cohort yang sama), tombol `Pilih / Batal Semua`, serta tabel editable tiap sesi (checkbox `include`, `tanggal`, `cohort`, `kelas`, `jam_mulai`, `jam_selesai`, `pertemuan_ke`, `mata_kuliah`, `dosen_pengampu`, multi-select `dosen_ids[]` yang sudah otomatis terpilih oleh parser).
  * **CRUD Manual (`/panel/jadwal/create` & `edit`):** Partial `_form.blade.php` dengan seluruh field di atas plus `buka_sebelum_menit` (default `15`) dan `toleransi_terlambat_menit` (default `15`).
* **Monitoring Presensi (`/panel/presensi`):**
  * Filter `tanggal`, `cohort`, `kelas`, dan dropdown `jadwal_id` (daftar sesi pada tanggal tsb).
  * Jika `jadwal_id` dipilih: menampilkan daftar hadir lengkap mahasiswa pada `(cohort, kelas)` sesi tsb (`Hadir`, `Terlambat (Xm)`, `Izin/Sakit/Cuti`, `Belum hadir`). Jika tidak: ringkasan harian seluruh mahasiswa terfilter (`paginate(15)`).
  * Tombol **Ekspor** dropdown (`Ekspor Excel (.xlsx)` & `Ekspor PDF (.pdf)` mempertahankan seluruh parameter filter).
* **Rekap Bulanan (`/panel/rekap`):**
  * Filter `bulan`, `tahun`, `cohort`, `kelas`.
  * 4 kartu total + tabel 8 kolom (`NIM`, `Nama Mahasiswa`, `Angkatan / Kelas`, `Sesi Wajib`, `Hadir`, `Terlambat`, `Izin/Sakit`, `Tidak Hadir`) + dropdown Ekspor Excel & PDF.
* **Izin & Sakit (`/panel/pengajuan-izin`):**
  * Filter `q` (NIM/Nama), `jenis`, `status`, `bulan`, `tahun`; 3 kartu ringkasan (1 query agregat); modal Tolak (`alasan_tolak` max 500) & tombol Setujui ulang.
* **Lokasi Kampus (`/panel/pengaturan`):**
  * Validasi `lat_kantor` (`-90..90`), `lng_kantor` (`-180..180`), `radius_maks` (`1..50000` meter), alert warning jika belum dikonfigurasi, dan panduan mengambil koordinat Google Maps.

---

### 7.3 Portal Dosen (Read-Only Monitoring)

* **Login Dosen (`/dosen/login`, `dosen/auth/login.blade.php`):** Login memakai **`nidn_nip` + `password`** + `remember`, aksen tema hijau *teal* (`#0f766e`).
* **Layout (`layout/dosen.blade.php`):** Sidebar menampilkan nama lengkap + gelar (`labelNama()`), `NIDN/NIP`, badge `Mode Read-Only · Jadwal diatur Admin Prodi`, dan tombol **Keluar** (`POST /dosen/logout`).
* **Dashboard Jadwal Mengajar (`/dosen`, `dosen/dashboard.blade.php`):**
  * Stat card `Total Sesi Mengajar` dan `Sesi Mengajar Hari Ini`.
  * Filter `minggu_ke`, `tanggal`, `cohort` (pagination 12/halaman).
  * Tabel daftar sesi kuliah yang terhubung ke akun dosen tsb beserta ringkasan `Hadir (hadir/total)`, `Terlambat`, `Izin / Belum`, dan tombol **`Pantau Kelas`**.
* **Detail Monitoring Kelas (`/dosen/jadwal/{jadwal}`, `dosen/jadwal/show.blade.php`):**
  * Pemeriksaan otorisasi ketat (`pastikanDosenPengampu()`): mengembalikan **403 Forbidden** jika dosen bukan pengampu sesi tsb.
  * 4 stat card (`Total Mahasiswa`, `Hadir (Total)`, `Terlambat`, `Izin / Belum Hadir`), tombol **`Ekspor Excel (.xlsx)`** & **`Ekspor PDF (.pdf)`**, serta daftar seluruh mahasiswa pada `(cohort, kelas)` dengan jam presensi, thumbnail foto selfie, tautan Google Maps, dan status (`Hadir Tepat Waktu`, `Terlambat (+N menit)`, `Izin/Sakit/Cuti (Disetujui Admin)`, `Belum Hadir`).

---

## 8. ALGORITMA KUNCI & BEDAH LOGIKA BACKEND

### 8.1 Parser PDF Jadwal Mingguan Berbasis Koordinat `(X, Y)`
Diimplementasikan di `App\Services\PdfJadwalParserService`:
1. **Ekstraksi Fragmen:** `parseFile()` membaca PDF via `Smalot\PdfParser\Parser` dan mengambil setiap fragmen teks beserta posisi `(x = tm[4], y = tm[5])` dari `$page->getDataTm()`, lalu meneruskannya ke `parsePages()` (dipisah agar dapat diuji unit secara deterministik).
2. **Metadata Halaman:** Regex `MINGGU\s*KE[-\s]*(\d+)` untuk `minggu_ke` dan `(20\d{2})[_\/-](20\d{2})` untuk `tahun_akademik`.
3. **Deteksi Kolom (`deteksiKolom`):**
   * Mencocokkan header `^Cohort\s*[-]?\s*(\d+)` dan sub-header `^KELAS\s+([A-D])\b` di bawahnya (`dY` `-5..40pt` dengan jarak `xCenter` terdekat).
   * Cohort tanpa sub-header `KELAS` (seperti `Cohort-5` & `Cohort-4`) menjadi kolom tunggal dengan `kelas = null`.
4. **Penjangkaran Batas Horizontal Kolom (`tentukanBatasKolom`):**
   * Awalnya batas kolom dihitung dari titik tengah (`midpoint`) antar `xCenter` header.
   * Karena teks header singkat (*KELAS A*) vs panjang (*Cohort-5 : 10 MK - 20 SKS*) dapat menggeser titik tengah, parser mengelompokkan posisi `X` fragmen jam (`^\d{1,2}[.:]\d{2}\s*[-–]`) menjadi cluster tepi kiri jam (`toleransi 12pt`). Setiap cluster jam yang berada di antara `xCenter[i-1]` dan `xCenter[i]` mengunci batas kiri kolom `i` (`tepiKiri = min($kandidat) - 4.0`).
5. **Pelacakan Tanggal Lintas Page Break:**
   * Mendeteksi banner tanggal Indonesia (`Senin - 30 November 2026`, `Selasa, 01 Desember 2026`, `Jum'at, 04 Desember 2026`, dst.).
   * Menyimpan `$activeSignature` (kombinasi `cohort:kelas` halaman) dan `$activeDate`. Jika banner tanggal berada di paling bawah halaman 1 sementara slot jamnya ada di atas halaman 2 dengan signature kolom yang sama, `$activeDate` diwariskan ke halaman 2. Jika signature sheet berubah (mis. halaman gabungan ke halaman khusus `Cohort-7`), `$activeDate` di-reset.
6. **Ekstraksi Slot Waktu & Blok Reguler (`ekstrakSlotWaktuKolom` & `ekstrakSesiKolom`):**
   * Mendukung format jam 1 baris (`08.00 - 09.40`) maupun 2 baris terbungkus akibat kolom sempit (`08.00 -` diikuti `09.40` di bawahnya dengan selisih `dY <= 25` & `|dx| <= 12`).
   * Membatasi ruang vertikal slot hingga slot berikutnya yang benar-benar berada di bawahnya (`yTop < slotTopY - 3.0`), banner tanggal, atau garis pembatas global (`ishoma`, `pembersihan`, `kaprodi informatika`, `bogor,`).
   * **Filter Blok Non-Kuliah (`harusDiabaikan`):** Mengabaikan teks kosong, angka halaman/timestamp, dan kata kunci: `ishoma`, `pembersihan`, `ibadah maghrib`, `ibadah isya`, `makan malam`, `diskusi umum`, `persiapan sidang`, `sempro`, `skripsi`, `panitia protokoler`, `peserta 200 orang`, `kaprodi informatika`, `bogor,`.
7. **Pemecahan Nama MK & Dosen (`parseTeksMataKuliah`):**
   * Ekstrak nomor pertemuan awal `^(\d{1,2})\.\s*(.+)$`.
   * Memecah mata kuliah dan dosen menggunakan pemisah **terakhir** `(?:\s+[-–]\s+|(?<=[A-Za-z0-9)])[-–]\s+)` sehingga mata kuliah bertanda hubung (contoh: `Dasar - Dasar Pemrograman Teori B`) tetap utuh sementara `Kalkulus I A- Penata III/c Nadiza` tetap terpecah rapi.
8. **Auto-Match Dosen & Deduplikasi:**
   * Memecah `dosen_pengampu` dengan `&` (untuk *team-teaching*) lalu mencocokkan setiap bagian melalui `Dosen::cocokDenganTeksPdf()`, yang menormalisasi teks dengan menghapus gelar/pangkat (`Dr`, `Ir`, `Prof`, `Penata`, `PPPK`, `Gol. X`, `Kolonel`, `Lettu`, dll.) lalu mencocokkan terhadap `alias_pdf` (dipisah koma) dan `nama_lengkap`.
   * Deduplikasi antar-sheet (mis. halaman gabungan 1–2 vs halaman per-cohort 3–10) berdasarkan kunci `tanggal|cohort|kelas|jam_mulai|strtolower(mata_kuliah)`.

### 8.2 Aturan Presensi Per Sesi Kuliah, Jendela Waktu, & Toleransi
Diimplementasikan di `App\Models\JadwalKuliah`, `App\Models\Presensi`, dan `App\Http\Controllers\PresensiController`:
* **Penapisan Jadwal Mahasiswa (`scopeUntukMahasiswa`):**
  * Mahasiswa hanya melihat jadwal di mana `jadwal.cohort === mahasiswa.cohort` DAN (`jadwal.kelas === mahasiswa.kelas` ATAU `jadwal.kelas IS NULL`). Jika `mahasiswa.cohort` kosong, tidak ada jadwal yang cocok.
* **Jendela Waktu Sesi:**
  * `waktuBukaPresensi()`: `mulaiCarbon()->subMinutes($buka_sebelum_menit)` (default **15 menit** sebelum `jam_mulai`).
  * `batasTepatWaktu()`: `mulaiCarbon()->addMinutes($toleransi_terlambat_menit)` (default **15 menit** setelah `jam_mulai`).
  * `waktuTutupPresensi()`: `selesaiCarbon()` (`tanggal + jam_selesai`).
  * Presensi diterima hanya bila `waktuBukaPresensi <= sekarang <= selesaiCarbon`.
* **Penentuan Keterlambatan (`Presensi::isTerlambat()` & `terlambatMenit()`):**
  * Jika `jadwal_kuliah_id` terisi, `jam_in` dibandingkan terhadap `$jadwal->batasTepatWaktu()->format('H:i:s')`.
  * Jika `jadwal_kuliah_id === null` (fallback kompatibilitas data lama), dibandingkan terhadap `Presensi::BATAS_TERLAMBAT` (`08:30:00`).
* **1x Presensi Hadir per Sesi:** `PresensiController::store()` memvalidasi kepemilikan sesi oleh `(cohort, kelas)` mahasiswa, jendela waktu, ketiadaan record ganda `(nik, jadwal_kuliah_id)`, radius Haversine kampus, dan strict base64 foto sebelum membuat 1 baris `Presensi`.

### 8.3 Formula Haversine Server-Side & Pengaturan Lokasi Kampus
Validasi jarak **wajib** dihitung ulang di `PresensiController::hitungHaversine()` (PHP, radius bumi `R = 6371000` meter, dibulatkan 2 desimal) menggunakan konfigurasi aktif dari tabel `pengaturan_kantor` (`PengaturanKantor::ambil()`). Konstanta deprecated `LAT_KANTOR = -6.200000`, `LNG_KANTOR = 106.816666`, dan `RADIUS_MAKS = 100` hanya dipakai sebagai fallback bila tabel DB belum dikonfigurasi. Jika `$jarak > $radiusMaks`, presensi ditolak di backend.

### 8.4 Penangkapan Foto Selfie (`Webcam.js`) & Strict Base64 Decode
1. Frontend mengambil snapshot `data:image/jpeg;base64,...` (`360x270`, kualitas `85`, mirror horizontal).
2. Backend memisahkan header via `explode(',', $request->foto)` dan menjalankan `base64_decode($fotoData[1], true)` (strict mode untuk menolak payload korup/kosong).
3. File disimpan ke `Storage::disk('public')` dengan nama unik per sesi:
   `uploads/absensi/{nim}-{Y-m-d}-s{jadwal_id}.jpg`
   sehingga foto selfie beberapa mata kuliah pada tanggal yang sama tidak pernah saling menimpa.

### 8.5 Import Daftar Mahasiswa Excel/CSV & Normalisasi Cohort/Kelas
Diimplementasikan di `App\Imports\MahasiswaImport` dan `App\Exports\MahasiswaTemplateExport`:
* Header yang didukung: `nim` (atau `nik`), `nama_lengkap` (atau `nama`), `cohort` (atau `angkatan`), `kelas`, `no_hp`, `password`.
* **Normalisasi Otomatis:** `"7"` / `"cohort 7"` / `"Cohort-7"` → `"Cohort-7"`; `"kelas a"` / `"a"` → `"A"`; kosong / `"-"` / `"umum"` / `"gabungan"` → `null`.
* **Password & Duplikat:** Jika kolom `password` kosong pada baris baru, memakai `$defaultPassword` dari form modal (wajib minimal 8 karakter). Bila NIM sudah ada dan `update_existing` tidak dicentang, baris dicatat ke `$errors` beserta nomor baris & alasannya.

### 8.6 Mesin Rekap Kehadiran & Integrasi Izin/Sakit
Diimplementasikan secara terpusat di `App\Services\RekapKehadiranService` (dipakai oleh `AdminPresensiController`, `AdminRekapController`, dan `DosenDashboardController`):
* **`daftarHadirSesi(JadwalKuliah $jadwal)`:** Menggabungkan daftar mahasiswa kelas (`mahasiswaKelasQuery()`), presensi pada `jadwal_kuliah_id` tersebut, dan `PengajuanIzin` berstatus `'disetujui'` yang rentangnya mencakup `$jadwal->tanggal` menjadi 4 status konsisten (`hadir`, `terlambat`, `izin`/`sakit`/`cuti`, `belum_hadir`) beserta ringkasan angka.
* **`rekapBulanan(int $bulan, int $tahun, ?string $cohort, ?string $kelas)`:** Menghitung per mahasiswa: `total_sesi` wajib pada bulan tsb, `jumlah_hadir`, `jumlah_tepat_waktu`, `jumlah_terlambat`, `jumlah_izin` (sesi terjadwal dalam rentang izin disetujui di luar sesi yang sudah dihadirkan), dan `jumlah_tidak_hadir`.

### 8.7 Deteksi Benturan Tanggal Pengajuan Izin
`PengajuanIzinController::store()` mengecek benturan interval tanggal aktif (`status != 'ditolak'`) milik mahasiswa yang sama:
$$\text{tgl\_mulai}_{\text{lama}} \le \text{tgl\_selesai}_{\text{baru}} \quad \land \quad \text{tgl\_selesai}_{\text{lama}} \ge \text{tgl\_mulai}_{\text{baru}}$$
Pengajuan baru tetap diizinkan pada tanggal yang pengajuan sebelumnya berstatus `'ditolak'`. Lampiran (`jpg,jpeg,png,pdf`, max 2 MB) disimpan di `storage/app/public/uploads/lampiran_izin/`.

### 8.8 Service Worker PWA & Strategi Keamanan Caching
`public/sw.js` dan `public/service-worker.js` mendefinisikan:
* `STATIC_ASSETS` (`Cache-First`): `/offline.html`, `/manifest.json`, `/assets/css/style.css`, `/assets/img/favicon.png`, `/assets/img/icon/192x192.png`, `/assets/img/icon/512x512.png`.
* `SENSITIVE_PATTERNS` (**Network-Only**, dilarang di-cache): `'/presensi'`, `'/dashboard'`, `'/jadwal'`, `'/dosen'`, `'/panel'`, `'/pengajuan'`, `'/storage'`, `'/storage/uploads'`, `'/proseslogin'`, `'/logout'`. Jika navigasi gagal (offline), mengembalikan `/offline.html`.
* `/assets/*` menggunakan strategi *Stale-While-Revalidate*.

### 8.9 Mesin Ekspor Laporan Excel & PDF
* **Excel (`maatwebsite/excel ^4.0`):** `MonitoringPresensiExport`, `RekapPresensiExport`, `DosenSesiPresensiExport`, dan `MahasiswaTemplateExport` memakai `FromCollection` / `FromArray`, `ShouldAutoSize`, `WithHeadings`, `WithMapping`.
* **PDF (`barryvdh/laravel-dompdf`):** `admin/presensi/pdf.blade.php`, `admin/rekap/pdf.blade.php`, dan `dosen/jadwal/pdf.blade.php`.

---

## 9. PENGUJIAN OTOMATIS (AUTOMATED TEST SUITE)

Seluruh pengujian berjalan pada SQLite in-memory (`phpunit.xml`) dengan perintah:
```powershell
php artisan test
```
Status terkini: **104/104 tests PASSED (509 assertions)** yang tersebar pada 15 berkas test:
* **Unit:**
  * `tests/Unit/PdfJadwalParserServiceTest.php`: Uji koordinat multi-cohort, page-break carry-forward, jam terbungkus 2 baris, tanda `-` di nama MK, *team-teaching* `&`, pengabaian blok non-kuliah, deduplikasi antar-sheet, serta parsing file PDF biner nyata hasil DomPDF.
  * `tests/Unit/ExampleTest.php`
* **Feature:**
  * `tests/Feature/AdminAuthenticationTest.php`: Login/logout admin & isolasi guard `karyawan`, idempotensi seeder.
  * `tests/Feature/AdminDashboardTest.php`: Statistik dashboard admin & akses kontrol.
  * `tests/Feature/AdminKaryawanTest.php`: CRUD mahasiswa (NIM, Cohort, Kelas), pencarian, pagination, XSS escaping, cascade delete.
  * `tests/Feature/AdminJadwalDosenImportTest.php`: CRUD dosen, unduh template & import Excel mahasiswa (`MahasiswaImport`), preview & publish jadwal PDF dengan mapping dosen.
  * `tests/Feature/AdminMonitoringPresensiTest.php`: Filter monitoring harian & filter spesifik per sesi `jadwal_id`.
  * `tests/Feature/AdminRekapTest.php`: Filter bulan/tahun, perhitungan hadir/terlambat, dan validasi parameter.
  * `tests/Feature/AdminExportPresensiTest.php`: Ekspor Excel & PDF monitoring serta rekap bulanan.
  * `tests/Feature/AdminPengajuanIzinTest.php`: Daftar, filter, tolak dengan alasan, setujui ulang izin.
  * `tests/Feature/AdminPengaturanTest.php`: Validasi koordinat/radius & pemakaian pengaturan DB saat presensi.
  * `tests/Feature/KaryawanFlowTest.php`: Alur auth mahasiswa, dashboard responsif, form kamera+peta, histori, Haversine, penolakan duplikat sesi & base64 korup.
  * `tests/Feature/MahasiswaJadwalPresensiTest.php`: Isolasi jadwal antar cohort/kelas, jendela waktu `-15m`..`jam_selesai`, toleransi telat `+15m`, 2 sesi berbeda dalam 1 hari dengan file selfie terpisah.
  * `tests/Feature/DosenPortalTest.php`: Login NIDN/NIP, isolasi logout guard `dosen`, proteksi `403` lintas dosen, akurasi 4 status hadir/terlambat/izin/belum hadir, ekspor Excel & PDF.
  * `tests/Feature/PengajuanIzinKaryawanTest.php`: Pengajuan izin, validasi lampiran, deteksi overlap tanggal.
  * `tests/Feature/PwaAssetsTest.php`: Validasi `manifest.json`, `sw.js`, `service-worker.js`, `offline.html`, dan 8 resolusi ikon PWA.
  * `tests/Feature/ExampleTest.php`: Respons root `/` & proxy HTTPS header (`X-Forwarded-Proto`).

---

## 10. PANDUAN INSTALASI LOKAL, DOCKER, & CHECKLIST PRODUKSI

### Setup Lokal (Laragon / PHP CLI)
```powershell
cd d:\laragon\www\presensigps
cp .env.example .env            # Sesuaikan DB_DATABASE=presensigps (MySQL)
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed             # Membuat admin@example.com (password sementara tercetak di terminal)
php artisan storage:link        # Wajib agar foto selfie & lampiran tampil di /storage
php artisan test                # Verifikasi seluruh test suite lulus
php artisan serve --port=8000
```

### Containerization (Docker — Opsional)
Tersedia `Dockerfile`, `docker-compose.yml` (service `app` PHP 8.4 + `db` MySQL 8.0 di port `3307`), dan `docker-setup.ps1`.

### Checklist Sebelum Go-Live Produksi
1. **Wajib HTTPS:** Akses Kamera (`Webcam.js`) dan HTML5 Geolocation diblokir browser pada origin `http://` selain `localhost`. Gunakan domain ber-SSL atau **Cloudflare Tunnel** (panduan di `TUTORIAL.md` Bagian 6).
2. **Konfigurasi Koordinat Kampus:** Login `/panel/login` → menu **Lokasi Kampus** (`/panel/pengaturan`) → isi Latitude, Longitude, dan Radius sebenarnya.
3. **Izin Tulis Storage:** Pastikan `storage/app/public/uploads/{absensi,lampiran_izin,jadwal_pdf}` writable dan symlink `public/storage` aktif.
4. **Kredensial & Debug:** Ubah password default `admin@example.com`, set `APP_DEBUG=false` di `.env`, dan isi data master Mahasiswa (NIM + Cohort + Kelas) serta Dosen (NIDN/NIP + `alias_pdf`) sebelum mengimpor jadwal mingguan PDF pertama.
