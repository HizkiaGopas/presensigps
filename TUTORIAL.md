# Panduan Penggunaan & Tutorial — E-Presensi GPS & Selfie

Dokumen panduan ini menjelaskan langkah demi langkah cara mengelola pengguna, akun administrator, konfigurasi radius kantor, serta operasional fitur presensi dan laporan.

---

## 📌 Daftar Isi
1. [Akses Sistem & Tautan Cepat](#1-akses-sistem--tautan-cepat)
2. [Tutorial 1: Menambah User (Karyawan)](#2-tutorial-1-menambah-user-karyawan)
3. [Tutorial 2: Membuat & Mengelola Akun Admin](#3-tutorial-2-membuat--mengelola-akun-admin)
4. [Tutorial 3: Mengganti Lokasi & Radius Kantor](#4-tutorial-3-mengganti-lokasi--radius-kantor)
5. [Tutorial 4: Panduan Fitur Operasional Lainnya](#5-tutorial-4-panduan-fitur-operasional-lainnya)
   - [4.1 Alur Presensi Karyawan (Masuk & Pulang)](#41-alur-presensi-karyawan-masuk--pulang)
   - [4.2 Pengajuan & Verifikasi Izin / Sakit / Cuti](#42-pengajuan--verifikasi-izin--sakit--cuti)
   - [4.3 Ekspor Laporan Presensi (Excel & PDF)](#43-ekspor-laporan-presensi-excel--pdf)
   - [4.4 Persiapan Server & File Storage](#44-persiapan-server--file-storage)
   - [4.5 PWA (Install Aplikasi di Smartphone)](#45-pwa-install-aplikasi-di-smartphone)
6. [Tutorial 5: Menjadikan Laptop sebagai Server dengan Cloudflare Tunnel](#6-tutorial-5-menjadikan-laptop-sebagai-server-dengan-cloudflare-tunnel)

---

## 1. Akses Sistem & Tautan Cepat

Aplikasi ini menggunakan sistem **Multi-Authentication** dengan dua portal terpisah:

| Portal | Guard | URL | Kredensial Login |
| :--- | :--- | :--- | :--- |
| **Karyawan (Mobile View)** | `karyawan` | `/` atau `/dashboard` | **NIK** & **Password** |
| **Panel Administrator (Desktop)** | `web` | `/panel/login` | **Email** & **Password** |

---

## 2. Tutorial 1: Menambah User (Karyawan)

Karyawan adalah pengguna yang melakukan absensi masuk, absensi pulang, dan pengajuan izin/sakit melalui antarmuka mobile.

### Cara A: Melalui Panel Administrator (UI)

1. Buka browser dan login ke portal admin di: `http://localhost/panel/login` (atau domain yang aktif).
2. Di sidebar menu utama, klik menu **Data Karyawan** (URL: `/panel/karyawan`).
3. Klik tombol **+ Tambah Karyawan** di sudut kanan atas.
4. Isi formulir pendaftaran:
   - **NIK (Nomor Induk Karyawan):** Masukkan string unik (maksimal 20 karakter). *Catatan: NIK adalah primary key dan tidak dapat diubah setelah dibuat.*
   - **Nama Lengkap:** Nama karyawan (maks. 100 karakter).
   - **Jabatan:** Posisi/divisi karyawan (contoh: *Staff IT, Operasional, Marketing*).
   - **No. HP:** Nomor WhatsApp/telepon yang dapat dihubungi.
   - **Password:** Minimal 8 karakter.
   - **Konfirmasi Password:** Ulangi password yang sama.
5. Klik tombol **Simpan Data**.
6. Karyawan yang baru ditambahkan langsung dapat login di halaman utama menggunakan NIK dan password tersebut.

### Cara B: Melalui Terminal (Tinker / Seeder)

Jika Anda ingin menambahkan akun karyawan secara instan melalui command line:

```bash
php artisan tinker
```
Lalu jalankan kode berikut:
```php
App\Models\Karyawan::create([
    'nik' => '20240001',
    'nama_lengkap' => 'Budi Santoso',
    'jabatan' => 'Staff IT',
    'no_hp' => '081234567890',
    'password' => 'password123', // Otomatis di-hash oleh model
]);
```
Ketik `exit` untuk keluar dari tinker.

---

## 3. Tutorial 2: Membuat & Mengelola Akun Admin

Administrator mengelola data master, lokasi kantor, approval izin, monitoring harian, dan ekspor laporan.

### Cara A: Membuat Akun Admin Baru via Tinker

Untuk menambahkan administrator baru tanpa antarmuka registrasi publik:

1. Buka terminal proyek:
   ```bash
   php artisan tinker
   ```
2. Jalankan perintah pembuatan admin:
   ```php
   App\Models\User::create([
       'name' => 'Admin Utama',
       'email' => 'admin@kantor.com',
       'password' => 'admin12345', // Otomatis di-hash oleh model
   ]);
   ```
3. Keluar dari tinker:
   ```php
   exit
   ```
4. Buka `/panel/login` dan masuk dengan email `admin@kantor.com` dan password `admin12345`.

### Cara B: Reset Password Admin yang Lupa

Jika Anda lupa password admin:

1. Buka terminal:
   ```bash
   php artisan tinker
   ```
2. Cari dan ubah password:
   ```php
   $admin = App\Models\User::where('email', 'admin@example.com')->first();
   $admin->password = 'password_baru123';
   $admin->save();
   exit
   ```

### Cara C: Menggunakan Seeder Default

Proyek ini menyediakan seeder admin bawaan. Jalankan:
```bash
php artisan db:seed
```
Jika akun `admin@example.com` belum ada, seeder akan membuatnya dan menampilkan password sementara di layar terminal.

---

## 4. Tutorial 3: Mengganti Lokasi & Radius Kantor

Sistem presensi menggunakan rumus **Haversine** di sisi backend PHP untuk memastikan karyawan benar-benar berada di dalam radius kantor sebelum absensi diterima.

### Langkah Mengganti Koordinat & Radius Kantor:

1. **Dapatkan Titik Koordinat dari Google Maps:**
   - Buka [Google Maps](https://maps.google.com).
   - Cari gedung / lokasi kantor Anda.
   - **Klik kanan** tepat di atas titik pintu masuk atau gedung kantor Anda.
   - Klik baris pertama yang muncul (berisi dua angka koordinat), misalnya: `-6.522441563640915, 106.87767360050152`.
   - Angka pertama adalah **Latitude** (`-6.208763`).
   - Angka kedua adalah **Longitude** (`106.845599`).

2. **Perbarui Pengaturan di Panel Admin:**
   - Login ke Panel Admin di `/panel/login`.
   - Pada sidebar menu kiri, klik menu **Lokasi Kantor** (URL: `/panel/pengaturan`).
   - Masukkan nilai koordinat dan batasan:
     - **Latitude Kantor:** contoh `-6.208763` (antara -90 sampai 90)
     - **Longitude Kantor:** contoh `106.845599` (antara -180 sampai 180)
     - **Radius Maksimum (Meter):** Toleransi jarak dalam meter, contoh: `50`, `100`, atau `150`.
   - Klik tombol **Simpan Pengaturan**.

3. **Verifikasi:**
   - Setelah disimpan, setiap kali karyawan membuka form presensi (`/presensi`), peta Leaflet akan langsung memusatkan marker ke lokasi kantor baru ini, dan backend akan memvalidasi jarak absensi berdasarkan titik tersebut.

---

## 5. Tutorial 4: Panduan Fitur Operasional Lainnya

### 4.1 Alur Presensi Karyawan (Masuk & Pulang)

1. Buka browser smartphone di URL utama: `http://[IP-Komputer-atau-Domain]/`
2. Login menggunakan NIK dan password karyawan.
3. Klik tombol kamera besar di navigasi bawah (atau tombol Masuk/Pulang).
4. Saat peramban meminta izin:
   - Pilih **Izinkan** untuk akses **Kamera**.
   - Pilih **Izinkan** untuk akses **Lokasi (GPS)**.
5. Peta akan menampilkan posisi Anda dan lingkaran hijau radius kantor.
6. Arahkan wajah ke kamera, lalu klik tombol **Ambil Foto & Presensi Masuk**.
7. Sistem akan memeriksa jarak:
   - **Jika dalam radius:** Foto diunggah, jam masuk dicatat, dan diarahkan kembali ke dashboard.
   - **Jika di luar radius:** Sistem menampilkan pesan galat jarak dan menolak absensi.
8. Saat jam pulang tiba, buka kembali menu presensi. Sistem otomatis mengenali status **Absen Pulang**, cukup ambil foto pulang dan simpan.

---

### 4.2 Pengajuan & Verifikasi Izin / Sakit / Cuti

#### Sisi Karyawan (Mengajukan):
1. Buka menu **Izin** pada navigasi bawah atau icon di dashboard.
2. Klik tombol **Buat Baru**.
3. Pilih Jenis Pengajuan: `Izin`, `Sakit`, atau `Cuti`.
4. Tentukan **Tanggal Mulai** dan **Tanggal Selesai** (bisa multi-hari).
5. Tulis keterangan detail alasan ketidakhadiran.
6. *(Opsional)* Unggah dokumen lampiran (surat dokter / dokumen pendukung) format JPG, PNG, atau PDF maksimal 2MB.
7. Klik **Kirim Pengajuan**. Status awal otomatis disetujui (auto-approved).

#### Sisi Administrator (Meninjau & Menolak):
1. Login ke Panel Admin -> buka menu **Izin & Sakit** (`/panel/pengajuan-izin`).
2. Admin dapat memfilter berdasarkan Bulan, Tahun, Jenis, Status, atau mencari nama/NIK karyawan.
3. Untuk menolak pengajuan:
   - Klik tombol **Tolak** di samping data pengajuan.
   - Masukkan alasan penolakan pada pop-up modal (contoh: *Surat dokter tidak terlampir*).
   - Klik **Tolak Pengajuan**.
   - Karyawan akan melihat status pengajuan berubah menjadi **Ditolak** beserta catatan alasannya.
4. Jika diperlukan, admin juga dapat mengklik tombol **Setujui** kembali untuk membatalkan penolakan.

---

### 4.3 Ekspor Laporan Presensi (Excel & PDF)

Administrator dapat mengekspor rekapitulasi data presensi untuk keperluan penggajian (*payroll*) atau arsip.

#### A. Ekspor Laporan Monitoring Harian:
1. Buka menu **Monitoring Presensi** (`/panel/presensi`).
2. Pilih tanggal yang ingin diekspor, lalu klik **Filter**.
3. Klik tombol hijau **Ekspor** di kanan atas:
   - Pilih **Ekspor Excel (.xlsx)** untuk file spreadsheet lengkap status hadir/jam/nama.
   - Pilih **Ekspor PDF (.pdf)** untuk format dokumen siap cetak A4.

#### B. Ekspor Rekap Bulanan Karyawan:
1. Buka menu **Rekap Bulanan** (`/panel/rekap`).
2. Pilih **Bulan** dan **Tahun**, lalu klik **Tampilkan**.
3. Klik tombol hijau **Ekspor**:
   - Pilih **Ekspor Excel (.xlsx)**: menghasilkan tabel ringkasan total hari hadir dan frekuensi terlambat tiap karyawan.
   - Pilih **Ekspor PDF (.pdf)**: dokumen resmi berstempel judul dan catatan ketentuan keterlambatan.

---

### 4.4 Persiapan Server & File Storage

Jika aplikasi baru dipasang atau dipindahkan ke server lain, pastikan hal-hal berikut telah dijalankan:

1. **Jalankan Migrasi Database:**
   ```bash
   php artisan migrate
   ```
2. **Aktifkan Symlink Storage (Penting untuk Foto & Lampiran):**
   ```bash
   php artisan storage:link
   ```
   *Perintah ini menghubungkan direktori `storage/app/public` ke `public/storage` agar foto absensi dan lampiran izin dapat diakses peramban.*
3. **Memastikan Folder Upload Tersedia:**
   - `storage/app/public/uploads/absensi`
   - `storage/app/public/uploads/lampiran_izin`
   - `storage/app/public/uploads/karyawan`

---

### 4.5 PWA (Install Aplikasi di Smartphone)

Aplikasi ini telah dilengkapi konfigurasi PWA (*Progressive Web App*). Karyawan dapat menginstalnya layaknya aplikasi native tanpa Play Store / App Store:

- **Pengguna Google Chrome (Android):**
  1. Buka URL web presensi.
  2. Tekan menu titik tiga (⋮) di pojok kanan atas peramban.
  3. Pilih opsi **"Tambahkan ke Layar Utama"** atau **"Instal Aplikasi"**.
  4. Ikon E-Presensi akan muncul di layar utama smartphone.

- **Pengguna Safari (iPhone/iOS):**
  1. Buka URL web presensi di Safari.
  2. Tekan tombol **Bagikan (Share)** di bar navigasi bawah.
  3. Gulir ke bawah dan pilih **"Add to Home Screen" (Tambahkan ke Layar Utama)**.
  4. Aplikasi siap dibuka dalam mode layar penuh (*standalone*).

---

## 6. Tutorial 5: Menjadikan Laptop sebagai Server dengan Cloudflare Tunnel

Panduan menjalankan aplikasi di laptop Windows dan mengaksesnya secara online dari HP (Android / iPhone) menggunakan **Cloudflare Tunnel (`cloudflared`)**.

### Mengapa Pakai Cloudflare Tunnel?

1. **Otomatis HTTPS (`https://...`):** Browser HP (Chrome, Safari iOS) **memblokir akses Kamera dan GPS** jika website dibuka lewat `http://` biasa (kecuali `localhost`). Cloudflare Tunnel memberi alamat HTTPS yang valid.
2. **Bisa Diakses dari Mana Saja:** HP dapat mengakses via paket data 4G/5G tanpa harus satu Wi-Fi dengan laptop.
3. **Tanpa Setting Router / IP Publik:** Tidak perlu *port forwarding* di modem/router.

### Prasyarat

- Project Laravel sudah siap di `d:\laragon\www\presensigps`
- **Laragon** (atau service **MySQL**) sudah berjalan
- **PHP** tersedia di terminal (`php -v`)

### Bagian 1 — Install Cloudflare Tunnel (`cloudflared`)

Buka **PowerShell**, lalu jalankan:

```powershell
winget install Cloudflare.cloudflared
```

> **Penting setelah install:** Jika muncul error `'cloudflared' is not recognized...`, tutup terminal PowerShell lama lalu buka **PowerShell baru**, atau panggil langsung:
> ```powershell
> & "C:\Program Files (x86)\cloudflared\cloudflared.exe" --version
> ```

### Bagian 2 — Menjalankan Server (Mode Cepat / Tanpa Akun)

1. **Nyalakan Database (Laragon):** Buka **Laragon** → klik **Start All** (minimal **MySQL** aktif sesuai `.env`).
2. **Jalankan Server Laravel (Terminal 1):**
   ```powershell
   cd d:\laragon\www\presensigps
   php artisan serve --port=8000
   ```
3. **Jalankan Cloudflare Tunnel (Terminal 2):**
   ```powershell
   cloudflared tunnel --url http://localhost:8000
   ```
   *(Atau via path lengkap jika belum ada di `PATH`: `& "C:\Program Files (x86)\cloudflared\cloudflared.exe" tunnel --url http://localhost:8000`)*
4. **Buka Link HTTPS:** Salin URL `https://....trycloudflare.com` yang muncul untuk mengakses portal Mahasiswa (`/`), Dosen (`/dosen/login`), dan Admin (`/panel/login`). Selama kedua terminal menyala dan laptop tidak *Sleep*, server tetap dapat diakses.

### Bagian 3 — Mode Permanen (Domain Tetap — Opsional)

1. **Login Cloudflare:** `cloudflared tunnel login` (pilih domain lalu **Authorize**).
2. **Buat Tunnel:** `cloudflared tunnel create presensigps` (catat **Tunnel ID**).
3. **Hubungkan Subdomain:** `cloudflared tunnel route dns presensigps absen.domainanda.com`
4. **Buat konfigurasi** di `C:\Users\<USER_ANDA>\.cloudflared\config.yml`:
   ```yaml
   tunnel: <TUNNEL_ID_ANDA>
   credentials-file: C:\Users\<USER_ANDA>\.cloudflared\<TUNNEL_ID_ANDA>.json

   ingress:
     - hostname: absen.domainanda.com
       service: http://localhost:8000
     - service: http_status:404
   ```
5. **Jalankan Tunnel permanen:** `cloudflared tunnel run presensigps`

### Bagian 4 — Pengaturan Penting & Troubleshooting

- **Reverse Proxy HTTPS (`trustProxies`):** File `bootstrap/app.php` sudah mengaktifkan `$middleware->trustProxies(at: '*');` agar `asset()` dan `route()` otomatis memakai `https://`.
- **Symlink Storage:** Pastikan `php artisan storage:link` sudah dijalankan agar foto selfie dan lampiran izin tampil.
- **Koordinat Lokasi:** Atur titik pusat & radius di menu Admin `/panel/pengaturan` sebelum uji dari HP.

| Masalah | Penyebab | Solusi |
| :--- | :--- | :--- |
| `'cloudflared' is not recognized` | Terminal belum memuat ulang `PATH` | Buka PowerShell baru atau gunakan path lengkap `.exe` |
| **502 Bad Gateway** di HP | `php artisan serve` belum berjalan | Pastikan `php artisan serve --port=8000` aktif di Terminal 1 |
| Tampilan polos tanpa CSS/JS | Proxy HTTPS belum dipercaya | Pastikan `$middleware->trustProxies(at: '*');` aktif di `bootstrap/app.php` |
| Kamera / GPS diblokir di HP | Mengakses via `http://` | Gunakan URL `https://` dari tunnel dan izinkan akses Kamera & Lokasi |
| Muncul *"Di luar radius!"* saat tes | Lokasi HP jauh dari koordinat DB | Perbarui koordinat & radius di `/panel/pengaturan` |
| Koneksi putus tiba-tiba | Laptop masuk mode *Sleep* | Matikan mode *Sleep* Windows saat dicolok listrik |

### Cara Mematikan Server

1. Tekan `Ctrl + C` di **Terminal 2** (`cloudflared`) untuk memutus tunnel.
2. Tekan `Ctrl + C` di **Terminal 1** (`php artisan serve`) untuk menghentikan server Laravel.

