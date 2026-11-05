# 📚 Penjelasan Proyek E-Presensi — Versi Anak SD

> Halo! Di sini kita akan belajar apa itu aplikasi yang sedang kita buat, dengan bahasa yang mudah dipahami siapa saja. Bayangkan kamu sedang membaca buku cerita! 📖

---

## 🏫 Apa itu Aplikasi Presensi GPS & Selfie?

Kamu pasti pernah absen di sekolah, kan? Biasanya guru memanggil nama satu per satu, lalu kamu bilang "hadir!".

Nah, di kantor-kantor, cara absen bisa bermacam-macam. Ada yang pakai mesin *fingerprint* (tempel jari), ada yang tanda tangan manual. Tapi masalahnya, sering ada yang **nakal** — misalnya minta teman absenin duluan padahal dia masih di rumah. Ini namanya **"titip absen"** dan itu curang!

Aplikasi yang kita buat ini adalah solusinya. Bayangkan seperti ini:

> 🧑‍💼 Karyawan mau absen → Buka HP → Ambil foto selfie → HP cek "kamu lagi di mana?" → Kalau ternyata kamu jauh dari kantor → **DITOLAK!** → Kalau dekat → **BERHASIL ABSEN!**

Jadi, tidak bisa lagi titip absen, karena HP kamu harus ada di dekat kantor, dan foto wajah kamu harus cocok!

---

## ✅ Apa yang Sudah Kita Buat?

### 1. 🚪 Halaman Login
Seperti pintu masuk aplikasi. Karyawan harus memasukkan:
- **NIK** — Nomor Induk Karyawan (seperti nomor absen di sekolah)
- **Password** — Kata sandi rahasia

Kalau NIK dan password-nya salah, tidak bisa masuk. Kalau benar, langsung masuk ke dalam aplikasi!

---

### 2. 🗄️ Database (Lemari Penyimpanan Data)

Bayangkan database seperti **lemari berisi buku besar**.

📚 **Buku 1: Data Karyawan** — berisi nama, NIK, jabatan, dan foto setiap karyawan.

📚 **Buku 2: Data Presensi** — setiap hari, dicatat: karyawan A masuk jam berapa, fotonya seperti apa, lagi di mana.

---

### 3. 📸 Halaman Form Presensi (Yang Paling Penting!)

Ini adalah bagian utama aplikasi kita. Di halaman ini ada:

**A. Kamera Selfie 📷**
Karyawan mengambil foto dirinya sendiri. Seperti foto selfie biasa, tapi hasilnya langsung dikirim ke server!

**B. Peta Lokasi 🗺️**
Aplikasi tahu kamu sedang di mana! Akan muncul peta kecil yang menunjukkan:
- 🔵 Titik biru = lokasi **kantor**
- 🟢 Titik hijau = lokasi **kamu**
- 🔵 Lingkaran biru = area yang **boleh** untuk absen

Kalau titik hijau (kamu) ada di dalam lingkaran biru → **boleh absen!**
Kalau di luar lingkaran → **tidak boleh absen!**

**C. Tombol Absen 🖱️**
Tombol ini hanya bisa ditekan kalau **dua syarat** sudah terpenuhi:
1. Foto selfie sudah diambil ✅
2. Lokasi GPS sudah terdeteksi dan kamu berada dalam radius kantor ✅

---

### 4. 🧮 Formula Haversine (Cara Hitung Jarak)

Ini adalah "rumus matematika" yang kita pakai untuk menghitung **seberapa jauh kamu dari kantor**.

Bayangkan bumi itu seperti bola (karena memang bola!). Kalau kamu hitung jarak dua titik di permukaan bola, tidak bisa pakai rumus lurus biasa seperti di penggaris. Harus pakai rumus khusus yang namanya **Haversine**.

Analoginya begini:
- Kalau bumi itu **datar** → seperti hitung jarak di kertas biasa: `√(x² + y²)`
- Karena bumi itu **bulat** → harus pakai Haversine yang lebih canggih!

Rumus ini dihitung di server (bukan di HP kamu), supaya tidak bisa ditipu! Kalau hanya di HP, orang bisa "hack" dan bohongi aplikasinya.

---

### 5. 💾 Cara Simpan Foto

Foto yang diambil kamera tidak langsung disimpan sebagai file foto biasa. Awalnya, foto itu diubah jadi **kode angka dan huruf yang sangat panjang** (namanya *Base64*). Bayangkan seperti foto yang "diterjemahkan" ke bahasa kode.

Lalu server mengubah kode itu **kembali** jadi foto (.jpg), dan menyimpannya ke folder khusus di server. Setiap foto punya nama unik, contohnya: `12345-2024-01-15-in.jpg` (NIK karyawan + tanggal + keterangan masuk).

---

### 6. 🔄 Logika Masuk vs. Pulang

Aplikasi pintar mendeteksi apakah karyawan mau absen **masuk** atau **pulang**:

```
Belum ada absen hari ini?   → Tampilkan tombol "ABSEN MASUK" 🟢
Sudah absen masuk?          → Tampilkan tombol "ABSEN PULANG" 🟡  
Sudah absen masuk + pulang? → Tampilkan pesan "SELESAI" ✅
```

---

## 🔜 Yang Akan Dibuat Selanjutnya

### 7. 📊 Halaman Riwayat & Dashboard Karyawan
Nanti karyawan bisa melihat catatan absen mereka sendiri, seperti:

> "Senin: Masuk 08.00, Pulang 17.00 ✅"
> "Selasa: Masuk 08.30 (terlambat!), Pulang 17.05 ✅"

---

### 8. 🔗 Navigasi Bawah (Bottom Navigation)
Tombol-tombol di bagian bawah HP (seperti ikon rumah, kamera, kalender) akan diperbaiki agar semuanya bisa diklik dan membawa ke halaman yang benar. Saat ini masih seperti "pajangan".

---

## ❌ Yang Belum Dibuat

### 9. 👨‍💼 Panel Admin (Halaman Bos)
Bayangkan ada satu ruangan khusus untuk **bos/HRD** yang bisa:
- Lihat siapa saja yang sudah absen hari ini
- Tambah, ubah, atau hapus data karyawan
- Cetak laporan absen sebulan dalam bentuk file Excel

Ini seperti "ruang guru" dibanding "ruang murid" — murid tidak bisa masuk ke ruang guru!

---

### 10. 📝 Pengajuan Izin / Sakit
Nanti karyawan bisa bilang ke aplikasi: *"Hari ini saya sakit, ini surat dokternya"* — lalu admin bisa menyetujui atau menolak izin tersebut.

---

### 11. 📱 PWA (Bisa Diinstall di HP seperti Aplikasi)
Sekarang kita buka lewat browser (seperti Chrome/Firefox). Nanti, aplikasi ini bisa **diinstall di HP** dan punya ikon sendiri di layar, seperti WhatsApp atau Instagram — padahal sebenarnya tetap website!

---

### 12. 📤 Export Laporan Excel/PDF
Admin bisa mendownload data absensi semua karyawan dalam satu bulan dalam bentuk file Excel atau PDF, untuk disimpan atau dicetak.

---

## 🎯 Ringkasan Singkat

| Bagian | Status | Penjelasan Singkat |
|--------|--------|-------------------|
| Login Karyawan | ✅ Selesai | Masuk pakai NIK + Password |
| Database | ✅ Selesai | Lemari data karyawan & absen |
| Form Absen (Kamera + GPS) | ✅ Selesai | Foto selfie + cek lokasi |
| Hitung Jarak (Haversine) | ✅ Selesai | Rumus matematika cek jarak |
| Simpan Foto | ✅ Selesai | Foto disimpan di server |
| Deteksi Masuk/Pulang | ✅ Selesai | Otomatis tahu kamu mau apa |
| Riwayat Absen | 🔄 Sedang Dibuat | Lihat catatan absen sendiri |
| Navigasi HP | 🔄 Sedang Diperbaiki | Tombol bawah supaya bisa diklik |
| Panel Admin | ❌ Belum Dibuat | Halaman khusus bos/HRD |
| Izin/Sakit | ❌ Belum Dibuat | Minta izin lewat aplikasi |
| Install di HP (PWA) | ❌ Belum Dibuat | Aplikasi bisa diinstall |
| Export Excel/PDF | ❌ Belum Dibuat | Unduh laporan absen |

---

> 💡 **Pesan dari developer:** Membangun aplikasi itu seperti membangun rumah. Kita mulai dari pondasi (database & login), lalu dinding (form absen & GPS), lalu atap (dashboard), dan terakhir dekorasi (admin panel, PWA, ekspor laporan). Setiap bagian penting dan harus dibangun dengan urutan yang benar!

---

*Dibuat dengan semangat dan secangkir kopi ☕*
