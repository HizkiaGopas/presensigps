<?php

namespace App\Http\Controllers;

use App\Models\JadwalKuliah;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard mahasiswa: profil akademik, jadwal kuliah hari ini,
     * status presensi per sesi, rekap bulanan, dan riwayat presensi bulan berjalan.
     */
    public function index()
    {
        $mahasiswa = Auth::guard('karyawan')->user();
        $nim = $mahasiswa->nik;
        $hariIni = Carbon::today();
        $sekarang = Carbon::now();
        $bulanIni = $hariIni->month;
        $tahunIni = $hariIni->year;

        // Jadwal kuliah hari ini sesuai cohort & kelas mahasiswa
        $jadwalHariIni = JadwalKuliah::with('dosen')
            ->untukMahasiswa($mahasiswa, $hariIni)
            ->urutWaktu()
            ->get();

        $presensiHariIniMap = Presensi::where('nik', $nim)
            ->whereDate('tgl_presensi', $hariIni)
            ->whereNotNull('jadwal_kuliah_id')
            ->get()
            ->keyBy('jadwal_kuliah_id');

        $sesiHariIni = $jadwalHariIni->map(function (JadwalKuliah $jadwal) use ($presensiHariIniMap, $sekarang): array {
            /** @var ?Presensi $presensi */
            $presensi = $presensiHariIniMap->get($jadwal->id);
            if ($presensi) {
                $presensi->setRelation('jadwalKuliah', $jadwal);
            }

            return [
                'jadwal' => $jadwal,
                'presensi' => $presensi,
                'status_waktu' => $jadwal->statusWaktu($sekarang),
                'bisa_presensi' => ! $presensi && $jadwal->bisaPresensiSekarang($sekarang),
            ];
        });

        // Sesi pertama yang bisa dipresensi saat ini (untuk tombol aksi cepat)
        $sesiAktif = $sesiHariIni->first(fn (array $s): bool => $s['bisa_presensi']);

        // Daftar presensi bulan berjalan
        $presensiList = Presensi::with('jadwalKuliah')
            ->where('nik', $nim)
            ->whereMonth('tgl_presensi', $bulanIni)
            ->whereYear('tgl_presensi', $tahunIni)
            ->orderBy('tgl_presensi', 'desc')
            ->orderBy('jam_in', 'desc')
            ->get();

        $rekapHadir = $presensiList->whereNotNull('jam_in')->count();
        $rekapTerlambat = $presensiList->filter(fn (Presensi $p): bool => $p->isTerlambat())->count();
        $tepatWaktu = max(0, $rekapHadir - $rekapTerlambat);

        // Total sesi jadwal wajib mahasiswa pada bulan berjalan
        $targetSesiBulan = JadwalKuliah::query()
            ->untukMahasiswa($mahasiswa)
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->whereDate('tanggal', '<=', $hariIni->toDateString())
            ->count();

        $targetPembanding = max(1, $targetSesiBulan);

        // Hitung hari Izin & Sakit yang disetujui pada bulan berjalan
        $awalBulan = $hariIni->copy()->startOfMonth();
        $akhirBulan = $hariIni->copy()->endOfMonth();
        $pengajuanBulanIni = PengajuanIzin::where('nik', $nim)
            ->where('status', 'disetujui')
            ->whereDate('tgl_mulai', '<=', $akhirBulan->toDateString())
            ->whereDate('tgl_selesai', '>=', $awalBulan->toDateString())
            ->get();

        $rekapIzin = 0;
        $rekapSakit = 0;
        foreach ($pengajuanBulanIni as $pengajuan) {
            $mulai = $pengajuan->tgl_mulai->greaterThan($awalBulan) ? $pengajuan->tgl_mulai : $awalBulan;
            $selesai = $pengajuan->tgl_selesai->lessThan($akhirBulan) ? $pengajuan->tgl_selesai : $akhirBulan;
            $hari = (int) $mulai->diffInDays($selesai) + 1;

            if ($pengajuan->jenis === 'sakit') {
                $rekapSakit += $hari;
            } elseif ($pengajuan->jenis === 'izin') {
                $rekapIzin += $hari;
            }
        }

        $persenKehadiran = $targetSesiBulan > 0
            ? min(100, (int) round(($rekapHadir / $targetPembanding) * 100))
            : ($rekapHadir > 0 ? 100 : 0);
        $persenTepatWaktu = $rekapHadir > 0 ? (int) round(($tepatWaktu / $rekapHadir) * 100) : 0;
        $totalIzinSakit = $rekapIzin + $rekapSakit;
        $totalBasisIzin = $rekapHadir + $totalIzinSakit;
        $persenIzinSakit = $totalBasisIzin > 0 ? (int) round(($totalIzinSakit / $totalBasisIzin) * 100) : 0;

        return view('dashboard.dashboard', [
            'karyawan' => $mahasiswa,
            'sesiHariIni' => $sesiHariIni,
            'sesiAktif' => $sesiAktif,
            'presensiList' => $presensiList,
            'rekapHadir' => $rekapHadir,
            'rekapTerlambat' => $rekapTerlambat,
            'rekapIzin' => $rekapIzin,
            'rekapSakit' => $rekapSakit,
            'tepatWaktu' => $tepatWaktu,
            'targetHariKerja' => $targetSesiBulan,
            'persenKehadiran' => $persenKehadiran,
            'persenTepatWaktu' => $persenTepatWaktu,
            'persenIzinSakit' => $persenIzinSakit,
            'batasTerlambat' => substr(Presensi::BATAS_TERLAMBAT, 0, 5),
            'namaBulan' => Carbon::now()->locale('id')->translatedFormat('F Y'),
        ]);
    }

    /**
     * Menampilkan halaman profil mahasiswa yang sedang login.
     */
    public function profil()
    {
        $mahasiswa = Auth::guard('karyawan')->user();
        $rekap = $this->hitungRekapBulanan($mahasiswa->nik, Carbon::today());

        return view('profil.index', [
            'karyawan' => $mahasiswa,
            'rekapHadir' => $rekap['hadir'],
            'rekapTerlambat' => $rekap['terlambat'],
            'namaBulan' => Carbon::now()->locale('id')->translatedFormat('F Y'),
        ]);
    }

    /**
     * Hitung ringkasan hadir dan terlambat dalam bulan berjalan.
     *
     * @return array{hadir: int, terlambat: int}
     */
    private function hitungRekapBulanan(string $nik, Carbon $tanggal): array
    {
        $presensi = Presensi::with('jadwalKuliah')
            ->where('nik', $nik)
            ->whereMonth('tgl_presensi', $tanggal->month)
            ->whereYear('tgl_presensi', $tanggal->year)
            ->whereNotNull('jam_in')
            ->get();

        return [
            'hadir' => $presensi->count(),
            'terlambat' => $presensi->filter(fn (Presensi $p): bool => $p->isTerlambat())->count(),
        ];
    }
}
