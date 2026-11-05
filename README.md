<h1 align="center">
  📍 E-Presensi GPS & Selfie
</h1>

<p align="center">
  Aplikasi absensi karyawan berbasis web yang memvalidasi kehadiran melalui <strong>foto selfie</strong> dan <strong>verifikasi lokasi GPS</strong> secara <em>real-time</em>.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/PHP-8.4+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap">
  <img src="https://img.shields.io/badge/Status-Active-brightgreen?style=for-the-badge" alt="Status">
</p>

---

## 📖 Tentang Proyek

**E-Presensi GPS & Selfie** adalah sistem absensi digital yang menggantikan metode manual dan fingerprint fisik yang rawan manipulasi (*titip absen*). Sistem ini memastikan karyawan benar-benar hadir di lokasi kerja dengan dua lapisan validasi:

1. **📸 Foto Selfie** — Karyawan mengambil foto diri menggunakan kamera browser saat absen.
2. **📍 Verifikasi GPS** — Koordinat lokasi divalidasi menggunakan **Formula Haversine** di backend PHP untuk memastikan karyawan berada dalam radius yang ditentukan dari kantor.

> Proyek ini diadaptasi dan dikembangkan dari tutorial YouTube **Adam Adifa** (111 video), dengan arsitektur yang lebih bersih dan proses development yang dipercepat.

---

## ✨ Fitur Utama

### 👷 Modul Karyawan (Mobile-First)
- ✅ Login menggunakan NIK & Password
- ✅ Presensi **Masuk** — Selfie + GPS + validasi radius
- ✅ Presensi **Pulang** — Selfie + GPS + validasi radius
- ✅ Deteksi otomatis mode (Masuk / Pulang / Selesai)
- ✅ Peta mini real-time (posisi karyawan & radius kantor)
- ✅ Dashboard dan riwayat presensi dengan filter bulan/tahun
- 📋 Pengajuan Izin / Sakit *(coming soon)*

### 🛡️ Modul Administrator (Desktop)
- ✅ Login admin melalui email di `/panel/login`
- ✅ Dashboard statistik harian: total karyawan, hadir, dan terlambat setelah 08:30
- ✅ CRUD karyawan, pencarian nama/NIK, pagination, serta reset password
- ✅ Monitoring presensi harian dengan filter tanggal, jam, foto selfie, dan tautan peta
- 🔄 Rekap presensi bulanan *(belum tersedia)*
- 📋 Pengaturan koordinat kantor/radius dan export Excel/PDF *(belum tersedia)*

> Statistik izin/sakit belum ditampilkan karena alur pengajuan izin/sakit belum diimplementasikan. Penghapusan karyawan juga menghapus seluruh riwayat presensi terkait.

---

## 🛠️ Tech Stack

| Layer | Teknologi |
|-------|-----------|
| **Backend** | PHP 8.4, Laravel 13 (MVC) |
| **Frontend** | Laravel Blade, Bootstrap 5, Vanilla JS |
| **Database** | MySQL 8 |
| **Autentikasi** | Custom Multi-Auth Guard (`karyawan` & `web`) |
| **Kamera** | [Webcam.js](https://github.com/jhuckaby/webcamjs) |
| **Peta** | [Leaflet.js](https://leafletjs.com/) + OpenStreetMap |
| **Geolokasi** | HTML5 Geolocation API |
| **Storage** | Laravel Local Storage (`Storage::disk('public')`) |

---

## 📂 Struktur Direktori Penting

```
presensigps/
├── app/
│   ├── Http/Controllers/
│   │   ├── AuthController.php           # Autentikasi karyawan & admin
│   │   ├── DashboardController.php      # Dashboard karyawan
│   │   ├── AdminDashboardController.php # Dashboard admin
│   │   ├── KaryawanController.php       # CRUD karyawan admin
│   │   ├── AdminPresensiController.php  # Monitoring presensi admin
│   │   └── PresensiController.php       # Presensi + histori + Haversine
│   └── Models/
│       ├── Karyawan.php              # Model karyawan (PK: nik)
│       └── Presensi.php              # Model data presensi
├── resources/views/
│   ├── auth/                         # Login karyawan & admin
│   ├── admin/                        # Dashboard, CRUD, monitoring admin
│   ├── dashboard/                    # Dashboard karyawan
│   ├── presensi/
│   │   ├── create.blade.php          # Form kamera & GPS
│   │   └── histori.blade.php         # Histori karyawan
│   └── layout/                       # Layout karyawan & admin
├── database/migrations/              # Skema tabel DB
├── routes/web.php                    # Definisi route
└── storage/app/public/uploads/
    └── absensi/                      # Penyimpanan foto selfie
```

---

## ⚙️ Instalasi & Setup

### Prasyarat
- PHP >= 8.3 (dengan ekstensi `pdo_mysql`, `mysqli`, `fileinfo`)
- Composer
- MySQL / MariaDB
- Laragon / XAMPP / MAMP (atau server sejenis)

### Langkah Instalasi

**1. Clone repositori**
```bash
git clone https://github.com/HizkiaGopas/presensigps.git
cd presensigps
```

**2. Install dependensi PHP**
```bash
composer install
```

**3. Konfigurasi environment**
```bash
cp .env.example .env
php artisan key:generate
```

Edit file `.env` dan sesuaikan konfigurasi database:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=presensigps
DB_USERNAME=root
DB_PASSWORD=
```

**4. Jalankan migrasi database**
```bash
php artisan migrate
```

**5. Buat storage symbolic link**
```bash
php artisan storage:link
```

**6. Seed akun admin awal**
```bash
php artisan db:seed
```

Seeder membuat `admin@example.com` dengan password acak satu kali dan menampilkannya di output terminal saat akun baru dibuat. Simpan password tersebut dengan aman. Seeder yang dijalankan ulang tidak mereset password yang sudah ada.

Buka halaman login admin di `http://localhost:8000/panel/login`.

**7. Konfigurasi koordinat kantor**

Buka `app/Http/Controllers/PresensiController.php` dan ubah konstanta:
```php
const LAT_KANTOR  = -6.200000;  // ← Latitude kantor Anda
const LNG_KANTOR  = 106.816666; // ← Longitude kantor Anda
const RADIUS_MAKS = 100;        // ← Radius absensi (meter)
```

> 💡 **Cara mendapatkan koordinat:** Buka [Google Maps](https://maps.google.com), klik kanan pada lokasi kantor → *"What's here?"*

**8. Jalankan server development**
```bash
php artisan serve
```

Buka `http://localhost:8000` di browser.

---

## 🗄️ Skema Database

### Tabel `karyawan`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `nik` | varchar(20) | **Primary Key** |
| `nama_lengkap` | varchar(100) | |
| `jabatan` | varchar(100) | nullable |
| `no_hp` | varchar(20) | nullable |
| `foto` | varchar(255) | Path foto profil |
| `password` | varchar(255) | Bcrypt hash |

### Tabel `presensi`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id` | bigint | Auto increment |
| `nik` | varchar(20) | FK → karyawan.nik |
| `tgl_presensi` | date | Index utama query |
| `jam_in` | time | Jam absen masuk |
| `foto_in` | varchar(255) | Path foto masuk |
| `lokasi_in` | varchar(255) | Format: `lat,lng` |
| `jam_out` | time | Jam absen pulang |
| `foto_out` | varchar(255) | Path foto pulang |
| `lokasi_out` | varchar(255) | Format: `lat,lng` |

> **Constraint:** `UNIQUE(nik, tgl_presensi)` — satu karyawan satu record per hari.

---

## 🧮 Algoritma Haversine

Validasi jarak menggunakan **Haversine Formula** yang dihitung di sisi **backend (PHP)** — tidak mengandalkan data dari browser untuk mencegah manipulasi:

```php
// Selisih sudut dalam radian
$deltaPhi    = deg2rad($lat2 - $lat1);
$deltaLambda = deg2rad($lng2 - $lng1);

// Komponen haversine
$a = sin($deltaPhi / 2) * sin($deltaPhi / 2)
   + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
   * sin($deltaLambda / 2) * sin($deltaLambda / 2);

// Jarak busur & jarak meter
$c = 2 * atan2(sqrt($a), sqrt(1 - $a));
$d = 6371000 * $c; // Radius bumi = 6.371.000 meter
```

---

## 🔐 Autentikasi & Route

Aplikasi menggunakan **Multi-Auth**:

| Guard | Pengguna | Login Via | Tabel |
|-------|----------|-----------|-------|
| `karyawan` | Karyawan | NIK + Password | `karyawan` |
| `web` | Administrator | Email + Password | `users` |

Route karyawan memakai `auth:karyawan` dan route panel admin memakai `auth:web`. Panel admin mencakup:
```php
Route::prefix('panel')->middleware('auth:web')->group(function () {
    // ...
});
```

Route penting admin:
- `/panel/login` — login admin
- `/panel` — dashboard
- `/panel/karyawan` — CRUD data karyawan
- `/panel/presensi` — monitoring presensi harian

---

## 🗺️ Roadmap

- [x] **Phase 1** — Foundation (Auth, UI, Database)
- [x] **Phase 2** — Core MVP (GPS, Selfie, Haversine, Storage)
- [x] **Phase 3** — Dashboard & Histori Karyawan
- [~] **Phase 4** — Admin Panel (Auth, Dashboard, CRUD, Monitoring harian selesai; rekap bulanan dan pengaturan lokasi berikutnya)
- [ ] **Phase 5** — Polish & Deploy (PWA, Export Excel)

---

## 📜 Lisensi

Proyek ini dibuat untuk keperluan edukasi dan pengembangan portofolio.
Terinspirasi dari tutorial [Adam Adifa](https://www.youtube.com/@AdamAdifa) di YouTube.

---

<p align="center">
  Dibuat dengan ❤️ menggunakan <a href="https://laravel.com">Laravel</a>
</p>
