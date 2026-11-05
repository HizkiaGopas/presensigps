# CONTEXT — Aplikasi Presensi GPS & Selfie

## Project Summary
- **Nama:** E-Presensi Berbasis GPS & Foto Selfie
- **Stack:** Laravel 13 + Blade/Bootstrap 5 + MySQL + Webcam.js
- **Tujuan:** Membangun ulang sistem presensi dari tutorial Adam Adifa dengan kode yang lebih bersih, menghindari pengulangan, dan mempercepat fase *live-coding* yang memakan waktu di video.

## Status Saat Ini
- **Phase aktif:** Phase 5 (Polish & Deploy) — ✅ SELESAI SELURUHNYA
- **Sudah selesai (DONE):**
  - Setup UI Dashboard & Layout untuk Karyawan (Mobile View).
  - Migrasi Database (`karyawan` dan `presensi`) — **sudah di-migrate ke DB**.
  - Fitur Login Karyawan (menggunakan `Auth::guard('karyawan')`).
  - Fitur Logout Karyawan (session invalidate + CSRF regenerate).
  - Form Presensi (`presensi/create.blade.php`) + Webcam.js + Geolocation + Leaflet.js.
  - `PresensiController.php` (`index`, `store`, `hitungHaversine`).
  - `Model/Presensi.php` & `Model/Karyawan.php`.
  - Storage link & direktori upload absensi.
  - **[PHASE 3 SELESAI] Dashboard & Histori Karyawan:**
    - `DashboardController.php`: Query real presensi hari ini & rekap bulanan (hadir, terlambat).
    - `dashboard/dashboard.blade.php`: Tampilan dinamis data karyawan, status absen hari ini, rekap bulanan, chart dinamis, dan riwayat presensi bulan ini.
    - `presensi/histori.blade.php`: Halaman riwayat presensi mobile-first dengan filter bulan & tahun.
    - `PresensiController.php`: Method `histori()` query presensi bulanan.
    - `routes/web.php`: Route `presensi.histori` terproteksi `middleware('auth:karyawan')`.
    - `layout/bottomNav.blade.php`: Navigasi aktif & link route dinamis (`dashboard`, `presensi.histori`, `presensi.index`).
  - **[PHASE 4 SELESAI] Admin Panel:**
    - Login/logout administrator dengan guard `web`, pembatasan percobaan login, dan akun admin awal melalui seeder.
    - Layout desktop admin serta dashboard statistik total karyawan, hadir hari ini, dan terlambat setelah 08:30.
    - CRUD master data karyawan dengan pencarian, pagination, validasi, dan reset password.
    - Monitoring presensi harian dengan filter tanggal, jam dan foto selfie masuk/pulang, status hadir, serta tautan peta.
    - **Rekap presensi bulanan** (`/panel/rekap`): filter bulan/tahun, ringkasan per karyawan (jumlah hadir & terlambat). Tidak mengklaim "tidak hadir" — tidak ada data hari kerja/jadwal.
    - **Pengaturan lokasi kantor** (`/panel/pengaturan`): simpan lat/lng/radius ke tabel `pengaturan_kantor`, langsung dipakai `PresensiController` untuk validasi Haversine backend. Alert ditampilkan jika belum dikonfigurasi.
  - **[PHASE 5 SELESAI] Polish & Deploy:**
    - **Pengajuan Izin/Sakit/Cuti Karyawan** (`/pengajuan`):
      - Model `PengajuanIzin.php` + migrasi `pengajuan_izin` (tabel terpisah, FK ke `karyawan.nik`, status auto-approved).
      - `PengajuanIzinController.php`: `index`, `create`, `store` — karyawan hanya bisa melihat pengajuan miliknya.
      - `AdminPengajuanIzinController.php`: `index`, `tolak`, `setujui` — panel admin dengan modal alasan tolak.
      - Form pengajuan: jenis (izin/sakit/cuti), tgl_mulai, tgl_selesai, keterangan, lampiran opsional (JPG/PNG/PDF max 2MB).
      - Lampiran disimpan di `storage/app/public/uploads/lampiran_izin/`.
    - **Ekspor Laporan Excel & PDF:**
      - `AdminRekapController.php`: `exportExcel`, `exportPdf` — rekap bulanan per karyawan.
      - `AdminPresensiController.php`: `exportExcel`, `exportPdf` — monitoring harian.
      - `app/Exports/RekapPresensiExport.php` + `MonitoringPresensiExport.php` (menggunakan `maatwebsite/excel ^4.0`).
      - View PDF: `admin/rekap/pdf.blade.php` + `admin/presensi/pdf.blade.php` (menggunakan `barryvdh/laravel-dompdf ^3.1`).
    - **PWA (Progressive Web App):**
      - `public/manifest.json`: name, icons, theme_color, display standalone.
      - `public/sw.js`: Service Worker — cache statis shell app, network-only untuk path sensitif (presensi/selfie/panel/pengajuan), fallback `/offline.html`.
      - `public/offline.html`: Halaman offline yang ditampilkan ketika jaringan putus.
      - Registrasi SW di `resources/views/layout/script.blade.php`.
- **Semua migration sudah dijalankan:** 7 migration, semua status `Ran`.
- **78/78 tests PASSED, 284 assertions** (SQLite in-memory).

## Struktur Folder (Relevan saat ini)
```
[nama-project]/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php                  ✅ Login + Logout karyawan
│   │   │   ├── DashboardController.php             ✅ Data real DB hari ini & rekap
│   │   │   ├── AdminDashboardController.php        ✅ Statistik dashboard admin
│   │   │   ├── KaryawanController.php              ✅ CRUD master karyawan admin
│   │   │   ├── AdminPresensiController.php         ✅ Monitoring + exportExcel + exportPdf
│   │   │   ├── AdminRekapController.php            ✅ Rekap bulanan + exportExcel + exportPdf
│   │   │   ├── AdminPengaturanController.php       ✅ Pengaturan lokasi kantor
│   │   │   ├── AdminPengajuanIzinController.php    ✅ Panel admin: index, tolak, setujui
│   │   │   ├── PengajuanIzinController.php         ✅ Karyawan: index, create, store
│   │   │   └── PresensiController.php              ✅ index() + store() + histori()
│   ├── Exports/
│   │   ├── RekapPresensiExport.php                 ✅ Excel rekap bulanan (maatwebsite)
│   │   └── MonitoringPresensiExport.php            ✅ Excel monitoring harian (maatwebsite)
│   ├── Models/
│   │   ├── Karyawan.php                            ✅ PK: nik, Authenticatable, relasi pengajuan
│   │   ├── Presensi.php                            ✅ fillable, cast, relasi
│   │   ├── PengaturanKantor.php                    ✅ Koordinat & radius kantor
│   │   └── PengajuanIzin.php                       ✅ Izin/Sakit/Cuti, status, lampiran
├── resources/
│   └── views/
│       ├── presensi/
│       │   ├── create.blade.php                    ✅ Form Kamera + Map + GPS
│       │   └── histori.blade.php                   ✅ Riwayat + Filter Bulan & Tahun
│       ├── pengajuan/
│       │   ├── index.blade.php                     ✅ Daftar pengajuan karyawan
│       │   └── create.blade.php                    ✅ Form pengajuan izin/sakit/cuti
│       ├── dashboard/
│       │   └── dashboard.blade.php                 ✅ Data real DB + Chart Dinamis
│       ├── layout/
│       │   ├── presensi.blade.php                  ✅ @stack('styles'/'scripts') support
│       │   ├── admin.blade.php                     ✅ Layout admin + nav Izin & Sakit
│       │   ├── bottomNav.blade.php                 ✅ Link Izin aktif dinamis
│       │   └── script.blade.php                    ✅ SW registration + offline listener
│       └── admin/
│           ├── dashboard.blade.php                 ✅ Statistik presensi admin
│           ├── presensi/
│           │   ├── index.blade.php                 ✅ Monitoring + tombol ekspor
│           │   └── pdf.blade.php                   ✅ Template PDF monitoring harian
│           ├── rekap/
│           │   ├── index.blade.php                 ✅ Rekap bulanan + tombol ekspor
│           │   └── pdf.blade.php                   ✅ Template PDF rekap bulanan
│           ├── pengajuan/
│           │   └── index.blade.php                 ✅ Panel admin: daftar + modal tolak
│           ├── pengaturan/
│           │   └── edit.blade.php                  ✅ Form pengaturan lokasi kantor
│           └── karyawan/
│               ├── index.blade.php                 ✅ Daftar, pencarian, pagination
│               ├── create.blade.php                ✅ Form tambah karyawan
│               └── edit.blade.php                  ✅ Form edit dan reset password
├── database/
│   └── migrations/
│       ├── ..._create_users_table.php                               ✅ Migrated
│       ├── 2024_01_01_000010_create_karyawan_table.php              ✅ Migrated
│       ├── 2024_01_01_000011_create_presensi_table.php              ✅ Migrated
│       ├── 2026_11_03_000001_create_pengaturan_kantor_table.php     ✅ Migrated
│       └── 2026_11_04_000001_create_pengajuan_izin_table.php        ✅ Migrated
├── tests/
│   └── Feature/
│       ├── PengajuanIzinKaryawanTest.php           ✅ 8 tests passed
│       ├── AdminPengajuanIzinTest.php              ✅ 5 tests passed
│       ├── AdminExportPresensiTest.php             ✅ 7 tests passed
│       └── PwaAssetsTest.php                       ✅ 4 tests passed
├── routes/
│   └── web.php                                      ✅ Routes pengajuan + ekspor
├── storage/
│   ├── app/public/uploads/absensi/                  ✅ Folder foto selfie
│   └── app/public/uploads/lampiran_izin/            ✅ Folder lampiran pengajuan
├── public/
│   ├── storage/                                     ✅ Symlink aktif
│   ├── manifest.json                                ✅ PWA manifest
│   ├── sw.js                                        ✅ Service Worker
│   └── offline.html                                 ✅ Halaman offline fallback
├── PRD.md
└── CONTEXT.md
```

## Keputusan Teknis Penting
- **Authentication:** Aplikasi ini menggunakan Multi-Auth. Karyawan login menggunakan NIK, diverifikasi menggunakan custom guard bernama `karyawan`.
- **Primary Key Karyawan:** Menggunakan `nik` (String, max 20 char), bukan `id` auto-increment.
- **Penyimpanan Foto:** Foto selfie ditangkap dari browser dalam bentuk `Base64` URI oleh `Webcam.js`. Di backend, string base64 di-*decode* menggunakan `base64_decode()`, diubah menjadi file `.jpg`, dan disimpan menggunakan `Storage::disk('public')->put()`. Format nama file: `nik-YYYY-MM-DD-in/out.jpg`. Path tersimpan di DB, bisa diakses via `/storage/uploads/absensi/`.
- **Validasi Jarak:** Radius absensi dihitung di sisi **backend (PHP)** menggunakan `hitungHaversine()` di `PresensiController`. Frontend juga menghitung (JS) hanya untuk UX preview, bukan untuk validasi asli.
- **Logika Insert/Update:** Cek `Presensi::where('nik')->whereDate('tgl_presensi', today())->first()`. Jika null → INSERT (jam_in). Jika ada & jam_out null → UPDATE (jam_out). Jika sudah keduanya → tolak.
- **Koordinat Kantor:** Disimpan di tabel `pengaturan_kantor` (model `PengaturanKantor`), dikelola via panel admin `/panel/pengaturan`. `PresensiController` membaca dari DB terlebih dahulu; jika belum dikonfigurasi, fallback ke konstanta placeholder. **Konstanta di `PresensiController` harus tetap ada sebagai fallback dan tidak dipakai sebagai koordinat produksi.**
- **PDO MySQL:** Ekstensi `pdo_mysql` dan `mysqli` telah diaktifkan di `C:\php 8.4.10\php.ini`.

## Konvensi Kode
- **Naming Database:** `snake_case` (nama tabel tunggal bahasa Indonesia seperti `karyawan`, `presensi`).
- **Bahasa:** Variabel, kolom DB, dan penamaan fungsi standar menggunakan Bahasa Indonesia (sesuai tutorial aslinya).
- **Pengkondisian Presensi:** 3 state — *Absen Masuk* (INSERT), *Absen Pulang* (UPDATE), *Selesai* (block form).
- **Migration Safety:** Semua migration menggunakan `Schema::hasTable()` check agar aman dijalankan pada DB yang sudah punya tabel.

## Instruksi untuk AI
- **Phase 5 SELESAI** — Semua fitur Polish & Deploy sudah diimplementasikan dan diverifikasi.
- Jangan ubah *tech stack* (jangan gunakan Livewire, Inertia, atau Vue/React). Tetap gunakan Vanilla JS / jQuery di dalam file `.blade.php`.
- Saat memodifikasi `DashboardController`, pastikan query presensi menggunakan `Auth::guard('karyawan')` bukan `Auth::user()`.
- Rute karyawan tetap dilindungi `auth:karyawan`; rute admin menggunakan `auth:web`.
- Koordinat kantor dikelola melalui panel admin — **jangan hardcode** koordinat baru.
- Primary key karyawan adalah `nik` (string, max 20) — bukan `id` auto-increment.
- Library tambahan yang sudah terinstall: `maatwebsite/excel ^4.0`, `barryvdh/laravel-dompdf ^3.1`.
- Test dijalankan dengan `php artisan test` (harus `BypassSandbox: true` di sandbox, menggunakan SQLite in-memory).
