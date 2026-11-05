<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Presensi;
use Illuminate\Support\Facades\Auth;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $hariIni = today();
        $ringkasanPresensi = Presensi::query()
            ->whereDate('tgl_presensi', $hariIni)
            ->selectRaw('COUNT(CASE WHEN jam_in IS NOT NULL THEN 1 END) AS jumlah_hadir')
            ->selectRaw('COUNT(CASE WHEN jam_in > ? THEN 1 END) AS jumlah_terlambat', ['08:30:00'])
            ->first();

        return view('admin.dashboard', [
            'admin' => Auth::guard('web')->user(),
            'hariIni' => $hariIni,
            'jumlahKaryawan' => Karyawan::query()->count(),
            'jumlahHadir' => (int) $ringkasanPresensi->jumlah_hadir,
            'jumlahTerlambat' => (int) $ringkasanPresensi->jumlah_terlambat,
        ]);
    }
}
