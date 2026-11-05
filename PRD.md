# PRD — Aplikasi Presensi GPS & Selfie (Clone Tutorial Adam Adifa)
Versi: 1.3 | Status: Pre-Deploy (Siap Uji Manual) | Terakhir diupdate: 2026-11-05

## 1. Overview
- **Product:** Aplikasi E-Presensi Karyawan Berbasis Web.
- **Target user:** Karyawan dan Administrator Perusahaan/Instansi.
- **Problem:** Sistem absensi manual atau fingerprint fisik yang rawan manipulasi (titip absen) dan menyulitkan pencatatan bagi karyawan lapangan (work from anywhere/dinas luar).
- **Value prop:** Memvalidasi kehadiran karyawan secara akurat melalui *face capture* (selfie) dan pembatasan radius lokasi (GPS/Geofencing) secara *real-time*.

## 2. Tech Stack
- **Backend:** Laravel 13 (Standar MVC)
- **Frontend:** Laravel Blade + Bootstrap 5 / Tabler UI (Tidak pakai Livewire, Inertia, React, atau Vue)
- **Database:** MySQL
- **Auth:** Multi-Auth Laravel (Guard `karyawan` untuk login NIK dan guard `web` untuk admin login email)
- **Library Tambahan:**
  - `webcam.js` (Untuk tangkapan foto selfie via browser) ✅ Terintegrasi
  - `leaflet.js` (Menampilkan peta mini + marker + radius circle) ✅ Terintegrasi
  - Geolocation API HTML5 (Mengambil Latitude & Longitude) ✅ Terintegrasi
  - `maatwebsite/excel ^4.0` (Ekspor Excel monitoring & rekap) ✅ Terintegrasi
  - `barryvdh/laravel-dompdf ^3.1` (Ekspor PDF monitoring & rekap) ✅ Terintegrasi
- **Storage:** Local Storage Laravel — `Storage::disk('public')`, path: `uploads/absensi/` & `uploads/lampiran_izin/` ✅ Aktif

## 3. Features

★ = MVP (wajib ada di Phase 1–2) | ☆ = Nice-to-have (Phase 3+)

**Auth & User**
- ★ Karyawan login menggunakan NIK dan password ✅ DONE
- ★ Karyawan logout ✅ DONE
- ★ Admin login menggunakan email dan password ✅ DONE
- ★ Admin logout dengan guard `web` ✅ DONE

**Modul Karyawan (Sisi User - Mobile First)**
- ★ Presensi masuk dengan selfie dan koordinat GPS ✅ DONE
- ★ Presensi pulang dengan selfie dan koordinat GPS ✅ DONE
- ★ Validasi radius menggunakan Haversine di backend ✅ DONE
- ★ Dashboard dan histori presensi dengan filter bulan/tahun ✅ DONE
- ☆ Pengajuan izin / sakit / cuti ✅ DONE

**Modul Administrator (Sisi Web - Desktop First)**
- ★ Dashboard statistik total karyawan, hadir hari ini, dan terlambat (> 08:30) ✅ DONE
- ★ CRUD master karyawan, pencarian nama/NIK, pagination, dan reset password ✅ DONE
- ★ Monitoring presensi harian dengan filter tanggal, foto selfie, jam, status, dan tautan peta ✅ DONE
- ★ Rekap presensi bulanan ✅ DONE
- ★ Pengaturan koordinat kantor dan radius melalui panel admin ✅ DONE
- ☆ Pengelolaan pengajuan izin/sakit karyawan (daftar, tolak dengan alasan, setujui) ✅ DONE
- ☆ Export laporan Excel/PDF (monitoring harian & rekap bulanan) ✅ DONE
- ☆ PWA (Progressive Web App: manifest, Service Worker offline fallback, cache-control data sensitif) ✅ DONE

## 4. Data Model

| Table | Kolom Kunci | Relasi |
| :--- | :--- | :--- |
| **karyawan** | `nik` (PK, string 20), `nama_lengkap`, `jabatan`, `no_hp`, `foto`, `password`, `remember_token` | hasMany → presensi, hasMany → pengajuan_izin |
| **presensi** | `id`, `nik` (FK→karyawan.nik), `tgl_presensi` (date), `jam_in`, `jam_out`, `foto_in`, `foto_out`, `lokasi_in`, `lokasi_out` | belongsTo → karyawan |
| **pengajuan_izin** | `id`, `nik` (FK→karyawan.nik), `tgl_mulai` (date), `tgl_selesai` (date), `jenis` (izin/sakit/cuti), `keterangan`, `lampiran`, `status` (disetujui/ditolak), `alasan_tolak` | belongsTo → karyawan |
| **pengaturan_kantor** | `id`, `lat_kantor`, `lng_kantor`, `radius_maks` | - |
| **users** | `id`, `name`, `email`, `password` (Tabel bawaan Laravel untuk Admin) | - |

**Constraint penting:**
- `UNIQUE(nik, tgl_presensi)` — satu karyawan hanya boleh punya satu record presensi per hari.
- Foreign key `presensi.nik → karyawan.nik` dengan `onDelete('cascade')`.
- Foreign key `pengajuan_izin.nik → karyawan.nik` dengan `onDelete('cascade')`.

## 5. Phases

| Phase | Nama | Status | Cakupan |
| :---: | :--- | :---: | :--- |
| **1** | Foundation | ✅ DONE | Setup project, UI User, Database Migrations, proses Login & Logout karyawan |
| **2** | Core MVP | ✅ DONE | View Form Presensi (Webcam.js + Leaflet + Geolocation), Engine GPS (Haversine PHP + JS), Simpan foto & koordinat ke DB, Logic INSERT/UPDATE |
| **3** | Dashboard & Histori | ✅ DONE | Dashboard karyawan (data real), Halaman histori presensi bulan berjalan, Update bottomNav |
| **4** | Admin Panel | ✅ DONE | Autentikasi, dashboard, CRUD karyawan, monitoring presensi harian, rekap bulanan, dan pengaturan lokasi kantor |
| **5** | Polish & Deploy | ⚠️ PRE-DEPLOY | Fitur Izin/Sakit/Cuti, Export Laporan Excel & PDF, PWA. Kode & tes selesai (88/88 passed), menunggu verifikasi hardware/deployment fisik. |

### Cakupan Admin yang Selesai
- Login admin tersedia di `/panel/login`; route dashboard dan pengelolaan admin dilindungi guard `web`.
- Dashboard harian menampilkan total karyawan, jumlah hadir, dan jumlah terlambat setelah pukul 08:30.
- CRUD karyawan tersedia di `/panel/karyawan`; NIK merupakan primary key string dan tidak dapat diubah setelah dibuat.
- Monitoring harian tersedia di `/panel/presensi`, termasuk filter tanggal, status hadir/belum hadir, foto masuk/pulang, dan tautan peta.
- Rekap bulanan tersedia di `/panel/rekap` dengan ekspor Excel dan PDF.
- Pengaturan kantor di `/panel/pengaturan` mengontrol validasi radius presensi secara real-time.
- Pengelolaan izin/sakit/cuti di `/panel/pengajuan-izin` dengan fitur penolakan disertai alasan dan persetujuan kembali.

### Daftar Pemeriksaan Sebelum Dinyatakan Siap Produksi
Aplikasi **belum boleh** ditandai 100% siap produksi sebelum checklist pra-deploy berikut divalidasi pada environment target:
1. **HTTPS (SSL/TLS):** Browser modern memblokir akses Kamera (Webcam.js) dan HTML5 Geolocation pada origin non-secure (HTTP selain localhost). Diperlukan sertifikat SSL aktif di production.
2. **Uji Perangkat Fisik (Mobile Device Test):** Pengujian kamera depan dan akurasi GPS smartphone di lapangan.
3. **Konfigurasi Koordinat Kantor:** Memastikan tabel `pengaturan_kantor` diisi latitude/longitude kantor sebenarnya dan radius yang realistis (misal 50–100 meter).
4. **Symlink & Hak Akses Storage:** Memastikan `php artisan storage:link` aktif serta folder `storage/app/public/uploads/{absensi,lampiran_izin}` memiliki izin tulis (writable) oleh web server (Nginx/Apache/PHP-FPM).
5. **Akun & Kredensial Produksi:** Mengganti password admin default dan mematikan `APP_DEBUG=true` di file `.env`.

## 6. Catatan Implementasi Penting

### Alur Presensi (sudah diimplementasi)
```
User buka /presensi
  → Controller cek DB: ada record hari ini?
      Tidak → mode MASUK
      Ya (jam_in ada, jam_out null) → mode PULANG
      Ya (jam_in & jam_out ada) → tampilkan "Selesai", block form

User di form:
  → Webcam.js stream kamera → user klik "Ambil Foto" → base64 masuk hidden input
  → Geolocation API → lat/lng masuk hidden input
  → Haversine (JS) hitung jarak → tampilkan alert radius
  → Tombol submit aktif HANYA jika: foto ✓ + GPS ✓ + dalam radius ✓

Submit POST /presensi
  → Validasi server-side
  → Haversine (PHP) validasi ulang jarak (tidak percaya JS)
  → Jika di luar radius → redirect back + error
  → Decode base64 → simpan file ke storage/app/public/uploads/absensi/
  → INSERT jam_in (masuk) atau UPDATE jam_out (pulang)
  → Redirect dashboard + flash success
```

### Konfigurasi yang Perlu Disesuaikan
- **Koordinat Kantor:** Ubah konstanta di `PresensiController.php`:
  ```php
  const LAT_KANTOR  = -6.200000;  // ← Ganti dengan Lat kantor asli
  const LNG_KANTOR  = 106.816666; // ← Ganti dengan Lng kantor asli
  const RADIUS_MAKS = 100;        // ← Radius dalam meter
  ```