<?php

namespace App\Http\Controllers;

use App\Models\PengaturanKantor;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PresensiController extends Controller
{
    // =============================================
    // KONFIGURASI KANTOR
    // Koordinat dan radius dibaca dari tabel pengaturan_kantor
    // yang dikelola melalui panel admin (/panel/pengaturan).
    //
    // Konstanta di bawah dipertahankan sebagai fallback SEMENTARA
    // jika pengaturan DB belum diisi administrator.
    // =============================================

    /** @deprecated Gunakan pengaturan dari panel admin. */
    const LAT_KANTOR = -6.200000;

    /** @deprecated Gunakan pengaturan dari panel admin. */
    const LNG_KANTOR = 106.816666;

    /** @deprecated Gunakan pengaturan dari panel admin. */
    const RADIUS_MAKS = 100;

    // =============================================
    // Ambil konfigurasi aktif dari DB.
    // Mengembalikan array ['lat', 'lng', 'radius'] jika lengkap,
    // atau null jika pengaturan belum dikonfigurasi.
    // =============================================
    private function ambilKonfigKantor(): ?array
    {
        $pengaturan = PengaturanKantor::ambil();

        if ($pengaturan && $pengaturan->sudahDikonfigurasi()) {
            return [
                'lat' => (float) $pengaturan->lat_kantor,
                'lng' => (float) $pengaturan->lng_kantor,
                'radius' => (int) $pengaturan->radius_maks,
            ];
        }

        return null;
    }

    // =============================================
    // METHOD: index()
    // Menampilkan halaman form presensi.
    // Mengecek apakah karyawan sudah absen masuk hari ini
    // untuk menentukan mode tampilan (Masuk vs Pulang).
    // =============================================
    public function index()
    {
        $nik = Auth::guard('karyawan')->user()->nik;

        // Cek apakah ada record presensi HARI INI untuk karyawan ini
        $presensiHariIni = Presensi::where('nik', $nik)
            ->whereDate('tgl_presensi', Carbon::today())
            ->first();

        // Mode PULANG jika sudah ada record masuk (jam_in terisi)
        // Mode MASUK jika belum ada record sama sekali hari ini
        $sudahAbsenMasuk = $presensiHariIni && $presensiHariIni->jam_in !== null;
        $sudahAbsenPulang = $presensiHariIni && $presensiHariIni->jam_out !== null;

        // Baca konfigurasi kantor dari DB; fallback ke konstanta jika belum diisi
        $konfig = $this->ambilKonfigKantor();
        $latKantor = $konfig['lat'] ?? self::LAT_KANTOR;
        $lngKantor = $konfig['lng'] ?? self::LNG_KANTOR;
        $radiusMaks = $konfig['radius'] ?? self::RADIUS_MAKS;

        return view('presensi.create', [
            'sudahAbsenMasuk' => $sudahAbsenMasuk,
            'sudahAbsenPulang' => $sudahAbsenPulang,
            'presensiHariIni' => $presensiHariIni,
            'latKantor' => $latKantor,
            'lngKantor' => $lngKantor,
            'radiusMaks' => $radiusMaks,
            'konfigBelumDiatur' => $konfig === null,
        ]);
    }

    // =============================================
    // METHOD: store()
    // Memproses data presensi yang dikirim dari form.
    //
    // Alur:
    //  1. Validasi input form (foto, latitude, longitude)
    //  2. Hitung jarak dengan Haversine Formula (PHP)
    //  3. Cek apakah dalam radius kantor
    //  4. Decode foto base64 → simpan sebagai file .jpg
    //  5. INSERT (absen masuk) atau UPDATE (absen pulang)
    // =============================================
    public function store(Request $request)
    {
        // --- Step 1: Validasi Input ---
        $request->validate([
            'foto' => 'required|string',   // Base64 data URI dari Webcam.js
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'jarak' => 'required|numeric',
        ]);

        $nik = Auth::guard('karyawan')->user()->nik;
        $latUser = (float) $request->latitude;
        $lngUser = (float) $request->longitude;

        // Baca konfigurasi kantor dari DB; fallback ke konstanta jika belum diisi
        $konfig = $this->ambilKonfigKantor();
        $latKantor = $konfig['lat'] ?? self::LAT_KANTOR;
        $lngKantor = $konfig['lng'] ?? self::LNG_KANTOR;
        $radiusMaks = $konfig['radius'] ?? self::RADIUS_MAKS;

        // --- Step 2: Hitung Jarak dengan Haversine Formula (PHP) ---
        // Validasi dilakukan di BACKEND (bukan percaya angka dari frontend)
        // untuk mencegah manipulasi data dari browser (CONTEXT.md §Validasi Jarak)
        $jarak = $this->hitungHaversine($latUser, $lngUser, $latKantor, $lngKantor);

        // --- Step 3: Validasi Radius ---
        if ($jarak > $radiusMaks) {
            return back()->with('error',
                "Presensi GAGAL! Anda berada {$jarak} meter dari kantor. ".
                "Batas radius adalah {$radiusMaks} meter."
            );
        }

        // --- Step 4: Decode & Simpan Foto Base64 ke Storage ---
        // Format foto dari Webcam.js: "data:image/jpeg;base64,/9j/4AAQ..."
        // Kita perlu memisahkan header "data:image/jpeg;base64," dari data aktualnya
        $fotoBase64 = $request->foto;

        // Hapus prefix "data:image/jpeg;base64," menggunakan explode
        // Hasilnya: $fotoData berisi string base64 murni (tanpa header)
        $fotoData = explode(',', $fotoBase64);

        // Pastikan format base64 valid (ada koma pemisah header)
        if (count($fotoData) < 2) {
            return back()->with('error', 'Format foto tidak valid. Silakan ambil foto ulang.');
        }

        $fotoDecoded = base64_decode($fotoData[1]); // Decode base64 → binary image

        // Cek apakah ada record presensi hari ini
        $presensiHariIni = Presensi::where('nik', $nik)
            ->whereDate('tgl_presensi', Carbon::today())
            ->first();

        $isAbsenMasuk = $presensiHariIni === null; // Masuk jika belum ada record

        // Jika sudah absen pulang, tolak
        if ($presensiHariIni && $presensiHariIni->jam_out !== null) {
            return back()->with('error', 'Anda sudah melakukan presensi masuk dan pulang hari ini.');
        }

        // Tentukan suffix nama file: "in" atau "out"
        $jenisAbsen = $isAbsenMasuk ? 'in' : 'out';

        // Format nama file: nik-YYYY-MM-DD-in.jpg (contoh: 12345-2024-01-15-in.jpg)
        $namaFile = $nik.'-'.Carbon::today()->format('Y-m-d').'-'.$jenisAbsen.'.jpg';

        // Simpan ke storage/app/public/uploads/absensi/
        // Dengan Storage::disk('public'), file bisa diakses via /storage/uploads/absensi/
        $pathFile = 'uploads/absensi/'.$namaFile;
        Storage::disk('public')->put($pathFile, $fotoDecoded);

        // Format koordinat untuk disimpan: "lat,lng"
        $lokasiString = $latUser.','.$lngUser;

        // --- Step 5A: INSERT — Absen Masuk ---
        if ($isAbsenMasuk) {
            Presensi::create([
                'nik' => $nik,
                'tgl_presensi' => Carbon::today()->toDateString(),
                'jam_in' => Carbon::now()->toTimeString(), // HH:MM:SS
                'foto_in' => $pathFile,
                'lokasi_in' => $lokasiString,
            ]);

            return redirect()->route('dashboard')
                ->with('success', 'Presensi MASUK berhasil dicatat pada '.Carbon::now()->format('H:i'));
        }

        // --- Step 5B: UPDATE — Absen Pulang ---
        $presensiHariIni->update([
            'jam_out' => Carbon::now()->toTimeString(),
            'foto_out' => $pathFile,
            'lokasi_out' => $lokasiString,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Presensi PULANG berhasil dicatat pada '.Carbon::now()->format('H:i'));
    }

    // =============================================
    // METHOD: histori()
    // Menampilkan halaman riwayat presensi karyawan
    // berdasarkan bulan dan tahun yang dipilih.
    // Default: bulan & tahun sekarang.
    // =============================================
    public function histori(Request $request)
    {
        $nik = Auth::guard('karyawan')->user()->nik;
        $bulan = $request->input('bulan', Carbon::now()->month);
        $tahun = $request->input('tahun', Carbon::now()->year);

        // Query presensi berdasarkan bulan & tahun yang dipilih
        $presensiList = Presensi::where('nik', $nik)
            ->whereMonth('tgl_presensi', $bulan)
            ->whereYear('tgl_presensi', $tahun)
            ->orderBy('tgl_presensi', 'asc')
            ->get();

        return view('presensi.histori', [
            'presensiList' => $presensiList,
            'bulan' => (int) $bulan,
            'tahun' => (int) $tahun,
        ]);
    }

    // =============================================
    // PRIVATE METHOD: hitungHaversine()
    //
    // Formula Haversine — Menghitung jarak antara dua titik
    // koordinat di permukaan bola (bumi) dalam satuan METER.
    //
    // RUMUS MATEMATIS:
    // ─────────────────────────────────────────────────────
    //   Diketahui:
    //     φ1, λ1 = Latitude & Longitude titik A (radian)
    //     φ2, λ2 = Latitude & Longitude titik B (radian)
    //     R      = Radius bumi ≈ 6.371.000 meter
    //
    //   Langkah 1 — Hitung selisih sudut:
    //     Δφ = φ2 - φ1   (selisih latitude)
    //     Δλ = λ2 - λ1   (selisih longitude)
    //
    //   Langkah 2 — Hitung nilai 'a' (haversine tengah):
    //     a = sin²(Δφ/2) + cos(φ1) × cos(φ2) × sin²(Δλ/2)
    //
    //   Langkah 3 — Hitung sudut pusat 'c':
    //     c = 2 × atan2(√a, √(1−a))
    //
    //   Langkah 4 — Hitung jarak busur 'd':
    //     d = R × c   ← Inilah jarak dalam meter
    //
    // Mengapa Haversine, bukan Pythagoras biasa?
    //   Karena bumi BULAT, bukan datar. Pythagoras biasa akan
    //   memberikan error yang signifikan untuk jarak > 1 km.
    //   Haversine akurat untuk jarak pendek maupun jauh.
    // ─────────────────────────────────────────────────────
    //
    // @param  float $lat1 Latitude titik A (derajat desimal, misal: -6.200000)
    // @param  float $lng1 Longitude titik A (derajat desimal, misal: 106.816666)
    // @param  float $lat2 Latitude titik B (derajat desimal)
    // @param  float $lng2 Longitude titik B (derajat desimal)
    // @return float Jarak dalam meter, dibulatkan 2 desimal
    // =============================================
    private function hitungHaversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $R = 6371000; // Radius bumi dalam meter (6.371 km)

        // Konversi derajat → radian (PHP menggunakan radian untuk fungsi trigonometri)
        $phi1 = deg2rad($lat1); // φ1: Latitude karyawan dalam radian
        $phi2 = deg2rad($lat2); // φ2: Latitude kantor dalam radian
        $deltaPhi = deg2rad($lat2 - $lat1); // Δφ: Selisih latitude dalam radian
        $deltaLambda = deg2rad($lng2 - $lng1); // Δλ: Selisih longitude dalam radian

        // Langkah 2: Hitung nilai 'a'
        // sin²(Δφ/2) → kuadrat sinus dari setengah selisih latitude
        // cos(φ1) × cos(φ2) × sin²(Δλ/2) → faktor koreksi kelengkungan bumi
        $a = sin($deltaPhi / 2) * sin($deltaPhi / 2)
           + cos($phi1) * cos($phi2)
           * sin($deltaLambda / 2) * sin($deltaLambda / 2);

        // Langkah 3: Hitung sudut pusat 'c' menggunakan atan2
        // atan2 lebih stabil secara numerik dibanding asin untuk semua kuadran
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        // Langkah 4: Jarak final dalam meter
        $d = $R * $c;

        return round($d, 2); // Bulatkan 2 desimal
    }
}
