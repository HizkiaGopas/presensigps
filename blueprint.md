# Blueprint Sistem E-Presensi Prodi Informatika UNHAN RI

| Atribut Dokumen | Keterangan |
| --- | --- |
| Judul | Blueprint Teknis E-Presensi GPS & Selfie Prodi Informatika |
| Cakupan | Bab 1 sampai Bab 12 |
| Institusi | Universitas Pertahanan Republik Indonesia (UNHAN RI) |
| Program Studi | Informatika |
| Basis kode | Repositori `presensigps` |
| Tanggal penyusunan | 8 Desember 2026 |
| Status | Aktual, disusun dari kode sumber pasca Tahap 4 |
| Sumber utama | `composer.json`, `package.json`, `routes/web.php`, `database/migrations/`, `app/Models/`, `resources/views/layout/`, serta controller dan service yang memakainya |

## Bab 1 — Identitas & Gambaran Umum Sistem

### 1.1 Identitas Sistem

Sistem ini bernama **E-Presensi GPS & Selfie Prodi Informatika**. Di dalam antarmuka, nama tersebut muncul dalam beberapa variasi kontekstual:

| Konteks | Teks yang digunakan |
| --- | --- |
| Judul halaman mahasiswa | `E-Presensi GPS` |
| Judul halaman login mahasiswa | `Masuk Mahasiswa - E-Presensi GPS` |
| Judul halaman login administrator | `Login Administrator - E-Presensi` |
| Judul halaman login dosen | `Login Dosen - E-Presensi Informatika` |
| Judul panel admin | `Panel Admin - E-Presensi Informatika` |
| Judul portal dosen | `Portal Dosen - E-Presensi Informatika` |
| Branding login mahasiswa | `E-Presensi Prodi Informatika` |
| Branding sidebar mahasiswa | `E-Presensi GPS` dengan subjudul `Portal Mahasiswa` |
| Branding sidebar admin | `E-Presensi` dengan subjudul `Admin Prodi Informatika` |
| Branding sidebar dosen | `Portal Dosen` dengan subjudul `Monitoring Kehadiran` |

Identitas teknis sistem adalah sebagai berikut:

| Atribut | Nilai |
| --- | --- |
| Jenis aplikasi | Aplikasi web monolitik berbasis Laravel |
| Arsitektur | Monolithic MVC, server-side rendering dengan Blade |
| Institusi | Universitas Pertahanan Republik Indonesia (UNHAN RI) |
| Unit akademik | Program Studi Informatika |
| Domain operasional | Presensi perkuliahan, pengajuan izin/sakit/cuti, rekapitulasi kehadiran |
| Zona waktu | `Asia/Jakarta` |
| Nama basis data lokal | `presensigps` |
| Guard autentikasi | `web` (admin/staf prodi), `dosen` (dosen pengampu), `karyawan` (mahasiswa/kadet) |
| Penyimpanan bukti | Disk `local` privat untuk selfie dan lampiran izin |
| Mekanisme validasi presensi | GPS Haversine, foto selfie, dan QR sesi opsional/wajib |
| Media keluaran | Halaman web responsif, ekspor Excel (`.xlsx`), ekspor PDF |

Sistem tidak menggunakan API terpisah, tidak menggunakan arsitektur microservice, dan tidak menggunakan aplikasi mobile native. Seluruh interaksi pengguna dilayani oleh satu aplikasi Laravel dengan tiga portal yang dibedakan oleh guard, layout, dan otorisasi.

### 1.2 Masalah yang Diselesaikan

Sistem ini dirancang untuk menggantikan pencatatan kehadiran manual dan fingerprint fisik yang memiliki kelemahan berikut:

1. **Titip absen dan pemalsuan kehadiran.** Kehadiran manual tidak membuktikan bahwa mahasiswa benar-benar berada di ruang kuliah. Sistem menambahkan tiga lapis bukti: koordinat GPS yang divalidasi dengan formula Haversine, foto selfie yang diambil langsung dari kamera browser, dan token QR sesi yang diterbitkan dosen.
2. **Presensi tidak terikat pada sesi mata kuliah.** Pencatatan harian tidak dapat membedakan kehadiran pada sesi pagi dan sesi siang. Sistem mengikat setiap baris presensi ke `jadwal_kuliah_id`, sehingga satu mahasiswa dapat memiliki satu presensi per sesi, bukan satu presensi per hari.
3. **Jadwal kuliah tersebar dan rawan salah input.** Admin dapat mengimpor jadwal dari PDF atau Excel, mempratinjau hasil parsing, memilih baris yang akan disimpan, lalu menerbitkannya secara transaksional.
4. **Pengajuan izin otomatis disetujui tanpa kendali.** Status awal pengajuan kini `menunggu`. Admin harus menyetujui atau menolak, dan setiap keputusan dicatat di `audit_logs`.
5. **Bukti selfie dan lampiran tersimpan publik.** Foto absensi dan lampiran izin kini disimpan pada disk `local` privat dan hanya dapat diakses melalui `PrivateFileController` dengan otorisasi per peran.
6. **Tidak ada jejak audit perubahan konfigurasi dan keputusan izin.** Perubahan pengaturan kampus dan keputusan izin dicatat lengkap dengan aktor, nilai lama, nilai baru, dan alamat IP.
7. **Endpoint sensitif tanpa pembatasan laju.** Login dibatasi 5 percobaan per menit; pengiriman presensi dan pengajuan dibatasi 15 percobaan per menit.
8. **Antarmuka tidak konsisten antara desktop dan mobile.** Portal mahasiswa memakai sidebar desktop dan bottom navigation mobile dengan breakpoint tunggal 992 piksel; portal admin dan dosen memakai sidebar desktop yang runtuh pada layar kecil.

### 1.3 Tujuan Sistem

Tujuan fungsional dan nonfungsional sistem adalah:

1. Menyediakan satu sumber kebenaran untuk jadwal kuliah, kehadiran per sesi, pengajuan izin, dan rekapitulasi bulanan Program Studi Informatika.
2. Memastikan kehadiran hanya tercatat ketika mahasiswa berada dalam radius kampus, menyertakan foto selfie, dan bila diwajibkan menyertakan token QR yang valid.
3. Memisahkan tanggung jawab tiga peran melalui guard dan otorisasi yang berbeda: admin mengelola data dan keputusan, dosen memantau sesi yang diampu, mahasiswa melakukan presensi dan pengajuan.
4. Menjaga kerahasiaan bukti presensi dan lampiran izin dengan penyimpanan privat serta kontrol akses berbasis pemilik, dosen pengampu, atau admin.
5. Menyediakan jejak audit yang dapat dipertanggungjawabkan untuk perubahan konfigurasi kampus dan keputusan izin.
6. Menyediakan ekspor Excel dan PDF untuk monitoring presensi, rekapitulasi bulanan, dan daftar hadir sesi dosen.
7. Menjaga pengalaman pengguna tetap konsisten di perangkat mobile maupun desktop, termasuk dukungan kamera, GPS, peta, dan safe-area Safari iOS.

### 1.4 Ruang Lingkup Operasional Akademik

#### 1.4.1 Cohort

Sistem membatasi cohort pada konstanta `JadwalKuliah::DAFTAR_COHORT`:

| Nilai baku | Keterangan |
| --- | --- |
| `Cohort-4` | Angkatan/cohort keempat yang dilayani |
| `Cohort-5` | Angkatan/cohort kelima yang dilayani |
| `Cohort-6` | Angkatan/cohort keenam yang dilayani |
| `Cohort-7` | Angkatan/cohort ketujuh yang dilayani |

Normalisasi cohort dilakukan oleh `App\Support\AkademikNormalizer::cohort()`. Nilai seperti `7`, `cohort 7`, `cohort-7`, `angkatan 7`, atau `angkatan-7` akan dinormalisasi menjadi `Cohort-7`. Nilai kosong, `-`, dan `null` menjadi `null`. Nilai di luar pola angka tidak diterima sebagai cohort baku.

#### 1.4.2 Kelas

Sistem membatasi kelas pada konstanta `JadwalKuliah::DAFTAR_KELAS`:

| Nilai baku | Keterangan |
| --- | --- |
| `A` | Kelas A |
| `B` | Kelas B |
| `C` | Kelas C |
| `D` | Kelas D |

Normalisasi kelas dilakukan oleh `App\Support\AkademikNormalizer::kelas()`. Nilai seperti `a`, `kelas a`, atau `kelas-a` menjadi `A`. Nilai `umum`, `gabungan`, `semua`, `all`, `-`, dan `null` menjadi `null`, yang berarti sesi berlaku untuk seluruh kelas pada cohort tersebut atau mahasiswa belum memiliki kelas.

#### 1.4.3 Pertemuan dan Sesi Mata Kuliah

Setiap baris `jadwal_kuliah` merepresentasikan satu sesi pertemuan mata kuliah. Atribut yang mengikat sesi adalah:

| Atribut | Makna operasional |
| --- | --- |
| `tanggal` | Tanggal pelaksanaan sesi |
| `jam_mulai` dan `jam_selesai` | Rentang waktu sesi |
| `cohort` | Cohort sasaran |
| `kelas` | Kelas sasaran; `null` berarti gabungan |
| `pertemuan_ke` | Nomor pertemuan, divalidasi 1 sampai 50 saat impor |
| `minggu_ke` | Minggu akademik, divalidasi 1 sampai 53 |
| `mata_kuliah` | Nama mata kuliah |
| `dosen_pengampu` | Nama dosen dalam bentuk teks dari sumber jadwal |
| `buka_sebelum_menit` | Berapa menit sebelum `jam_mulai` presensi dibuka; bawaan 15 |
| `toleransi_terlambat_menit` | Toleransi keterlambatan; bawaan 15 |
| `sumber_file` | Berkas sumber impor jadwal |

Relasi dosen pengampu disimpan pada tabel pivot `jadwal_kuliah_dosen`. Satu sesi dapat memiliki lebih dari satu dosen pengampu. Dosen hanya dapat melihat dan menerbitkan QR untuk sesi yang terhubung dengannya melalui relasi tersebut.

#### 1.4.4 Presensi

Presensi yang dicatat sistem adalah **presensi masuk** per sesi mata kuliah. Tidak ada pencatatan presensi pulang. Satu mahasiswa hanya boleh memiliki satu baris presensi untuk satu `jadwal_kuliah_id`, dijamin oleh indeks unik `presensi_nik_jadwal_unique` pada pasangan `nik` dan `jadwal_kuliah_id`.

Faktor yang divalidasi saat presensi:

1. **Kepemilikan sesi.** `jadwal_kuliah_id` harus ada dan sesi harus cocok dengan cohort/kelas mahasiswa.
2. **Jendela waktu.** Presensi hanya dapat dilakukan antara `jam_mulai - buka_sebelum_menit` dan `jam_selesai`.
3. **QR sesi.** Jika `pengaturan_kantor.wajib_qr` bernilai `true`, token QR wajib valid. Token dapat berupa payload QR lengkap atau kode 6 digit.
4. **Radius kampus.** Jarak Haversine antara koordinat mahasiswa dan koordinat kampus tidak boleh melebihi `radius_maks`.
5. **Foto selfie.** Foto dikirim sebagai data URI base64, divalidasi formatnya, lalu disimpan sebagai JPEG.
6. **Belum pernah presensi.** Sistem menolak presensi ganda pada sesi yang sama.

Status keterlambatan dihitung dari `jam_in` dibandingkan dengan `jam_mulai + toleransi_terlambat_menit`. Jika presensi tidak terhubung ke jadwal, sistem memakai fallback `Presensi::BATAS_TERLAMBAT = '08:30:00'`.

#### 1.4.5 Pengajuan Izin, Sakit, dan Cuti

Jenis pengajuan dibatasi pada `izin`, `sakit`, dan `cuti`. Status pengajuan adalah:

| Status | Makna |
| --- | --- |
| `menunggu` | Pengajuan baru dikirim mahasiswa dan menunggu keputusan admin |
| `disetujui` | Pengajuan disetujui admin dan dihitung pada rekapitulasi kehadiran |
| `ditolak` | Pengajuan ditolak admin dan tidak dihitung sebagai izin |

Hanya pengajuan berstatus `disetujui` yang dihitung oleh `RekapKehadiranService`, baik pada rekap per sesi maupun rekap bulanan.

#### 1.4.6 Rekapitulasi dan Ekspor

Sistem menyediakan:

1. Rekap per sesi untuk dosen dan admin, memuat status `hadir`, `terlambat`, `izin`, `sakit`, `cuti`, atau `belum_hadir`.
2. Rekap bulanan per mahasiswa untuk admin, memuat total sesi, jumlah hadir, jumlah tepat waktu, jumlah terlambat, jumlah izin, dan jumlah tidak hadir.
3. Ekspor Excel dan PDF untuk monitoring presensi, rekap bulanan, dan daftar hadir sesi dosen.

#### 1.4.7 Batas Ruang Lingkup

Hal-hal berikut tidak termasuk dalam implementasi saat ini:

1. Tidak ada pencatatan jam pulang, foto pulang, atau lokasi pulang. Kolom `jam_out`, `foto_out`, dan `lokasi_out` sudah dihapus dari tabel `presensi`.
2. Tidak ada pengenalan wajah otomatis; foto selfie berfungsi sebagai bukti visual, bukan biometrik.
3. Tidak ada pelacakan GPS di latar belakang; koordinat diambil saat halaman presensi aktif.
4. Tidak ada aplikasi mobile native; antarmuka web responsif yang digunakan.
5. Tidak ada multi-kampus; konfigurasi kampus disimpan pada satu baris `pengaturan_kantor`.
6. Tidak ada integrasi pembayaran, penggajian, atau sistem akademik eksternal.
7. Tidak ada API publik; seluruh rute adalah rute web dengan sesi dan CSRF.

### 1.5 Arsitektur Monolithic MVC Laravel 13

Sistem menggunakan pola **Model-View-Controller** di dalam satu aplikasi Laravel. Alur permintaan berjalan dari browser menuju router, middleware, controller, service, model, basis data, lalu kembali sebagai respons Blade atau berkas ekspor.

```text
+----------------------------------------------------------------------------------+
| Browser Pengguna                                                                  |
| Mahasiswa (mobile-first) | Dosen (desktop) | Admin/Staf Prodi (desktop)            |
+-----------------------------------------+----------------------------------------+
                                          |
                                          | HTTP/HTTPS + session cookie + CSRF
                                          v
+----------------------------------------------------------------------------------+
| routes/web.php                                                                    |
| - Route publik: /, /proseslogin, /files/*                                         |
| - Grup dosen: prefix dosen, guard dosen                                           |
| - Grup admin: prefix panel, guard web                                             |
| - Grup mahasiswa: guard karyawan                                                  |
+-----------------------------------------+----------------------------------------+
                                          |
                                          v
+----------------------------------------------------------------------------------+
| Middleware                                                                        |
| web, auth:web, auth:dosen, auth:karyawan, guest:web, guest:dosen, throttle:5,1,  |
| throttle:15,1                                                                     |
+-----------------------------------------+----------------------------------------+
                                          |
                                          v
+----------------------------------------------------------------------------------+
| Controller Layer                                                                  |
| AuthController, DashboardController, PresensiController, PengajuanIzinController, |
| JadwalMahasiswaController, DosenAuthController, DosenDashboardController,         |
| AdminDashboardController, AdminPresensiController, AdminRekapController,          |
| AdminPengajuanIzinController, AdminPengaturanController, AdminDosenController,    |
| AdminJadwalController, KaryawanController, PrivateFileController                  |
+-----------------------------------------+----------------------------------------+
                                          |
                                          v
+----------------------------------------------------------------------------------+
| Service Layer                                                                     |
| QrSesiService, RekapKehadiranService, AuditLogger,                                |
| PdfJadwalParserService, ExcelJadwalParserService                                  |
+-----------------------------------------+----------------------------------------+
                                          |
                                          v
+----------------------------------------------------------------------------------+
| Model Layer (Eloquent)                                                            |
| User, Karyawan, Dosen, JadwalKuliah, Presensi, PengajuanIzin,                     |
| PengaturanKantor, AuditLog                                                        |
+-----------------------------------------+----------------------------------------+
                                          |
                       +------------------+------------------+
                       |                                     |
                       v                                     v
+----------------------------------+   +---------------------------------------------+
| MySQL `presensigps`              |   | Filesystem                                  |
| Tabel akademik, presensi, izin,  |   | local: storage/app/private (selfie, izin)   |
| pengaturan, audit, tabel sistem  |   | public: storage/app/public (berkas jadwal)  |
+----------------------------------+   +---------------------------------------------+
                                          |
                                          v
+----------------------------------------------------------------------------------+
| View Layer (Blade)                                                                |
| layout/presensi (mahasiswa), layout/admin, layout/dosen, layout/sidebar,          |
| layout/bottomNav, layout/script, halaman auth, dashboard, presensi, pengajuan,    |
| profil, jadwal, admin/*, dosen/*                                                  |
+----------------------------------------------------------------------------------+
```

Penjelasan lapisan:

1. **Routing.** Seluruh rute didefinisikan di `routes/web.php` dan didaftarkan melalui `bootstrap/app.php` menggunakan opsi `web` pada pemanggilan `withRouting` di `bootstrap/app.php`. Tidak ada `routes/api.php`.
2. **Middleware.** Semua rute web memakai grup `web`. Tiga guard sesi memisahkan portal. `throttle` membatasi login, presensi, dan pengajuan. `trustProxies(at: '*')` disetel agar deteksi HTTPS di belakang proxy/tunnel berjalan benar.
3. **Controller.** Controller menangani validasi permintaan, otorisasi, pemanggilan service, dan pengembalian view/response. `PrivateFileController` mengirim berkas privat sebagai `StreamedResponse`.
4. **Service.** `QrSesiService` membangkitkan dan memvalidasi token QR. `RekapKehadiranService` menyusun daftar hadir per sesi dan rekap bulanan. `AuditLogger` menulis jejak audit. `PdfJadwalParserService` dan `ExcelJadwalParserService` mem-parsing berkas jadwal.
5. **Model.** Delapan model Eloquent memetakan tabel. `Karyawan` memakai primary key string `nik` dan bukan auto-increment. `Dosen` dan `Karyawan` menjadi autentikasi guard masing-masing.
6. **Persistence.** MySQL menyimpan seluruh data transaksional. Berkas selfie dan lampiran izin disimpan di disk privat; berkas sumber jadwal disimpan di disk publik.
7. **View.** Blade merender HTML. Portal mahasiswa memakai `layout.presensi` yang memuat `layout.sidebar`, `layout.bottomNav`, dan `layout.script`. Portal admin memakai `layout.admin`. Portal dosen memakai `layout.dosen`.

### 1.6 Karakteristik Arsitektur dan Batasan Teknis

| Aspek | Implementasi aktual |
| --- | --- |
| Gaya arsitektur | Monolitik Laravel, MVC, server-side rendering |
| Komunikasi | HTTP request-response; tidak ada WebSocket atau API JSON publik |
| Autentikasi | Sesi Laravel dengan tiga guard dan tiga provider Eloquent |
| Otorisasi | Middleware guard, pengecekan kepemilikan di controller, pengecekan dosen pengampu |
| Validasi | Laravel Validator pada setiap controller; aturan khusus pada impor dan presensi |
| Transaksi | Impor jadwal memakai `DB::transaction` |
| Berkas | `Storage::disk('local')` untuk bukti privat; `Storage::disk('public')` untuk sumber jadwal |
| Audit | Tabel `audit_logs` diisi melalui `AuditLogger` |
| Pembatasan laju | `throttle:5,1` pada login; `throttle:15,1` pada presensi dan pengajuan |
| Ekspor | `maatwebsite/excel` dan `barryvdh/laravel-dompdf` |
| QR | HMAC-SHA256 berbasis `APP_KEY`, jendela 30 detik, payload dan kode 6 digit |
| Deteksi proxy | `trustProxies(at: '*')` |

## Bab 2 — Spesifikasi Stack Teknologi & Dependensi

### 2.1 Runtime dan Infrastruktur

Versi yang tercatat pada lingkungan pengembangan dan konfigurasi repositori:

| Komponen | Versi aktual | Sumber | Peran |
| --- | --- | --- | --- |
| PHP CLI | `8.4.10` (ZTS, Visual C++ 2022 x64) | `php -v` | Menjalankan Laravel, Artisan, dan test |
| Batas minimal PHP | `^8.3` | `composer.json` | Syarat kompatibilitas paket |
| Laravel Framework | `13.32.0` | `php artisan --version` dan `composer.lock` | Framework utama |
| Batas minimal Laravel | `^13.17` | `composer.json` | Syarat kompatibilitas paket |
| MySQL lokal | `9.5.0` (MySQL Community Server) | `mysql --version` | Basis data pengembangan di Windows |
| MySQL Docker | `8.0` | `docker-compose.yml` | Basis data pada container |
| Nama basis data | `presensigps` | `.env` dan `docker-compose.yml` | Skema aplikasi |
| Host basis data lokal | `127.0.0.1:3306` | `.env` | Koneksi Laragon/MySQL lokal |
| Host basis data Docker | `db:3306` di dalam jaringan, `127.0.0.1:3307` dari host | `docker-compose.yml` | Koneksi container |
| Laragon | Lingkungan pengembangan Windows (Apache/Nginx, MySQL, PHP) | Konfigurasi lingkungan | Server lokal |
| Docker | `php:8.4-cli-alpine` untuk aplikasi, `mysql:8.0` untuk basis data | `Dockerfile`, `docker-compose.yml` | Deployment container |
| Node.js | `20.19.5` | `node -v` | Build aset frontend |
| npm | `10.8.2` | `npm -v` | Manajemen paket JavaScript |
| Vite | `8.4.1` | `package-lock.json` dan keluaran build | Bundler aset |
| Tailwind CSS | `4.3.5` | `package-lock.json` | Utility CSS |
| Zona waktu aplikasi | `Asia/Jakarta` | `.env` dan `config/app.php` | Perhitungan tanggal/jam presensi |
| Driver sesi lokal | `file` | `.env` | Penyimpanan sesi |
| Driver cache lokal | `file` | `.env` | Cache aplikasi |
| Disk default | `local` | `.env` dan `config/filesystems.php` | Penyimpanan default |

Konfigurasi Docker secara eksplisit:

| Berkas | Isi teknis |
| --- | --- |
| `Dockerfile` | Basis `php:8.4-cli-alpine`; memasang `bash`, `curl`, `git`, `unzip`, `libpng-dev`, `libjpeg-turbo-dev`, `libwebp-dev`, `freetype-dev`, `libzip-dev`, `oniguruma-dev`, `icu-dev`, `libxml2-dev`; ekstensi `pdo`, `pdo_mysql`, `mbstring`, `bcmath`, `zip`, `gd`, `xml`, `intl`, `fileinfo`, `pcntl`; menyalin Composer 2; `composer install --no-dev --no-scripts`; `config:cache`, `route:cache`, `view:cache`; `EXPOSE 8000`; `CMD php artisan serve --host=0.0.0.0 --port=8000` |
| `docker-compose.yml` | Service `app` dengan port `0.0.0.0:8000:8000`; environment `APP_NAME=Presensi GPS`, `APP_ENV=production`, `DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=presensigps`, `DB_USERNAME=presensigps`, `DB_PASSWORD=secret123`, `SESSION_DRIVER=file`, `CACHE_DRIVER=file`, `QUEUE_CONNECTION=sync`; volume `storage_data` dan bind `./storage/app/public`; service `db` dengan image `mysql:8.0`, port `127.0.0.1:3307:3306`, healthcheck `mysqladmin ping`; volume `db_data` dan `storage_data` |

### 2.2 Dependensi PHP (`composer.json`)

Tabel berikut memuat seluruh dependensi yang dideklarasikan, versi terkunci pada `composer.lock`, jenis, dan peran teknisnya.

| Paket | Constraint | Versi terkunci | Jenis | Peran teknis |
| --- | --- | --- | --- | --- |
| `php` | `^8.3` | `8.4.10` di lingkungan | Runtime | Bahasa pemrograman aplikasi |
| `barryvdh/laravel-dompdf` | `*` | `v3.1.2` | Produksi | Pembungkus DOMPDF untuk ekspor PDF rekap, monitoring, dan daftar hadir sesi |
| `laravel/framework` | `^13.17` | `v13.32.0` | Produksi | Framework inti: routing, Eloquent, validasi, session, storage, queue, testing helper |
| `laravel/tinker` | `^3.0` | `v3.0.2` | Produksi | REPL untuk inspeksi data dan debugging melalui Artisan |
| `maatwebsite/excel` | `*` | `4.0.6` | Produksi | Impor mahasiswa dan jadwal, ekspor monitoring, rekap, dan daftar hadir |
| `smalot/pdfparser` | `*` | `v2.14.0` | Produksi | Ekstraksi teks dari berkas PDF jadwal sebelum diparsing |
| `fakerphp/faker` | `^1.23` | `v1.24.1` | Pengembangan | Data palsu untuk factory dan pengujian |
| `laravel/boost` | `^2.10` | `v2.10.3` | Pengembangan | Konteks dan panduan pengembangan berbantuan AI |
| `laravel/pail` | `^1.2.5` | `v1.2.7` | Pengembangan | Penampil log aplikasi dari command line |
| `laravel/pao` | `^1.0.6` | `v1.1.5` | Pengembangan | Keluaran pengujian PHP yang dioptimalkan untuk agen |
| `laravel/pint` | `^1.27` | `v1.32.1` | Pengembangan | Formatter kode PHP |
| `mockery/mockery` | `^1.6` | `1.6.15` | Pengembangan | Mock object untuk pengujian |
| `nunomaduro/collision` | `^8.6` | `v8.9.5` | Pengembangan | Penanganan error CLI yang informatif |
| `phpunit/phpunit` | `^12.5.12` | `12.5.35` | Pengembangan | Framework pengujian |

Konfigurasi Composer lain yang relevan:

| Bagian | Isi |
| --- | --- |
| `autoload.psr-4` | `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/` |
| `autoload-dev.psr-4` | `Tests\` → `tests/` |
| `scripts.setup` | `composer install`, salin `.env`, `key:generate`, `migrate --force`, `npm install --ignore-scripts`, `npm run build` |
| `scripts.dev` | Menjalankan `php artisan dev` tanpa batas waktu proses |
| `scripts.test` | `config:clear` lalu `php artisan test` |
| `scripts.post-autoload-dump` | `postAutoloadDump` dan `package:discover` |
| `config.optimize-autoloader` | `true` |
| `config.preferred-install` | `dist` |
| `config.sort-packages` | `true` |
| `minimum-stability` | `stable` |
| `prefer-stable` | `true` |

### 2.3 Dependensi JavaScript dan Build Aset (`package.json`)

| Paket | Constraint | Versi terkunci | Jenis | Peran teknis |
| --- | --- | --- | --- | --- |
| `@tailwindcss/vite` | `^4.0.0` | `4.3.5` | Dev | Plugin Vite resmi Tailwind CSS v4 untuk pemindaian kelas dan generasi CSS |
| `concurrently` | `^10.0.3` | `10.1.0` | Dev | Menjalankan beberapa proses pengembangan secara paralel |
| `laravel-vite-plugin` | `^3.1` | `3.2.1` | Dev | Integrasi Vite dengan Laravel: input, manifest, HMR, refresh, dan font |
| `tailwindcss` | `^4.0.0` | `4.3.5` | Dev | Mesin utility CSS |
| `vite` | `^8.0.0` | `8.4.1` | Dev | Bundler dan dev server aset |
| `@laravel/multiplex` | `^0.4.1` | `0.4.5` | Opsional | Dukungan multiplexing proses pengembangan Laravel |

Skrip npm:

| Skrip | Perintah | Fungsi |
| --- | --- | --- |
| `build` | `vite build` | Menghasilkan aset produksi dan `public/build/manifest.json` |
| `dev` | `vite` | Menjalankan dev server Vite dengan HMR |

Konfigurasi Vite (`vite.config.js`):

| Bagian | Isi |
| --- | --- |
| Input | `resources/css/app.css`, `resources/js/app.js` |
| Plugin | `laravel({ input, refresh: true, fonts: bunny('Instrument Sans', weights 400/500/600) })` dan `tailwindcss()` |
| Server watch | Mengabaikan `**/storage/framework/views/**` agar perubahan view cache tidak memicu rebuild berulang |
| Font | Instrument Sans varian 400, 500, 600 diunduh melalui integrasi font Laravel Vite |

### 2.4 Konfigurasi CSS dan Lapisan Antarmuka

`resources/css/app.css` menggunakan Tailwind CSS v4 dengan pendekatan tanpa preflight:

| Direktif | Fungsi |
| --- | --- |
| `@layer theme, base, components, utilities;` | Menetapkan urutan lapisan CSS |
| `@import 'tailwindcss/theme.css' layer(theme);` | Mengimpor token tema Tailwind tanpa reset |
| `@import 'tailwindcss/utilities.css' layer(utilities);` | Mengimpor kelas utility Tailwind |
| `@source '../views/**/*.blade.php';` | Memindai seluruh Blade untuk kelas yang dipakai |
| `@source '../js/**/*.js';` | Memindai JavaScript aplikasi |
| `@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';` | Memindai view paginasi Laravel |
| `@source '../../storage/framework/views/*.php';` | Memindai view Blade yang sudah dikompilasi |
| `@theme { --font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji'; }` | Menetapkan font sans utama Tailwind |

Pendekatan ini sengaja tidak mengimpor preflight agar reset Tailwind tidak bertabrakan dengan Bootstrap 5.3.3 (portal admin/dosen) dan Mobilekit `style.css` (portal mahasiswa). Dengan demikian, ketiga portal dapat hidup berdampingan dalam satu bundel CSS.

### 2.5 Pustaka Frontend yang Dimuat dari CDN atau Aset Lokal

Selain dependensi npm, beberapa pustaka dimuat langsung oleh view:

| Pustaka | Versi | Lokasi pemuatan | Peran |
| --- | --- | --- | --- |
| Bootstrap CSS/JS | `5.3.3` | `cdn.jsdelivr.net` pada `layout.admin` dan `layout.dosen` | Grid, komponen, modal, dan utilitas portal admin/dosen |
| Bootstrap lokal (Mobilekit) | Berkas `assets/css/inc/bootstrap/bootstrap.min.css` | `public/assets/css/style.css` | Gaya dasar portal mahasiswa |
| Mobilekit `style.css` | Aset lokal | `public/assets/css/style.css` | Komponen Mobilekit: header, listview, form, bottom menu |
| `mobile-ux.css` | Aset lokal | `public/assets/css/mobile-ux.css` | Adaptasi responsif, sidebar, bottom nav, kartu, safe-area |
| Ionicons | `5.0.0` | `unpkg.com` pada `layout.script`, login, dan halaman terkait | Ikon antarmuka |
| Leaflet | `1.9.4` | `unpkg.com` pada halaman presensi | Peta posisi mahasiswa dan radius kampus |
| jsQR | `1.4.0` | `cdn.jsdelivr.net` pada halaman presensi | Dekode QR dari kanvas video |

### 2.6 Penyimpanan Berkas

| Disk | Root | Visibilitas | Isi | Akses |
| --- | --- | --- | --- | --- |
| `local` | `storage/app/private` | Privat | Foto selfie `uploads/absensi/{nik}-{tanggal}-s{jadwal_id}.jpg`; lampiran izin `uploads/lampiran_izin/{nik}-{YmdHis}.{ext}` | Hanya melalui `PrivateFileController` |
| `public` | `storage/app/public` | Publik | Berkas sumber jadwal `uploads/jadwal_pdf/*` dan `uploads/jadwal_excel/*`; referensi foto karyawan `uploads/karyawan/*` | Melalui symlink `public/storage` |

Catatan penting:

1. Selfie presensi **tidak** disimpan di `public/storage` dan **tidak** diekspos melalui pemanggilan `asset()` dengan prefiks `storage`. Selfie disajikan oleh rute `files.absensi` setelah otorisasi.
2. Lampiran izin **tidak** disimpan di `public/storage`. Lampiran disajikan oleh rute `files.izin` setelah otorisasi.
3. Berkas jadwal yang diimpor tetap berada di disk publik karena hanya merupakan berkas sumber administratif, bukan bukti pribadi.
4. Foto karyawan pada `uploads/karyawan` hanya dirujuk oleh sidebar dan halaman profil; alur unggah foto karyawan tidak termasuk dalam controller yang ada saat ini.

### 2.7 Kontrol Keamanan dan Kinerja

| Kontrol | Implementasi |
| --- | --- |
| Pembatasan login | `throttle:5,1` pada login mahasiswa, admin, dan dosen |
| Pembatasan presensi | `throttle:15,1` pada `POST /presensi` |
| Pembatasan pengajuan | `throttle:15,1` pada `POST /pengajuan` |
| CSRF | Token `@csrf` pada seluruh form POST/PUT |
| Regenerasi sesi | `session()->regenerate()` setelah login berhasil |
| Invalidasi sesi | `invalidate()` dan `regenerateToken()` saat logout mahasiswa |
| Hash password | Cast `password => hashed` pada model `User`, `Karyawan`, dan `Dosen` |
| Otorisasi berkas | Pemeriksaan guard dan kepemilikan di `PrivateFileController` |
| Otorisasi dosen | `pastikanDosenPengampu()` pada semua aksi dosen terhadap jadwal |
| Audit | `AuditLogger` mencatat perubahan pengaturan dan keputusan izin |
| Deteksi HTTPS proxy | `trustProxies(at: '*')` di `bootstrap/app.php` |
| Validasi unggahan | Lampiran maksimum 2 MB dengan MIME `jpg`, `jpeg`, `png`, `pdf` |
| Validasi impor jadwal | Maksimum 10 MB dengan MIME `pdf`, `xlsx`, `xls` |

## Bab 3 — Peran Pengguna (Actors) & Alur Kerja End-to-End

### 3.1 Daftar Aktor

| Aktor | Guard | Provider | Kredensial | Kerangka antarmuka | Fungsi utama |
| --- | --- | --- | --- | --- | --- |
| Mahasiswa/kadet | `karyawan` | `App\Models\Karyawan` | `nik` dan `password` | `layout.presensi` | Melihat jadwal, melakukan presensi, mengajukan izin, melihat riwayat dan profil |
| Dosen pengampu | `dosen` | `App\Models\Dosen` | `nidn_nip` dan `password` | `layout.dosen` | Memantau kehadiran sesi yang diampu, menerbitkan token QR, mengekspor daftar hadir |
| Admin/staf prodi | `web` | `App\Models\User` | `email` dan `password` | `layout.admin` | Mengelola mahasiswa, dosen, jadwal, konfigurasi kampus, keputusan izin, monitoring, dan rekap |
| Sistem | Tidak berlaku | Tidak berlaku | Tidak berlaku | Tidak berlaku | Membangkitkan token QR, menghitung rekap, menulis audit, membatasi laju permintaan, menyajikan berkas privat |

### 3.2 Matriks Kewenangan

| Kemampuan | Admin (`web`) | Dosen (`dosen`) | Mahasiswa (`karyawan`) |
| --- | --- | --- | --- |
| Masuk panel | `GET /panel/login` | `GET /dosen/login` | `GET /` |
| Melihat dashboard | Ya | Ya | Ya |
| Menambah dan mengubah mahasiswa | Ya | Tidak | Tidak |
| Mengimpor mahasiswa dari Excel/CSV | Ya | Tidak | Tidak |
| Menambah dan mengubah dosen | Ya | Tidak | Tidak |
| Mengimpor jadwal dari PDF/Excel | Ya | Tidak | Tidak |
| Menambah, mengubah, menghapus sesi jadwal | Ya | Tidak | Tidak |
| Melihat seluruh sesi jadwal | Ya | Hanya sesi yang diampu | Hanya sesi cohort/kelas sendiri |
| Menampilkan token QR sesi | Tidak | Ya, untuk sesi yang diampu | Tidak |
| Melakukan presensi | Tidak | Tidak | Ya, untuk sesi yang memenuhi syarat |
| Melihat foto presensi | Ya, semua | Ya, sesi yang diampu | Ya, milik sendiri |
| Mengajukan izin/sakit/cuti | Tidak | Tidak | Ya |
| Menyetujui atau menolak izin | Ya | Tidak | Tidak |
| Melihat lampiran izin | Ya, semua | Tidak | Ya, milik sendiri |
| Mengubah koordinat dan radius kampus | Ya | Tidak | Tidak |
| Mengubah `wajib_qr` | Ya | Tidak | Tidak |
| Menjalankan ekspor Excel/PDF | Ya | Ya, sesi yang diampu | Tidak |
| Membaca audit log melalui antarmuka | Tidak ada halaman khusus | Tidak | Tidak |

### 3.3 Alur Autentikasi dan Sesi

#### 3.3.1 Mahasiswa

1. Pengguna membuka `GET /`. Closure rute memeriksa `Auth::guard('karyawan')->check()`. Jika sudah masuk, pengguna dialihkan ke `route('dashboard')`. Jika belum, sistem menampilkan `auth.login`.
2. Form login mengirim `POST /proseslogin` dengan `nik` dan `password`. Rute ini memakai `throttle:5,1`, sehingga maksimum lima percobaan per menit per alamat IP.
3. `AuthController::proseslogin` memvalidasi kedua field sebagai string wajib, lalu memanggil `Auth::guard('karyawan')->attempt()`.
4. Jika berhasil, sesi diregenerasi melalui `$request->session()->regenerate()` untuk mencegah session fixation, lalu pengguna dialihkan ke `redirect()->intended(route('dashboard'))`.
5. Jika gagal, pengguna dikembalikan ke form dengan pesan `NIM atau Password yang Anda masukkan salah.` dan hanya `nik` yang dipertahankan sebagai input lama.
6. `POST /logout` memanggil `Auth::guard('karyawan')->logout()`, lalu `invalidate()` dan `regenerateToken()`, kemudian mengalihkan ke `/` dengan pesan `Anda berhasil logout.`

#### 3.3.2 Admin

1. `GET /panel/login` dilindungi `guest:web`. Jika admin sudah masuk, pengguna dialihkan ke `/panel`.
2. `POST /panel/login` memakai `throttle:5,1` dan memvalidasi `email` serta `password`.
3. Autentikasi memakai `Auth::guard('web')->attempt($credentials, $request->boolean('remember'))`. Opsi `remember` diambil dari checkbox form.
4. Setelah berhasil, sesi diregenerasi dan pengguna dialihkan ke `redirect()->intended('/panel')`.
5. `POST /panel/logout` memanggil `logout()` pada guard `web`, lalu `regenerate()` dan `regenerateToken()`, kemudian mengalihkan ke `route('admin.login')`.

#### 3.3.3 Dosen

1. `GET /dosen/login` dilindungi `guest:dosen`.
2. `POST /dosen/login` memakai `throttle:5,1` dan memvalidasi `nidn_nip` serta `password`.
3. Autentikasi memakai `Auth::guard('dosen')->attempt($credentials, $request->boolean('remember'))`, kemudian sesi diregenerasi dan pengguna dialihkan ke `route('dosen.dashboard')`.
4. `POST /dosen/logout` memanggil `logout()` pada guard `dosen`, meregenerasi sesi dan token, lalu mengalihkan ke `route('dosen.login')`.

#### 3.3.4 Aturan Sesi Bersama

| Aturan | Implementasi |
| --- | --- |
| Tiga sesi terpisah | Guard `web`, `dosen`, dan `karyawan` memakai session driver yang sama tetapi kunci autentikasi berbeda |
| CSRF | Seluruh form POST dan PUT memuat `@csrf` |
| Regenerasi sesi | Dilakukan pada setiap login berhasil |
| Invalidasi sesi | Dilakukan pada logout mahasiswa; logout admin dan dosen memakai `regenerate()` |
| Ingat saya | Tersedia pada login admin dan dosen; login mahasiswa tidak memakai opsi `remember` |
| Pembatasan login | `throttle:5,1` pada ketiga endpoint login |

### 3.4 Alur Pengelolaan Data Mahasiswa

1. Admin membuka `GET /panel/karyawan`. `KaryawanController::index` memvalidasi filter `cari`, `cohort`, dan `kelas`, lalu memakai scope `filterCohortKelas` dan pencarian `nik` atau `nama_lengkap`.
2. Penambahan manual memakai `GET /panel/karyawan/create` dan `POST /panel/karyawan`. Validasi mencakup `nik` unik maksimum 20 karakter, `nama_lengkap` maksimum 100 karakter, `cohort` salah satu dari empat nilai baku, `kelas` salah satu dari A sampai D, `jabatan` maksimum 100 karakter, `no_hp` maksimum 20 karakter, serta `password` minimum 8 karakter dengan konfirmasi.
3. Nilai `kelas` kosong dinormalisasi menjadi `null` sebelum penyimpanan.
4. Perubahan memakai `PUT /panel/karyawan/{karyawan}`. `nik` tidak dapat diubah. Password hanya diperbarui jika field password diisi.
5. Penghapusan memakai `DELETE /panel/karyawan/{karyawan}`. Relasi `presensi` dan `pengajuan_izin` memakai `onDelete('cascade')`, sehingga riwayat ikut terhapus.
6. Impor massal memakai `POST /panel/karyawan/import` dengan berkas `xlsx`, `xls`, atau `csv` maksimum 5 MB. Opsi `default_password` minimum 8 karakter dan `update_existing` menentukan apakah data dengan NIK yang sama diperbarui. `MahasiswaImport` mengumpulkan baris gagal ke `import_errors` untuk ditampilkan kembali.
7. Unduhan templat impor memakai `GET /panel/karyawan/template` melalui `MahasiswaTemplateExport`.

### 3.5 Alur Pengelolaan Data Dosen

1. Admin membuka `GET /panel/dosen`. Pencarian mencakup `nidn_nip`, `nama_lengkap`, dan `alias_pdf`, dengan paginasi 10 baris.
2. Penambahan memakai `POST /panel/dosen`. Validasi mencakup `nidn_nip` unik maksimum 30 karakter, `nama_lengkap` maksimum 120 karakter, `gelar_atau_jabatan` dan `alias_pdf` maksimum 120 karakter, `email` unik maksimum 150 karakter, `no_hp` maksimum 20 karakter, serta password minimum 8 karakter dengan konfirmasi.
3. Jika `alias_pdf` dikosongkan saat pembuatan, sistem memakai `nama_lengkap` sebagai alias.
4. Perubahan memakai `PUT /panel/dosen/{dosen}` dengan aturan unik yang mengabaikan ID dosen yang sedang diubah.
5. Penghapusan memakai `DELETE /panel/dosen/{dosen}`. Relasi pivot `jadwal_kuliah_dosen` memakai `cascadeOnDelete`, sehingga keterkaitan jadwal ikut terhapus.
6. `alias_pdf` dan `nama_lengkap` dipakai oleh `Dosen::cocokDenganTeksPdf()` saat impor jadwal untuk mencocokkan nama dosen pada berkas PDF dengan akun dosen. Pencocokan menghapus gelar umum dan tanda baca, lalu memeriksa kecocokan substring dengan panjang minimum tiga karakter.

### 3.6 Alur Penyusunan Jadwal Kuliah

#### 3.6.1 Pratinjau Impor PDF atau Excel

1. Admin membuka `GET /panel/jadwal/import`.
2. Form mengirim berkas ke `POST /panel/jadwal/import/preview` melalui field `file_jadwal` atau `file_pdf`. Salah satu wajib ada. Format yang diterima adalah `pdf`, `xlsx`, dan `xls`, dengan ukuran maksimum 10 MB.
3. Berkas disimpan ke disk `public` pada `uploads/jadwal_pdf` atau `uploads/jadwal_excel` sesuai ekstensi.
4. Berkas PDF diparsing oleh `PdfJadwalParserService`, yang membaca fragmen teks PDF, mengelompokkan baris logis, mendeteksi kolom cohort/kelas, mendeteksi banner tanggal, dan membangun item jadwal.
5. Berkas Excel diparsing oleh `ExcelJadwalParserService`, yang membaca grid setiap sheet, mendeteksi kolom waktu dan mata kuliah, mendeteksi tanggal baris, serta mengekstrak slot jadwal.
6. Kedua parser memakai `JadwalParserSupport` untuk membangun item dan mendeduplikasi hasil. Keluaran berisi `meta` (`minggu_ke`, `tahun_akademik`, `jumlah_halaman`, `jumlah_terbaca`), `items`, dan `warnings`.
7. Halaman `admin.jadwal.preview` menampilkan setiap item beserta pilihan dosen pengampu. Peringatan parser ditampilkan agar admin dapat memeriksa baris yang meragukan.

#### 3.6.2 Penerbitan Hasil Pratinjau

1. Admin memilih baris melalui checkbox `rows.*.include`, kemudian mengirim `POST /panel/jadwal/import/store`.
2. Validasi memeriksa `tanggal` berformat `Y-m-d`, `cohort` termasuk daftar baku, `kelas` termasuk A sampai D atau kosong, `jam_mulai` dan `jam_selesai` berformat `HH:MM` atau `HH:MM:SS`, `pertemuan_ke` antara 1 sampai 50, `mata_kuliah` maksimum 200 karakter, serta `dosen_ids` yang harus ada di tabel `dosen`.
3. Jika tidak ada baris yang dipilih, sistem kembali ke form impor dengan pesan kesalahan.
4. Seluruh penyimpanan berjalan di dalam `DB::transaction`.
5. Jika `replace_existing` dicentang dan `minggu_ke` diisi, sistem menghapus sesi pada minggu dan cohort yang sama sebelum menyimpan.
6. Setiap baris disimpan melalui `JadwalKuliah::updateOrCreate` dengan kunci `tanggal`, `cohort`, `kelas`, `jam_mulai`, dan `mata_kuliah`. Nilai yang diperbarui mencakup `minggu_ke`, `tahun_akademik`, `jam_selesai`, `pertemuan_ke`, `dosen_pengampu`, dan `sumber_file`.
7. Relasi dosen disinkronkan melalui `$jadwal->dosen()->sync($dosenIds)`.
8. Sistem mengalihkan ke `admin.jadwal.index` dengan filter `minggu_ke` dan pesan jumlah sesi yang diterbitkan.

#### 3.6.3 Pengelolaan Manual

| Aksi | Rute | Perilaku |
| --- | --- | --- |
| Daftar dan filter | `GET /panel/jadwal` | Filter `minggu_ke`, `tanggal`, `cohort`, `kelas` (termasuk `_null`), dan `dosen_id`; paginasi 20 baris |
| Form tambah | `GET /panel/jadwal/create` | Menampilkan daftar dosen |
| Simpan | `POST /panel/jadwal` | Validasi `buka_sebelum_menit` dan `toleransi_terlambat_menit` antara 0 sampai 120, lalu sinkronisasi dosen |
| Form ubah | `GET /panel/jadwal/{jadwal}/edit` | Memuat relasi dosen |
| Perbarui | `PUT /panel/jadwal/{jadwal}` | Validasi sama dengan penyimpanan, lalu sinkronisasi dosen |
| Hapus | `DELETE /panel/jadwal/{jadwal}` | Menghapus sesi; presensi terkait ikut terhapus melalui `cascadeOnDelete` |

### 3.7 Alur Presensi Mahasiswa

#### 3.7.1 Prasyarat Konfigurasi

| Prasyarat | Sumber | Perilaku bila tidak terpenuhi |
| --- | --- | --- |
| Koordinat kampus | `pengaturan_kantor.lat_kantor` dan `lng_kantor` | Sistem memakai fallback `-6.200000` dan `106.816666` serta menandai `konfigBelumDiatur` |
| Radius maksimum | `pengaturan_kantor.radius_maks` | Sistem memakai fallback 100 meter |
| Kewajiban QR | `pengaturan_kantor.wajib_qr` | Bila baris pengaturan tidak ada, nilai dianggap `true` |
| Sesi aktif | `jadwal_kuliah` untuk cohort/kelas mahasiswa pada tanggal hari ini | Halaman menampilkan pesan tidak ada sesi |
| Jendela waktu | `jam_mulai - buka_sebelum_menit` sampai `jam_selesai` | Tombol presensi tidak aktif dan server menolak penyimpanan |

#### 3.7.2 Langkah pada Halaman Presensi

1. `GET /presensi` boleh menyertakan `jadwal_id`. Sistem mengambil seluruh jadwal hari ini untuk cohort/kelas mahasiswa melalui scope `untukMahasiswa`, lalu memilih sesi default melalui `JadwalKuliah::pilihSesiDefault()`.
2. Sesi default dipilih dengan urutan: sesi yang belum dipresensi dan sedang dibuka, lalu sesi yang belum dibuka paling awal, lalu sesi terakhir.
3. Halaman menampilkan tiga panel: foto selfie, verifikasi lokasi GPS, dan verifikasi QR.
4. Kamera selfie dijalankan melalui `getUserMedia` dengan `facingMode: 'user'`. Tombol ambil foto menggambar bingkai video ke kanvas dengan sisi maksimum 960 piksel, mencerminkannya secara horizontal, lalu menghasilkan data URI `image/jpeg` dengan kualitas 0,85.
5. Lokasi diambil melalui Geolocation API. Jarak dihitung dengan Haversine di browser untuk umpan balik, lalu dihitung ulang di server.
6. Jika `wajib_qr` aktif, mahasiswa memindai QR melalui jsQR atau mengetik kode 6 digit.
7. Tombol simpan baru aktif ketika foto, GPS, jarak dalam radius, dan QR (bila wajib) terpenuhi.
8. Form mengirim `POST /presensi` dengan field `jadwal_kuliah_id`, `foto`, `latitude`, `longitude`, `jarak`, dan `qr_token`.

#### 3.7.3 Urutan Validasi Server

| Urutan | Pemeriksaan | Kode sumber | Respons kegagalan |
| --- | --- | --- | --- |
| 1 | Validasi field wajib dan tipe | `PresensiController::store` | Kembali dengan error validasi Laravel |
| 2 | Kepemilikan sesi | `JadwalKuliah::untukMahasiswa($mahasiswa)->whereKey((int) $request->input('jadwal_kuliah_id'))` | `Jadwal kuliah tersebut bukan milik angkatan/kelas Anda.` |
| 3 | Jendela waktu | `$jadwal->isSedangBuka($sekarang)` | Pesan memuat nama mata kuliah, jam buka, jam tutup, dan tanggal |
| 4 | Token QR | `QrSesiService::validasi()` bila `wajib_qr` aktif | `Kode QR presensi tidak valid atau sudah kedaluwarsa.` |
| 5 | Presensi ganda | `Presensi::where('nik')->where('jadwal_kuliah_id')->exists()` | `Anda sudah melakukan presensi pada sesi mata kuliah ini.` |
| 6 | Radius Haversine | `hitungHaversine()` dibandingkan `radius_maks` | Pesan memuat jarak aktual dan batas radius |
| 7 | Format foto | Pemisahan koma dan `base64_decode($fotoData[1], true)` | `Format foto tidak valid. Silakan ambil foto ulang.` |
| 8 | Penyimpanan | `Storage::disk('local')->put()` dan `Presensi::create()` | Alih ke dashboard dengan pesan berhasil dan status tepat waktu atau terlambat |

#### 3.7.4 Penyimpanan Bukti

| Aspek | Nilai |
| --- | --- |
| Disk | `local` |
| Direktori | `uploads/absensi` |
| Pola nama | `{nik}-{Y-m-d}-s{jadwal_kuliah_id}.jpg` |
| Format | JPEG hasil kanvas |
| Kolom path | `presensi.foto_in` |
| Kolom koordinat | `presensi.lokasi_in` berisi `latitude,longitude` |
| Kolom tanggal | `presensi.tgl_presensi` diambil dari `jadwal_kuliah.tanggal` |
| Kolom jam | `presensi.jam_in` diambil dari `Carbon::now(config('app.timezone'))` |

#### 3.7.5 Perhitungan Keterlambatan

1. `Presensi::isTerlambat()` membandingkan `jam_in` dengan `batasJamTepatWaktu()`.
2. Jika presensi memiliki `jadwal_kuliah_id`, batas diambil dari `jadwal_kuliah.jam_mulai + toleransi_terlambat_menit`.
3. Jika tidak memiliki jadwal atau jadwal tidak ditemukan, batas memakai konstanta `Presensi::BATAS_TERLAMBAT = '08:30:00'`.
4. `terlambatMenit()` mengembalikan selisih menit dengan nilai minimum 1 jika terlambat, dan 0 jika tepat waktu atau belum hadir.

### 3.8 Alur Token QR Sesi

#### 3.8.1 Penerbitan oleh Dosen

1. Dosen membuka detail sesi melalui `GET /dosen/jadwal/{jadwal}`. `pastikanDosenPengampu()` memeriksa relasi `jadwal_kuliah_dosen`. Jika dosen tidak terdaftar, sistem mengembalikan 403.
2. Halaman detail memuat token melalui `GET /dosen/jadwal/{jadwal}/qr-token`.
3. `QrSesiService::buatUntukJadwal()` mengembalikan JSON dengan field berikut.

| Field | Makna |
| --- | --- |
| `jadwal_kuliah_id` | ID sesi |
| `qr_payload` | String `{jadwalId}.{jendela}.{16 karakter HMAC}` |
| `kode_6_digit` | Enam digit hasil HMAC modulo 1.000.000, dipad dengan nol di kiri |
| `jendela` | Nomor jendela waktu 30 detik |
| `durasi_detik` | Nilai tetap 30 |
| `berlaku_sampai` | Waktu ISO8601 akhir jendela |
| `detik_tersisa` | Sisa detik pada jendela berjalan |

#### 3.8.2 Struktur dan Validasi

| Aspek | Implementasi |
| --- | --- |
| Algoritma | HMAC-SHA256 |
| Kunci | `config('app.key')` atau nilai yang diberikan ke konstruktor |
| Pesan payload | `qr\|{jadwalId}\|{jendela}` |
| Pesan kode | `kode\|{jadwalId}\|{jendela}` |
| Panjang tanda tangan | 16 karakter heksadesimal pertama |
| Jendela berlaku | Jendela saat ini dan jendela sebelumnya |
| Perbandingan | `hash_equals()` untuk mencegah perbandingan berbasis waktu |
| Batas panjang token | Maksimum 128 karakter |
| Penerimaan kode | Hanya jika token cocok dengan pola enam digit |
| Pengguna token | Dosen penerbit dan mahasiswa peserta sesi |

### 3.9 Alur Pengajuan Izin, Sakit, dan Cuti

1. Mahasiswa membuka `GET /pengajuan/create`.
2. Form mengirim `POST /pengajuan` dengan `tgl_mulai`, `tgl_selesai`, `jenis`, `keterangan`, dan `lampiran` opsional. Rute memakai `throttle:15,1`.
3. Validasi memeriksa `tgl_selesai` setelah atau sama dengan `tgl_mulai`, `jenis` termasuk `izin`, `sakit`, atau `cuti`, `keterangan` maksimum 500 karakter, serta lampiran `jpg`, `jpeg`, `png`, atau `pdf` maksimum 2 MB.
4. Sistem memeriksa tumpang tindih dengan pengajuan lain milik NIK yang sama yang statusnya bukan `ditolak`. Tumpang tindih mencakup irisan awal, irisan akhir, dan rentang yang membungkus pengajuan baru.
5. Lampiran disimpan ke disk `local` pada `uploads/lampiran_izin` dengan nama `{nik}-{YmdHis}.{ext}`.
6. Baris baru selalu dibuat dengan `status = 'menunggu'`.
7. Mahasiswa dialihkan ke `route('pengajuan.index')` dengan pesan berhasil.
8. Halaman riwayat menampilkan pengajuan milik sendiri, diurutkan menurut `tgl_mulai` menurun, dengan paginasi 10 baris.

### 3.10 Alur Keputusan Admin dan Audit

#### 3.10.1 Daftar Pengajuan

1. Admin membuka `GET /panel/pengajuan-izin`.
2. Filter yang divalidasi adalah `bulan`, `tahun`, `jenis`, `status`, dan `q`.
3. Pencarian `q` mencocokkan `nik` atau `nama_lengkap` melalui relasi `karyawan`.
4. Urutan menempatkan status `menunggu` lebih dahulu, lalu `tgl_mulai` menurun, lalu `id` menurun.
5. Ringkasan menghitung total, jumlah `menunggu`, jumlah `disetujui`, dan jumlah `ditolak`.
6. Setiap baris berstatus `menunggu` menampilkan aksi Setujui dan Tolak.

#### 3.10.2 Persetujuan

1. Admin mengirim `POST /panel/pengajuan-izin/{pengajuan}/setujui`.
2. Status diubah menjadi `disetujui` dan `alasan_tolak` dikosongkan.
3. `AuditLogger::catat()` menulis `action = pengajuan.setujui`, nilai lama `status`, nilai baru `status`, aktor, target, dan alamat IP.
4. Admin kembali ke halaman sebelumnya dengan pesan berhasil.

#### 3.10.3 Penolakan

1. Admin mengirim `POST /panel/pengajuan-izin/{pengajuan}/tolak` dengan `alasan_tolak` opsional maksimum 500 karakter.
2. Jika alasan kosong, sistem memakai `Ditolak oleh administrator.`
3. Status diubah menjadi `ditolak` dan `alasan_tolak` diisi.
4. Audit menulis `action = pengajuan.tolak`, nilai lama `status`, serta nilai baru `status` dan `alasan_tolak`.

#### 3.10.4 Dampak Status

| Status | Dihitung pada rekap | Tampil pada ringkasan admin | Dapat diubah admin |
| --- | --- | --- | --- |
| `menunggu` | Tidak | Ya | Ya |
| `disetujui` | Ya | Ya | Ya |
| `ditolak` | Tidak | Ya | Ya |

### 3.11 Alur Monitoring, Rekapitulasi, dan Ekspor

#### 3.11.1 Monitoring Harian Admin

1. `GET /panel/presensi` menerima filter `tanggal`, `cohort`, `kelas`, dan `jadwal_id`.
2. Tanggal default adalah hari ini.
3. Jika `jadwal_id` diisi, sistem memanggil `RekapKehadiranService::daftarHadirSesi()` dan menampilkan rekap per sesi.
4. Jika `jadwal_id` kosong, sistem memakai `buildMonitoringQuery()` yang menggabungkan `karyawan` dengan `presensi` pada tanggal terpilih dan `jadwal_kuliah` melalui `leftJoin`.
5. Query memilih `presensi.id as presensi_id` agar tautan foto dapat menunjuk rute `files.absensi`.
6. Ringkasan menampilkan total mahasiswa, jumlah hadir, jumlah terlambat, jumlah izin, dan jumlah belum hadir.

#### 3.11.2 Rekap per Sesi

`RekapKehadiranService::daftarHadirSesi()` menghasilkan baris untuk setiap mahasiswa pada cohort/kelas sesi, dengan aturan status berikut.

| Kondisi | Status baris | Penghitung ringkasan |
| --- | --- | --- |
| Presensi ada, tidak terlambat | `hadir` | `hadir_tepat` |
| Presensi ada, terlambat | `terlambat` | `terlambat` |
| Tidak ada presensi, ada izin disetujui | `izin`, `sakit`, atau `cuti` | `izin_sakit` |
| Tidak ada presensi dan tidak ada izin | `belum_hadir` | `belum_hadir` |

Ringkasan mengembalikan `total_mahasiswa`, `hadir_tepat`, `terlambat`, `total_hadir`, `izin_sakit`, dan `belum_hadir`.

#### 3.11.3 Rekap Bulanan

1. `GET /panel/rekap` menerima `bulan`, `tahun`, `cohort`, dan `kelas`.
2. `rekapBulanan()` mengambil seluruh mahasiswa sesuai filter, seluruh jadwal pada bulan tersebut, presensi berisi `jam_in`, dan izin berstatus `disetujui` yang beririsan dengan bulan.
3. Untuk setiap mahasiswa, sesi yang dihitung adalah sesi dengan cohort yang sama dan kelas yang sama atau `kelas` kosong.
4. `jumlah_hadir` adalah jumlah baris presensi.
5. `jumlah_terlambat` adalah jumlah presensi yang `isTerlambat()`.
6. `jumlah_tepat_waktu` adalah `jumlah_hadir - jumlah_terlambat`.
7. `jumlah_izin` adalah jumlah sesi yang tidak dihadiri tetapi tercakup pengajuan disetujui.
8. `jumlah_tidak_hadir` adalah `total_sesi - jumlah_hadir - jumlah_izin`, dengan batas minimum 0.

#### 3.11.4 Ekspor

| Rute | Kelas ekspor | Pola nama berkas | Isi |
| --- | --- | --- | --- |
| `GET /panel/presensi/export/excel` | `MonitoringPresensiExport` | `monitoring-presensi-{tanggal}.xlsx` | Monitoring harian atau rekap sesi |
| `GET /panel/presensi/export/pdf` | View `admin.presensi.pdf` | `monitoring-presensi-{tanggal}.pdf` | Monitoring harian atau rekap sesi |
| `GET /panel/rekap/export/excel` | `RekapPresensiExport($rekap, $bulan, $tahun)` | `rekap-presensi-{bulan}-{tahun}.xlsx` | Rekap bulanan per mahasiswa |
| `GET /panel/rekap/export/pdf` | View `admin.rekap.pdf` | `rekap-presensi-{bulan}-{tahun}.pdf` | Rekap bulanan per mahasiswa |
| `GET /dosen/jadwal/{jadwal}/export/excel` | `DosenSesiPresensiExport` | `presensi-sesi-{id}-{tanggal}.xlsx` | Daftar hadir sesi dosen |
| `GET /dosen/jadwal/{jadwal}/export/pdf` | View `dosen.jadwal.pdf` | `presensi-sesi-{id}-{tanggal}.pdf` | Daftar hadir sesi dosen |

### 3.12 Alur Akses Berkas Privat

1. Berkas selfie dan lampiran izin tidak dapat diakses melalui `public/storage`.
2. Tautan foto mengarah ke `route('files.absensi', $presensi)` atau `route('files.izin', $pengajuan)`.
3. `PrivateFileController` memakai route model binding untuk `Presensi` dan `PengajuanIzin`.
4. Aturan absensi: guard `web` selalu diizinkan; mahasiswa diizinkan jika `nik` sama; dosen diizinkan jika terdaftar sebagai pengampu pada sesi presensi.
5. Aturan izin: guard `web` selalu diizinkan; mahasiswa diizinkan jika `nik` sama; dosen tidak diizinkan.
6. Jika tidak berhak, sistem mengembalikan 403 dengan pesan yang sesuai.
7. Jika path kosong atau berkas tidak ada di disk `local`, sistem mengembalikan 404 dengan pesan `Berkas tidak ditemukan.`
8. Berkas dikirim sebagai `StreamedResponse` melalui `Storage::disk('local')->response($path)`.

### 3.13 Diagram Sekuens Presensi

```text
Mahasiswa        Browser              Laravel                    MySQL              Disk local
   |                |                    |                         |                    |
   | buka /presensi |                    |                         |                    |
   |--------------->| GET /presensi      |                         |                    |
   |                |------------------->| ambil jadwal hari ini   |                    |
   |                |                    |------------------------>|                    |
   |                |<-------------------| view + konfigurasi      |                    |
   | izin kamera    |                    |                         |                    |
   |--------------->| getUserMedia       |                         |                    |
   | ambil foto     |                    |                         |                    |
   |--------------->| kanvas JPEG 0,85   |                         |                    |
   | ambil GPS      |                    |                         |                    |
   |--------------->| Geolocation API    |                         |                    |
   | pindai QR      |                    |                         |                    |
   |--------------->| jsQR               |                         |                    |
   | kirim form     |                    |                         |                    |
   |--------------->| POST /presensi     |                         |                    |
   |                |------------------->| validasi sesi dan waktu |                    |
   |                |                    |------------------------>|                    |
   |                |                    | validasi QR             |                    |
   |                |                    | cek presensi ganda      |                    |
   |                |                    |------------------------>|                    |
   |                |                    | hitung Haversine        |                    |
   |                |                    | simpan JPEG             |                    |
   |                |                    |---------------------------------------------->|
   |                |                    | simpan presensi         |                    |
   |                |                    |------------------------>|                    |
   |                |<-------------------| redirect dashboard      |                    |
   |                |<-------------------| pesan berhasil          |                    |
```

### 3.14 Diagram Sekuens Pengajuan Izin

```text
Mahasiswa          Laravel                         MySQL                 Disk local
   |                  |                              |                       |
   | GET /pengajuan/create                           |                       |
   |----------------->| tampilkan form               |                       |
   | POST /pengajuan  |                              |                       |
   |----------------->| validasi field dan lampiran  |                       |
   |                  | cek tumpang tindih           |                       |
   |                  |----------------------------->|                       |
   |                  | simpan lampiran              |                       |
   |                  |----------------------------------------------------->|
   |                  | simpan status menunggu       |                       |
   |                  |----------------------------->|                       |
   |<-----------------| redirect riwayat             |                       |
   |                  |                              |                       |
Admin              |                              |                       |
   | POST setujui     |                              |                       |
   |----------------->| ubah status disetujui        |                       |
   |                  |----------------------------->|                       |
   |                  | tulis audit_logs             |                       |
   |                  |----------------------------->|                       |
```

### 3.15 Ringkasan Titik Kontrol Keamanan per Alur

| Titik kontrol | Alur | Mekanisme |
| --- | --- | --- |
| Kredensial | Login | Validasi, hash password, `attempt()` |
| Session fixation | Login | `session()->regenerate()` |
| Brute force | Login | `throttle:5,1` |
| Otorisasi portal | Semua halaman | Middleware `auth:web`, `auth:dosen`, `auth:karyawan` |
| Otorisasi sesi dosen | Detail, QR, ekspor | `pastikanDosenPengampu()` |
| Otorisasi berkas | Foto dan lampiran | Pemeriksaan guard dan kepemilikan |
| Integritas presensi | Presensi | Scope cohort/kelas, jendela waktu, radius, QR, indeks unik |
| Integritas izin | Pengajuan | Validasi tanggal, cek tumpang tindih, status awal `menunggu` |
| Jejak audit | Pengaturan dan keputusan izin | `AuditLogger` |
| Pembatasan penyalahgunaan | Presensi dan pengajuan | `throttle:15,1` |
| CSRF | Semua form | `@csrf` dan middleware `web` |

## Bab 4 — Desain Antarmuka, Responsivitas, dan Pengalaman Pengguna

### 4.1 Prinsip Desain

1. **Mobile-first untuk mahasiswa.** Portal mahasiswa dioptimalkan untuk layar ponsel dengan bottom navigation, header ringkas, kamera bingkai 3:4, dan dukungan safe-area.
2. **Desktop-first untuk admin dan dosen.** Kedua portal memakai sidebar tetap 260 piksel dan area konten maksimum 1440 piksel.
3. **Konsistensi warna institusi.** Ketiga portal (Mahasiswa, Admin, dan Dosen) diseragamkan melalui `public/assets/css/portal-theme.css` dengan gradasi navy institusional (`#0F2557` hingga `#1E3A8A`), kanvas `#F4F6FA`, font `Plus Jakarta Sans`, dan logo UNHAN RI (`public/assets/img/logo_unhan.png`).
4. **Umpan balik berlapis.** Setiap langkah presensi memiliki badge status, checklist syarat, dan pesan kesalahan spesifik.
5. **Tanpa preflight Tailwind.** Tailwind v4 hanya menyumbang token tema dan utility, sehingga tidak merusak Bootstrap pada portal admin/dosen maupun Mobilekit pada portal mahasiswa.

### 4.2 Palet Warna dan Token

Token didefinisikan pada `public/assets/css/portal-theme.css` dan `public/assets/css/mobile-ux.css` dalam selektor `:root`.

| Token | Nilai | Penggunaan |
| --- | --- | --- |
| `--ux-primary` | `#1e40af` | Aksen utama, ikon aktif, tombol |
| `--ux-primary-dark` | `#1e3a8a` | Judul, tautan aktif sidebar |
| `--ux-primary-soft` | `#eff6ff` | Latar badge dan panel ringan |
| `--ux-slate-50` | `#f8fafc` | Latar kartu alternatif |
| `--ux-slate-100` | `#f1f5f9` | Latar halaman |
| `--ux-slate-200` | `#e2e8f0` | Garis pemisah |
| `--ux-slate-300` | `#cbd5e1` | Garis nonaktif |
| `--ux-slate-500` | `#64748b` | Teks sekunder |
| `--ux-slate-600` | `#475569` | Teks label |
| `--ux-slate-700` | `#334155` | Teks isi |
| `--ux-slate-800` | `#1e293b` | Teks utama |
| `--ux-slate-900` | `#0f172a` | Judul kuat |
| `--ux-success` | `#15803d` | Status hadir dan berhasil |
| `--ux-success-bg` | `#dcfce7` | Latar status berhasil |
| `--ux-danger` | `#b91c1c` | Status gagal dan ditolak |
| `--ux-danger-bg` | `#fee2e2` | Latar status gagal |
| `--ux-warning` | `#b45309` | Status menunggu dan terlambat |
| `--ux-warning-bg` | `#fef3c7` | Latar status menunggu |
| `--ux-info` | `#0369a1` | Status informasi |
| `--ux-info-bg` | `#e0f2fe` | Latar status informasi |

Warna tambahan:

| Elemen | Nilai | Sumber |
| --- | --- | --- |
| Gradien sidebar tiga portal | `linear-gradient(180deg, #0F2557 0%, #1E3A8A 100%)` | `.ux-sidebar`, `.admin-sidebar`, `.dosen-sidebar` pada `portal-theme.css` |
| Kanvas dan kartu seragam | `#F4F6FA` dan `#FFFFFF` (`border: 1px solid #E2E8F0`, `border-radius: 14px`) | `portal-theme.css` |
| Header tabel dan tombol utama | `#F8FAFC` (`11px` uppercase `#475569`) dan `#1D4ED8` (`border-radius: 10px`) | `portal-theme.css` |
| Warna tema browser login & mahasiswa | `#0F2557` / `#1e3a8a` | `meta[name="theme-color"]` |

### 4.3 Tipografi, Ikonografi, dan Komponen

| Unsur | Implementasi |
| --- | --- |
| Font aplikasi | `Plus Jakarta Sans` (dengan fallback sistem) pada `portal-theme.css` dan Instrument Sans melalui Vite |
| Font fallback Tailwind | `ui-sans-serif`, `system-ui`, `sans-serif`, `Apple Color Emoji`, `Segoe UI Emoji`, `Segoe UI Symbol`, dan `Noto Color Emoji` |
| Ikon portal mahasiswa | Ionicons 5.0.0 dari `unpkg.com`, dirender sebagai `<ion-icon>` |
| Ikon portal admin | Karakter teks dan simbol: `IF`, `MH`, `DS`, `JD`, `PR`, `RK`, `IZ`, `▦`, dan `⚙` |
| Ikon portal dosen | Karakter `DS` dan `▦` |
| Kartu | `.ux-card`, `.ux-stat-card`, `.admin-stat-card`, `.dosen-stat-card` |
| Badge status | `.ux-badge`, `.ux-badge-menunggu`, `.ux-badge-disetujui`, `.ux-badge-ditolak`, `.ux-badge-cuti` |
| Checklist | `.ux-checklist`, `.ux-check-badge`, `.is-ok`, `.is-pending` |
| Tombol sentuh | `.ux-btn-touch` dengan tinggi minimum untuk jari |
| Bingkai kamera | `.ux-camera-frame` dengan `aspect-ratio: 3 / 4` |
| Bingkai riwayat | `#histori-section img` dengan `aspect-ratio: 3 / 4` |

### 4.4 Tiga Kerangka Layout

| Aspek | Portal mahasiswa | Portal admin | Portal dosen |
| --- | --- | --- | --- |
| Berkas layout | `layout/presensi.blade.php` | `layout/admin.blade.php` | `layout/dosen.blade.php` |
| CSS dasar | `assets/css/style.css`, `assets/css/mobile-ux.css`, `assets/css/portal-theme.css`, bundel Vite | Bootstrap 5.3.3 dari CDN dan `assets/css/portal-theme.css` | Bootstrap 5.3.3 dari CDN dan `assets/css/portal-theme.css` |
| Sidebar desktop | `layout/sidebar.blade.php`, lebar 260 piksel, gradien navy | `.admin-sidebar`, lebar 260 piksel, gradien navy | `.dosen-sidebar`, lebar 260 piksel, gradien navy |
| Navigasi mobile | `layout/bottomNav.blade.php` dengan lima item simetris (`20%` per kolom) | Sidebar berubah menjadi blok statis pada maksimum 767,98 piksel | Sidebar berubah menjadi blok statis pada maksimum 767,98 piksel |
| Header | `.ux-mobile-header` berisi `.ux-mobile-topbar` (logo UNHAN RI, `E-Presensi GPS`, pintasan `Profil`) dan `@yield('header')` | `.admin-topbar` dengan judul dan tanggal | `.dosen-topbar` dengan judul dan tanggal |
| Area konten | `#appCapsule` dengan padding bawah 76 piksel dan safe-area | `.admin-content` maksimum 1440 piksel | `.dosen-content` maksimum 1440 piksel |
| Pemisahan peran | Hanya guard `karyawan` | Hanya guard `web` | Hanya guard `dosen` |
| Penanda merek | Logo UNHAN RI, `E-Presensi GPS`, dan `Portal Mahasiswa` | Logo UNHAN RI, `E-Presensi GPS`, dan `Portal Admin` | Logo UNHAN RI, `E-Presensi GPS`, dan `Portal Dosen` |

### 4.5 Struktur Shell Portal Mahasiswa

1. `<!doctype html>` dengan atribut `lang="id"`.
2. Meta viewport memuat `viewport-fit=cover` agar area aman perangkat iOS dapat dibaca melalui `env(safe-area-inset-*)`.
3. Meta `apple-mobile-web-app-capable` dan `apple-mobile-web-app-status-bar-style` bernilai `black-translucent`.
4. `@vite(['resources/css/app.css', 'resources/js/app.js'])` memuat bundel hasil build, bukan Tailwind Play CDN.
5. `@include('layout.sidebar')` selalu dirender, tetapi disembunyikan melalui CSS pada layar di bawah 992 piksel.
6. `@yield('header')` di dalam `.ux-mobile-header` hanya tampil pada layar di bawah 992 piksel.
7. `@include('layout.bottomNav')` tidak dirender pada `presensi.index` dan tidak dirender jika view mendefinisikan section `hide_bottom_nav`.
8. `@include('layout.script')` memuat jQuery 3.4.1, Popper, Bootstrap, Ionicons 5.0.0, `base.js`, dan pendengar event `offline` yang menampilkan peringatan koneksi.
9. `@stack('scripts')` memuat skrip khusus halaman, termasuk Leaflet dan jsQR pada halaman presensi.

### 4.6 Breakpoint dan Perilaku Responsif

| Media query | Perilaku |
| --- | --- |
| `max-width: 991.98px` | Sidebar mahasiswa disembunyikan; header mobile ditampilkan; bottom navigation ditampilkan; kolom utama tanpa padding kiri 260 piksel |
| `min-width: 992px` | Sidebar mahasiswa ditampilkan sebagai `position: fixed`; header mobile disembunyikan; bottom navigation disembunyikan; kolom utama memiliki padding kiri 260 piksel |
| `min-width: 768px` | Grid dua kolom `.ux-grid-md-2` aktif |
| `min-width: 1024px` | Grid dua kolom besar dan grid dua belas kolom aktif |
| `max-width: 767.98px` | Sidebar admin dan dosen berubah dari `fixed` menjadi statis selebar layar; topbar dan padding konten mengecil |

Breakpoint 992 piksel menjadi batas tunggal peralihan portal mahasiswa dari mode ponsel ke mode desktop. Breakpoint 768 piksel menjadi batas peralihan portal admin dan dosen.

### 4.7 Bottom Navigation Lima Item Simetris & Akses Profil Mobile

| Urutan | Label | Rute | Ikon aktif | Ikon nonaktif | Penanda aktif |
| --- | --- | --- | --- | --- | --- |
| 1 | Beranda | `dashboard` | `home` | `home-outline` | `routeIs('dashboard')` |
| 2 | Jadwal | `jadwal.index` | `book` | `book-outline` | `routeIs('jadwal.*')` |
| 3 | Tombol kamera | `presensi.index` | `camera` di dalam `.action-button.large` | Tidak berlaku | Tidak memakai status aktif |
| 4 | Riwayat | `presensi.histori` | `calendar` | `calendar-outline` | `routeIs('presensi.histori')` |
| 5 | Izin | `pengajuan.index` | `document-text` | `document-text-outline` | `routeIs('pengajuan.*')` |

Simetri visual dijaga dengan membagi kelima slot secara merata (`20%` per kolom) sehingga tombol kamera tepat berada di titik tengah layar pada `< 992px` dan tetap tersembunyi pada `>= 992px`. Akses profil pada perangkat mobile tersedia melalui tombol pintasan di `.ux-mobile-topbar` pada seluruh halaman serta kartu sambutan biru (`.ux-home-hero-card`) di beranda yang menjadi tautan ke rute `profil` dengan indikator panah kanan, sementara menu `Profil` tetap dipertahankan pada sidebar desktop.

Pas foto pengguna pada beranda (`.ux-avatar` lebar `56px`), sidebar mahasiswa (`42px`), halaman profil (`76px`), daftar/edit mahasiswa admin, serta thumbnail monitoring presensi menggunakan bingkai formal vertikal rasio `3:4` (`aspect-ratio: 3 / 4`, `border-radius: 8px`, `object-fit: cover`, `object-position: center top`).

### 4.8 Header Mobile dan Safe-Area

| Aturan | Nilai |
| --- | --- |
| Tinggi minimum header | `calc(56px + env(safe-area-inset-top))` |
| Padding atas | `env(safe-area-inset-top)` |
| Padding bawah area konten | `calc(76px + env(safe-area-inset-bottom))` |
| Padding bawah bottom navigation | `calc(4px + env(safe-area-inset-bottom))` |
| Padding atas konten tanpa header | `calc(16px + env(safe-area-inset-top))` |
| Tombol header | Minimum 44 kali 44 piksel |
| Posisi bottom navigation | `fixed`, `bottom: 0`, `z-index: 1020` |
| Latar bottom navigation | `#ffffff` dengan garis atas `--ux-slate-200` dan bayangan `0 -4px 16px rgba(15, 23, 42, 0.06)` |

Dukungan safe-area mencegah konten tertutup notch, dynamic island, dan home indicator pada perangkat iOS. Nilai `viewport-fit=cover` wajib ada agar `env(safe-area-inset-*)` menghasilkan nilai bukan nol.

### 4.9 Bingkai Kamera 3:4 dan Pengambilan Selfie

| Tahap | Implementasi |
| --- | --- |
| Pratinjau | `<video id="selfie-video">` di dalam `.ux-camera-frame` |
| Rasio bingkai | `aspect-ratio: 3 / 4` dengan `overflow: hidden` |
| Objek video | `object-fit: cover` dan `transform: scaleX(-1)` untuk efek cermin |
| Sumber kamera | `navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } })` |
| Pengambilan | `canvas` dengan sisi terpanjang maksimum 960 piksel |
| Skala | Lebar dan tinggi dihitung proporsional terhadap sisi maksimum |
| Pencerminan hasil | `translate(cw, 0)` dan `scale(-1, 1)` sebelum `drawImage` |
| Format keluaran | `canvas.toDataURL('image/jpeg', 0.85)` |
| Pratinjau hasil | `<img id="foto-preview-img">` di dalam bingkai 3:4 dengan garis hijau |
| Penghentian kamera | `track.stop()` pada semua track dan `video.srcObject = null` |
| Pengulangan | Tombol ulangi mengosongkan `input-foto`, menyembunyikan hasil, dan menyalakan kamera kembali |
| Pembersihan | Event `pagehide` menghentikan stream selfie dan stream QR |

Bingkai 3:4 dipilih agar tampilan kamera konsisten antara pratinjau, hasil foto, kartu riwayat, dan tautan bukti pada halaman monitoring.

### 4.10 Pengalaman Pemindai QR

1. Tombol `Pindai QR Kamera` hanya ditampilkan jika `wajib_qr` aktif.
2. Saat pemindai dibuka, pratinjau selfie disembunyikan, tombol ambil dan ulangi disembunyikan, dan stream selfie dihentikan agar kamera tidak dipakai dua proses sekaligus.
3. Stream QR memakai `getUserMedia` dan elemen `<video id="qr-video">`.
4. Pemindaian memakai `requestAnimationFrame` dan jsQR 1.4.0 dengan opsi `inversionAttempts: 'dontInvert'`.
5. Setiap bingkai digambar ke `<canvas id="qr-canvas">`, lalu `getImageData` diteruskan ke jsQR.
6. Jika QR terbaca, token dianggap valid di sisi klien, status pemindaian diperbarui, pemindai ditutup, dan kamera selfie dipulihkan.
7. Menutup pemindai memanggil `hentikanStreamQr()`, menyembunyikan panel, menampilkan tombol pindai, lalu `pulihkanKameraSelfie()`.
8. `pulihkanKameraSelfie()` menampilkan pratinjau jika foto belum diambil dan menyalakan kembali kamera selfie. Jika foto sudah diambil, pratinjau tetap tersembunyi dan tombol ulangi ditampilkan.
9. Kode 6 digit dapat dimasukkan manual tanpa membuka kamera QR.
10. Validasi akhir tetap dilakukan di server melalui `QrSesiService::validasi()`, sehingga perubahan token di sisi klien tidak dapat melewati pemeriksaan.

### 4.11 Peta dan Verifikasi Lokasi

| Unsur | Implementasi |
| --- | --- |
| Pustaka peta | Leaflet 1.9.4 dari `unpkg.com` |
| Titik kampus | `LAT_KAMPUS` dan `LNG_KAMPUS` dari konfigurasi atau fallback |
| Radius | `RADIUS_MAKS` dari konfigurasi atau fallback 100 meter |
| Lingkaran radius | `L.circle` dengan pusat koordinat kampus |
| Penanda pengguna | `L.marker` pada koordinat hasil Geolocation API |
| Perhitungan jarak | Haversine di browser untuk umpan balik langsung |
| Validasi akhir | Haversine di server pada `PresensiController::store` |
| Status GPS | Badge dan teks status pada panel verifikasi lokasi |

### 4.12 Checklist Kelengkapan Presensi

Halaman presensi menampilkan checklist dengan tiga syarat dan satu tombol simpan. Setiap baris memiliki badge centang dan teks rincian.

| Syarat | Badge saat belum | Badge saat selesai | Sumber status |
| --- | --- | --- | --- |
| Foto selfie | `Belum Diambil` | `Sudah Diambil` | `fotoSudahDiambil` |
| Lokasi GPS | Menunggu koordinat | Jarak dan radius | `gpsSudahDapat`, `jarakKeMeter` |
| QR presensi | `Belum` atau `Opsional` | `Terverifikasi` | `qrSudahValid`, `WAJIB_QR` |
| Tombol simpan | Nonaktif | Aktif | `sinkronkanStatusUI()` |

### 4.13 Portal Admin dan Dosen

| Aspek | Admin | Dosen |
| --- | --- | --- |
| Lebar sidebar | 260 piksel | 260 piksel |
| Penanda merek | Kotak biru bertuliskan `IF` | Kotak teal bertuliskan `DS` |
| Warna aktif navigasi | `#206bc4` dengan latar `#eef5ff` | `#0f766e` dengan latar `#f0fdfa` |
| Label bagian navigasi | `Menu utama` dan `Pengaturan` | Tidak ada label bagian |
| Footer sidebar | Nama, email, dan tombol Keluar | Nama bergelar, NIDN/NIP, dan tombol Keluar |
| Topbar | `Panel Admin Prodi Informatika`, judul halaman, nama, tanggal | `Prodi Informatika · Read-Only Monitoring`, judul halaman, nama, tanggal |
| Pesan flash | Alert Bootstrap `success` dan `error` | Tidak ada alert global pada layout |
| Tabel data | Bootstrap `.table` dengan paginasi Laravel | Bootstrap `.table` dengan paginasi Laravel |
| Tombol aksi | `.btn` Bootstrap dengan ukuran `sm` | `.btn` Bootstrap dengan ukuran `sm` |
| Ekspor | Tombol Excel dan PDF pada halaman monitoring dan rekap | Tombol Excel dan PDF pada detail sesi |

### 4.14 Aksesibilitas dan Ergonomi

| Kontrol | Implementasi |
| --- | --- |
| Label navigasi | `aria-label` pada sidebar mahasiswa, bottom navigation, dan navigasi admin/dosen |
| Status halaman aktif | `aria-current="page"` pada tautan admin yang aktif |
| Umpan balik langsung | `aria-live="polite"` pada checklist presensi |
| Ukuran target sentuh | Tombol header minimum 44 kali 44 piksel; tombol utama memakai `.ux-btn-touch` |
| Kontras teks | Teks putih pada gradien navy; teks slate gelap pada latar terang |
| Status warna | Badge memakai kombinasi warna dan teks, bukan warna saja |
| Pesan kesalahan | Ditampilkan sebagai alert atau `withErrors` dengan pesan spesifik |
| Ikon dekoratif | Ikon status diberi `aria-hidden` pada beberapa elemen admin |
| Pencegahan zoom tak sengaja | Viewport mahasiswa memakai `maximum-scale=1` |

### 4.15 Inventaris Berkas Antarmuka

| Berkas | Peran |
| --- | --- |
| `resources/views/layout/presensi.blade.php` | Shell portal mahasiswa dan pemuatan Vite |
| `resources/views/layout/sidebar.blade.php` | Sidebar navy desktop mahasiswa |
| `resources/views/layout/bottomNav.blade.php` | Bottom navigation enam item |
| `resources/views/layout/script.blade.php` | Skrip Mobilekit dan Ionicons |
| `resources/views/layout/admin.blade.php` | Shell panel admin dengan CSS inline |
| `resources/views/layout/dosen.blade.php` | Shell portal dosen dengan CSS inline |
| `public/assets/css/style.css` | Gaya Mobilekit dan Bootstrap lokal |
| `public/assets/css/mobile-ux.css` | Token warna, sidebar, bottom navigation 5 slot, safe-area, bingkai 3:4, badge, dan checklist |
| `public/assets/css/portal-theme.css` | Design system terpusat lintas 3 portal (gradasi navy, tipografi `Plus Jakarta Sans`, kartu, tabel, tombol, badge status, dan pas foto 3:4) |
| `public/assets/img/logo_unhan.png` | Logo institusional UNHAN RI untuk sidebar, header mobile, dan halaman login |
| `resources/css/app.css` | Tailwind v4 tema dan utility tanpa preflight |
| `resources/js/app.js` | Titik masuk JavaScript Vite |
| `public/assets/manifest.json` | Manifest PWA |
| `public/assets/img/favicon.png` | Favicon 32 piksel |
| `public/assets/img/icon/192x192.png` | Ikon Apple Touch 180 piksel |

## Bab 5 — Rancangan Basis Data

### 5.1 Prinsip dan Konvensi

1. Nama tabel memakai bentuk tunggal Bahasa Indonesia: `karyawan`, `presensi`, `pengajuan_izin`, `jadwal_kuliah`, `dosen`, `pengaturan_kantor`, dan `audit_logs`.
2. Tabel sistem Laravel memakai nama baku: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs`.
3. Kunci utama transaksional memakai `id` bigint unsigned auto-increment, kecuali `karyawan` yang memakai `nik` varchar(20) sebagai primary key string non-increment.
4. Semua tabel transaksional memakai `created_at` dan `updated_at`.
5. Relasi memakai foreign key dengan `cascade` pada penghapusan data induk.
6. Status dan jenis memakai string dengan validasi aplikasi; hanya `pengajuan_izin.jenis` yang memakai tipe `enum`.
7. Kolom bukti menyimpan path relatif terhadap disk, bukan URL publik.
8. Zona waktu aplikasi `Asia/Jakarta` menentukan nilai `Carbon::now()` dan tanggal presensi.

### 5.2 Relasi Antar Tabel

```text
users (admin)
  tidak memiliki relasi langsung ke tabel akademik

karyawan 1 ---- N presensi
karyawan 1 ---- N pengajuan_izin

dosen N ---- N jadwal_kuliah
  melalui jadwal_kuliah_dosen

jadwal_kuliah 1 ---- N presensi

pengaturan_kantor
  tabel konfigurasi tunggal tanpa relasi

audit_logs
  menyimpan actor_type, actor_id, target_type, dan target_id sebagai referensi polimorfik longgar
```

| Relasi | Tipe | Kunci | Perilaku hapus |
| --- | --- | --- | --- |
| `karyawan` ke `presensi` | Satu ke banyak | `presensi.nik` ke `karyawan.nik` | `cascade` |
| `karyawan` ke `pengajuan_izin` | Satu ke banyak | `pengajuan_izin.nik` ke `karyawan.nik` | `cascade` |
| `jadwal_kuliah` ke `presensi` | Satu ke banyak | `presensi.jadwal_kuliah_id` ke `jadwal_kuliah.id` | `cascade` |
| `jadwal_kuliah` ke `dosen` | Banyak ke banyak | `jadwal_kuliah_dosen` | `cascade` pada kedua arah |

### 5.3 Tabel `users`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Identitas admin |
| `name` | varchar(255) | Tidak | Tidak ada | Tidak ada | Nama admin |
| `email` | varchar(255) | Tidak | Tidak ada | Unik `users_email_unique` | Kredensial login |
| `email_verified_at` | timestamp | Ya | `NULL` | Tidak ada | Tidak dipakai pada alur aktif |
| `password` | varchar(255) | Tidak | Tidak ada | Tidak ada | Hash password |
| `remember_token` | varchar(100) | Ya | `NULL` | Tidak ada | Token ingat saya |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Model `User` memakai atribut `Fillable(['name', 'email', 'password'])`, atribut `Hidden(['password', 'remember_token'])`, dan cast `password => hashed`.

### 5.4 Tabel `karyawan`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `nik` | varchar(20) | Tidak | Tidak ada | Primary key | Nomor induk mahasiswa dan kredensial login |
| `nama_lengkap` | varchar(100) | Tidak | Tidak ada | Tidak ada | Nama lengkap |
| `jabatan` | varchar(100) | Ya | `NULL` | Tidak ada | Label tambahan jika cohort kosong |
| `cohort` | varchar(30) | Ya | `NULL` | Indeks `karyawan_cohort_index` | Nilai baku `Cohort-4` sampai `Cohort-7` |
| `kelas` | varchar(10) | Ya | `NULL` | Indeks `karyawan_kelas_index` | Nilai baku `A` sampai `D` |
| `no_hp` | varchar(20) | Ya | `NULL` | Tidak ada | Nomor telepon |
| `email` | varchar(255) | Ya | `NULL` | Unik `karyawan_email_unique` | Email opsional |
| `foto` | varchar(255) | Ya | `NULL` | Tidak ada | Nama berkas foto pada `uploads/karyawan` |
| `password` | varchar(255) | Tidak | Tidak ada | Tidak ada | Hash password |
| `remember_token` | varchar(100) | Ya | `NULL` | Tidak ada | Token ingat saya |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Model `Karyawan` memakai `$primaryKey = 'nik'`, `$keyType = 'string'`, `$incrementing = false`, cast `password => hashed`, serta accessor dan mutator `cohort` dan `kelas` yang memanggil `AkademikNormalizer`.

### 5.5 Tabel `dosen`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Identitas dosen |
| `nidn_nip` | varchar(30) | Tidak | Tidak ada | Unik `dosen_nidn_nip_unique` | Kredensial login |
| `nama_lengkap` | varchar(120) | Tidak | Tidak ada | Tidak ada | Nama tanpa gelar |
| `gelar_atau_jabatan` | varchar(120) | Ya | `NULL` | Tidak ada | Gelar atau jabatan |
| `alias_pdf` | varchar(120) | Ya | `NULL` | Tidak ada | Daftar alias dipisah koma untuk pencocokan PDF |
| `email` | varchar(150) | Ya | `NULL` | Unik `dosen_email_unique` | Email opsional |
| `no_hp` | varchar(20) | Ya | `NULL` | Tidak ada | Nomor telepon |
| `password` | varchar(255) | Tidak | Tidak ada | Tidak ada | Hash password |
| `remember_token` | varchar(100) | Ya | `NULL` | Tidak ada | Token ingat saya |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Model `Dosen` memakai cast `password => hashed`, relasi `belongsToMany` ke `JadwalKuliah`, metode `labelNama()`, `cocokDenganTeksPdf()`, dan `normalisasiNama()`.

### 5.6 Tabel `jadwal_kuliah`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Identitas sesi |
| `minggu_ke` | smallint unsigned | Ya | `NULL` | Indeks `jadwal_kuliah_minggu_ke_index` | Minggu akademik 1 sampai 53 |
| `tahun_akademik` | varchar(20) | Ya | `NULL` | Tidak ada | Label tahun akademik |
| `tanggal` | date | Tidak | Tidak ada | Indeks `jadwal_kuliah_tanggal_index` | Tanggal sesi |
| `cohort` | varchar(30) | Tidak | Tidak ada | Indeks `jadwal_kuliah_cohort_index` | Cohort sasaran |
| `kelas` | varchar(10) | Ya | `NULL` | Indeks `jadwal_kuliah_kelas_index` | Kelas sasaran; `NULL` berarti gabungan |
| `jam_mulai` | time | Tidak | Tidak ada | Tidak ada | Waktu mulai |
| `jam_selesai` | time | Tidak | Tidak ada | Tidak ada | Waktu selesai |
| `pertemuan_ke` | smallint unsigned | Ya | `NULL` | Tidak ada | Nomor pertemuan 1 sampai 50 |
| `mata_kuliah` | varchar(200) | Tidak | Tidak ada | Tidak ada | Nama mata kuliah |
| `dosen_pengampu` | varchar(200) | Ya | `NULL` | Tidak ada | Teks dosen dari sumber jadwal |
| `buka_sebelum_menit` | smallint unsigned | Tidak | `15` | Tidak ada | Menit sebelum jam mulai |
| `toleransi_terlambat_menit` | smallint unsigned | Tidak | `15` | Tidak ada | Menit toleransi keterlambatan |
| `sumber_file` | varchar(255) | Ya | `NULL` | Tidak ada | Path berkas sumber impor |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Indeks gabungan `jadwal_tanggal_cohort_kelas_idx` mencakup `tanggal`, `cohort`, dan `kelas`.

### 5.7 Tabel `jadwal_kuliah_dosen`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Identitas baris pivot |
| `jadwal_kuliah_id` | bigint unsigned | Tidak | Tidak ada | Foreign key dan indeks | Mengarah ke `jadwal_kuliah.id` |
| `dosen_id` | bigint unsigned | Tidak | Tidak ada | Foreign key dan indeks | Mengarah ke `dosen.id` |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Batas unik `jadwal_dosen_unique` mencakup pasangan `jadwal_kuliah_id` dan `dosen_id`. Kedua foreign key memakai `onDelete('cascade')`.

### 5.8 Tabel `presensi`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Identitas presensi |
| `nik` | varchar(20) | Tidak | Tidak ada | Foreign key `fk_presensi_nik` | Mahasiswa pemilik presensi |
| `jadwal_kuliah_id` | bigint unsigned | Ya | `NULL` | Foreign key dan indeks | Sesi yang dihadiri |
| `tgl_presensi` | date | Tidak | Tidak ada | Bagian dari `presensi_nik_jadwal_unique` | Tanggal sesi |
| `jam_in` | time | Ya | `NULL` | Tidak ada | Waktu presensi masuk |
| `foto_in` | varchar(255) | Ya | `NULL` | Tidak ada | Path selfie pada disk `local` |
| `lokasi_in` | varchar(100) | Ya | `NULL` | Tidak ada | Koordinat `latitude,longitude` |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Batas unik `presensi_nik_jadwal_unique` mencakup `nik` dan `jadwal_kuliah_id`, sehingga satu mahasiswa hanya dapat memiliki satu presensi per sesi. Foreign key `fk_presensi_nik` memakai `onDelete('cascade')`. Foreign key `presensi_jadwal_kuliah_id_foreign` juga memakai `onDelete('cascade')`.

Kolom `jam_out`, `foto_out`, dan `lokasi_out` sudah dihapus melalui migrasi `2026_12_07_000004_drop_kolom_pulang_from_presensi_table.php` dan bukan bagian dari skema aktif.

### 5.9 Tabel `pengajuan_izin`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Identitas pengajuan |
| `nik` | varchar(20) | Tidak | Tidak ada | Foreign key pada definisi migrasi | Mahasiswa pengaju |
| `tgl_mulai` | date | Tidak | Tidak ada | Indeks gabungan pada definisi migrasi | Awal rentang |
| `tgl_selesai` | date | Tidak | Tidak ada | Indeks gabungan pada definisi migrasi | Akhir rentang |
| `jenis` | enum(`izin`, `sakit`, `cuti`) | Tidak | Tidak ada | Tidak ada | Jenis pengajuan |
| `keterangan` | text | Tidak | Tidak ada | Tidak ada | Alasan pengajuan |
| `lampiran` | varchar(255) | Ya | `NULL` | Tidak ada | Path lampiran pada disk `local` |
| `status` | varchar(20) | Tidak | `menunggu` | Indeks gabungan pada definisi migrasi | Status keputusan |
| `alasan_tolak` | text | Ya | `NULL` | Tidak ada | Alasan penolakan |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Migrasi `2026_11_04_000001_create_pengajuan_izin_table.php` mendefinisikan foreign key `nik` ke `karyawan.nik` dengan `onDelete('cascade')`, indeks `['nik', 'tgl_mulai']`, dan indeks `['status', 'tgl_mulai']`. Migrasi `2026_12_07_000002_change_pengajuan_izin_status_default.php` mengubah default `status` dari `disetujui` menjadi `menunggu`.

Catatan aktual: pada basis data pengembangan yang tabelnya sudah ada sebelum migrasi dijalankan, blok `Schema::hasTable('pengajuan_izin')` melewati pembuatan tabel beserta foreign key dan indeks tambahan, sehingga `db:table` hanya menampilkan primary key. Instalasi baru yang menjalankan seluruh migrasi dari keadaan kosong memperoleh foreign key dan kedua indeks tersebut.

### 5.10 Tabel `pengaturan_kantor`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Baris konfigurasi tunggal |
| `lat_kantor` | decimal(10,7) | Ya | `NULL` | Tidak ada | Latitude kampus |
| `lng_kantor` | decimal(10,7) | Ya | `NULL` | Tidak ada | Longitude kampus |
| `radius_maks` | int unsigned | Ya | `NULL` | Tidak ada | Radius maksimum dalam meter |
| `wajib_qr` | tinyint(1) | Tidak | `1` | Tidak ada | Kewajiban token QR |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu diperbarui |

Tabel ini dirancang untuk satu baris dengan `id = 1`. `PengaturanKantor::ambil()` mengembalikan baris pertama. `sudahDikonfigurasi()` bernilai benar hanya jika `lat_kantor`, `lng_kantor`, dan `radius_maks` semuanya terisi.

### 5.11 Tabel `audit_logs`

| Kolom | Tipe | Null | Default | Kunci dan indeks | Keterangan |
| --- | --- | --- | --- | --- | --- |
| `id` | bigint unsigned | Tidak | Auto-increment | Primary key | Identitas catatan |
| `actor_type` | varchar(120) | Ya | `NULL` | Indeks gabungan `audit_logs_actor_type_actor_id_index` | Kelas model aktor |
| `actor_id` | varchar(50) | Ya | `NULL` | Indeks gabungan | Identifier aktor |
| `action` | varchar(100) | Tidak | Tidak ada | Tidak ada | Nama aksi |
| `target_type` | varchar(120) | Ya | `NULL` | Indeks gabungan `audit_logs_target_type_target_id_index` | Kelas model target |
| `target_id` | varchar(50) | Ya | `NULL` | Indeks gabungan | Identifier target |
| `old_values` | longtext | Ya | `NULL` | Tidak ada | Nilai lama dalam JSON |
| `new_values` | longtext | Ya | `NULL` | Tidak ada | Nilai baru dalam JSON |
| `ip_address` | varchar(45) | Ya | `NULL` | Tidak ada | Alamat IP aktor |
| `created_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu catatan dibuat |
| `updated_at` | timestamp | Ya | `NULL` | Tidak ada | Waktu catatan diperbarui |

Model `AuditLog` memakai cast `old_values => array` dan `new_values => array`. `AuditLogger::catat()` mengisi `actor_type` dan `actor_id` dari guard pertama yang aktif dengan urutan `web`, `dosen`, lalu `karyawan`, serta `target_type` dan `target_id` dari `getMorphClass()` dan `getKey()`.

### 5.12 Tabel Sistem Laravel

| Tabel | Kolom utama | Fungsi |
| --- | --- | --- |
| `password_reset_tokens` | `email` varchar(255) primary key, `token` varchar(255), `created_at` timestamp null | Reset password bawaan Laravel; tidak dipakai pada antarmuka aktif |
| `sessions` | `id` varchar(255) primary key, `user_id` bigint unsigned null index, `ip_address` varchar(45) null, `user_agent` text null, `payload` longtext, `last_activity` integer index | Penyimpanan sesi berbasis basis data jika driver diubah |
| `cache` | `key` varchar(255) primary key, `value` mediumText, `expiration` bigint index | Cache aplikasi |
| `cache_locks` | `key` varchar(255) primary key, `owner` varchar(255), `expiration` bigint index | Kunci cache atomik |
| `jobs` | `id` bigint unsigned auto-increment, `queue` varchar(255) index, `payload` longText, `attempts` smallint unsigned, `reserved_at` int unsigned null, `available_at` int unsigned, `created_at` int unsigned | Antrean pekerjaan |
| `job_batches` | `id` varchar(255) primary key, `name` varchar(255), `total_jobs` int, `pending_jobs` int, `failed_jobs` int, `failed_job_ids` longText, `options` mediumText null, `cancelled_at` int null, `created_at` int, `finished_at` int null | Batch pekerjaan |
| `failed_jobs` | `id` bigint unsigned auto-increment, `uuid` varchar(255) unique, `connection` varchar(255), `queue` varchar(255), `payload` longText, `exception` longText, `failed_at` timestamp default current, indeks gabungan `connection`, `queue`, `failed_at` | Pekerjaan gagal |

Pada `.env` pengembangan, `SESSION_DRIVER=file` dan `CACHE_STORE=file`, sehingga tabel `sessions` dan `cache` tidak dipakai oleh lingkungan lokal saat ini. Tabel tetap tersedia untuk deployment yang mengubah driver.

### 5.13 Ringkasan Kronologis Migrasi

| Urutan | Berkas migrasi | Perubahan |
| --- | --- | --- |
| 1 | `0001_01_01_000000_create_users_table.php` | Membuat `users`, `password_reset_tokens`, dan `sessions` dengan pemeriksaan `hasTable` |
| 2 | `0001_01_01_000001_create_cache_table.php` | Membuat `cache` dan `cache_locks` |
| 3 | `0001_01_01_000002_create_jobs_table.php` | Membuat `jobs`, `job_batches`, dan `failed_jobs` |
| 4 | `2024_01_01_000010_create_karyawan_table.php` | Membuat `karyawan` dengan primary key `nik` |
| 5 | `2024_01_01_000011_create_presensi_table.php` | Membuat `presensi` awal, termasuk kolom pulang dan unik `nik` dan `tgl_presensi` |
| 6 | `2026_11_03_000001_create_pengaturan_kantor_table.php` | Membuat konfigurasi kampus satu baris |
| 7 | `2026_11_04_000001_create_pengajuan_izin_table.php` | Membuat `pengajuan_izin` dengan status awal `disetujui` |
| 8 | `2026_11_13_000001_fix_presensi_and_karyawan_schema.php` | Menyesuaikan MySQL dan MariaDB: menambah `email`, mengganti nama `location` menjadi `lokasi_in`, menambah `lokasi_out`, membuat kolom waktu nullable, menyelaraskan panjang `nik`, dan menambah unik `nik` dan `tgl_presensi` |
| 9 | `2026_12_01_000001_sync_presensi_pk_and_karyawan_nullability.php` | Memastikan `presensi.id` primary key dan auto-increment; menyelaraskan nullability `jabatan`, `no_hp`, dan `remember_token` |
| 10 | `2026_12_06_000001_add_akademik_columns_to_karyawan_table.php` | Menambah `cohort` dan `kelas` beserta indeks |
| 11 | `2026_12_06_000002_create_dosen_table.php` | Membuat `dosen` dengan `nidn_nip` unik |
| 12 | `2026_12_06_000003_create_jadwal_kuliah_tables.php` | Membuat `jadwal_kuliah` dan pivot `jadwal_kuliah_dosen` |
| 13 | `2026_12_06_000004_update_presensi_for_jadwal_kuliah.php` | Menambah `jadwal_kuliah_id`, membuat unik `nik` dan `jadwal_kuliah_id`, menghapus unik `nik` dan `tgl_presensi` |
| 14 | `2026_12_07_000001_add_wajib_qr_to_pengaturan_kantor_table.php` | Menambah `wajib_qr` dengan default `1` |
| 15 | `2026_12_07_000002_change_pengajuan_izin_status_default.php` | Mengubah default `status` menjadi `menunggu` |
| 16 | `2026_12_07_000003_create_audit_logs_table.php` | Membuat `audit_logs` dengan dua indeks gabungan |
| 17 | `2026_12_07_000004_drop_kolom_pulang_from_presensi_table.php` | Menghapus `jam_out`, `foto_out`, dan `lokasi_out` |

### 5.14 Pemetaan Penyimpanan Berkas ke Basis Data

| Kolom | Disk | Path tersimpan | Penyaji |
| --- | --- | --- | --- |
| `presensi.foto_in` | `local` | `uploads/absensi/{nik}-{Y-m-d}-s{jadwal_id}.jpg` | `GET /files/absensi/{presensi}` |
| `pengajuan_izin.lampiran` | `local` | `uploads/lampiran_izin/{nik}-{YmdHis}.{ext}` | `GET /files/izin/{pengajuan}` |
| `jadwal_kuliah.sumber_file` | `public` | `uploads/jadwal_pdf/{nama}` atau `uploads/jadwal_excel/{nama}` | Tidak disajikan melalui rute aplikasi |
| `karyawan.foto` | `public` | `uploads/karyawan/{nama}` | `asset('storage/uploads/karyawan/{nama}')` |

### 5.15 Aturan Integritas Data

| Aturan | Penegakan |
| --- | --- |
| Satu presensi per mahasiswa per sesi | Indeks unik `presensi_nik_jadwal_unique` dan pemeriksaan `exists()` di controller |
| Presensi hanya untuk sesi cohort/kelas sendiri | Scope `untukMahasiswa` dan validasi `whereKey` |
| Satu dosen tidak terdaftar ganda pada sesi | Indeks unik `jadwal_dosen_unique` |
| NIK mahasiswa unik | Primary key `karyawan.nik` |
| NIDN/NIP dosen unik | Indeks unik `dosen_nidn_nip_unique` |
| Email admin unik | Indeks unik `users_email_unique` |
| Status izin hanya tiga nilai | Validasi `Rule::in` pada controller dan filter |
| Jenis izin hanya tiga nilai | Tipe enum dan `Rule::in` |
| Pengajuan baru selalu menunggu | Nilai eksplisit `status => 'menunggu'` pada `PengajuanIzinController::store` |
| Rentang izin valid | `after_or_equal:tgl_mulai` |
| Tidak ada pengajuan tumpang tindih | Query konflik pada `store` |
| Konfigurasi kampus tunggal | `updateOrCreate(['id' => 1])` |
| Riwayat ikut terhapus saat induk dihapus | Foreign key `onDelete('cascade')` |
| Audit tidak diubah melalui antarmuka | Tidak ada rute CRUD untuk `audit_logs` |

## Bab 6 — Daftar Rute Lengkap

### 6.1 Konvensi Penyajian

1. Seluruh rute didefinisikan pada `routes/web.php` dan didaftarkan melalui `bootstrap/app.php`.
2. Kolom metode memakai notasi keluaran `php artisan route:list`, termasuk `GET|HEAD` untuk rute yang dapat diakses melalui HEAD.
3. Kolom middleware memuat seluruh middleware yang terpasang, termasuk grup `web`.
4. Nama rute ditulis persis seperti keluaran Artisan.
5. Rute tanpa nama ditandai dengan tanda hubung.
6. Parameter `{jadwal}`, `{karyawan}`, `{dosen}`, `{presensi}`, dan `{pengajuan}` memakai route model binding implisit.
7. Rute framework dari paket Laravel dan Laravel Boost disertakan pada subbab terakhir agar daftar benar-benar lengkap.

### 6.2 Rute Publik, Autentikasi Mahasiswa, dan Berkas Privat

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/` | - | Closure: cek guard `karyawan`, tampilkan `auth.login` | `web` |
| POST | `/proseslogin` | `proseslogin` | `AuthController@proseslogin` | `web`, `throttle:5,1` |
| POST | `/logout` | `logout` | `AuthController@logout` | `web` |
| GET\|HEAD | `/files/absensi/{presensi}` | `files.absensi` | `PrivateFileController@absensi` | `web` |
| GET\|HEAD | `/files/izin/{pengajuan}` | `files.izin` | `PrivateFileController@izin` | `web` |

### 6.3 Rute Portal Mahasiswa

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/dashboard` | `dashboard` | `DashboardController@index` | `web`, `auth:karyawan` |
| GET\|HEAD | `/jadwal` | `jadwal.index` | `JadwalMahasiswaController@index` | `web`, `auth:karyawan` |
| GET\|HEAD | `/profil` | `profil` | `DashboardController@profil` | `web`, `auth:karyawan` |
| GET\|HEAD | `/presensi` | `presensi.index` | `PresensiController@index` | `web`, `auth:karyawan` |
| POST | `/presensi` | `presensi.store` | `PresensiController@store` | `web`, `auth:karyawan`, `throttle:15,1` |
| GET\|HEAD | `/presensi/histori` | `presensi.histori` | `PresensiController@histori` | `web`, `auth:karyawan` |
| GET\|HEAD | `/pengajuan` | `pengajuan.index` | `PengajuanIzinController@index` | `web`, `auth:karyawan` |
| GET\|HEAD | `/pengajuan/create` | `pengajuan.create` | `PengajuanIzinController@create` | `web`, `auth:karyawan` |
| POST | `/pengajuan` | `pengajuan.store` | `PengajuanIzinController@store` | `web`, `auth:karyawan`, `throttle:15,1` |

### 6.4 Rute Portal Dosen

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/dosen/login` | `dosen.login` | `DosenAuthController@formLogin` | `web`, `guest:dosen` |
| POST | `/dosen/login` | `dosen.login.proses` | `DosenAuthController@prosesLogin` | `web`, `guest:dosen`, `throttle:5,1` |
| GET\|HEAD | `/dosen` | `dosen.dashboard` | `DosenDashboardController@index` | `web`, `auth:dosen` |
| GET\|HEAD | `/dosen/jadwal/{jadwal}` | `dosen.jadwal.show` | `DosenDashboardController@show` | `web`, `auth:dosen` |
| GET\|HEAD | `/dosen/jadwal/{jadwal}/qr-token` | `dosen.jadwal.qr-token` | `DosenDashboardController@qrToken` | `web`, `auth:dosen` |
| GET\|HEAD | `/dosen/jadwal/{jadwal}/export/excel` | `dosen.jadwal.export.excel` | `DosenDashboardController@exportExcel` | `web`, `auth:dosen` |
| GET\|HEAD | `/dosen/jadwal/{jadwal}/export/pdf` | `dosen.jadwal.export.pdf` | `DosenDashboardController@exportPdf` | `web`, `auth:dosen` |
| POST | `/dosen/logout` | `dosen.logout` | `DosenAuthController@logout` | `web`, `auth:dosen` |

### 6.5 Rute Panel Admin

#### 6.5.1 Autentikasi dan Dashboard

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/panel/login` | `admin.login` | `AuthController@formLoginAdmin` | `web`, `guest:web` |
| POST | `/panel/login` | `admin.login.proses` | `AuthController@prosesLoginAdmin` | `web`, `guest:web`, `throttle:5,1` |
| POST | `/panel/logout` | `admin.logout` | `AuthController@logoutAdmin` | `web`, `auth:web` |
| GET\|HEAD | `/panel` | `admin.dashboard` | `AdminDashboardController@index` | `web`, `auth:web` |

#### 6.5.2 Data Mahasiswa

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/panel/karyawan` | `admin.karyawan.index` | `KaryawanController@index` | `web`, `auth:web` |
| GET\|HEAD | `/panel/karyawan/create` | `admin.karyawan.create` | `KaryawanController@create` | `web`, `auth:web` |
| POST | `/panel/karyawan` | `admin.karyawan.store` | `KaryawanController@store` | `web`, `auth:web` |
| GET\|HEAD | `/panel/karyawan/{karyawan}/edit` | `admin.karyawan.edit` | `KaryawanController@edit` | `web`, `auth:web` |
| PUT\|PATCH | `/panel/karyawan/{karyawan}` | `admin.karyawan.update` | `KaryawanController@update` | `web`, `auth:web` |
| DELETE | `/panel/karyawan/{karyawan}` | `admin.karyawan.destroy` | `KaryawanController@destroy` | `web`, `auth:web` |
| POST | `/panel/karyawan/import` | `admin.karyawan.import` | `KaryawanController@import` | `web`, `auth:web` |
| GET\|HEAD | `/panel/karyawan/template` | `admin.karyawan.template` | `KaryawanController@template` | `web`, `auth:web` |

#### 6.5.3 Data Dosen

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/panel/dosen` | `admin.dosen.index` | `AdminDosenController@index` | `web`, `auth:web` |
| GET\|HEAD | `/panel/dosen/create` | `admin.dosen.create` | `AdminDosenController@create` | `web`, `auth:web` |
| POST | `/panel/dosen` | `admin.dosen.store` | `AdminDosenController@store` | `web`, `auth:web` |
| GET\|HEAD | `/panel/dosen/{dosen}/edit` | `admin.dosen.edit` | `AdminDosenController@edit` | `web`, `auth:web` |
| PUT\|PATCH | `/panel/dosen/{dosen}` | `admin.dosen.update` | `AdminDosenController@update` | `web`, `auth:web` |
| DELETE | `/panel/dosen/{dosen}` | `admin.dosen.destroy` | `AdminDosenController@destroy` | `web`, `auth:web` |

#### 6.5.4 Jadwal Kuliah

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/panel/jadwal` | `admin.jadwal.index` | `AdminJadwalController@index` | `web`, `auth:web` |
| GET\|HEAD | `/panel/jadwal/create` | `admin.jadwal.create` | `AdminJadwalController@create` | `web`, `auth:web` |
| POST | `/panel/jadwal` | `admin.jadwal.store` | `AdminJadwalController@store` | `web`, `auth:web` |
| GET\|HEAD | `/panel/jadwal/{jadwal}/edit` | `admin.jadwal.edit` | `AdminJadwalController@edit` | `web`, `auth:web` |
| PUT\|PATCH | `/panel/jadwal/{jadwal}` | `admin.jadwal.update` | `AdminJadwalController@update` | `web`, `auth:web` |
| DELETE | `/panel/jadwal/{jadwal}` | `admin.jadwal.destroy` | `AdminJadwalController@destroy` | `web`, `auth:web` |
| GET\|HEAD | `/panel/jadwal/import` | `admin.jadwal.import` | `AdminJadwalController@importForm` | `web`, `auth:web` |
| POST | `/panel/jadwal/import/preview` | `admin.jadwal.import.preview` | `AdminJadwalController@importPreview` | `web`, `auth:web` |
| POST | `/panel/jadwal/import/store` | `admin.jadwal.import.store` | `AdminJadwalController@importStore` | `web`, `auth:web` |

#### 6.5.5 Monitoring, Rekap, dan Ekspor

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/panel/presensi` | `admin.presensi.index` | `AdminPresensiController@index` | `web`, `auth:web` |
| GET\|HEAD | `/panel/presensi/export/excel` | `admin.presensi.export.excel` | `AdminPresensiController@exportExcel` | `web`, `auth:web` |
| GET\|HEAD | `/panel/presensi/export/pdf` | `admin.presensi.export.pdf` | `AdminPresensiController@exportPdf` | `web`, `auth:web` |
| GET\|HEAD | `/panel/rekap` | `admin.rekap.index` | `AdminRekapController@index` | `web`, `auth:web` |
| GET\|HEAD | `/panel/rekap/export/excel` | `admin.rekap.export.excel` | `AdminRekapController@exportExcel` | `web`, `auth:web` |
| GET\|HEAD | `/panel/rekap/export/pdf` | `admin.rekap.export.pdf` | `AdminRekapController@exportPdf` | `web`, `auth:web` |

#### 6.5.6 Pengajuan Izin dan Pengaturan

| Metode | URI | Nama | Aksi | Middleware |
| --- | --- | --- | --- | --- |
| GET\|HEAD | `/panel/pengajuan-izin` | `admin.pengajuan.index` | `AdminPengajuanIzinController@index` | `web`, `auth:web` |
| POST | `/panel/pengajuan-izin/{pengajuan}/setujui` | `admin.pengajuan.setujui` | `AdminPengajuanIzinController@setujui` | `web`, `auth:web` |
| POST | `/panel/pengajuan-izin/{pengajuan}/tolak` | `admin.pengajuan.tolak` | `AdminPengajuanIzinController@tolak` | `web`, `auth:web` |
| GET\|HEAD | `/panel/pengaturan` | `admin.pengaturan.edit` | `AdminPengaturanController@edit` | `web`, `auth:web` |
| PUT | `/panel/pengaturan` | `admin.pengaturan.update` | `AdminPengaturanController@update` | `web`, `auth:web` |

### 6.6 Rute Framework dan Paket

| Metode | URI | Nama | Aksi | Middleware | Asal |
| --- | --- | --- | --- | --- | --- |
| POST | `/_boost/browser-logs` | `boost.browser-logs` | Closure | Tidak ada | `vendor/laravel/boost/src/BoostServiceProvider.php` |
| GET\|HEAD | `/storage/{path}` | `storage.local` | Closure | Tidak ada | `FilesystemServiceProvider` |
| PUT | `/storage/{path}` | `storage.local.upload` | Closure | Tidak ada | `FilesystemServiceProvider` |
| GET\|HEAD | `/up` | - | Closure | Tidak ada | `ApplicationBuilder` |

Rute `storage/{path}` hanya melayani disk `local` yang dikonfigurasi untuk penyajian melalui rute. Berkas selfie dan lampiran izin tetap disajikan melalui `PrivateFileController`, bukan melalui rute ini.

### 6.7 Rekapitulasi Middleware

| Middleware | Jumlah rute | Rute yang memakai |
| --- | --- | --- |
| `web` | Seluruh rute aplikasi | Semua rute pada `routes/web.php` |
| `auth:karyawan` | 9 | Dashboard, jadwal, profil, presensi, histori, pengajuan |
| `auth:dosen` | 6 | Dashboard dosen, detail jadwal, QR, dua ekspor, logout |
| `guest:dosen` | 2 | Form login dan proses login dosen |
| `auth:web` | 36 | Seluruh panel admin kecuali dua rute login |
| `guest:web` | 2 | Form login dan proses login admin |
| `throttle:5,1` | 3 | Login mahasiswa, login admin, login dosen |
| `throttle:15,1` | 2 | `POST /presensi` dan `POST /pengajuan` |

### 6.8 Rute Berdasarkan Nama

| Grup nama | Awalan URI | Guard | Contoh nama |
| --- | --- | --- | --- |
| Tanpa awalan | `/` | Tidak ada atau `karyawan` | `proseslogin`, `logout`, `dashboard`, `presensi.store` |
| `dosen.` | `/dosen` | `dosen` | `dosen.dashboard`, `dosen.jadwal.qr-token` |
| `admin.` | `/panel` | `web` | `admin.karyawan.index`, `admin.pengaturan.update` |
| `files.` | `/files` | Campuran | `files.absensi`, `files.izin` |

### 6.9 Catatan Otorisasi per Rute

| Rute | Pemeriksaan tambahan di luar middleware |
| --- | --- |
| `dosen.jadwal.show` | `pastikanDosenPengampu()` |
| `dosen.jadwal.qr-token` | `pastikanDosenPengampu()` |
| `dosen.jadwal.export.excel` | `pastikanDosenPengampu()` |
| `dosen.jadwal.export.pdf` | `pastikanDosenPengampu()` |
| `files.absensi` | Guard `web`, kepemilikan `nik`, atau dosen pengampu sesi |
| `files.izin` | Guard `web` atau kepemilikan `nik` |
| `presensi.store` | Kepemilikan cohort/kelas, jendela waktu, QR, radius, dan duplikasi |
| `pengajuan.store` | Kepemilikan NIK dari sesi dan cek tumpang tindih |
| `admin.pengaturan.update` | Tidak ada pemeriksaan peran tambahan; bergantung pada `auth:web` |
| `admin.pengajuan.setujui` | Tidak ada pemeriksaan peran tambahan; bergantung pada `auth:web` |
| `admin.pengajuan.tolak` | Tidak ada pemeriksaan peran tambahan; bergantung pada `auth:web` |

### 6.10 Ringkasan Jumlah Rute

| Kelompok | Jumlah |
| --- | --- |
| Publik dan autentikasi mahasiswa | 3 |
| Berkas privat | 2 |
| Portal mahasiswa | 9 |
| Portal dosen | 8 |
| Panel admin | 38 |
| Framework dan paket | 4 |
| Total | 64 |

Dengan demikian, seluruh rute aplikasi berjumlah 64 entri pada `php artisan route:list`, terdiri atas 38 rute panel admin, 9 rute mahasiswa, 8 rute dosen, 2 rute berkas privat, 3 rute publik dan autentikasi mahasiswa, serta 4 rute framework.

## Bab 7 — Struktur Direktori & Inventaris File Lengkap

Bab ini mendaftar seluruh berkas yang benar-benar ada di repositori pada saat pemindaian. Pohon direktori ditulis tanpa pemendekan, dan setiap berkas diberi keterangan peran berdasarkan isi kode aktual.

### 7.1 Pohon Direktori `app/`

```text
app/
|-- Exports/
|   |-- DosenSesiPresensiExport.php
|   |-- MahasiswaTemplateExport.php
|   |-- MonitoringPresensiExport.php
|   `-- RekapPresensiExport.php
|-- Http/
|   `-- Controllers/
|       |-- AdminDashboardController.php
|       |-- AdminDosenController.php
|       |-- AdminJadwalController.php
|       |-- AdminPengajuanIzinController.php
|       |-- AdminPengaturanController.php
|       |-- AdminPresensiController.php
|       |-- AdminRekapController.php
|       |-- AuthController.php
|       |-- Controller.php
|       |-- DashboardController.php
|       |-- DosenAuthController.php
|       |-- DosenDashboardController.php
|       |-- JadwalMahasiswaController.php
|       |-- KaryawanController.php
|       |-- PengajuanIzinController.php
|       |-- PresensiController.php
|       `-- PrivateFileController.php
|-- Imports/
|   `-- MahasiswaImport.php
|-- Models/
|   |-- AuditLog.php
|   |-- Dosen.php
|   |-- JadwalKuliah.php
|   |-- Karyawan.php
|   |-- PengajuanIzin.php
|   |-- PengaturanKantor.php
|   |-- Presensi.php
|   `-- User.php
|-- Providers/
|   `-- AppServiceProvider.php
|-- Services/
|   |-- AuditLogger.php
|   |-- ExcelJadwalParserService.php
|   |-- PdfJadwalParserService.php
|   |-- QrSesiService.php
|   `-- RekapKehadiranService.php
`-- Support/
    |-- AkademikNormalizer.php
    `-- JadwalParserSupport.php
```

| Berkas | Peran |
| --- | --- |
| `app/Exports/DosenSesiPresensiExport.php` | Ekspor Excel daftar hadir satu sesi untuk Portal Dosen. |
| `app/Exports/MahasiswaTemplateExport.php` | Menghasilkan berkas templat impor mahasiswa berisi tiga baris contoh. |
| `app/Exports/MonitoringPresensiExport.php` | Ekspor Excel monitoring presensi harian panel admin. |
| `app/Exports/RekapPresensiExport.php` | Ekspor Excel rekapitulasi presensi bulanan per mahasiswa. |
| `app/Http/Controllers/AdminDashboardController.php` | Statistik ringkas panel admin untuk tanggal berjalan. |
| `app/Http/Controllers/AdminDosenController.php` | CRUD akun dosen beserta pencarian dan paginasi. |
| `app/Http/Controllers/AdminJadwalController.php` | CRUD jadwal kuliah, unggah berkas, pratinjau hasil parsing, dan penerbitan sesi. |
| `app/Http/Controllers/AdminPengajuanIzinController.php` | Daftar, penyaringan, persetujuan, dan penolakan pengajuan izin. |
| `app/Http/Controllers/AdminPengaturanController.php` | Penyuntingan koordinat kampus, radius, dan sakelar wajib QR. |
| `app/Http/Controllers/AdminPresensiController.php` | Monitoring presensi harian dan per sesi, termasuk ekspor Excel dan PDF. |
| `app/Http/Controllers/AdminRekapController.php` | Rekapitulasi presensi bulanan beserta ekspor Excel dan PDF. |
| `app/Http/Controllers/AuthController.php` | Login dan logout tiga guard: mahasiswa, admin, dan pembantu login admin. |
| `app/Http/Controllers/Controller.php` | Kelas dasar abstrak tanpa perilaku tambahan. |
| `app/Http/Controllers/DashboardController.php` | Beranda dan profil mahasiswa beserta perhitungan rekap bulanan. |
| `app/Http/Controllers/DosenAuthController.php` | Login dan logout guard dosen. |
| `app/Http/Controllers/DosenDashboardController.php` | Daftar sesi milik dosen, detail sesi, ekspor, dan token QR. |
| `app/Http/Controllers/JadwalMahasiswaController.php` | Jadwal mingguan mahasiswa yang dikelompokkan per tanggal. |
| `app/Http/Controllers/KaryawanController.php` | CRUD mahasiswa, impor Excel/CSV, dan unduhan templat. |
| `app/Http/Controllers/PengajuanIzinController.php` | Riwayat, formulir, dan penyimpanan pengajuan izin mahasiswa. |
| `app/Http/Controllers/PresensiController.php` | Formulir presensi, penyimpanan presensi berbasis GPS dan selfie, dan riwayat. |
| `app/Http/Controllers/PrivateFileController.php` | Penyajian berkas privat setelah pemeriksaan otorisasi. |
| `app/Imports/MahasiswaImport.php` | Kelas impor `ToCollection` untuk mahasiswa dengan validasi per baris. |
| `app/Models/AuditLog.php` | Model catatan audit dengan cast array untuk nilai lama dan baru. |
| `app/Models/Dosen.php` | Model autentikasi dosen, relasi jadwal, dan pencocokan nama PDF. |
| `app/Models/JadwalKuliah.php` | Model sesi kuliah dengan seluruh perhitungan waktu dan prioritas sesi. |
| `app/Models/Karyawan.php` | Model autentikasi mahasiswa dengan primary key string `nik`. |
| `app/Models/PengajuanIzin.php` | Model pengajuan izin, sakit, dan cuti. |
| `app/Models/PengaturanKantor.php` | Model baris tunggal konfigurasi kampus. |
| `app/Models/Presensi.php` | Model kehadiran dengan perhitungan keterlambatan. |
| `app/Models/User.php` | Model autentikasi administrator panel. |
| `app/Providers/AppServiceProvider.php` | Lokalisasi Carbon dan view composer untuk layout admin serta dosen. |
| `app/Services/AuditLogger.php` | Pencatat audit lintas guard. |
| `app/Services/ExcelJadwalParserService.php` | Parser jadwal dari berkas Excel. |
| `app/Services/PdfJadwalParserService.php` | Parser jadwal dari berkas PDF berbasis koordinat teks. |
| `app/Services/QrSesiService.php` | Pembuat dan validator token QR serta kode enam digit. |
| `app/Services/RekapKehadiranService.php` | Penyusun daftar hadir sesi dan rekapitulasi bulanan. |
| `app/Support/AkademikNormalizer.php` | Normalisasi nilai cohort dan kelas. |
| `app/Support/JadwalParserSupport.php` | Fungsi bantu parsing tanggal, waktu, mata kuliah, dan deduplikasi. |

### 7.2 Pohon Direktori `bootstrap/`

```text
bootstrap/
|-- app.php
|-- cache/
|   |-- .gitignore
|   |-- packages.php
|   `-- services.php
`-- providers.php
```

| Berkas | Peran |
| --- | --- |
| `bootstrap/app.php` | Konfigurasi aplikasi: routing web dan console, health check `/up`, `trustProxies('*')`, pengalihan tamu dan pengguna terautentikasi per prefiks, serta render JSON untuk permintaan JSON. |
| `bootstrap/providers.php` | Daftar service provider yang dimuat, yaitu `AppServiceProvider`. |
| `bootstrap/cache/.gitignore` | Berkas penjaga agar direktori cache tetap ada di repositori. |
| `bootstrap/cache/packages.php` | Cache manifest paket yang dihasilkan Laravel. |
| `bootstrap/cache/services.php` | Cache daftar service provider yang dihasilkan Laravel. |

### 7.3 Pohon Direktori `config/`

```text
config/
|-- app.php
|-- auth.php
|-- cache.php
|-- database.php
|-- filesystems.php
|-- logging.php
|-- mail.php
|-- queue.php
|-- services.php
`-- session.php
```

| Berkas | Peran |
| --- | --- |
| `config/app.php` | Nama, lingkungan, debug, URL, zona waktu `Asia/Jakarta`, locale, kunci enkripsi, dan mode pemeliharaan. |
| `config/auth.php` | Definisi guard `web`, `karyawan`, `dosen`, dan `user` beserta provider Eloquent masing-masing. |
| `config/cache.php` | Penyimpanan cache bawaan `database` dan definisi store file, database, memcached, redis, dynamodb, serta array. |
| `config/database.php` | Koneksi `sqlite`, `mysql`, `mariadb`, `pgsql`, dan `sqlsrv`, tabel migrasi, serta koneksi Redis. |
| `config/filesystems.php` | Disk `local` dengan akar `storage_path('app/private')` dan `serve` aktif, disk `public`, serta disk `s3`. |
| `config/logging.php` | Kanal log `stack`, `single`, `daily`, `slack`, dan seterusnya beserta level log. |
| `config/mail.php` | Mailer, skema, host, port, kredensial, dan pengirim surel. |
| `config/queue.php` | Koneksi antrean `sync`, `database`, `beanstalkd`, `sqs`, dan `redis` beserta tabel gagal. |
| `config/services.php` | Kredensial layanan pihak ketiga: Postmark, Resend, SES, dan Slack. |
| `config/session.php` | Driver sesi bawaan `file`, masa hidup 120 menit, cookie, domain, `secure`, `http_only`, dan `same_site`. |

### 7.4 Pohon Direktori `database/`

```text
database/
|-- .gitignore
|-- database.sqlite
|-- factories/
|   `-- UserFactory.php
|-- migrations/
|   |-- 0001_01_01_000000_create_users_table.php
|   |-- 0001_01_01_000001_create_cache_table.php
|   |-- 0001_01_01_000002_create_jobs_table.php
|   |-- 2024_01_01_000010_create_karyawan_table.php
|   |-- 2024_01_01_000011_create_presensi_table.php
|   |-- 2026_11_03_000001_create_pengaturan_kantor_table.php
|   |-- 2026_11_04_000001_create_pengajuan_izin_table.php
|   |-- 2026_11_13_000001_fix_presensi_and_karyawan_schema.php
|   |-- 2026_12_01_000001_sync_presensi_pk_and_karyawan_nullability.php
|   |-- 2026_12_06_000001_add_akademik_columns_to_karyawan_table.php
|   |-- 2026_12_06_000002_create_dosen_table.php
|   |-- 2026_12_06_000003_create_jadwal_kuliah_tables.php
|   |-- 2026_12_06_000004_update_presensi_for_jadwal_kuliah.php
|   |-- 2026_12_07_000001_add_wajib_qr_to_pengaturan_kantor_table.php
|   |-- 2026_12_07_000002_change_pengajuan_izin_status_default.php
|   |-- 2026_12_07_000003_create_audit_logs_table.php
|   `-- 2026_12_07_000004_drop_kolom_pulang_from_presensi_table.php
`-- seeders/
    `-- DatabaseSeeder.php
```

| Berkas | Peran |
| --- | --- |
| `database/.gitignore` | Mengabaikan berkas SQLite lokal dari pelacakan Git. |
| `database/database.sqlite` | Berkas basis data SQLite untuk pengembangan lokal dan pengujian. |
| `database/factories/UserFactory.php` | Pabrik data `User` dengan kata sandi bawaan `password` dan state `unverified`. |
| `database/migrations/0001_01_01_000000_create_users_table.php` | Tabel `users`, `password_reset_tokens`, dan `sessions`. |
| `database/migrations/0001_01_01_000001_create_cache_table.php` | Tabel `cache` dan `cache_locks`. |
| `database/migrations/0001_01_01_000002_create_jobs_table.php` | Tabel `jobs`, `job_batches`, dan `failed_jobs`. |
| `database/migrations/2024_01_01_000010_create_karyawan_table.php` | Tabel `karyawan` awal. |
| `database/migrations/2024_01_01_000011_create_presensi_table.php` | Tabel `presensi` awal. |
| `database/migrations/2026_11_03_000001_create_pengaturan_kantor_table.php` | Tabel `pengaturan_kantor` baris tunggal. |
| `database/migrations/2026_11_04_000001_create_pengajuan_izin_table.php` | Tabel `pengajuan_izin`. |
| `database/migrations/2026_11_13_000001_fix_presensi_and_karyawan_schema.php` | Perbaikan skema `presensi` dan `karyawan`. |
| `database/migrations/2026_12_01_000001_sync_presensi_pk_and_karyawan_nullability.php` | Sinkronisasi primary key `presensi` dan nullability kolom `karyawan`. |
| `database/migrations/2026_12_06_000001_add_akademik_columns_to_karyawan_table.php` | Penambahan kolom `cohort` dan `kelas` pada `karyawan`. |
| `database/migrations/2026_12_06_000002_create_dosen_table.php` | Tabel `dosen`. |
| `database/migrations/2026_12_06_000003_create_jadwal_kuliah_tables.php` | Tabel `jadwal_kuliah` dan pivot `jadwal_kuliah_dosen`. |
| `database/migrations/2026_12_06_000004_update_presensi_for_jadwal_kuliah.php` | Penambahan relasi `jadwal_kuliah_id` pada `presensi`. |
| `database/migrations/2026_12_07_000001_add_wajib_qr_to_pengaturan_kantor_table.php` | Kolom `wajib_qr` pada `pengaturan_kantor`. |
| `database/migrations/2026_12_07_000002_change_pengajuan_izin_status_default.php` | Mengubah nilai bawaan `status` menjadi `menunggu`. |
| `database/migrations/2026_12_07_000003_create_audit_logs_table.php` | Tabel `audit_logs`. |
| `database/migrations/2026_12_07_000004_drop_kolom_pulang_from_presensi_table.php` | Menghapus kolom `jam_out`, `foto_out`, dan `lokasi_out`. |
| `database/seeders/DatabaseSeeder.php` | Membuat akun `admin@example.com` sekali dengan kata sandi acak 32 karakter. |

### 7.5 Pohon Direktori `public/`

```text
public/
|-- .htaccess
|-- index.php
|-- manifest.json
|-- offline.html
|-- robots.txt
|-- service-worker.js
|-- sw.js
|-- assets/
|   |-- manifest.json
|   |-- css/
|   |   |-- mobile-ux.css
|   |   |-- portal-theme.css
|   |   |-- style.css
|   |   `-- inc/
|   |       `-- bootstrap/
|   |           `-- bootstrap.min.css
|   |-- img/
|   |   |-- favicon.png
|   |   |-- logo_unhan.png
|   |   |-- icon/
|   |   |   |-- 72x72.png
|   |   |   |-- 96x96.png
|   |   |   |-- 128x128.png
|   |   |   |-- 144x144.png
|   |   |   |-- 152x152.png
|   |   |   |-- 192x192.png
|   |   |   |-- 384x384.png
|   |   |   `-- 512x512.png
|   |   `-- sample/
|   |       |-- avatar/
|   |       |   `-- avatar1.jpg
|   |       `-- photo/
|   |           `-- vector4.png
|   `-- js/
|       |-- base.js
|       `-- lib/
|           |-- bootstrap.min.js
|           |-- jquery-3.4.1.min.js
|           `-- popper.min.js
|-- build/
|   |-- fonts-manifest.json
|   |-- manifest.json
|   `-- assets/
|       |-- app-BvRk9kiK.js
|       |-- app-CdyLCTWq.css
|       |-- fonts-C9MNnjVw.css
|       |-- instrument-sans-400-normal-D1W7dsQl.woff
|       |-- instrument-sans-400-normal-DRC__1Mx.woff2
|       |-- instrument-sans-500-normal-Dk9ku72i.woff2
|       |-- instrument-sans-500-normal-Z6ESRlEs.woff
|       |-- instrument-sans-600-normal-B7fBEWYG.woff2
|       `-- instrument-sans-600-normal-B9e8oLYv.woff
`-- storage/
    `-- .gitignore
```

| Berkas | Peran |
| --- | --- |
| `public/.htaccess` | Aturan penulisan ulang Apache menuju `index.php`. |
| `public/index.php` | Titik masuk HTTP Laravel. |
| `public/manifest.json` | Manifest PWA tingkat akar. |
| `public/offline.html` | Halaman statis yang ditampilkan saat perangkat luring. |
| `public/robots.txt` | Aturan perayapan mesin pencari. |
| `public/service-worker.js` | Service worker PWA yang juga melindungi rute sensitif dari cache. |
| `public/sw.js` | Service worker alternatif yang didaftarkan oleh `base.js`. |
| `public/assets/manifest.json` | Manifest aset untuk ikon dan tema. |
| `public/assets/css/style.css` | Gaya utama antarmuka Mobilekit dan komponen kustom. |
| `public/assets/css/mobile-ux.css` | Gaya tambahan untuk sidebar, bottom navigation, dan kartu portal. |
| `public/assets/css/portal-theme.css` | Stylesheet terpusat penyatuan design system tiga portal (Mahasiswa, Dosen, Admin). |
| `public/assets/css/inc/bootstrap/bootstrap.min.css` | Bootstrap yang dipasok lokal. |
| `public/assets/img/favicon.png` | Ikon peramban. |
| `public/assets/img/logo_unhan.png` | Logo institusional UNHAN RI untuk portal dan halaman login. |
| `public/assets/img/icon/72x72.png` | Ikon PWA 72 piksel. |
| `public/assets/img/icon/96x96.png` | Ikon PWA 96 piksel. |
| `public/assets/img/icon/128x128.png` | Ikon PWA 128 piksel. |
| `public/assets/img/icon/144x144.png` | Ikon PWA 144 piksel. |
| `public/assets/img/icon/152x152.png` | Ikon PWA 152 piksel. |
| `public/assets/img/icon/192x192.png` | Ikon PWA 192 piksel. |
| `public/assets/img/icon/384x384.png` | Ikon PWA 384 piksel. |
| `public/assets/img/icon/512x512.png` | Ikon PWA 512 piksel. |
| `public/assets/img/sample/avatar/avatar1.jpg` | Avatar bawaan pada kartu pengguna. |
| `public/assets/img/sample/photo/vector4.png` | Ilustrasi bawaan. |
| `public/assets/js/base.js` | Skrip dasar Mobilekit, pendaftaran service worker, dan utilitas antarmuka. |
| `public/assets/js/lib/bootstrap.min.js` | Bootstrap JavaScript lokal. |
| `public/assets/js/lib/jquery-3.4.1.min.js` | jQuery 3.4.1 lokal. |
| `public/assets/js/lib/popper.min.js` | Popper lokal untuk Bootstrap. |
| `public/build/manifest.json` | Manifest hasil kompilasi Vite yang dibaca direktif `@vite`. |
| `public/build/fonts-manifest.json` | Manifest berkas font hasil plugin font Vite. |
| `public/build/assets/app-BvRk9kiK.js` | Bundel JavaScript hasil build. |
| `public/build/assets/app-CdyLCTWq.css` | Bundel CSS hasil build. |
| `public/build/assets/fonts-C9MNnjVw.css` | Deklarasi `@font-face` hasil build. |
| `public/build/assets/instrument-sans-400-normal-D1W7dsQl.woff` | Font Instrument Sans bobot 400 format WOFF. |
| `public/build/assets/instrument-sans-400-normal-DRC__1Mx.woff2` | Font Instrument Sans bobot 400 format WOFF2. |
| `public/build/assets/instrument-sans-500-normal-Dk9ku72i.woff2` | Font Instrument Sans bobot 500 format WOFF2. |
| `public/build/assets/instrument-sans-500-normal-Z6ESRlEs.woff` | Font Instrument Sans bobot 500 format WOFF. |
| `public/build/assets/instrument-sans-600-normal-B7fBEWYG.woff2` | Font Instrument Sans bobot 600 format WOFF2. |
| `public/build/assets/instrument-sans-600-normal-B9e8oLYv.woff` | Font Instrument Sans bobot 600 format WOFF. |
| `public/storage/.gitignore` | Penjaga direktori symlink penyimpanan publik. |

### 7.6 Pohon Direktori `resources/views/`

```text
resources/views/
|-- admin/
|   |-- dashboard.blade.php
|   |-- dosen/
|   |   |-- create.blade.php
|   |   |-- edit.blade.php
|   |   `-- index.blade.php
|   |-- jadwal/
|   |   |-- _form.blade.php
|   |   |-- create.blade.php
|   |   |-- edit.blade.php
|   |   |-- import.blade.php
|   |   |-- index.blade.php
|   |   `-- preview.blade.php
|   |-- karyawan/
|   |   |-- create.blade.php
|   |   |-- edit.blade.php
|   |   `-- index.blade.php
|   |-- pengajuan/
|   |   `-- index.blade.php
|   |-- pengaturan/
|   |   `-- edit.blade.php
|   |-- presensi/
|   |   |-- index.blade.php
|   |   `-- pdf.blade.php
|   `-- rekap/
|       |-- index.blade.php
|       `-- pdf.blade.php
|-- auth/
|   |-- login.blade.php
|   `-- loginadmin.blade.php
|-- dashboard/
|   `-- dashboard.blade.php
|-- dosen/
|   |-- auth/
|   |   `-- login.blade.php
|   |-- dashboard.blade.php
|   `-- jadwal/
|       |-- pdf.blade.php
|       `-- show.blade.php
|-- jadwal/
|   `-- index.blade.php
|-- layout/
|   |-- admin.blade.php
|   |-- bottomNav.blade.php
|   |-- dosen.blade.php
|   |-- presensi.blade.php
|   |-- script.blade.php
|   `-- sidebar.blade.php
|-- pengajuan/
|   |-- create.blade.php
|   `-- index.blade.php
|-- presensi/
|   |-- create.blade.php
|   `-- histori.blade.php
`-- profil/
    `-- index.blade.php
```

| Berkas | Peran |
| --- | --- |
| `resources/views/admin/dashboard.blade.php` | Statistik admin, jumlah mahasiswa, dosen, sesi hari ini, serta tabel jadwal hari ini. |
| `resources/views/admin/dosen/create.blade.php` | Formulir tambah dosen. |
| `resources/views/admin/dosen/edit.blade.php` | Formulir sunting dosen. |
| `resources/views/admin/dosen/index.blade.php` | Tabel dosen dengan pencarian dan paginasi. |
| `resources/views/admin/jadwal/_form.blade.php` | Partial formulir jadwal yang dipakai halaman tambah dan sunting. |
| `resources/views/admin/jadwal/create.blade.php` | Halaman tambah sesi jadwal manual. |
| `resources/views/admin/jadwal/edit.blade.php` | Halaman sunting sesi jadwal. |
| `resources/views/admin/jadwal/import.blade.php` | Formulir unggah PDF atau Excel jadwal mingguan. |
| `resources/views/admin/jadwal/index.blade.php` | Daftar jadwal dengan penyaringan minggu, tanggal, cohort, kelas, dan dosen. |
| `resources/views/admin/jadwal/preview.blade.php` | Pratinjau hasil parsing dengan pilihan baris yang akan diterbitkan. |
| `resources/views/admin/karyawan/create.blade.php` | Formulir tambah mahasiswa. |
| `resources/views/admin/karyawan/edit.blade.php` | Formulir sunting mahasiswa. |
| `resources/views/admin/karyawan/index.blade.php` | Tabel mahasiswa, pencarian, impor, dan unduhan templat. |
| `resources/views/admin/pengajuan/index.blade.php` | Daftar pengajuan izin beserta ringkasan status dan aksi setujui atau tolak. |
| `resources/views/admin/pengaturan/edit.blade.php` | Formulir koordinat kampus, radius, dan sakelar wajib QR. |
| `resources/views/admin/presensi/index.blade.php` | Monitoring presensi harian dan per sesi. |
| `resources/views/admin/presensi/pdf.blade.php` | Templat PDF monitoring presensi. |
| `resources/views/admin/rekap/index.blade.php` | Rekap bulanan per mahasiswa. |
| `resources/views/admin/rekap/pdf.blade.php` | Templat PDF rekap bulanan. |
| `resources/views/auth/login.blade.php` | Halaman masuk mahasiswa. |
| `resources/views/auth/loginadmin.blade.php` | Halaman masuk administrator panel. |
| `resources/views/dashboard/dashboard.blade.php` | Beranda mahasiswa dengan sesi hari ini, aksi presensi, rekap, dan riwayat. |
| `resources/views/dosen/auth/login.blade.php` | Halaman masuk dosen. |
| `resources/views/dosen/dashboard.blade.php` | Daftar sesi milik dosen beserta ringkasan kehadiran. |
| `resources/views/dosen/jadwal/pdf.blade.php` | Templat PDF daftar hadir sesi dosen. |
| `resources/views/dosen/jadwal/show.blade.php` | Detail sesi, daftar hadir, dan panel QR. |
| `resources/views/jadwal/index.blade.php` | Jadwal mingguan mahasiswa dikelompokkan per tanggal. |
| `resources/views/layout/admin.blade.php` | Kerangka panel admin. |
| `resources/views/layout/bottomNav.blade.php` | Bottom navigation enam item portal mahasiswa. |
| `resources/views/layout/dosen.blade.php` | Kerangka Portal Dosen. |
| `resources/views/layout/presensi.blade.php` | Kerangka halaman presensi dengan kamera dan peta. |
| `resources/views/layout/script.blade.php` | Pemuatan jQuery, Popper, Bootstrap, Ionicons, `base.js`, dan pendengar luring. |
| `resources/views/layout/sidebar.blade.php` | Sidebar navigasi portal mahasiswa. |
| `resources/views/pengajuan/create.blade.php` | Formulir pengajuan izin, sakit, atau cuti. |
| `resources/views/pengajuan/index.blade.php` | Riwayat pengajuan milik mahasiswa. |
| `resources/views/presensi/create.blade.php` | Formulir presensi dengan kamera, geolokasi, dan input QR. |
| `resources/views/presensi/histori.blade.php` | Riwayat presensi bulanan mahasiswa. |
| `resources/views/profil/index.blade.php` | Profil mahasiswa dan rekap bulan berjalan. |

### 7.7 Pohon Direktori `routes/`

```text
routes/
|-- console.php
`-- web.php
```

| Berkas | Peran |
| --- | --- |
| `routes/console.php` | Mendaftarkan perintah `inspire` bawaan Laravel. |
| `routes/web.php` | Seluruh 64 rute web: publik, mahasiswa, dosen, admin, berkas privat, dan framework. |

### 7.8 Pohon Direktori `tests/`

```text
tests/
|-- TestCase.php
|-- Unit/
|   |-- ExampleTest.php
|   |-- ExcelJadwalParserServiceTest.php
|   `-- PdfJadwalParserServiceTest.php
|-- Feature/
|   |-- AdminAuthenticationTest.php
|   |-- AdminDashboardTest.php
|   |-- AdminExportPresensiTest.php
|   |-- AdminJadwalDosenImportTest.php
|   |-- AdminKaryawanTest.php
|   |-- AdminMonitoringPresensiTest.php
|   |-- AdminPengajuanIzinTest.php
|   |-- AdminPengaturanTest.php
|   |-- AdminRekapTest.php
|   |-- AuditLogTest.php
|   |-- DosenPortalTest.php
|   |-- ExampleTest.php
|   |-- KaryawanFlowTest.php
|   |-- MahasiswaJadwalPresensiTest.php
|   |-- PengajuanIzinKaryawanTest.php
|   |-- PrivateFileAccessTest.php
|   |-- PwaAssetsTest.php
|   |-- QrPresensiSesiTest.php
|   |-- RekapKehadiranIzinTest.php
|   `-- WaktuDanSesiAktifTest.php
`-- fixtures/
    |-- jadwal_minggu_9.pdf
    `-- Rencana_Jadwal_Mapping_Informatika_2026_2027_1_Minggu_ke_9_q.pdf
```

| Berkas | Peran |
| --- | --- |
| `tests/TestCase.php` | Kelas dasar yang memanggil `withoutVite()` pada setiap `setUp`. |
| `tests/Unit/ExampleTest.php` | Uji unit dasar kebenaran logika. |
| `tests/Unit/ExcelJadwalParserServiceTest.php` | Uji parser Excel dengan sel gabungan dan deduplikasi lintas sheet. |
| `tests/Unit/PdfJadwalParserServiceTest.php` | Uji parser PDF dengan koordinat, header terpisah, dan berkas PDF nyata. |
| `tests/Feature/AdminAuthenticationTest.php` | Uji autentikasi admin dan isolasi guard. |
| `tests/Feature/AdminDashboardTest.php` | Uji akses dan statistik dasbor admin. |
| `tests/Feature/AdminExportPresensiTest.php` | Uji seluruh rute ekspor rekap dan monitoring. |
| `tests/Feature/AdminJadwalDosenImportTest.php` | Uji CRUD dosen, impor mahasiswa, dan impor jadwal PDF serta Excel. |
| `tests/Feature/AdminKaryawanTest.php` | Uji pengelolaan mahasiswa oleh admin. |
| `tests/Feature/AdminMonitoringPresensiTest.php` | Uji monitoring presensi harian dan per sesi. |
| `tests/Feature/AdminPengajuanIzinTest.php` | Uji daftar, penyaringan, persetujuan, dan penolakan pengajuan. |
| `tests/Feature/AdminPengaturanTest.php` | Uji penyuntingan pengaturan kampus dan pengaruhnya pada presensi. |
| `tests/Feature/AdminRekapTest.php` | Uji rekapitulasi bulanan dan validasi parameter. |
| `tests/Feature/AuditLogTest.php` | Uji pencatatan audit untuk pengaturan dan pengajuan. |
| `tests/Feature/DosenPortalTest.php` | Uji login dosen dan pembatasan sesi milik dosen lain. |
| `tests/Feature/ExampleTest.php` | Uji respons halaman akar dan pemaksaan HTTPS di balik proxy. |
| `tests/Feature/KaryawanFlowTest.php` | Uji alur mahasiswa dari login hingga presensi dan riwayat. |
| `tests/Feature/MahasiswaJadwalPresensiTest.php` | Uji penyaringan jadwal per cohort dan kelas serta batas waktu sesi. |
| `tests/Feature/PengajuanIzinKaryawanTest.php` | Uji pengajuan izin dari sisi mahasiswa. |
| `tests/Feature/PrivateFileAccessTest.php` | Uji matriks otorisasi berkas privat. |
| `tests/Feature/PwaAssetsTest.php` | Uji keberadaan manifest, service worker, halaman luring, dan ikon. |
| `tests/Feature/QrPresensiSesiTest.php` | Uji token QR, kode enam digit, jendela waktu, dan sakelar wajib QR. |
| `tests/Feature/RekapKehadiranIzinTest.php` | Uji bahwa hanya pengajuan disetujui dihitung sebagai izin. |
| `tests/Feature/WaktuDanSesiAktifTest.php` | Uji zona waktu, normalisasi waktu, prioritas sesi, dan normalizer akademik. |
| `tests/fixtures/jadwal_minggu_9.pdf` | Berkas PDF jadwal minggu ke-9 untuk pengujian parser. |
| `tests/fixtures/Rencana_Jadwal_Mapping_Informatika_2026_2027_1_Minggu_ke_9_q.pdf` | Berkas PDF jadwal nyata Program Studi Informatika untuk pengujian parser. |

## Bab 8 — Bedah Mendalam Kelas, Service, Controller, Model & Fungsi

Bab ini membedah setiap kelas inti berdasarkan kode aktual. Setiap method dijelaskan parameter, nilai kembalian, dan logika internalnya.

### 8.1 Model (`app/Models/`)

#### 8.1.1 `JadwalKuliah`

Model ini memakai tabel `jadwal_kuliah`, trait `HasFactory`, dan menjadi pusat seluruh perhitungan waktu presensi.

Konstanta:

| Konstanta | Nilai | Fungsi |
| --- | --- | --- |
| `DAFTAR_COHORT` | `Cohort-4`, `Cohort-5`, `Cohort-6`, `Cohort-7` | Daftar cohort yang diterima pada validasi dan impor. |
| `DAFTAR_KELAS` | `A`, `B`, `C`, `D` | Daftar kelas yang diterima. |
| `DEFAULT_BUKA_SEBELUM_MENIT` | `15` | Jumlah menit sebelum jam mulai saat presensi dibuka. |
| `DEFAULT_TOLERANSI_TERLAMBAT_MENIT` | `15` | Jumlah menit setelah jam mulai sebagai batas tepat waktu. |

Kolom `fillable`: `minggu_ke`, `tahun_akademik`, `tanggal`, `cohort`, `kelas`, `jam_mulai`, `jam_selesai`, `pertemuan_ke`, `mata_kuliah`, `dosen_pengampu`, `buka_sebelum_menit`, `toleransi_terlambat_menit`, `sumber_file`.

Cast: `tanggal` menjadi `date`, `minggu_ke`, `pertemuan_ke`, `buka_sebelum_menit`, dan `toleransi_terlambat_menit` menjadi `integer`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `cohort()` | Tidak ada | `Attribute` | Accessor dan mutator yang menormalkan nilai melalui `AkademikNormalizer::cohort`. |
| `kelas()` | Tidak ada | `Attribute` | Accessor dan mutator yang menormalkan nilai melalui `AkademikNormalizer::kelas`. |
| `presensi()` | Tidak ada | `HasMany` | Relasi satu ke banyak ke `Presensi` melalui `jadwal_kuliah_id`. |
| `dosen()` | Tidak ada | `BelongsToMany` | Relasi banyak ke banyak ke `Dosen` melalui pivot `jadwal_kuliah_dosen` dengan timestamps. |
| `scopeUntukMahasiswa()` | `Builder $query`, `Karyawan $mahasiswa`, `?Carbon $tanggal` | `Builder` | Menormalkan cohort mahasiswa; jika tidak valid mengembalikan `whereRaw('1 = 0')`. Menyaring `cohort`, lalu `kelas` yang sama atau `kelas` null bila mahasiswa memiliki kelas, atau hanya `kelas` null bila mahasiswa tanpa kelas. Bila `$tanggal` diberikan, menambahkan `whereDate('tanggal', $tanggal->toDateString())`. |
| `scopeUntukDosen()` | `Builder $query`, `int $dosenId` | `Builder` | Menyaring jadwal yang memiliki relasi dosen dengan id tertentu melalui `whereHas`. |
| `scopeUrutWaktu()` | `Builder $query` | `Builder` | Mengurutkan `tanggal`, `jam_mulai`, `cohort`, lalu `kelas`. |
| `mahasiswaKelasQuery()` | Tidak ada | `Builder` | Mengembalikan query `Karyawan` yang cocok dengan cohort jadwal dan, bila kelas jadwal tidak null, menyaring kelas yang sama. |
| `normalisasiJam()` | `?string $jam` | `string` | Private. Mengganti titik menjadi titik dua, memecah jam, menit, detik, lalu memformat `HH:MM:SS` dengan padding nol. |
| `buatCarbonWaktu()` | `?string $jamRaw` | `Carbon` | Private. Mengambil tanggal jadwal dan jam ternormalisasi, lalu membentuk `Carbon::createFromFormat` pada zona waktu `config('app.timezone')`. |
| `mulaiCarbon()` | Tidak ada | `Carbon` | Mengembalikan waktu mulai sesi. |
| `selesaiCarbon()` | Tidak ada | `Carbon` | Mengembalikan waktu selesai sesi. |
| `waktuBukaPresensi()` | Tidak ada | `Carbon` | Mengembalikan `mulaiCarbon()` dikurangi `buka_sebelum_menit` atau nilai bawaan 15 menit. |
| `batasTepatWaktu()` | Tidak ada | `Carbon` | Mengembalikan `mulaiCarbon()` ditambah `toleransi_terlambat_menit` atau nilai bawaan 15 menit. |
| `isSedangBuka()` | `?Carbon $sekarang` | `bool` | Menyalin waktu sekarang ke zona aplikasi dan menguji `betweenIncluded` antara `waktuBukaPresensi()` dan `selesaiCarbon()`. |
| `bisaPresensiSekarang()` | `?Carbon $sekarang` | `bool` | Mendelegasikan hasil ke `isSedangBuka()`. |
| `statusWaktu()` | `?Carbon $sekarang` | `string` | Mengembalikan `belum_buka` bila sekarang lebih kecil dari waktu buka, `berlangsung` bila sedang buka, dan `selesai` untuk kondisi lainnya. |
| `pilihSesiDefault()` | `Collection $jadwalHariIni`, `Collection $presensiMap`, `?Carbon $sekarang` | `?self` | Static. Mengurutkan jadwal berdasarkan timestamp mulai, memilih sesi pertama yang belum dipresensi dan sedang buka, jika tidak ada memilih sesi pertama yang waktu bukanya masih di masa depan, jika tidak ada memilih sesi terakhir. |
| `labelKelasLengkap()` | Tidak ada | `string` | Mengembalikan `cohort · Kelas X` bila kelas ada, `cohort` bila hanya cohort, atau tanda hubung. |
| `daftarNamaDosen()` | Tidak ada | `string` | Memprioritaskan `dosen_pengampu`; bila kosong memakai relasi `dosen` yang sudah dimuat dan menggabungkan `labelNama()` dengan pemisah `&`; jika tidak ada mengembalikan tanda hubung. |
| `ringkasanJam()` | Tidak ada | `string` | Mengembalikan rentang `HH:MM - HH:MM` dari jam mulai dan selesai ternormalisasi. |

#### 8.1.2 `Presensi`

Tabel `presensi`, trait `HasFactory`, konstanta `BATAS_TERLAMBAT` bernilai `08:30:00` sebagai batas cadangan bila presensi tidak terikat jadwal.

Kolom `fillable`: `nik`, `jadwal_kuliah_id`, `tgl_presensi`, `jam_in`, `foto_in`, `lokasi_in`. Cast `tgl_presensi` menjadi `date`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `karyawan()` | Tidak ada | `BelongsTo` | Relasi ke `Karyawan` melalui `nik` ke `nik`. |
| `jadwalKuliah()` | Tidak ada | `BelongsTo` | Relasi ke `JadwalKuliah` melalui `jadwal_kuliah_id`. |
| `isTerlambat()` | Tidak ada | `bool` | Mengembalikan `false` bila `jam_in` kosong. Membandingkan `jam_in` berformat `H:i:s` dengan `batasJamTepatWaktu()`. |
| `terlambatMenit()` | Tidak ada | `int` | Mengembalikan `0` bila tidak terlambat. Menghitung selisih menit antara batas dan jam masuk, minimal `1`. |
| `batasJamTepatWaktu()` | Tidak ada | `string` | Bila ada `jadwal_kuliah_id`, memakai `batasTepatWaktu()` jadwal; jika relasi belum dimuat mengambil relasi terlebih dahulu; jika tidak ada jadwal memakai `BATAS_TERLAMBAT`. |
| `daftarBulan()` | Tidak ada | `array<int, string>` | Static. Membentuk peta nomor bulan 1 sampai 12 ke nama bulan Indonesia melalui Carbon berlocale `id`. |

#### 8.1.3 `Karyawan`

Model autentikasi mahasiswa dengan atribut PHP `#[Fillable]` dan `#[Hidden]`. Tabel `karyawan`, primary key `nik` bertipe string, `incrementing` bernilai `false`.

Kolom terisi: `nik`, `nama_lengkap`, `jabatan`, `cohort`, `kelas`, `no_hp`, `password`. Kolom tersembunyi: `password`, `remember_token`. Cast: `email_verified_at` menjadi `datetime`, `password` menjadi `hashed`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `casts()` | Tidak ada | `array` | Mendefinisikan cast atribut. |
| `cohort()` | Tidak ada | `Attribute` | Accessor dan mutator normalisasi cohort. |
| `kelas()` | Tidak ada | `Attribute` | Accessor dan mutator normalisasi kelas. |
| `presensi()` | Tidak ada | `HasMany` | Relasi ke `Presensi` melalui `nik`. |
| `pengajuanIzin()` | Tidak ada | `HasMany` | Relasi ke `PengajuanIzin` melalui `nik`. |
| `labelAkademik()` | Tidak ada | `string` | Mengembalikan `cohort · Kelas X`, `cohort`, atau `jabatan`; jika semuanya kosong mengembalikan `Mahasiswa Informatika`. |
| `scopeFilterCohortKelas()` | `Builder $query`, `?string $cohort`, `?string $kelas` | `Builder` | Menormalkan cohort dan kelas. Nilai `_null` pada kelas berarti `whereNull('kelas')`. Filter diterapkan hanya bila nilainya ada. |

#### 8.1.4 `Dosen`

Model autentikasi dosen dengan atribut `#[Fillable]` dan `#[Hidden]`. Tabel `dosen`.

Kolom terisi: `nidn_nip`, `nama_lengkap`, `gelar_atau_jabatan`, `alias_pdf`, `email`, `no_hp`, `password`. Cast `password` menjadi `hashed`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `casts()` | Tidak ada | `array` | Mendefinisikan cast kata sandi. |
| `jadwalKuliah()` | Tidak ada | `BelongsToMany` | Relasi ke `JadwalKuliah` melalui pivot `jadwal_kuliah_dosen`. |
| `labelNama()` | Tidak ada | `string` | Menggabungkan `gelar_atau_jabatan` dan `nama_lengkap` bila gelar ada, jika tidak memakai nama lengkap. |
| `cocokDenganTeksPdf()` | `string $teksDosen` | `bool` | Menormalkan teks, mengumpulkan kandidat dari setiap alias pada `alias_pdf` yang dipisah koma dan dari `nama_lengkap`. Mengembalikan `true` bila kandidat dengan panjang minimal tiga karakter terkandung dalam teks. |
| `normalisasiNama()` | `string $teks` | `string` | Static. Mengubah ke huruf kecil, menghapus gelar, pangkat, dan pola TNI/Polri melalui regex, membuang tanda baca, merapikan spasi, lalu memangkas hasil. |

#### 8.1.5 `PengajuanIzin`

Tabel `pengajuan_izin`, trait `HasFactory`. Kolom `fillable`: `nik`, `tgl_mulai`, `tgl_selesai`, `jenis`, `keterangan`, `lampiran`, `status`, `alasan_tolak`. Cast tanggal menjadi `date`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `karyawan()` | Tidak ada | `BelongsTo` | Relasi ke `Karyawan` melalui `nik`. |
| `getJumlahHariAttribute()` | Tidak ada | `int` | Mengembalikan `0` bila tanggal tidak lengkap; jika tidak menghitung selisih hari ditambah satu sehingga inklusif. |
| `isDisetujui()` | Tidak ada | `bool` | Mengembalikan `true` bila `status` bernilai `disetujui`. |
| `isDitolak()` | Tidak ada | `bool` | Mengembalikan `true` bila `status` bernilai `ditolak`. |

#### 8.1.6 `PengaturanKantor`

Tabel `pengaturan_kantor`, baris tunggal. Kolom `fillable`: `lat_kantor`, `lng_kantor`, `radius_maks`, `wajib_qr`. Cast: dua koordinat menjadi `float`, `radius_maks` menjadi `integer`, `wajib_qr` menjadi `boolean`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `sudahDikonfigurasi()` | Tidak ada | `bool` | Mengembalikan `true` hanya bila ketiga nilai koordinat dan radius tidak null. |
| `ambil()` | Tidak ada | `?static` | Static. Mengembalikan baris pertama tabel atau null bila tabel kosong. |

#### 8.1.7 `AuditLog`

Tabel `audit_logs`. Kolom `fillable`: `actor_type`, `actor_id`, `action`, `target_type`, `target_id`, `old_values`, `new_values`, `ip_address`. Cast `old_values` dan `new_values` menjadi `array`.

#### 8.1.8 `User`

Model autentikasi administrator. Atribut `#[Fillable]` berisi `name`, `email`, `password`; `#[Hidden]` berisi `password` dan `remember_token`. Cast `email_verified_at` menjadi `datetime` dan `password` menjadi `hashed`. Model ini memakai `UserFactory` dan trait `Notifiable`.

### 8.2 Service (`app/Services/`)

#### 8.2.1 `PdfJadwalParserService`

Kelas ini merekonstruksi tabel jadwal dari koordinat teks PDF. Alur utamanya: membaca PDF dengan `Smalot\PdfParser\Parser`, mengambil fragmen per halaman dari `getDataTm()`, lalu memproses setiap halaman secara spasial.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `parseFile()` | `string $path`, `iterable $dosenList` | `array` | Mem-parse berkas, membangun fragmen per halaman melalui `bangunFragmenDariTm()`, membebaskan objek PDF dan memanggil `gc_collect_cycles()`, lalu mendelegasikan ke `parsePages()`. |
| `parsePages()` | `array $pagesFragments`, `iterable $dosenList`, `?string $teksCadangan` | `array` | Mengumpulkan teks global, mengekstrak minggu ke dan tahun akademik, lalu untuk setiap halaman menormalkan fragmen, mengelompokkan baris logis, membuang header dan footer, mendeteksi kolom, menentukan batas kolom, mendeteksi banner tanggal, membangun region tanggal, mengekstrak slot waktu dan baris konten, memasangkan konten ke slot, mem-parse mata kuliah, dan membangun item. Di akhir melakukan deduplikasi dan mengembalikan `meta`, `items`, serta `warnings`. |
| `bangunFragmenDariTm()` | `array $dataTm` | `array` | Private. Mengubah matriks teks PDF menjadi glyph berkoordinat, mengelompokkan berdasarkan baseline dengan toleransi 1,2 satuan, mengurutkan per sumbu x, menggabungkan glyph berdekatan bila selisih skala maksimal 0,15 dan jarak maksimal enam kali skala, lalu menghasilkan fragmen teks bersih. |
| `estimasiLebarTeks()` | `string $text`, `float $scale` | `float` | Private. Menaksir lebar teks: untuk skala minimal 0,95 dan panjang di atas tiga karakter memakai 5,2 satuan per karakter; selain itu menjumlahkan bobot per kategori karakter (sempit 6,0; lebar 14,5; huruf kapital 12,0; umum 9,6) lalu dikalikan skala. |
| `kumpulkanTeksGlobal()` | `array $pagesFragments`, `?string $teksCadangan` | `string` | Private. Menggabungkan teks cadangan dan seluruh fragmen dengan pemisah baris baru. |
| `normalisasiFragmen()` | `array $rawFragments` | `array` | Private. Merapikan spasi, membuang fragmen kosong, dan menandai setiap fragmen dengan `consumed => false`. |
| `kelompokkanBarisLogis()` | `array $fragments`, `float $toleransiY` | `array` | Private. Mengurutkan fragmen dari atas ke bawah lalu kiri ke kanan, mengelompokkan fragmen dengan selisih y maksimal toleransi (bawaan 4,5) ke baris yang sama, dan mengurutkan item per baris berdasarkan x. |
| `buangNoiseHeaderFooter()` | `array $logicalRows` | `array` | Private. Membuang baris yang memuat penanda `Rencana Jadwal`, `MINGGU KE-`, cap waktu AM/PM, dan angka yatim pada baris yang memiliki cap waktu. |
| `deteksiKolom()` | `array $logicalRows` | `array` | Private. Mendeteksi token `Cohort` dan `KELAS` dari header, menormalkannya, memfilter token kelas berdasarkan kedekatan vertikal dengan cohort, memetakan setiap kelas ke cohort terdekat di kirinya, membangun daftar kolom terurut berdasarkan `anchorX`, dan mengembalikan `[columns, headerBottomY]`. |
| `gabungFragmenHeaderBaris()` | `array $items` | `array` | Private. Menggabungkan fragmen `Cohort` yang terpisah dari angkanya dan fragmen `KELAS` yang terpisah dari huruf kelasnya bila jarak horizontal memenuhi syarat. |
| `buatSignatureKolom()` | `array $columns` | `string` | Private. Membentuk tanda tangan `cohort:kelas` yang dipisah pipa untuk mendeteksi perubahan struktur kolom antar halaman. |
| `tentukanBatasKolom()` | `array $columns`, `array $logicalRows`, `float $headerBottomY` | `array` | Private. Mengumpulkan posisi x token waktu, mengelompokkannya dengan ambang 14 satuan, memilih kolom waktu untuk setiap kolom, lalu menghitung sekat kiri dan kanan. Kolom pertama memakai batas kiri tak hingga dan kolom terakhir memakai batas kanan tak hingga. |
| `deteksiBannerTanggal()` | `array &$logicalRows`, `float $headerBottomY` | `array` | Private. Memindai baris di bawah header, mencoba mem-parse tanggal Indonesia dari satu fragmen atau gabungan hingga tiga fragmen, mencoba penggabungan lintas baris, menandai fragmen yang terpakai, dan mengembalikan daftar pembatas tanggal terurut menurun. |
| `mulaiDenganHari()` | `string $teks` | `bool` | Private. Menguji apakah teks diawali nama hari Indonesia, termasuk variasi apostrof pada `Jumat`. |
| `cobaGabungBannerLintasBaris()` | `array &$logicalRows`, `int $rowIdx`, `int $itemIdx`, `string $baseText` | `?string` | Private. Mencoba menambahkan tahun dari baris sebelumnya atau nama bulan dan tahun dari dua baris berikutnya bila koordinat x berdekatan, lalu mem-parse ulang. |
| `bangunRegionTanggal()` | `array $dividers`, `?string $activeDate`, `float $headerBottomY` | `array` | Private. Membagi area halaman menjadi region berdasarkan pembatas tanggal. Region pertama memakai tanggal aktif dari halaman sebelumnya. |
| `kumpulkanFragmenRegionKolom()` | `array $logicalRows`, `float $leftBound`, `float $rightBound`, `float $topY`, `float $bottomY` | `array` | Private. Mengumpulkan fragmen dalam batas region dan kolom, memisahkan token waktu dari konten, dan melewati fragmen yang sudah terpakai. |
| `ekstrakSlotWaktuKolom()` | `array $timeFragments` | `array` | Private. Mem-parse rentang waktu langsung; bila gagal, memasangkan jam awal dengan jam tunggal berikutnya yang berjarak vertikal maksimal 32 satuan dan horizontal maksimal 35 satuan. Mengembalikan slot berisi `jam_mulai`, `jam_selesai`, dan `yMid`. |
| `bangunBarisKontenKolom()` | `array $contentFragments` | `array` | Private. Mengelompokkan fragmen konten menjadi baris, menggabungkan teks, membuang teks yang diabaikan, dan mengembalikan baris berisi `y` dan `text`. |
| `pasangkanKontenKeSlot()` | `array $slots`, `array $contentLines`, `float $topY`, `float $bottomY` | `array` | Private. Menghitung pitch dari median jarak antar slot, menentukan batas atas dan bawah setiap slot, memilih slot terdekat untuk setiap baris konten, lalu menggabungkan baris per slot menjadi blok berisi jam mulai, jam selesai, dan teks. |

#### 8.2.2 `ExcelJadwalParserService`

Kelas ini membaca seluruh sheet, merekonstruksi sel gabungan, mendeteksi header cohort dan kelas, lalu mengekstrak sesi per baris.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `parseFile()` | `string $path`, `iterable $dosenList`, `?string $namaFileAsli` | `array` | Memuat spreadsheet, mengumpulkan metadata dari nama berkas, judul sheet, header dan footer, serta delapan baris pertama setiap sheet. Menutup worksheet dan membebaskan memori, mengekstrak minggu dan tahun akademik, lalu memproses setiap grid sheet. Mengembalikan `meta`, `items`, dan `warnings`. |
| `bacaGridSheet()` | `Worksheet $sheet` | `array` | Private. Menentukan baris dan kolom tertinggi, membaca setiap sel melalui `ekstrakNilaiSel()`, lalu memperluas sel gabungan agar setiap sel di dalam rentang memiliki teks dan koordinat asal yang sama. |
| `ekstrakNilaiSel()` | `Cell $cell` | `array` | Private. Menangani `RichText`, formula dengan nilai terhitung, sel numerik bertipe tanggal Excel yang dikonversi ke `Y-m-d`, sel numerik biasa dengan nilai terformat, dan teks biasa. |
| `deteksiKolomSheet()` | `array $grid` | `array` | Private. Memindai maksimal 15 baris pertama untuk menemukan baris header cohort dan baris kelas. Membangun blok cohort dari sel yang cocok, menentukan batas efektif setiap blok, memetakan kelas di dalam blok, dan mengembalikan `[columns, headerBottomRow]`. |
| `petaKolomJamDanMatkul()` | `array $grid`, `array $rawKolom`, `int $headerBottomRow` | `array` | Private. Menghitung skor token waktu per kolom, lalu untuk setiap kolom menentukan kolom waktu dan kolom mata kuliah berdasarkan posisi relatif terhadap blok cohort dan kelas. |
| `deteksiTanggalBaris()` | `array $grid`, `int $row` | `?string` | Private. Mengembalikan tanggal Excel bila sel bertipe tanggal dan diawali nama hari atau tahun; jika tidak mencoba mem-parse teks sel secara langsung, lalu menggabungkan seluruh teks non-waktu pada baris. |
| `ekstrakSlotBarisKolom()` | `array $grid`, `int $row`, `int $maxRow`, `array $timeCols`, `array $subjectCols` | `array` | Private. Mem-parse rentang waktu atau pasangan jam awal dan jam berikutnya, menentukan baris akhir, mengumpulkan teks mata kuliah dari kolom subjek dengan menghindari sel gabungan yang sudah dikunjungi, dan melanjutkan ke baris berikutnya bila sel belum digabung. Mengembalikan `[slot, jumlahBarisTerpakai]`. |
| `apakahTokenWaktuExcel()` | `string $teks` | `bool` | Private. Mengembalikan `true` bila token waktu umum cocok atau bila teks berbentuk `jam.desimal` seperti `7.5`. |
| `cocokJamTunggalExcel()` | `string $teks` | `?string` | Private. Mencoba pencocokan ketat, lalu pola `jam.desimal` yang dikonversi menjadi menit kelipatan sepuluh, lalu angka jam tunggal antara 6 dan 23. |
| `adaWaktuDiKolom()` | `array $grid`, `int $row`, `array $timeCols` | `bool` | Private. Mengembalikan `true` bila salah satu kolom waktu pada baris berisi token waktu. |
| `kumpulkanTeksBaris()` | `array $grid`, `int $row`, `array $subjectCols`, `array &$dikunjungiMerge` | `string` | Private. Menggabungkan teks sel subjek yang belum dikunjungi, mencatat kunci sel gabungan, membuang teks yang diabaikan, dan merapikan spasi. |

#### 8.2.3 `QrSesiService`

Service token QR dan kode enam digit berbasis HMAC-SHA256 dengan jendela waktu 30 detik.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `__construct()` | `?string $rahasia` | Tidak ada | Menyimpan rahasia dari argumen bila tidak kosong, jika tidak memakai `config('app.key')`. |
| `jendelaSaatIni()` | `?int $timestamp` | `int` | Mengembalikan hasil bagi bulat timestamp dengan `DURASI_JENDELA`. |
| `buatUntukJadwal()` | `JadwalKuliah\|int $jadwal`, `?int $timestamp` | `array` | Menghitung jendela aktif, waktu berlaku sampai, lalu mengembalikan `jadwal_kuliah_id`, `qr_payload`, `kode_6_digit`, `jendela`, `durasi_detik`, `berlaku_sampai` dalam ISO 8601, dan `detik_tersisa`. |
| `validasi()` | `JadwalKuliah\|int\|null $jadwal`, `?string $token`, `?int $timestamp` | `bool` | Mengembalikan `false` untuk jadwal null, token kosong, atau token melebihi 128 karakter. Menentukan apakah token berupa enam digit, lalu menguji token terhadap jendela saat ini dan jendela sebelumnya dengan `hash_equals`. |
| `payload()` | `int $jadwalId`, `int $jendela` | `string` | Private. Membentuk `jadwalId.jendela.tandaTangan` dengan konteks `qr`. |
| `kode()` | `int $jadwalId`, `int $jendela` | `string` | Private. Mengambil delapan digit heksadesimal pertama tanda tangan, mengonversinya ke desimal, mengambil modulo satu juta, lalu memformat menjadi enam digit dengan nol di depan. |
| `tandaTangan()` | `string $konteks`, `int $jadwalId`, `int $jendela` | `string` | Private. Menghitung HMAC-SHA256 atas pesan `konteks\|jadwalId\|jendela` dengan rahasia, lalu mengambil 16 karakter heksadesimal pertama. |
| `jadwalId()` | `JadwalKuliah\|int $jadwal` | `int` | Private. Mengambil primary key model atau mengubah argumen menjadi integer. |
| `waktu()` | `?int $timestamp` | `int` | Private. Mengembalikan timestamp yang diberikan atau waktu sekarang pada zona aplikasi. |

#### 8.2.4 `RekapKehadiranService`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `daftarHadirSesi()` | `JadwalKuliah $jadwal` | `array` | Mengambil mahasiswa melalui `mahasiswaKelasQuery()` terurut nama, memetakan presensi sesi berdasarkan NIK, memetakan pengajuan izin disetujui yang mencakup tanggal sesi, lalu menyusun baris per mahasiswa. Status dihitung berurutan: hadir atau terlambat bila ada presensi, jenis izin bila ada pengajuan, atau `belum_hadir`. Mengembalikan `rows` dan `summary` berisi total mahasiswa, hadir tepat, terlambat, total hadir, izin sakit, dan belum hadir. |
| `rekapBulanan()` | `int $bulan`, `int $tahun`, `?string $cohort`, `?string $kelas` | `Collection` | Mengambil mahasiswa terfilter, seluruh jadwal bulan tersebut, presensi berjam masuk, dan pengajuan disetujui yang beririsan dengan bulan. Untuk setiap mahasiswa menyaring jadwal sesuai cohort dan kelas, menghitung hadir, terlambat, tepat waktu, serta sesi izin yang tidak memiliki presensi. Mengembalikan objek berisi NIK, nama, jabatan, cohort, kelas, label akademik, total sesi, jumlah hadir, tepat waktu, terlambat, izin, dan tidak hadir. |

#### 8.2.5 `AuditLogger`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `catat()` | `string $action`, `Model $target`, `?array $oldValues`, `?array $newValues` | `AuditLog` | Menentukan aktor melalui `aktor()`, lalu membuat baris `audit_logs` berisi tipe dan id aktor, aksi, tipe morf dan id target, nilai lama, nilai baru, serta alamat IP permintaan. |
| `aktor()` | Tidak ada | `array` | Private. Memeriksa guard `web`, `dosen`, lalu `karyawan`; mengembalikan morf class dan identifier pengguna pertama yang ditemukan, atau pasangan null bila tidak ada. |

### 8.3 Support, Imports, dan Exports

#### 8.3.1 `AkademikNormalizer`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `cohort()` | `string\|int\|null $raw` | `?string` | Mengembalikan null untuk nilai kosong, tanda hubung, atau teks `null`. Bila cocok dengan pola opsional `cohort` atau `angkatan` diikuti angka, mengembalikan `Cohort-{angka}`. Selain itu null. |
| `kelas()` | `string\|int\|null $raw` | `?string` | Mengembalikan null untuk nilai kosong, tanda hubung, `umum`, `gabungan`, `semua`, `all`, atau `null`. Bila cocok dengan pola opsional `kelas` diikuti huruf A sampai D, mengembalikan huruf kapital. Selain itu null. |

#### 8.3.2 `JadwalParserSupport`

Kelas bantu statis dengan konstanta `BULAN_ID` dan `POLA_PANGKAT_GELAR`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `ekstrakMingguKe()` | `string $teks` | `?int` | Mencocokkan pola `MINGGU KE` dengan angka dan mengembalikan integer. |
| `ekstrakTahunAkademik()` | `string $teks` | `?string` | Mencocokkan dua tahun empat digit yang dipisah garis bawah, strip, atau garis miring, lalu mengembalikan format `tahun1/tahun2`. |
| `parseTanggalIndonesia()` | `string $teks` | `?string` | Mencocokkan nama hari, tanggal, nama bulan Indonesia, dan tahun; memvalidasi dengan `checkdate`; mengembalikan `Y-m-d`. |
| `parseRentangWaktu()` | `string $teks` | `?array` | Mencocokkan rentang `HH.MM-HH.MM` atau `HH.MM HH.MM`, lalu memvalidasi melalui `formatRentangWaktu()`. |
| `cocokJamAwal()` | `string $teks` | `?string` | Mencocokkan jam diikuti tanda hubung penutup dan mengembalikan `HH:MM:00`. |
| `cocokJamTunggal()` | `string $teks` | `?string` | Mencocokkan satu jam dengan pemisah titik atau titik dua dan mengembalikan `HH:MM:00`. |
| `apakahTokenWaktu()` | `string $teks` | `bool` | Mengembalikan `true` bila teks cocok dengan rentang waktu, jam awal, atau jam tunggal. |
| `formatRentangWaktu()` | `int $jam1`, `int $menit1`, `int $jam2`, `int $menit2` | `?array` | Memformat kedua jam; mengembalikan null bila salah satu tidak valid atau jam mulai tidak lebih kecil dari jam selesai. |
| `formatJam()` | `int $jam`, `int $menit` | `?string` | Mengembalikan null bila jam di luar 0 sampai 23 atau menit di luar 0 sampai 59; jika valid memformat `HH:MM:00`. |
| `harusDiabaikan()` | `string $teks` | `bool` | Mengembalikan `true` untuk teks kosong dan teks yang cocok dengan pola ishoma, ibadah, diskusi umum, rencana jadwal, kaprodi, NRP, cap waktu AM/PM, dan sejenisnya. |
| `parseTeksMataKuliah()` | `string $raw` | `?array` | Membuang teks yang diabaikan dan token waktu, mengganti pipa menjadi huruf I, mengambil nomor pertemuan bila ada, memisahkan mata kuliah dari dosen berdasarkan pangkat atau gelar, atau berdasarkan pemisah strip, lalu mengembalikan `pertemuan_ke`, `mata_kuliah`, dan `dosen_pengampu`. |
| `cocokkanDosenIds()` | `?string $dosenTeks`, `iterable $dosenList` | `array` | Mengembalikan daftar id dosen unik yang `cocokDenganTeksPdf()` bernilai benar. |
| `bangunItem()` | `string $tanggal`, `string $cohort`, `?string $kelas`, `string $jamMulai`, `string $jamSelesai`, `array $parsedMk`, `string $rawText`, `?int $mingguKe`, `?string $tahunAkademik`, `iterable $dosenList` | `array` | Menormalkan cohort dan kelas, lalu menyusun item lengkap termasuk `dosen_ids` hasil pencocokan. |
| `normalisasiMataKuliahUntukDedup()` | `string $mataKuliah` | `string` | Mengganti pipa, mengubah ke huruf kecil, menghapus tanda hubung dan tanda baca, merapikan spasi, dan memangkas hasil. |
| `skorKelengkapanItem()` | `array $item` | `int` | Memberi bobot 100 untuk pertemuan, 50 ditambah panjang dosen maksimal 30 untuk dosen pengampu, 20 untuk `dosen_ids`, dan maksimal 19 untuk panjang nama mata kuliah. |
| `deduplikasiItems()` | `array $items` | `array` | Mengelompokkan item berdasarkan tanggal, cohort, kelas, jam mulai, dan mata kuliah ternormalisasi. Bila terjadi duplikat, memilih item dengan skor lebih tinggi dan menggabungkan `dosen_ids`. Hasil diurutkan melalui `urutkanItems()`. |
| `urutkanItems()` | `array &$items` | `void` | Mengurutkan item berdasarkan tanggal, jam mulai, cohort, dan kelas. |

#### 8.3.3 `MahasiswaImport`

Menerapkan `SkipsEmptyRows`, `ToCollection`, dan `WithHeadingRow`. Properti publik: `inserted`, `updated`, dan `errors`.

Konstruktor menerima `?string $defaultPassword` dan `bool $updateExisting`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `collection()` | `Collection $rows` | `void` | Untuk setiap baris menentukan nomor baris Excel, membaca NIM dari `nim` atau `nik`, nama dari `nama_lengkap` atau `nama`, cohort dari `cohort` atau `angkatan`, kelas, nomor HP, dan kata sandi. Melewati baris kosong. Memvalidasi panjang NIM maksimal 20, nama maksimal 100, cohort termasuk daftar resmi, dan kelas valid. Bila NIM sudah ada dan `updateExisting` bernilai salah, mencatat galat. Untuk data baru, kata sandi baris atau kata sandi bawaan minimal delapan karakter. Data lama diperbarui tanpa mengubah kata sandi kecuali kata sandi baris diberikan dan valid. Data baru dibuat melalui `Karyawan::create`. |

#### 8.3.4 `DosenSesiPresensiExport`

Menerapkan `FromCollection`, `ShouldAutoSize`, `WithHeadings`, dan `WithMapping`. Konstruktor menerima `Collection $rows` dan `JadwalKuliah $jadwal`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `collection()` | Tidak ada | `Collection` | Mengembalikan baris yang diberikan. |
| `headings()` | Tidak ada | `array` | Mengembalikan delapan judul kolom: NIM, Nama Mahasiswa, Angkatan atau Kelas, Mata Kuliah, Tanggal, Jam Presensi, Status, dan Keterangan Keterlambatan. |
| `map()` | `array $row` | `array` | Mengubah status internal menjadi teks Indonesia, menyusun keterangan keterlambatan atau keterangan izin, lalu mengembalikan delapan nilai kolom. |

#### 8.3.5 `MahasiswaTemplateExport`

Menerapkan `FromArray`, `ShouldAutoSize`, dan `WithHeadings`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `headings()` | Tidak ada | `array` | Mengembalikan kolom `nim`, `nama_lengkap`, `cohort`, `kelas`, `no_hp`, dan `password`. |
| `array()` | Tidak ada | `array` | Mengembalikan tiga baris contoh untuk Cohort-7A, Cohort-6B, dan Cohort-5 tanpa kelas. |

#### 8.3.6 `MonitoringPresensiExport`

Menerapkan `FromCollection`, `ShouldAutoSize`, `WithHeadings`, dan `WithMapping`. Konstruktor menerima `Collection $data`, `string $tanggal`, dan `?JadwalKuliah $jadwal`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `collection()` | Tidak ada | `Collection` | Mengembalikan data monitoring. |
| `headings()` | Tidak ada | `array` | Mengembalikan enam judul kolom: NIM, Nama Mahasiswa, Angkatan atau Kelas, Mata Kuliah, Jam Presensi, dan Status Kehadiran. |
| `map()` | `mixed $row` | `array` | Menentukan label akademik dari `label_akademik`, kombinasi cohort dan kelas, atau jabatan; menentukan mata kuliah dari jadwal terpilih atau baris; menentukan status dari `status_teks` atau keberadaan `jam_in`. |

#### 8.3.7 `RekapPresensiExport`

Menerapkan `FromCollection`, `ShouldAutoSize`, `WithHeadings`, dan `WithMapping`. Konstruktor menerima `Collection $rekap`, `int $bulan`, dan `int $tahun`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `collection()` | Tidak ada | `Collection` | Mengembalikan koleksi rekap. |
| `headings()` | Tidak ada | `array` | Mengembalikan sembilan judul kolom: NIM, Nama Mahasiswa, Angkatan atau Kelas, Total Sesi Jadwal, Hadir, Tepat Waktu, Terlambat, Izin atau Sakit, dan Belum atau Tidak Hadir. |
| `map()` | `mixed $row` | `array` | Mengembalikan sembilan nilai dengan fallback ke `jumlah_hadir` untuk tepat waktu dan nol untuk nilai yang tidak tersedia. |

### 8.4 Controller (`app/Http/Controllers/`)

#### 8.4.1 `Controller`

Kelas abstrak tanpa method, menjadi induk seluruh controller aplikasi.

#### 8.4.2 `AdminDashboardController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | Tidak ada | `View` | Mengambil presensi hari ini yang memiliki `jam_in`, menghitung jumlah hadir dan terlambat melalui `isTerlambat()`, mengambil jadwal hari ini beserta dosen dan jumlah presensi terurut waktu, lalu mengirim statistik mahasiswa, dosen, sesi, hadir, terlambat, jadwal, dan batas terlambat ke view `admin.dashboard`. |

#### 8.4.3 `AdminDosenController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Memvalidasi `cari`, menyaring `nidn_nip`, `nama_lengkap`, atau `alias_pdf` dengan `like`, mengurutkan nama, dan memaginasi 10 baris dengan query string. |
| `create()` | Tidak ada | `View` | Menampilkan formulir tambah dosen. |
| `store()` | `Request $request` | `RedirectResponse` | Memvalidasi seluruh kolom, memakai nama lengkap sebagai alias bila alias kosong, membuat `Dosen`, lalu mengalihkan ke indeks dengan pesan sukses. |
| `edit()` | `Dosen $dosen` | `View` | Menampilkan formulir sunting dosen. |
| `update()` | `Request $request`, `Dosen $dosen` | `RedirectResponse` | Memvalidasi dengan aturan unik yang mengabaikan id saat ini; hanya memperbarui kata sandi bila diisi. |
| `destroy()` | `Dosen $dosen` | `RedirectResponse` | Menghapus dosen lalu mengalihkan ke indeks. |

#### 8.4.4 `AdminJadwalController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Memvalidasi filter minggu, tanggal, cohort, kelas, dan dosen. Menerapkan filter pada query terurut waktu, memaginasi 20 baris, mengambil daftar minggu tersedia, seluruh dosen, total sesi, dan jumlah sesi hari ini. |
| `importForm()` | Tidak ada | `View` | Menampilkan formulir unggah jadwal. |
| `importPreview()` | `Request $request`, `PdfJadwalParserService $pdfParser`, `ExcelJadwalParserService $excelParser` | `View` | Memvalidasi salah satu dari `file_jadwal` atau `file_pdf` dengan tipe PDF, XLSX, atau XLS dan ukuran maksimal 10 MB. Menyimpan berkas ke disk publik pada folder `uploads/jadwal_excel` atau `uploads/jadwal_pdf`, memilih parser sesuai ekstensi, lalu mengirim hasil ke view pratinjau. |
| `importStore()` | `Request $request` | `RedirectResponse` | Memvalidasi baris pilihan beserta tanggal, cohort, kelas, jam, pertemuan, mata kuliah, dosen pengampu, dan `dosen_ids`. Menyaring baris yang dicentang. Dalam transaksi basis data, bila `replace_existing` aktif dan minggu diketahui, menghapus jadwal minggu dan cohort terkait lebih dahulu. Setiap baris disimpan melalui `updateOrCreate` dan relasi dosen disinkronkan. |
| `create()` | Tidak ada | `View` | Menampilkan formulir tambah jadwal beserta daftar dosen. |
| `store()` | `Request $request` | `RedirectResponse` | Memvalidasi melalui `validasiJadwal()`, memisahkan `dosen_ids`, membuat jadwal, dan menyinkronkan relasi dosen. |
| `edit()` | `JadwalKuliah $jadwal` | `View` | Memuat relasi dosen dan menampilkan formulir sunting. |
| `update()` | `Request $request`, `JadwalKuliah $jadwal` | `RedirectResponse` | Memvalidasi, memperbarui jadwal, dan menyinkronkan relasi dosen. |
| `destroy()` | `JadwalKuliah $jadwal` | `RedirectResponse` | Menghapus jadwal lalu mengalihkan ke indeks. |
| `validasiJadwal()` | `Request $request` | `array` | Private. Memvalidasi seluruh kolom jadwal, menormalkan kelas kosong menjadi null, menormalkan jam, dan mengisi nilai bawaan menit buka serta toleransi. |
| `normalisasiJam()` | `string $jam` | `string` | Private. Menambahkan detik bila panjang jam hanya lima karakter. |

#### 8.4.5 `AdminPengajuanIzinController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Memvalidasi filter bulan, tahun, jenis, status, dan kata kunci. Menerapkan filter bulan dan tahun pada `tgl_mulai`, jenis, status, serta pencarian NIK atau nama mahasiswa. Mengurutkan status `menunggu` lebih dahulu, lalu tanggal mulai dan id menurun. Menghitung ringkasan total, menunggu, disetujui, dan ditolak melalui agregasi SQL. |
| `tolak()` | `Request $request`, `PengajuanIzin $pengajuan`, `AuditLogger $auditLogger` | `RedirectResponse` | Memvalidasi alasan penolakan, memakai alasan bawaan bila kosong, menyimpan status `ditolak`, mencatat audit `pengajuan.tolak`, lalu kembali dengan pesan sukses. |
| `setujui()` | `Request $request`, `PengajuanIzin $pengajuan`, `AuditLogger $auditLogger` | `RedirectResponse` | Menyimpan status `disetujui` dan mengosongkan alasan tolak, mencatat audit `pengajuan.setujui`, lalu kembali dengan pesan sukses. |

#### 8.4.6 `AdminPengaturanController`

Konstanta privat `KOLOM_AUDIT` berisi `lat_kantor`, `lng_kantor`, `radius_maks`, dan `wajib_qr`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `edit()` | Tidak ada | `View` | Mengambil pengaturan aktif melalui `PengaturanKantor::ambil()` dan menampilkannya. |
| `update()` | `Request $request`, `AuditLogger $auditLogger` | `RedirectResponse` | Memvalidasi koordinat dalam rentang valid, radius 1 sampai 50000, dan `wajib_qr` boolean. Menyimpan nilai lama, melakukan `updateOrCreate` pada id 1, mencatat audit `pengaturan.updated` atau `pengaturan.created` dengan nilai lama dan baru, lalu mengalihkan ke halaman edit. |

#### 8.4.7 `AdminPresensiController`

Konstruktor menyuntikkan `RekapKehadiranService`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Mem-parse filter. Mengambil jadwal pada tanggal terpilih sesuai cohort dan kelas. Bila `jadwal_id` dipilih, memakai `daftarHadirSesi()` dan mengirim baris serta ringkasan sesi. Bila tidak, membangun query monitoring, memaginasi 15 baris, menghitung total mahasiswa terfilter, jumlah hadir unik, dan jumlah belum hadir. |
| `exportExcel()` | `Request $request` | `BinaryFileResponse` | Mem-parse filter, mengambil data ekspor, lalu mengunduh `MonitoringPresensiExport` dengan nama `monitoring-presensi-{tanggal}.xlsx`. |
| `exportPdf()` | `Request $request` | `Response` | Mem-parse filter, mengambil data ekspor, memuat view `admin.presensi.pdf`, dan mengunduh PDF bernama `monitoring-presensi-{tanggal}.pdf`. |
| `parseFilters()` | `Request $request` | `array` | Private. Memvalidasi tanggal, cohort, kelas, dan `jadwal_id`, lalu mengembalikan nilai dengan tanggal bawaan hari ini. |
| `ambilDataEkspor()` | `array $filters` | `array` | Private. Bila `jadwal_id` ada, memakai rekap sesi dan memetakan baris menjadi objek ekspor dengan status teks. Bila tidak, memakai query monitoring dan menghitung total serta hadir unik. |
| `buildMonitoringQuery()` | `string $tanggal`, `?string $cohort`, `?string $kelas` | `Builder` | Private. Menggabungkan `karyawan` dengan `presensi` pada tanggal tertentu dan `jadwal_kuliah`, memilih kolom yang dibutuhkan, lalu mengurutkan cohort, kelas, nama, dan jam mulai. |

#### 8.4.8 `AdminRekapController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Mem-parse filter bulan, tahun, cohort, dan kelas, menghitung rekap bulanan, menjumlahkan hadir, terlambat, dan total sesi, lalu mengirim seluruh nilai ke view `admin.rekap.index`. |
| `exportExcel()` | `Request $request` | `BinaryFileResponse` | Mem-parse filter dan mengunduh `RekapPresensiExport` dengan nama `rekap-presensi-{bulan}-{tahun}.xlsx`. |
| `exportPdf()` | `Request $request` | `Response` | Mem-parse filter, menghitung agregat, memuat view `admin.rekap.pdf`, dan mengunduh PDF bernama `rekap-presensi-{bulan}-{tahun}.pdf`. |
| `parseFilters()` | `Request $request` | `array` | Private. Memvalidasi bulan, tahun, cohort, dan kelas, lalu mengembalikan empat nilai dengan bulan dan tahun bawaan dari `Carbon::now()`. |

#### 8.4.9 `AuthController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `proseslogin()` | `Request $request` | `RedirectResponse` | Memvalidasi `nik` dan `password`, mencoba `Auth::guard('karyawan')->attempt()`, meregenerasi sesi bila berhasil, dan mengalihkan ke `dashboard`. Bila gagal kembali dengan galat pada `nik`. |
| `logout()` | `Request $request` | `RedirectResponse` | Logout guard `karyawan`, membatalkan sesi, meregenerasi token CSRF, dan mengalihkan ke akar dengan pesan sukses. |
| `formLoginAdmin()` | Tidak ada | `View\|RedirectResponse` | Mengalihkan ke `/panel` bila guard `web` sudah terautentikasi; jika tidak menampilkan `auth.loginadmin`. |
| `prosesLoginAdmin()` | `Request $request` | `RedirectResponse` | Memvalidasi email dan kata sandi, mencoba guard `web` dengan opsi `remember`, meregenerasi sesi, dan mengalihkan ke `/panel`. Bila gagal kembali dengan galat email. |
| `logoutAdmin()` | `Request $request` | `RedirectResponse` | Logout guard `web`, meregenerasi sesi dan token, lalu mengalihkan ke rute `admin.login`. |

#### 8.4.10 `DashboardController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Mengambil mahasiswa dari guard `karyawan`, menentukan tanggal dan waktu pada zona aplikasi, mengambil jadwal hari ini beserta dosen, memetakan presensi hari ini per jadwal, dan menyusun status waktu serta kelayakan presensi per sesi. Menentukan sesi terpilih dari `jadwal_id` atau `pilihSesiDefault()`. Menghitung rekap bulanan hadir, terlambat, tepat waktu, target sesi, izin, dan sakit, lalu menghitung persentase kehadiran, ketepatan waktu, dan izin atau sakit. |
| `profil()` | Tidak ada | `View` | Mengambil mahasiswa aktif, menghitung rekap bulanan melalui `hitungRekapBulanan()`, dan menampilkan halaman profil. |
| `hitungRekapBulanan()` | `string $nik`, `Carbon $tanggal` | `array` | Private. Mengambil presensi berjam masuk pada bulan dan tahun tertentu, lalu mengembalikan jumlah hadir dan terlambat. |

#### 8.4.11 `DosenAuthController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `formLogin()` | Tidak ada | `View\|RedirectResponse` | Mengalihkan ke dasbor dosen bila guard `dosen` sudah terautentikasi; jika tidak menampilkan `dosen.auth.login`. |
| `prosesLogin()` | `Request $request` | `RedirectResponse` | Memvalidasi `nidn_nip` dan kata sandi, mencoba guard `dosen`, meregenerasi sesi, dan mengalihkan ke dasbor dosen. Bila gagal kembali dengan galat. |
| `logout()` | `Request $request` | `RedirectResponse` | Logout guard `dosen`, meregenerasi sesi dan token, lalu mengalihkan ke `dosen.login`. |

#### 8.4.12 `DosenDashboardController`

Konstruktor menyuntikkan `RekapKehadiranService`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Memvalidasi filter minggu, tanggal, dan cohort, menyaring jadwal milik dosen, mengurutkan tanggal menurun dan jam mulai, memaginasi 12 baris, menghitung ringkasan kehadiran setiap sesi, mengambil minggu tersedia, total sesi, dan sesi hari ini. |
| `show()` | `JadwalKuliah $jadwal` | `View` | Memastikan dosen adalah pengampu, memuat relasi dosen, menghitung daftar hadir sesi, lalu menampilkan detail. |
| `exportExcel()` | `JadwalKuliah $jadwal` | `BinaryFileResponse` | Memastikan kepemilikan, mengambil daftar hadir, dan mengunduh `DosenSesiPresensiExport` dengan nama `presensi-sesi-{id}-{tanggal}.xlsx`. |
| `exportPdf()` | `JadwalKuliah $jadwal` | `Response` | Memastikan kepemilikan, memuat relasi dosen, mengambil daftar hadir, memuat view `dosen.jadwal.pdf`, dan mengunduh PDF. |
| `qrToken()` | `JadwalKuliah $jadwal`, `QrSesiService $qrSesiService` | `JsonResponse` | Memastikan kepemilikan lalu mengembalikan hasil `buatUntukJadwal()` sebagai JSON. |
| `pastikanDosenPengampu()` | `JadwalKuliah $jadwal` | `void` | Private. Membatalkan permintaan dengan kode 403 bila dosen aktif tidak terdaftar pada relasi dosen jadwal. |

#### 8.4.13 `JadwalMahasiswaController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Memvalidasi filter minggu dan tanggal, mengambil minggu tersedia untuk mahasiswa, membangun query jadwal sesuai cohort dan kelas. Bila tanggal dipilih memfilter tanggal; bila minggu dipilih memfilter minggu; bila tidak, memakai rentang minggu berjalan atau minggu terbaru yang tersedia. Memetakan presensi per jadwal, menyusun status waktu dan kelayakan presensi, mengelompokkan per tanggal, lalu menampilkan view `jadwal.index`. |

#### 8.4.14 `KaryawanController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | `Request $request` | `View` | Memvalidasi pencarian, cohort, dan kelas, menerapkan filter cohort dan kelas, menyaring NIK atau nama, mengurutkan cohort, kelas, dan nama, lalu memaginasi 10 baris. |
| `create()` | Tidak ada | `View` | Menampilkan formulir tambah mahasiswa. |
| `store()` | `Request $request` | `RedirectResponse` | Memvalidasi NIK unik, nama, cohort, kelas, jabatan, nomor HP, dan kata sandi terkonfirmasi; menormalkan kelas kosong; membuat mahasiswa dengan kolom terpilih. |
| `edit()` | `Karyawan $karyawan` | `View` | Menampilkan formulir sunting mahasiswa. |
| `update()` | `Request $request`, `Karyawan $karyawan` | `RedirectResponse` | Memvalidasi kolom, hanya memperbarui kata sandi bila diisi, lalu menyimpan. |
| `destroy()` | `Karyawan $karyawan` | `RedirectResponse` | Menghapus mahasiswa beserta riwayat presensi melalui relasi dan pesan sukses. |
| `import()` | `Request $request` | `RedirectResponse` | Memvalidasi berkas XLSX, XLS, atau CSV maksimal 5 MB serta kata sandi bawaan. Menjalankan `Excel::import` dengan `MahasiswaImport`, menyusun pesan jumlah ditambahkan dan diperbarui, serta melampirkan galat impor bila ada. |
| `template()` | Tidak ada | `BinaryFileResponse` | Mengunduh `MahasiswaTemplateExport` dengan nama `template-import-mahasiswa.xlsx`. |

#### 8.4.15 `PengajuanIzinController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `index()` | Tidak ada | `View` | Mengambil NIK dari guard `karyawan`, mengambil pengajuan milik mahasiswa terurut tanggal mulai menurun dan memaginasi 10 baris, lalu menampilkan riwayat. |
| `create()` | Tidak ada | `View` | Menampilkan formulir pengajuan baru. |
| `store()` | `Request $request` | `RedirectResponse` | Memvalidasi tanggal mulai, tanggal selesai setelah atau sama dengan tanggal mulai, jenis, keterangan, dan lampiran JPG, PNG, atau PDF maksimal 2 MB. Memeriksa tumpang tindih dengan pengajuan lain berstatus selain `ditolak`. Bila ada lampiran, menyimpannya ke disk `local` pada `uploads/lampiran_izin` dengan nama `{nik}-{YmdHis}.{ekstensi}`. Membuat pengajuan berstatus `menunggu`. |

#### 8.4.16 `PresensiController`

Konstanta: `LAT_KANTOR` bernilai `-6.200000`, `LNG_KANTOR` bernilai `106.816666`, dan `RADIUS_MAKS` bernilai `100`.

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `ambilKonfigKampus()` | Tidak ada | `?array` | Private. Mengambil pengaturan aktif; bila sudah dikonfigurasi mengembalikan koordinat dan radius, jika tidak mengembalikan null. |
| `wajibQrAktif()` | Tidak ada | `bool` | Private. Mengembalikan nilai `wajib_qr` pengaturan atau `true` bila pengaturan tidak ada. |
| `index()` | `Request $request` | `View\|RedirectResponse` | Mengambil mahasiswa, tanggal dan waktu zona aplikasi, serta `jadwal_id`. Mengambil jadwal hari ini dan presensi hari ini per jadwal. Bila `jadwal_id` diberikan tetapi bukan milik mahasiswa, mengalihkan ke dasbor dengan galat. Bila tidak, memilih sesi default. Menyusun status sudah presensi, kelayakan waktu, dan status waktu, lalu mengirim konfigurasi kampus serta sakelar wajib QR ke view. |
| `store()` | `Request $request`, `QrSesiService $qrSesiService` | `RedirectResponse` | Memvalidasi jadwal, foto, latitude, longitude, jarak, dan token QR. Mengambil jadwal milik mahasiswa; menolak bila bukan miliknya. Menolak bila sesi tidak sedang buka. Bila wajib QR aktif, memvalidasi token. Menolak presensi ganda pada sesi yang sama. Menghitung jarak Haversine dan menolak bila melebihi radius. Mendekode foto base64, menyimpannya ke disk `local` pada `uploads/absensi/{nik}-{tanggal}-s{id}.jpg`, lalu membuat `Presensi` dan mengalihkan ke dasbor dengan status tepat waktu atau terlambat. |
| `histori()` | `Request $request` | `View` | Mengambil bulan dan tahun dari permintaan atau waktu sekarang, mengambil presensi mahasiswa pada periode tersebut terurut naik, lalu menampilkan riwayat. |
| `hitungHaversine()` | `float $lat1`, `float $lng1`, `float $lat2`, `float $lng2` | `float` | Private. Menghitung jarak lingkaran besar dengan jari-jari 6371000 meter dan mengembalikan hasil pembulatan dua desimal. |

#### 8.4.17 `PrivateFileController`

| Method | Parameter | Kembalian | Logika |
| --- | --- | --- | --- |
| `absensi()` | `Presensi $presensi` | `StreamedResponse` | Memanggil `pastikanBolehLihatAbsensi()` lalu mengirim `foto_in`. |
| `izin()` | `PengajuanIzin $pengajuan` | `StreamedResponse` | Memanggil `pastikanBolehLihatIzin()` lalu mengirim `lampiran`. |
| `pastikanBolehLihatAbsensi()` | `Presensi $presensi` | `void` | Private. Mengizinkan guard `web`, mahasiswa pemilik NIK, atau dosen pengampu jadwal. Selain itu membatalkan dengan 403. |
| `pastikanBolehLihatIzin()` | `PengajuanIzin $pengajuan` | `void` | Private. Mengizinkan guard `web` atau mahasiswa pemilik NIK. Selain itu membatalkan dengan 403. |
| `kirimBerkas()` | `?string $path` | `StreamedResponse` | Private. Membatalkan dengan 404 bila path kosong atau berkas tidak ada pada disk `local`; jika ada mengembalikan respons streaming. |

## Bab 9 — Rumus & Algoritma Kunci Sistem

### 9.1 Formula Haversine

Jarak antara titik pengguna dan titik kampus dihitung dengan formula Haversine pada `PresensiController::hitungHaversine()`.

Definisi variabel:

| Simbol | Arti |
| --- | --- |
| `φ1` | Lintang pengguna dalam radian, hasil `deg2rad(latUser)`. |
| `φ2` | Lintang kampus dalam radian, hasil `deg2rad(latKampus)`. |
| `Δφ` | Selisih lintang dalam radian, `deg2rad(latKampus - latUser)`. |
| `Δλ` | Selisih bujur dalam radian, `deg2rad(lngKampus - lngUser)`. |
| `R` | Jari-jari bumi yang dipakai kode, `6371000` meter. |

Rumus yang diterapkan:

```text
a = sin²(Δφ / 2) + cos(φ1) · cos(φ2) · sin²(Δλ / 2)
c = 2 · atan2(√a, √(1 − a))
d = R · c
```

Nilai `d` dibulatkan dua desimal dan dikembalikan dalam satuan meter. Keputusan penerimaan presensi:

```text
diterima  jika d ≤ radius_maks
ditolak   jika d > radius_maks
```

Sumber `radius_maks` dan koordinat kampus adalah baris `pengaturan_kantor`. Bila baris belum dikonfigurasi, kode memakai konstanta cadangan `LAT_KANTOR = -6.200000`, `LNG_KANTOR = 106.816666`, dan `RADIUS_MAKS = 100` meter.

### 9.2 Jendela Waktu Presensi WIB

Seluruh perhitungan memakai zona waktu `config('app.timezone')` yang bernilai `Asia/Jakarta`. Waktu sesi dibentuk oleh `JadwalKuliah::buatCarbonWaktu()` dari tanggal sesi dan jam yang dinormalkan ke `HH:MM:SS`.

Definisi:

| Notasi | Rumus | Nilai bawaan |
| --- | --- | --- |
| `T_mulai` | `mulaiCarbon()` | Jam mulai sesi |
| `T_selesai` | `selesaiCarbon()` | Jam selesai sesi |
| `B` | `buka_sebelum_menit` | 15 menit |
| `L` | `toleransi_terlambat_menit` | 15 menit |
| `T_buka` | `T_mulai − B` | 15 menit sebelum mulai |
| `T_batas` | `T_mulai + L` | 15 menit setelah mulai |
| `T_tutup` | `T_selesai` | Jam selesai |

Aturan status:

```text
belum_buka   jika sekarang < T_buka
berlangsung  jika T_buka ≤ sekarang ≤ T_tutup
selesai      jika sekarang > T_tutup
```

Presensi hanya diterima bila `sekarang` berada pada rentang `[T_buka, T_tutup]` inklusif, yang diuji oleh `isSedangBuka()` melalui `betweenIncluded`.

Keterlambatan dihitung oleh `Presensi::isTerlambat()` dan `Presensi::terlambatMenit()`:

```text
terlambat        jika jam_in > T_batas
tidak terlambat  jika jam_in ≤ T_batas
menit_terlambat  = max(1, selisih_menit(T_batas, jam_in))
```

Bila presensi tidak terikat jadwal, `batasJamTepatWaktu()` memakai konstanta `BATAS_TERLAMBAT = 08:30:00`.

### 9.3 Algoritma Prioritas Pemilihan Sesi Otomatis

`JadwalKuliah::pilihSesiDefault()` menerima tiga argumen: koleksi jadwal hari ini, peta presensi yang sudah tercatat, dan waktu sekarang.

Langkah algoritma:

1. Bila koleksi jadwal kosong, kembalikan null.
2. Urutkan jadwal menaik berdasarkan `mulaiCarbon()->timestamp`.
3. Pilih kandidat pertama yang belum ada pada peta presensi dan `isSedangBuka()` bernilai benar.
4. Bila tidak ada, pilih kandidat pertama yang `waktuBukaPresensi()` masih lebih besar dari waktu sekarang.
5. Bila tidak ada, pilih elemen terakhir dari koleksi terurut.
6. Kembalikan sesi terpilih atau null bila koleksi kosong.

Pseudokode:

```text
urutkan jadwal berdasarkan jam mulai
kandidat = pertama(yang belum dipresensi dan sedang buka)
jika kandidat kosong:
    kandidat = pertama(yang waktu bukanya > sekarang)
jika kandidat kosong:
    kandidat = terakhir
kembalikan kandidat
```

Algoritma ini dipakai oleh `DashboardController::index()`, `PresensiController::index()`, dan `JadwalMahasiswaController` melalui pemetaan status yang sama.

### 9.4 Formula HMAC-SHA256 Time-Window untuk QR Code dan Kode Enam Digit

`QrSesiService` memakai HMAC-SHA256 dengan rahasia dari `config('app.key')`. Jendela waktu berdurasi 30 detik.

Definisi:

| Notasi | Rumus |
| --- | --- |
| `t` | Timestamp Unix pada zona aplikasi |
| `W` | `floor(t / 30)` |
| `S` | `config('app.key')` |
| `H(kontek, id, W)` | `substr(hash_hmac('sha256', kontek + '\|' + id + '\|' + W, S), 0, 16)` |
| `payload` | `id + '.' + W + '.' + H('qr', id, W)` |
| `kode` | `str_pad(hexdec(substr(H('kode', id, W), 0, 8)) mod 1000000, 6, '0', kiri)` |

Payload QR yang dikirim dosen berbentuk `{jadwalId}.{jendela}.{16 karakter heksadesimal}`. Kode enam digit dihitung dari delapan digit heksadesimal pertama tanda tangan konteks `kode`, dikonversi ke bilangan desimal, diambil modulo satu juta, lalu dipadkan menjadi enam digit.

Validasi token oleh `validasi()`:

1. Tolak bila jadwal null.
2. Rapikan token; tolak bila kosong atau panjangnya melebihi 128 karakter.
3. Tentukan apakah token berupa enam digit melalui pola `^\d{6}$`.
4. Hitung jendela saat ini `W`.
5. Uji token terhadap jendela `W` dan `W − 1`.
6. Bandingkan dengan `hash_equals()` agar waktu perbandingan tidak membocorkan informasi.
7. Terima bila salah satu jendela cocok; selain itu tolak.

Konsekuensi: token tetap berlaku paling lama dua jendela, yaitu antara 30 dan 60 detik, sehingga toleransi keterlambatan pemindaian tetap kecil.

## Bab 10 — Arsitektur Keamanan & Tata Kelola Data

### 10.1 Pemisahan Multi-Guard

Autentikasi dipisah menjadi tiga guard utama dan satu guard alias. Definisi berada di `config/auth.php`.

| Guard | Driver | Provider | Model | Tabel | Penggunaan |
| --- | --- | --- | --- | --- | --- |
| `web` | `session` | `users` | `App\Models\User` | `users` | Panel admin dan staf prodi. |
| `karyawan` | `session` | `karyawans` | `App\Models\Karyawan` | `karyawan` | Portal mahasiswa. |
| `dosen` | `session` | `dosens` | `App\Models\Dosen` | `dosen` | Portal dosen. |
| `user` | `session` | `users` | `App\Models\User` | `users` | Alias guard untuk kompatibilitas. |

Pemisahan ditegakkan pada tiga lapisan:

1. **Middleware rute.** Grup admin memakai `auth:web`, grup dosen memakai `auth:dosen`, dan grup mahasiswa memakai `auth:karyawan`. Formulir login masing-masing memakai `guest:web` dan `guest:dosen`.
2. **Pengalihan tamu.** `bootstrap/app.php` mengarahkan tamu pada prefiks `panel` ke `admin.login`, pada prefiks `dosen` ke `dosen.login`, dan selain itu ke akar.
3. **Pengalihan pengguna terautentikasi.** Pengguna yang sudah masuk pada prefiks `panel` diarahkan ke `admin.dashboard`, pada prefiks `dosen` ke `dosen.dashboard`, dan selain itu ke `dashboard`.

Logout juga terpisah: `AuthController::logout()` hanya mengeluarkan guard `karyawan`, `logoutAdmin()` hanya guard `web`, dan `DosenAuthController::logout()` hanya guard `dosen`. Pengujian `AdminAuthenticationTest` dan `DosenPortalTest` memastikan logout satu guard tidak mengeluarkan guard lain.

### 10.2 Proteksi Berkas Privat

Selfie presensi dan lampiran izin tidak disimpan pada disk `public`. Keduanya disimpan pada disk `local` yang akarnya `storage_path('app/private')`. Penyajian dilakukan oleh `PrivateFileController` setelah pemeriksaan otorisasi.

Lokasi penyimpanan:

| Berkas | Disk | Path |
| --- | --- | --- |
| Foto presensi | `local` | `uploads/absensi/{nik}-{tanggal}-s{jadwalId}.jpg` |
| Lampiran izin | `local` | `uploads/lampiran_izin/{nik}-{YmdHis}.{ekstensi}` |

Matriks otorisasi `GET /files/absensi/{presensi}`:

| Aktor | Kondisi | Hasil |
| --- | --- | --- |
| Admin `web` | Guard `web` terautentikasi | `200` |
| Mahasiswa pemilik | `karyawan.nik` sama dengan `presensi.nik` | `200` |
| Dosen pengampu | Dosen terdaftar pada relasi dosen jadwal presensi | `200` |
| Mahasiswa lain | NIK berbeda | `403` |
| Dosen lain | Bukan pengampu jadwal | `403` |
| Tamu | Tidak ada guard terautentikasi | `403` |
| Berkas hilang | Path kosong atau tidak ada di disk `local` | `404` |

Matriks otorisasi `GET /files/izin/{pengajuan}`:

| Aktor | Kondisi | Hasil |
| --- | --- | --- |
| Admin `web` | Guard `web` terautentikasi | `200` |
| Mahasiswa pemilik | `karyawan.nik` sama dengan `pengajuan.nik` | `200` |
| Mahasiswa lain | NIK berbeda | `403` |
| Dosen | Guard `dosen` tidak diizinkan pada lampiran izin | `403` |
| Tamu | Tidak ada guard terautentikasi | `403` |
| Berkas hilang | Path kosong atau tidak ada di disk `local` | `404` |

Pengiriman berkas memakai `Storage::disk('local')->response($path)` sehingga tidak pernah mengekspos URL publik. Disk `local` pada `config/filesystems.php` juga memiliki `serve => true`, tetapi rute aplikasi tetap menjadi jalur otorisasi utama.

### 10.3 Konfigurasi Rate Limiting

Pembatasan laju permintaan memakai middleware `throttle` bawaan Laravel.

| Rute | Middleware | Batas | Alasan |
| --- | --- | --- | --- |
| `POST /proseslogin` | `throttle:5,1` | 5 permintaan per menit | Mencegah percobaan kata sandi berulang pada login mahasiswa. |
| `POST /dosen/login` | `throttle:5,1` | 5 permintaan per menit | Mencegah percobaan kata sandi berulang pada login dosen. |
| `POST /panel/login` | `throttle:5,1` | 5 permintaan per menit | Mencegah percobaan kata sandi berulang pada login admin. |
| `POST /presensi` | `throttle:15,1` | 15 permintaan per menit | Membatasi pengiriman presensi berulang. |
| `POST /pengajuan` | `throttle:15,1` | 15 permintaan per menit | Membatasi pengiriman pengajuan berulang. |

Selain throttle, login memakai `session()->regenerate()` setelah autentikasi berhasil untuk mencegah session fixation. Logout memanggil `invalidate()` dan `regenerateToken()` pada guard mahasiswa, serta `regenerate()` dan `regenerateToken()` pada guard admin dan dosen.

### 10.4 Status Default Pengajuan Izin

Nilai bawaan kolom `status` pada tabel `pengajuan_izin` adalah `menunggu`. Nilai ini ditetapkan oleh migrasi `2026_12_07_000002_change_pengajuan_izin_status_default.php` dan juga ditulis eksplisit oleh `PengajuanIzinController::store()`.

Alur status:

```text
menunggu  -> dibuat oleh mahasiswa
disetujui -> diubah oleh admin melalui AdminPengajuanIzinController::setujui()
ditolak   -> diubah oleh admin melalui AdminPengajuanIzinController::tolak()
```

Hanya pengajuan berstatus `disetujui` yang dihitung sebagai izin atau sakit pada `RekapKehadiranService`. Pengajuan berstatus `ditolak` tidak menghalangi mahasiswa mengajukan ulang pada rentang tanggal yang sama, karena pemeriksaan konflik memakai kondisi `status != 'ditolak'`.

### 10.5 Pencatatan Audit

Tabel `audit_logs` mencatat perubahan penting melalui `AuditLogger::catat()`.

| Kolom | Isi |
| --- | --- |
| `actor_type` | Morf class aktor, misalnya `App\Models\User`. |
| `actor_id` | Identifier aktor sebagai string. |
| `action` | Nama aksi, misalnya `pengaturan.updated`, `pengajuan.setujui`, atau `pengajuan.tolak`. |
| `target_type` | Morf class objek yang diubah. |
| `target_id` | Identifier objek yang diubah sebagai string. |
| `old_values` | Nilai sebelum perubahan dalam bentuk array JSON. |
| `new_values` | Nilai sesudah perubahan dalam bentuk array JSON. |
| `ip_address` | Alamat IP permintaan. |

Aksi yang dicatat saat ini:

| Aksi | Pemicu | Nilai lama | Nilai baru |
| --- | --- | --- | --- |
| `pengaturan.created` | Penyimpanan pertama pengaturan kampus | null | Empat kolom audit |
| `pengaturan.updated` | Pembaruan pengaturan kampus | Empat kolom audit lama | Empat kolom audit baru |
| `pengajuan.setujui` | Persetujuan pengajuan | Status lama | Status `disetujui` |
| `pengajuan.tolak` | Penolakan pengajuan | Status lama | Status `ditolak` dan alasan |

Penentuan aktor memeriksa guard `web`, lalu `dosen`, lalu `karyawan`. Bila tidak ada pengguna terautentikasi, `actor_type` dan `actor_id` bernilai null.

## Bab 11 — Konfigurasi Lingkungan, Build Aset & Deployment

### 11.1 Variabel `.env` Wajib

Berkas `.env.example` menjadi acuan. Nilai berikut wajib disesuaikan sebelum aplikasi dijalankan.

| Variabel | Nilai acuan | Fungsi |
| --- | --- | --- |
| `APP_NAME` | `Laravel` pada contoh, `Presensi GPS` pada Docker | Nama aplikasi. |
| `APP_ENV` | `local` pada contoh, `production` pada Docker | Lingkungan aplikasi. |
| `APP_KEY` | Kosong, wajib diisi | Kunci enkripsi dan rahasia HMAC token QR. |
| `APP_DEBUG` | `true` pada contoh, `false` pada Docker | Mode debug. |
| `APP_URL` | `http://localhost:8000` | URL dasar aplikasi dan prefiks berkas publik. |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu seluruh perhitungan presensi. |
| `APP_LOCALE` | `en` | Locale aplikasi. |
| `APP_FALLBACK_LOCALE` | `en` | Locale cadangan. |
| `APP_FAKER_LOCALE` | `en_US` | Locale Faker. |
| `APP_MAINTENANCE_DRIVER` | `file` | Driver mode pemeliharaan. |
| `BCRYPT_ROUNDS` | `12` | Jumlah putaran hashing kata sandi. |
| `LOG_CHANNEL` | `stack` | Kanal log. |
| `LOG_STACK` | `single` | Tumpukan kanal log. |
| `LOG_LEVEL` | `debug` pada contoh, `error` pada Docker | Level log minimum. |
| `DB_CONNECTION` | `sqlite` pada contoh, `mysql` pada Docker | Driver basis data. |
| `DB_HOST` | `127.0.0.1` pada contoh, `db` pada Docker | Host basis data. |
| `DB_PORT` | `3306` | Port basis data. |
| `DB_DATABASE` | `laravel` pada contoh, `presensigps` pada Docker | Nama basis data. |
| `DB_USERNAME` | `root` pada contoh, `presensigps` pada Docker | Pengguna basis data. |
| `DB_PASSWORD` | Kosong pada contoh, `secret123` pada Docker | Kata sandi basis data. |
| `SESSION_DRIVER` | `database` pada contoh, `file` pada Docker | Driver sesi. |
| `SESSION_LIFETIME` | `120` | Masa hidup sesi dalam menit. |
| `SESSION_ENCRYPT` | `false` | Enkripsi cookie sesi. |
| `SESSION_PATH` | `/` | Path cookie sesi. |
| `SESSION_DOMAIN` | `null` | Domain cookie sesi. |
| `FILESYSTEM_DISK` | `local` | Disk penyimpanan bawaan. |
| `QUEUE_CONNECTION` | `database` pada contoh, `sync` pada Docker | Koneksi antrean. |
| `CACHE_STORE` | `database` pada contoh, `file` pada Docker | Penyimpanan cache. |
| `MAIL_MAILER` | `log` | Pengirim surel. |
| `VITE_APP_NAME` | `${APP_NAME}` | Nama aplikasi untuk Vite. |

Variabel opsional yang tersedia pada konfigurasi tetapi tidak wajib untuk menjalankan aplikasi: `APP_PREVIOUS_KEYS`, `APP_MAINTENANCE_STORE`, `PHP_CLI_SERVER_WORKERS`, `LOG_DEPRECATIONS_CHANNEL`, `DB_URL`, `DB_SOCKET`, `DB_CHARSET`, `DB_COLLATION`, `DB_FOREIGN_KEYS`, `SESSION_EXPIRE_ON_CLOSE`, `SESSION_CONNECTION`, `SESSION_TABLE`, `SESSION_STORE`, `SESSION_SECURE_COOKIE`, `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE`, `SESSION_PARTITIONED_COOKIE`, `BROADCAST_CONNECTION`, `CACHE_PREFIX`, `MEMCACHED_HOST`, `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`.

### 11.2 Alur Kompilasi Vite

Konfigurasi berada di `vite.config.js` dan memakai plugin `laravel-vite-plugin`, `@tailwindcss/vite`, serta plugin font `bunny` untuk Instrument Sans bobot 400, 500, dan 600.

Titik masuk:

```text
resources/css/app.css
resources/js/app.js
```

Langkah kompilasi:

1. Jalankan `npm install` untuk memasang dependensi.
2. Jalankan `npm run build` yang menjalankan `vite build`.
3. Vite memproses `resources/css/app.css` dengan Tailwind v4 dan memindai berkas Blade serta JavaScript melalui direktif `@source`.
4. Vite membundel `resources/js/app.js`.
5. Plugin font mengunduh dan menyalin berkas Instrument Sans ke direktori build.
6. Hasil ditulis ke `public/build/`.
7. `public/build/manifest.json` mencatat pemetaan nama logis ke berkas berhash.
8. Direktif `@vite(['resources/css/app.css', 'resources/js/app.js'])` membaca manifest tersebut dan menghasilkan tag `link` serta `script`.
9. `public/build/fonts-manifest.json` mencatat berkas font yang dihasilkan.

Berkas hasil build yang ada saat pemindaian:

```text
public/build/manifest.json
public/build/fonts-manifest.json
public/build/assets/app-BvRk9kiK.js
public/build/assets/app-CdyLCTWq.css
public/build/assets/fonts-C9MNnjVw.css
public/build/assets/instrument-sans-400-normal-D1W7dsQl.woff
public/build/assets/instrument-sans-400-normal-DRC__1Mx.woff2
public/build/assets/instrument-sans-500-normal-Dk9ku72i.woff2
public/build/assets/instrument-sans-500-normal-Z6ESRlEs.woff
public/build/assets/instrument-sans-600-normal-B7fBEWYG.woff2
public/build/assets/instrument-sans-600-normal-B9e8oLYv.woff
```

Pada lingkungan pengujian, `tests/TestCase.php` memanggil `withoutVite()` sehingga direktif `@vite` tidak mencari manifest.

### 11.3 Konfigurasi Docker

#### 11.3.1 `Dockerfile`

| Tahap | Isi |
| --- | --- |
| Basis | `php:8.4-cli-alpine`. |
| Paket sistem | `bash`, `curl`, `git`, `unzip`, `libpng-dev`, `libjpeg-turbo-dev`, `libwebp-dev`, `freetype-dev`, `libzip-dev`, `oniguruma-dev`, `icu-dev`, `libxml2-dev`. |
| Ekstensi PHP | `pdo`, `pdo_mysql`, `mbstring`, `bcmath`, `zip`, `gd`, `xml`, `intl`, `fileinfo`, `pcntl`. |
| Composer | Disalin dari image `composer:2`. |
| Direktori kerja | `/var/www/html`. |
| Instalasi dependensi | `composer install --no-dev --no-scripts --no-interaction --optimize-autoloader`. |
| Optimasi | `composer dump-autoload --optimize`, `config:cache`, `route:cache`, `view:cache`. |
| Izin | `storage` dan `bootstrap/cache` dimiliki `www-data` dengan mode 775. |
| Port | `8000`. |
| Perintah jalan | `php artisan serve --host=0.0.0.0 --port=8000`. |

#### 11.3.2 `docker-compose.yml`

Dua layanan utama:

| Layanan | Image | Port | Volume | Keterangan |
| --- | --- | --- | --- | --- |
| `app` | Dibangun dari `Dockerfile` | `0.0.0.0:8000:8000` | `storage_data` dan `./storage/app/public` | Aplikasi Laravel, menunggu basis data sehat. |
| `db` | `mysql:8.0` | `127.0.0.1:3307:3306` | `db_data` | Basis data MySQL dengan healthcheck. |

Variabel lingkungan layanan `app`:

```text
APP_NAME=Presensi GPS
APP_ENV=production
APP_KEY=${APP_KEY}
APP_DEBUG=false
APP_URL=${APP_URL:-http://localhost:8000}
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=presensigps
DB_USERNAME=presensigps
DB_PASSWORD=secret123
SESSION_DRIVER=file
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=stack
LOG_LEVEL=error
```

Variabel lingkungan layanan `db`:

```text
MYSQL_DATABASE=presensigps
MYSQL_USER=presensigps
MYSQL_PASSWORD=secret123
MYSQL_ROOT_PASSWORD=rootsecret
```

Healthcheck basis data memakai `mysqladmin ping` dengan interval 10 detik, timeout 5 detik, dan lima percobaan ulang. Volume bernama yang dideklarasikan adalah `db_data` dan `storage_data`.

#### 11.3.3 `docker-setup.ps1`

Skrip PowerShell ini menjalankan penyiapan awal secara berurutan:

1. Menyalin `.env.example` menjadi `.env` bila `.env` belum ada.
2. Memeriksa apakah `APP_KEY` kosong; bila kosong menjalankan `php artisan key:generate --show` dan menuliskan hasilnya ke `.env`.
3. Menjalankan `docker compose build --no-cache`.
4. Menjalankan `docker compose up -d`.
5. Menunggu 30 detik agar basis data siap.
6. Menjalankan `docker compose exec app php artisan migrate --force`.
7. Menjalankan `docker compose exec app php artisan db:seed --class=DatabaseSeeder --force`.
8. Menjalankan `docker compose exec app php artisan storage:link`.
9. Menampilkan URL aplikasi, URL panel, alamat surel admin, petunjuk kata sandi sementara, dan daftar alamat IP lokal untuk akses dari ponsel.

Langkah 7 memakai `DatabaseSeeder`, yaitu satu-satunya kelas seeder yang tersedia di `database/seeders/`. Seeder tersebut membuat akun `admin@example.com` satu kali dengan kata sandi acak 32 karakter dan menampilkan kata sandi sementara pada keluaran perintah. Pada eksekusi berikutnya, seeder tidak mengubah kata sandi yang sudah ada. Skrip mencetak alamat `admin@example.com` dan mengarahkan pengguna membaca kata sandi sementara dari keluaran seeder tersebut.

## Bab 12 — Arsitektur Pengujian Otomatis (`tests/`)

### 12.1 Ringkasan Hasil Terbaru

Hasil `php artisan test` terakhir:

| Metrik | Nilai |
| --- | --- |
| Total test | 133 |
| Lulus | 133 |
| Gagal | 0 |
| Assertions | 738 |
| Durasi | sekitar 16,1 detik |
| Berkas kelas uji | 23 |
| Berkas fixture | 2 |

Seluruh test lulus. Assertion layout pada `Tests\Feature\KaryawanFlowTest::test_karyawan_views_use_responsive_layout_with_sidebar_and_bottom_nav` sudah diselaraskan dengan markup aktual, sehingga tidak ada lagi kegagalan pada suite. Rincian ada pada subbab 12.4.

### 12.2 Berkas `tests/Unit/`

| Berkas | Method | Skenario |
| --- | --- | --- |
| `ExampleTest.php` | `test_that_true_is_true` | Memastikan ekspresi kebenaran dasar berjalan. |
| `ExcelJadwalParserServiceTest.php` | `test_parses_excel_with_merged_cells_non_alphabetical_classes_and_cross_sheet_dedup` | Mem-parse Excel dengan sel gabungan, urutan kelas tidak alfabetis, dan duplikasi lintas sheet yang harus dideduplikasi. |
| `PdfJadwalParserServiceTest.php` | `test_parses_multi_cohort_coordinates_deduplicates_sheets_and_ignores_non_regular_blocks` | Mem-parse PDF multi-cohort berbasis koordinat, menduplikasi antar halaman, dan mengabaikan blok nonreguler. |
| `PdfJadwalParserServiceTest.php` | `test_parse_file_extracts_from_real_generated_pdf_binary` | Mem-parse berkas PDF biner yang dihasilkan secara nyata. |
| `PdfJadwalParserServiceTest.php` | `test_handles_split_headers_non_alphabetical_classes_time_variations_and_smart_dedup` | Menangani header terpisah, kelas tidak alfabetis, variasi penulisan waktu, dan deduplikasi cerdas. |
| `PdfJadwalParserServiceTest.php` | `test_parses_real_jadwal_minggu_9_pdf_fixture_accurately` | Mem-parse fixture PDF jadwal minggu ke-9 secara akurat. |

### 12.3 Berkas `tests/Feature/`

#### 12.3.1 `AdminAuthenticationTest.php`

| Method | Skenario |
| --- | --- |
| `test_admin_can_open_login_page` | Admin dapat membuka halaman login. |
| `test_admin_can_log_in_with_email_and_password` | Admin dapat masuk dengan email dan kata sandi. |
| `test_admin_login_rejects_invalid_credentials` | Login admin menolak kredensial salah. |
| `test_admin_logout_does_not_log_out_karyawan_guard` | Logout admin tidak mengeluarkan guard mahasiswa. |
| `test_database_seeder_creates_admin_once_without_resetting_password` | Seeder membuat admin sekali dan tidak mengubah kata sandi pada eksekusi berikutnya. |

#### 12.3.2 `AdminDashboardTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_is_redirected_to_admin_login_from_dashboard` | Tamu diarahkan ke login admin dari dasbor. |
| `test_authenticated_admin_is_redirected_to_dashboard_from_login` | Admin terautentikasi diarahkan dari halaman login ke dasbor. |
| `test_karyawan_guard_cannot_access_admin_dashboard` | Guard mahasiswa tidak dapat mengakses dasbor admin. |
| `test_admin_dashboard_shows_today_employee_attendance_statistics` | Dasbor menampilkan statistik kehadiran hari ini. |

#### 12.3.3 `AdminExportPresensiTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_is_redirected_to_admin_login` | Tamu diarahkan ke login admin. |
| `test_karyawan_cannot_access_export_routes` | Mahasiswa tidak dapat mengakses rute ekspor. |
| `test_admin_can_export_rekap_excel` | Admin dapat mengekspor rekap Excel. |
| `test_admin_can_export_rekap_pdf` | Admin dapat mengekspor rekap PDF. |
| `test_admin_can_export_monitoring_excel` | Admin dapat mengekspor monitoring Excel. |
| `test_admin_can_export_monitoring_pdf` | Admin dapat mengekspor monitoring PDF. |
| `test_export_rejects_invalid_parameters` | Ekspor menolak parameter tidak valid. |

#### 12.3.4 `AdminJadwalDosenImportTest.php`

| Method | Skenario |
| --- | --- |
| `test_admin_can_crud_dosen_accounts` | Admin dapat membuat, membaca, memperbarui, dan menghapus akun dosen. |
| `test_admin_can_download_mahasiswa_excel_template_and_import_students` | Admin dapat mengunduh templat dan mengimpor mahasiswa. |
| `test_admin_can_preview_and_publish_pdf_schedule_with_dosen_mapping` | Admin dapat mempratinjau dan menerbitkan jadwal PDF dengan pemetaan dosen. |
| `test_admin_can_import_jadwal_from_excel_preview_and_store` | Admin dapat mengimpor jadwal dari Excel melalui pratinjau dan penyimpanan. |

#### 12.3.5 `AdminKaryawanTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_is_redirected_to_admin_login_from_employee_management` | Tamu diarahkan ke login admin dari pengelolaan mahasiswa. |
| `test_karyawan_guard_cannot_access_employee_management` | Guard mahasiswa tidak dapat mengakses pengelolaan mahasiswa. |
| `test_karyawan_can_still_log_in_using_string_nik` | Mahasiswa tetap dapat masuk memakai NIK bertipe string. |
| `test_admin_can_search_employees_by_name_or_nik_with_pagination` | Admin dapat mencari mahasiswa berdasarkan nama atau NIK dengan paginasi. |
| `test_employee_names_are_escaped_in_the_admin_table` | Nama mahasiswa di-escape pada tabel admin. |
| `test_admin_can_create_employee_with_hashed_password` | Admin dapat membuat mahasiswa dengan kata sandi ter-hash. |
| `test_admin_cannot_create_employee_with_duplicate_nik_or_invalid_required_data` | Admin tidak dapat membuat NIK duplikat atau data wajib tidak valid. |
| `test_admin_can_update_employee_and_only_change_password_when_provided` | Admin dapat memperbarui mahasiswa dan hanya mengubah kata sandi bila diberikan. |
| `test_admin_can_delete_employee_and_related_attendance` | Admin dapat menghapus mahasiswa beserta presensinya. |

#### 12.3.6 `AdminMonitoringPresensiTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_is_redirected_to_admin_login_from_attendance_monitoring` | Tamu diarahkan ke login admin dari monitoring presensi. |
| `test_karyawan_guard_cannot_access_attendance_monitoring` | Guard mahasiswa tidak dapat mengakses monitoring presensi. |
| `test_admin_can_filter_daily_attendance_and_session_monitoring` | Admin dapat menyaring monitoring harian dan per sesi. |
| `test_invalid_attendance_date_is_rejected` | Tanggal presensi tidak valid ditolak. |

#### 12.3.7 `AdminPengajuanIzinTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_is_redirected_to_admin_login` | Tamu diarahkan ke login admin. |
| `test_karyawan_cannot_access_admin_pengajuan_panel` | Mahasiswa tidak dapat mengakses panel pengajuan admin. |
| `test_admin_can_view_all_pengajuan_and_stats` | Admin dapat melihat seluruh pengajuan dan statistiknya. |
| `test_admin_can_filter_pengajuan_by_jenis_and_search` | Admin dapat menyaring pengajuan berdasarkan jenis dan kata kunci. |
| `test_admin_can_reject_pengajuan` | Admin dapat menolak pengajuan. |
| `test_admin_can_approve_previously_rejected_pengajuan` | Admin dapat menyetujui pengajuan yang sebelumnya ditolak. |

#### 12.3.8 `AdminPengaturanTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_is_redirected_to_admin_login_from_pengaturan` | Tamu diarahkan ke login admin dari pengaturan. |
| `test_karyawan_guard_cannot_access_pengaturan` | Guard mahasiswa tidak dapat mengakses pengaturan. |
| `test_authenticated_admin_can_access_pengaturan_page` | Admin terautentikasi dapat membuka halaman pengaturan. |
| `test_pengaturan_page_shows_warning_when_not_configured` | Halaman menampilkan peringatan bila pengaturan belum diisi. |
| `test_pengaturan_page_shows_current_settings_when_configured` | Halaman menampilkan pengaturan aktif bila sudah diisi. |
| `test_guest_cannot_update_pengaturan` | Tamu tidak dapat memperbarui pengaturan. |
| `test_karyawan_guard_cannot_update_pengaturan` | Guard mahasiswa tidak dapat memperbarui pengaturan. |
| `test_admin_can_save_valid_settings` | Admin dapat menyimpan pengaturan valid. |
| `test_lat_kantor_is_required` | Lintang kampus wajib diisi. |
| `test_lng_kantor_is_required` | Bujur kampus wajib diisi. |
| `test_radius_maks_is_required` | Radius wajib diisi. |
| `test_lat_kantor_must_be_within_valid_range` | Lintang harus dalam rentang valid. |
| `test_lng_kantor_must_be_within_valid_range` | Bujur harus dalam rentang valid. |
| `test_radius_maks_must_be_at_least_1` | Radius minimal satu meter. |
| `test_saving_again_updates_not_duplicates_the_row` | Penyimpanan ulang memperbarui baris yang sama, bukan menambah baris. |
| `test_presensi_uses_db_radius_when_configured` | Presensi memakai radius dari basis data bila dikonfigurasi. |
| `test_presensi_validation_uses_db_coordinates_not_hardcoded` | Validasi presensi memakai koordinat basis data, bukan nilai hardcode. |

#### 12.3.9 `AdminRekapTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_is_redirected_to_admin_login_from_rekap` | Tamu diarahkan ke login admin dari rekap. |
| `test_karyawan_guard_cannot_access_rekap` | Guard mahasiswa tidak dapat mengakses rekap. |
| `test_authenticated_admin_can_access_rekap` | Admin terautentikasi dapat membuka rekap. |
| `test_rekap_filters_data_by_selected_month_and_year` | Rekap menyaring data berdasarkan bulan dan tahun terpilih. |
| `test_rekap_counts_hadir_correctly` | Rekap menghitung hadir dengan benar. |
| `test_rekap_counts_terlambat_correctly` | Rekap menghitung terlambat dengan benar. |
| `test_rekap_includes_all_employees_even_without_attendance` | Rekap memuat seluruh mahasiswa meskipun tanpa presensi. |
| `test_rekap_total_summary_is_correct` | Ringkasan total rekap benar. |
| `test_invalid_bulan_is_rejected` | Bulan tidak valid ditolak. |
| `test_invalid_tahun_is_rejected` | Tahun tidak valid ditolak. |
| `test_rekap_uses_current_month_and_year_as_default` | Rekap memakai bulan dan tahun berjalan sebagai bawaan. |

#### 12.3.10 `AuditLogTest.php`

| Method | Skenario |
| --- | --- |
| `test_perubahan_pengaturan_kantor_tercatat_di_audit_log` | Perubahan pengaturan kantor tercatat di audit log. |
| `test_penolakan_pengajuan_tercatat_di_audit_log` | Penolakan pengajuan tercatat di audit log. |
| `test_persetujuan_pengajuan_tercatat_di_audit_log` | Persetujuan pengajuan tercatat di audit log. |

#### 12.3.11 `DosenPortalTest.php`

| Method | Skenario |
| --- | --- |
| `test_dosen_can_log_in_with_nidn_nip_and_logout_without_invalidating_karyawan_guard` | Dosen dapat masuk dengan NIDN atau NIP dan keluar tanpa mengeluarkan guard mahasiswa. |
| `test_dosen_can_monitor_class_attendance_and_is_blocked_from_other_lecturers_classes` | Dosen dapat memantau kehadiran kelasnya dan diblokir dari kelas dosen lain. |

#### 12.3.12 `ExampleTest.php`

| Method | Skenario |
| --- | --- |
| `test_the_application_returns_a_successful_response` | Halaman akar mengembalikan respons sukses. |
| `test_assets_use_https_when_behind_https_proxy` | Aset memakai HTTPS saat berada di balik proxy HTTPS. |

#### 12.3.13 `KaryawanFlowTest.php`

| Method | Skenario |
| --- | --- |
| `test_karyawan_can_log_in_with_valid_credentials` | Mahasiswa dapat masuk dengan kredensial valid. |
| `test_karyawan_login_fails_with_invalid_credentials` | Login mahasiswa gagal dengan kredensial salah. |
| `test_karyawan_can_log_out` | Mahasiswa dapat keluar. |
| `test_guest_cannot_access_protected_karyawan_routes` | Tamu tidak dapat mengakses rute mahasiswa yang dilindungi. |
| `test_karyawan_dashboard_shows_profile_and_today_presence` | Dasbor menampilkan profil dan presensi hari ini. |
| `test_presensi_masuk_records_attendance_within_radius` | Presensi mencatat kehadiran bila berada dalam radius. |
| `test_presensi_fails_when_user_is_outside_radius` | Presensi gagal bila pengguna di luar radius. |
| `test_presensi_rejects_duplicate_submission_for_same_session` | Presensi menolak pengiriman ganda pada sesi yang sama. |
| `test_karyawan_can_view_histori_filtered_by_month_and_year` | Mahasiswa dapat melihat riwayat tersaring bulan dan tahun. |
| `test_karyawan_views_use_responsive_layout_with_sidebar_and_bottom_nav` | Tampilan mahasiswa memakai sidebar dan bottom navigation responsif. |
| `test_histori_displays_dates_in_indonesian_format` | Riwayat menampilkan tanggal dalam format Indonesia. |
| `test_authenticated_karyawan_visiting_root_is_redirected_to_dashboard` | Mahasiswa terautentikasi yang membuka akar diarahkan ke dasbor. |
| `test_presensi_rejects_corrupted_base64_photo_payload` | Presensi menolak payload foto base64 yang rusak. |
| `test_presensi_model_helpers_work_consistently` | Helper model presensi bekerja konsisten. |

#### 12.3.14 `MahasiswaJadwalPresensiTest.php`

| Method | Skenario |
| --- | --- |
| `test_mahasiswa_only_sees_schedule_matching_their_cohort_and_kelas` | Mahasiswa hanya melihat jadwal yang cocok dengan cohort dan kelasnya. |
| `test_mahasiswa_can_attend_multiple_sessions_in_one_day_and_lateness_uses_session_start` | Mahasiswa dapat mengikuti beberapa sesi dalam sehari dan keterlambatan dihitung dari jam mulai sesi. |
| `test_presensi_rejects_outside_time_window_and_wrong_class` | Presensi menolak waktu di luar jendela dan kelas yang salah. |

#### 12.3.15 `PengajuanIzinKaryawanTest.php`

| Method | Skenario |
| --- | --- |
| `test_guest_cannot_access_pengajuan_routes` | Tamu tidak dapat mengakses rute pengajuan. |
| `test_admin_guard_cannot_access_karyawan_pengajuan_routes` | Guard admin tidak dapat mengakses rute pengajuan mahasiswa. |
| `test_karyawan_can_view_their_own_pengajuan_list` | Mahasiswa dapat melihat daftar pengajuannya sendiri. |
| `test_karyawan_can_view_create_form` | Mahasiswa dapat membuka formulir pengajuan. |
| `test_karyawan_can_submit_pengajuan_successfully_with_waiting_status` | Mahasiswa dapat mengirim pengajuan dengan status menunggu. |
| `test_pengajuan_fails_when_tgl_selesai_is_before_tgl_mulai` | Pengajuan gagal bila tanggal selesai sebelum tanggal mulai. |
| `test_pengajuan_fails_when_jenis_is_invalid` | Pengajuan gagal bila jenis tidak valid. |
| `test_pengajuan_detects_date_conflict_overlap` | Pengajuan mendeteksi tumpang tindih tanggal. |
| `test_karyawan_can_reapply_on_dates_where_previous_application_was_rejected` | Mahasiswa dapat mengajukan ulang pada tanggal yang pengajuannya pernah ditolak. |
| `test_pengajuan_index_renders_distinct_category_and_status_badges` | Halaman indeks menampilkan badge kategori dan status yang berbeda. |

#### 12.3.16 `PrivateFileAccessTest.php`

| Method | Skenario |
| --- | --- |
| `test_pemilik_mahasiswa_dapat_mengakses_foto_absensi` | Mahasiswa pemilik dapat mengakses foto absensi. |
| `test_dosen_pengampu_dapat_mengakses_foto_absensi` | Dosen pengampu dapat mengakses foto absensi. |
| `test_admin_dapat_mengakses_foto_absensi` | Admin dapat mengakses foto absensi. |
| `test_mahasiswa_lain_tidak_dapat_mengakses_foto_absensi` | Mahasiswa lain tidak dapat mengakses foto absensi. |
| `test_dosen_lain_tidak_dapat_mengakses_foto_absensi` | Dosen lain tidak dapat mengakses foto absensi. |
| `test_pemilik_mahasiswa_dan_admin_dapat_mengakses_lampiran_izin` | Mahasiswa pemilik dan admin dapat mengakses lampiran izin. |
| `test_mahasiswa_lain_dan_dosen_tidak_dapat_mengakses_lampiran_izin` | Mahasiswa lain dan dosen tidak dapat mengakses lampiran izin. |
| `test_tamu_dan_berkas_hilang_tidak_dapat_diakses` | Tamu dan berkas hilang tidak dapat diakses. |

#### 12.3.17 `PwaAssetsTest.php`

| Method | Skenario |
| --- | --- |
| `test_manifest_files_exist_and_are_valid_json` | Berkas manifest ada dan berisi JSON valid. |
| `test_service_worker_files_exist_and_protect_sensitive_routes` | Berkas service worker ada dan melindungi rute sensitif. |
| `test_offline_page_exists_and_contains_clear_notice` | Halaman luring ada dan memuat pemberitahuan yang jelas. |
| `test_pwa_icons_exist_for_all_declared_resolutions` | Ikon PWA tersedia untuk seluruh resolusi yang dideklarasikan. |

#### 12.3.18 `QrPresensiSesiTest.php`

| Method | Skenario |
| --- | --- |
| `test_dosen_endpoint_returns_valid_qr_payload_and_mahasiswa_can_use_it` | Endpoint dosen mengembalikan payload QR valid dan mahasiswa dapat memakainya. |
| `test_six_digit_code_is_accepted_for_the_bound_session` | Kode enam digit diterima untuk sesi yang terikat. |
| `test_previous_time_window_token_is_still_accepted` | Token dari jendela waktu sebelumnya masih diterima. |
| `test_expired_qr_token_and_code_are_rejected` | Token QR dan kode yang kedaluwarsa ditolak. |
| `test_qr_token_from_another_session_is_rejected` | Token QR dari sesi lain ditolak. |
| `test_presensi_without_qr_is_allowed_when_wajib_qr_is_disabled` | Presensi tanpa QR diizinkan saat wajib QR dimatikan. |
| `test_admin_can_toggle_wajib_qr_setting` | Admin dapat mengubah sakelar wajib QR. |
| `test_dosen_cannot_request_qr_token_for_another_lecturer_session` | Dosen tidak dapat meminta token QR untuk sesi dosen lain. |

#### 12.3.19 `RekapKehadiranIzinTest.php`

| Method | Skenario |
| --- | --- |
| `test_hanya_pengajuan_disetujui_yang_dihitung_sebagai_izin` | Hanya pengajuan berstatus disetujui yang dihitung sebagai izin. |

#### 12.3.20 `WaktuDanSesiAktifTest.php`

| Method | Skenario |
| --- | --- |
| `test_application_timezone_defaults_to_asia_jakarta` | Zona waktu aplikasi bernilai `Asia/Jakarta`. |
| `test_jadwal_kuliah_carbon_methods_normalize_dot_time_and_use_asia_jakarta` | Method Carbon jadwal menormalkan jam bertitik dan memakai zona Jakarta. |
| `test_default_session_selects_with_priority_open_then_upcoming_then_last_in_presensi_and_dashboard` | Pemilihan sesi default memprioritaskan sesi buka, lalu sesi mendatang, lalu sesi terakhir pada presensi dan dasbor. |
| `test_wib_midnight_boundary_matches_jakarta_date` | Batas tengah malam WIB sesuai tanggal Jakarta. |
| `test_akademik_normalizer_works_across_models_scope_and_import` | Normalizer akademik bekerja pada model, scope, dan impor. |

### 12.4 Status Akhir Pengujian

| Aspek | Isi |
| --- | --- |
| Kelas uji | `Tests\Feature\KaryawanFlowTest` |
| Method | `test_karyawan_views_use_responsive_layout_with_sidebar_and_bottom_nav` |
| Status | Lulus. |
| Assertion sidebar | `assertSee('ux-sidebar text-white z-40 shadow-xl', false)` selaras dengan markup aktual. |
| Assertion bottom navigation | `assertSee('class="appBottomMenu"', false)` selaras dengan markup aktual. |
| Assertion kontainer | `assertSee('ux-main-capsule', false)` selaras dengan markup aktual. |
| Assertion grid | `assertSee('grid-cols-2 lg:grid-cols-4', false)` selaras dengan breakpoint aktual. |
| Dampak | Tidak ada kegagalan pada suite; seluruh 133 test lulus dengan 738 assertion. |

Assertion layout kini mengikuti kelas yang benar-benar dirender oleh `resources/views/layout/presensi.blade.php` dan layout portal mahasiswa. Perubahan hanya menyentuh lapisan pengujian tampilan, sehingga perhitungan presensi, otorisasi, dan integritas data tidak berubah.
