<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\Presensi;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $hariIni = today();

        $presensiHariIni = Presensi::with('jadwalKuliah')
            ->whereDate('tgl_presensi', $hariIni)
            ->whereNotNull('jam_in')
            ->get();

        $jumlahHadir = $presensiHariIni->count();
        $jumlahTerlambat = $presensiHariIni->filter(fn (Presensi $p): bool => $p->isTerlambat())->count();

        $jadwalHariIni = JadwalKuliah::with('dosen')
            ->withCount('presensi')
            ->whereDate('tanggal', $hariIni)
            ->urutWaktu()
            ->get();

        return view('admin.dashboard', [
            'hariIni' => $hariIni,
            'jumlahKaryawan' => Karyawan::query()->count(),
            'jumlahDosen' => Dosen::query()->count(),
            'jumlahSesiHariIni' => $jadwalHariIni->count(),
            'jumlahHadir' => $jumlahHadir,
            'jumlahTerlambat' => $jumlahTerlambat,
            'jadwalHariIni' => $jadwalHariIni,
            'batasTerlambat' => substr(Presensi::BATAS_TERLAMBAT, 0, 5),
        ]);
    }
}
