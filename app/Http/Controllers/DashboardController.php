<?php

namespace App\Http\Controllers;

use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    // =============================================
    // METHOD: index()
    // Menampilkan dashboard karyawan dengan data:
    //  - Info karyawan yang login (nama, NIK, jabatan)
    //  - Presensi hari ini (jam masuk, jam pulang)
    //  - Rekap bulan berjalan (jumlah hari hadir)
    // =============================================
    public function index()
    {
        $karyawan = Auth::guard('karyawan')->user();
        $nik = $karyawan->nik;
        $hariIni = Carbon::today();
        $bulanIni = $hariIni->month;
        $tahunIni = $hariIni->year;

        // --- Query 1: Presensi HARI INI ---
        // Cek apakah karyawan sudah absen masuk/pulang hari ini
        $presensiHariIni = Presensi::where('nik', $nik)
            ->whereDate('tgl_presensi', $hariIni)
            ->first();

        // --- Query 2: Rekap Presensi BULAN INI ---
        // Hitung jumlah hari hadir di bulan berjalan
        // (record yang punya jam_in berarti hadir)
        $rekapHadir = Presensi::where('nik', $nik)
            ->whereMonth('tgl_presensi', $bulanIni)
            ->whereYear('tgl_presensi', $tahunIni)
            ->whereNotNull('jam_in')
            ->count();

        // Hitung jumlah terlambat (jam_in > 08:30:00)
        // Batas jam masuk standar: 08:30 — bisa disesuaikan
        $rekapTerlambat = Presensi::where('nik', $nik)
            ->whereMonth('tgl_presensi', $bulanIni)
            ->whereYear('tgl_presensi', $tahunIni)
            ->whereNotNull('jam_in')
            ->whereTime('jam_in', '>', '08:30:00')
            ->count();

        // Nama bulan dalam Bahasa Indonesia untuk display
        $namaBulan = Carbon::now()->translatedFormat('F Y');

        return view('dashboard.dashboard', [
            'karyawan' => $karyawan,
            'presensiHariIni' => $presensiHariIni,
            'rekapHadir' => $rekapHadir,
            'rekapTerlambat' => $rekapTerlambat,
            'namaBulan' => $namaBulan,
        ]);
    }
}
