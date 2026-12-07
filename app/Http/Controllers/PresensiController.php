<?php

namespace App\Http\Controllers;

use App\Models\JadwalKuliah;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Services\QrSesiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PresensiController extends Controller
{
    const LAT_KANTOR = -6.200000;

    const LNG_KANTOR = 106.816666;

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

    private function wajibQrAktif(): bool
    {
        return (bool) (PengaturanKantor::ambil()?->wajib_qr ?? true);
    }

    public function index(Request $request)
    {
        $mahasiswa = Auth::guard('karyawan')->user();
        $nim = $mahasiswa->nik;
        $tz = config('app.timezone');
        $hariIni = Carbon::today($tz);
        $sekarang = Carbon::now($tz);

        $jadwalId = $request->integer('jadwal_id') ?: null;

        $jadwalHariIni = JadwalKuliah::with('dosen')
            ->untukMahasiswa($mahasiswa, $hariIni)
            ->urutWaktu()
            ->get();

        $presensiHariIniMap = Presensi::where('nik', $nim)
            ->whereDate('tgl_presensi', $hariIni->toDateString())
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
            $jadwalTerpilih = JadwalKuliah::pilihSesiDefault($jadwalHariIni, $presensiHariIniMap, $sekarang);
        }

        $presensiSesiIni = $jadwalTerpilih ? $presensiHariIniMap->get($jadwalTerpilih->id) : null;
        if ($presensiSesiIni && $jadwalTerpilih) {
            $presensiSesiIni->setRelation('jadwalKuliah', $jadwalTerpilih);
        }

        $sudahPresensiSesi = $presensiSesiIni !== null;
        $bisaPresensiWaktu = $jadwalTerpilih ? $jadwalTerpilih->isSedangBuka($sekarang) : false;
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
            'wajibQr' => $this->wajibQrAktif(),
        ]);
    }

    public function store(Request $request, QrSesiService $qrSesiService)
    {
        $request->validate([
            'jadwal_kuliah_id' => ['required', 'integer', 'exists:jadwal_kuliah,id'],
            'foto' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'jarak' => ['required', 'numeric'],
            'qr_token' => ['nullable', 'string', 'max:128'],
        ], [
            'jadwal_kuliah_id.required' => 'Pilih sesi mata kuliah yang aktif untuk melakukan presensi.',
        ]);

        $mahasiswa = Auth::guard('karyawan')->user();
        $nim = $mahasiswa->nik;
        $sekarang = Carbon::now(config('app.timezone'));

        $jadwal = JadwalKuliah::untukMahasiswa($mahasiswa)
            ->whereKey((int) $request->input('jadwal_kuliah_id'))
            ->first();

        if (! $jadwal) {
            return back()->with('error', 'Jadwal kuliah tersebut bukan milik angkatan/kelas Anda.');
        }

        if (! $jadwal->isSedangBuka($sekarang)) {
            $buka = $jadwal->waktuBukaPresensi()->format('H:i');
            $tutup = $jadwal->selesaiCarbon()->format('H:i');

            return back()->with(
                'error',
                "Presensi sesi {$jadwal->mata_kuliah} hanya dibuka pukul {$buka} – {$tutup} WIB pada tanggal {$jadwal->tanggal->format('d/m/Y')}."
            );
        }

        if ($this->wajibQrAktif() && ! $qrSesiService->validasi($jadwal, $request->input('qr_token'))) {
            return back()->with(
                'error',
                'Kode QR presensi tidak valid atau sudah kedaluwarsa. Pindai ulang QR dari dosen atau masukkan kode 6 digit terbaru.'
            );
        }

        $sudahAda = Presensi::where('nik', $nim)
            ->where('jadwal_kuliah_id', $jadwal->id)
            ->exists();

        if ($sudahAda) {
            return back()->with('error', 'Anda sudah melakukan presensi pada sesi mata kuliah ini.');
        }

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

    public function histori(Request $request)
    {
        $nim = Auth::guard('karyawan')->user()->nik;
        $sekarang = Carbon::now(config('app.timezone'));
        $bulan = $request->input('bulan', $sekarang->month);
        $tahun = $request->input('tahun', $sekarang->year);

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
