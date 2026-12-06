<?php

namespace App\Http\Controllers;

use App\Models\JadwalKuliah;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PresensiController extends Controller
{
    /** @deprecated Gunakan pengaturan dari panel admin. */
    const LAT_KANTOR = -6.200000;

    /** @deprecated Gunakan pengaturan dari panel admin. */
    const LNG_KANTOR = 106.816666;

    /** @deprecated Gunakan pengaturan dari panel admin. */
    const RADIUS_MAKS = 100;

    private function ambilKonfigKampus(): ?array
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

    /**
     * Halaman form presensi 1x per sesi mata kuliah.
     */
    public function index(Request $request)
    {
        $mahasiswa = Auth::guard('karyawan')->user();
        $nim = $mahasiswa->nik;
        $hariIni = Carbon::today();
        $sekarang = Carbon::now();

        $jadwalId = $request->integer('jadwal_id') ?: null;

        $jadwalHariIni = JadwalKuliah::with('dosen')
            ->untukMahasiswa($mahasiswa, $hariIni)
            ->urutWaktu()
            ->get();

        $presensiHariIniMap = Presensi::where('nik', $nim)
            ->whereDate('tgl_presensi', $hariIni)
            ->whereNotNull('jadwal_kuliah_id')
            ->get()
            ->keyBy('jadwal_kuliah_id');

        $jadwalTerpilih = null;
        if ($jadwalId) {
            $jadwalTerpilih = $jadwalHariIni->firstWhere('id', $jadwalId);
            if (! $jadwalTerpilih) {
                return redirect()
                    ->route('dashboard')
                    ->with('error', 'Sesi jadwal kuliah tidak ditemukan untuk angkatan/kelas Anda hari ini.');
            }
        } else {
            // Pilih otomatis sesi yang sedang terbuka & belum dipresensi, atau sesi berikutnya hari ini
            $jadwalTerpilih = $jadwalHariIni->first(function (JadwalKuliah $j) use ($presensiHariIniMap, $sekarang): bool {
                return ! $presensiHariIniMap->has($j->id) && $j->bisaPresensiSekarang($sekarang);
            }) ?? $jadwalHariIni->first(function (JadwalKuliah $j) use ($presensiHariIniMap): bool {
                return ! $presensiHariIniMap->has($j->id);
            }) ?? $jadwalHariIni->first();
        }

        $presensiSesiIni = $jadwalTerpilih ? $presensiHariIniMap->get($jadwalTerpilih->id) : null;
        if ($presensiSesiIni && $jadwalTerpilih) {
            $presensiSesiIni->setRelation('jadwalKuliah', $jadwalTerpilih);
        }

        $sudahPresensiSesi = $presensiSesiIni !== null;
        $bisaPresensiWaktu = $jadwalTerpilih ? $jadwalTerpilih->bisaPresensiSekarang($sekarang) : false;
        $statusWaktuSesi = $jadwalTerpilih ? $jadwalTerpilih->statusWaktu($sekarang) : null;

        $konfig = $this->ambilKonfigKampus();

        return view('presensi.create', [
            'mahasiswa' => $mahasiswa,
            'jadwalHariIni' => $jadwalHariIni,
            'jadwalTerpilih' => $jadwalTerpilih,
            'presensiSesiIni' => $presensiSesiIni,
            'presensiHariIniMap' => $presensiHariIniMap,
            'sudahPresensiSesi' => $sudahPresensiSesi,
            'bisaPresensiWaktu' => $bisaPresensiWaktu,
            'statusWaktuSesi' => $statusWaktuSesi,
            'latKantor' => $konfig['lat'] ?? self::LAT_KANTOR,
            'lngKantor' => $konfig['lng'] ?? self::LNG_KANTOR,
            'radiusMaks' => $konfig['radius'] ?? self::RADIUS_MAKS,
            'konfigBelumDiatur' => $konfig === null,
        ]);
    }

    /**
     * Proses simpan 1x presensi hadir pada sesi mata kuliah terpilih.
     */
    public function store(Request $request)
    {
        $request->validate([
            'jadwal_kuliah_id' => ['required', 'integer', 'exists:jadwal_kuliah,id'],
            'foto' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'jarak' => ['required', 'numeric'],
        ], [
            'jadwal_kuliah_id.required' => 'Pilih sesi mata kuliah yang aktif untuk melakukan presensi.',
        ]);

        $mahasiswa = Auth::guard('karyawan')->user();
        $nim = $mahasiswa->nik;
        $sekarang = Carbon::now();

        // Pastikan jadwal benar-benar milik cohort & kelas mahasiswa ini
        $jadwal = JadwalKuliah::untukMahasiswa($mahasiswa)
            ->whereKey((int) $request->input('jadwal_kuliah_id'))
            ->first();

        if (! $jadwal) {
            return back()->with('error', 'Jadwal kuliah tersebut bukan milik angkatan/kelas Anda.');
        }

        // Validasi jendela waktu: buka 15 menit sebelum jam_mulai s/d jam_selesai
        if (! $jadwal->bisaPresensiSekarang($sekarang)) {
            $buka = $jadwal->waktuBukaPresensi()->format('H:i');
            $tutup = $jadwal->selesaiCarbon()->format('H:i');

            return back()->with(
                'error',
                "Presensi sesi {$jadwal->mata_kuliah} hanya dibuka pukul {$buka} – {$tutup} WIB pada tanggal {$jadwal->tanggal->format('d/m/Y')}."
            );
        }

        // Tolak presensi ganda pada sesi yang sama
        $sudahAda = Presensi::where('nik', $nim)
            ->where('jadwal_kuliah_id', $jadwal->id)
            ->exists();

        if ($sudahAda) {
            return back()->with('error', 'Anda sudah melakukan presensi pada sesi mata kuliah ini.');
        }

        // Hitung & validasi jarak Haversine di backend
        $latUser = (float) $request->latitude;
        $lngUser = (float) $request->longitude;
        $konfig = $this->ambilKonfigKampus();
        $latKampus = $konfig['lat'] ?? self::LAT_KANTOR;
        $lngKampus = $konfig['lng'] ?? self::LNG_KANTOR;
        $radiusMaks = $konfig['radius'] ?? self::RADIUS_MAKS;

        $jarak = $this->hitungHaversine($latUser, $lngUser, $latKampus, $lngKampus);
        if ($jarak > $radiusMaks) {
            return back()->with(
                'error',
                "Presensi GAGAL! Anda berada {$jarak} meter dari titik kampus. Batas radius adalah {$radiusMaks} meter."
            );
        }

        // Decode & simpan foto base64 strict
        $fotoData = explode(',', (string) $request->foto);
        if (count($fotoData) < 2) {
            return back()->with('error', 'Format foto tidak valid. Silakan ambil foto ulang.');
        }

        $fotoDecoded = base64_decode($fotoData[1], true);
        if ($fotoDecoded === false || $fotoDecoded === '') {
            return back()->with('error', 'Format foto tidak valid. Silakan ambil foto ulang.');
        }

        $namaFile = $nim.'-'.$jadwal->tanggal->format('Y-m-d').'-s'.$jadwal->id.'.jpg';
        $pathFile = 'uploads/absensi/'.$namaFile;
        Storage::disk('public')->put($pathFile, $fotoDecoded);

        $presensi = Presensi::create([
            'nik' => $nim,
            'jadwal_kuliah_id' => $jadwal->id,
            'tgl_presensi' => $jadwal->tanggal->toDateString(),
            'jam_in' => $sekarang->toTimeString(),
            'foto_in' => $pathFile,
            'lokasi_in' => $latUser.','.$lngUser,
        ]);
        $presensi->setRelation('jadwalKuliah', $jadwal);

        $statusTeks = $presensi->isTerlambat() ? 'TERLAMBAT' : 'TEPAT WAKTU';

        return redirect()
            ->route('dashboard')
            ->with('success', "Presensi {$jadwal->mata_kuliah} berhasil dicatat ({$statusTeks}) pada {$sekarang->format('H:i')} WIB.");
    }

    /**
     * Halaman riwayat presensi mahasiswa berdasarkan bulan dan tahun.
     */
    public function histori(Request $request)
    {
        $nim = Auth::guard('karyawan')->user()->nik;
        $bulan = $request->input('bulan', Carbon::now()->month);
        $tahun = $request->input('tahun', Carbon::now()->year);

        $presensiList = Presensi::with('jadwalKuliah')
            ->where('nik', $nim)
            ->whereMonth('tgl_presensi', $bulan)
            ->whereYear('tgl_presensi', $tahun)
            ->orderBy('tgl_presensi', 'asc')
            ->orderBy('jam_in', 'asc')
            ->get();

        return view('presensi.histori', [
            'presensiList' => $presensiList,
            'bulan' => (int) $bulan,
            'tahun' => (int) $tahun,
        ]);
    }

    private function hitungHaversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $R = 6371000;
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lng2 - $lng1);

        $a = sin($deltaPhi / 2) * sin($deltaPhi / 2)
            + cos($phi1) * cos($phi2)
            * sin($deltaLambda / 2) * sin($deltaLambda / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($R * $c, 2);
    }
}
