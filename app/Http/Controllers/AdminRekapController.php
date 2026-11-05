<?php

namespace App\Http\Controllers;

use App\Exports\RekapPresensiExport;
use App\Models\Karyawan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AdminRekapController extends Controller
{
    // Batas jam masuk dianggap terlambat (sesuai AdminDashboardController)
    private const BATAS_TERLAMBAT = '08:30:00';

    // =============================================
    // METHOD: index()
    // Tampilkan rekap presensi bulanan per karyawan.
    // =============================================
    public function index(Request $request)
    {
        $dataFilter = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $bulan = (int) ($dataFilter['bulan'] ?? Carbon::now()->month);
        $tahun = (int) ($dataFilter['tahun'] ?? Carbon::now()->year);

        $rekap = $this->getRekapData($bulan, $tahun);

        $totalHadir = $rekap->sum('jumlah_hadir');
        $totalTerlambat = $rekap->sum('jumlah_terlambat');

        return view('admin.rekap.index', [
            'admin' => auth('web')->user(),
            'hariIni' => today(),
            'rekap' => $rekap,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'totalHadir' => $totalHadir,
            'totalTerlambat' => $totalTerlambat,
            'batasTerlambat' => '08:30',
        ]);
    }

    /**
     * Ekspor rekap presensi bulanan ke format Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $dataFilter = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $bulan = (int) ($dataFilter['bulan'] ?? Carbon::now()->month);
        $tahun = (int) ($dataFilter['tahun'] ?? Carbon::now()->year);

        $rekap = $this->getRekapData($bulan, $tahun);
        $filename = "rekap-presensi-{$bulan}-{$tahun}.xlsx";

        return Excel::download(new RekapPresensiExport($rekap, $bulan, $tahun), $filename);
    }

    /**
     * Ekspor rekap presensi bulanan ke format PDF (.pdf).
     */
    public function exportPdf(Request $request)
    {
        $dataFilter = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $bulan = (int) ($dataFilter['bulan'] ?? Carbon::now()->month);
        $tahun = (int) ($dataFilter['tahun'] ?? Carbon::now()->year);

        $rekap = $this->getRekapData($bulan, $tahun);
        $totalHadir = $rekap->sum('jumlah_hadir');
        $totalTerlambat = $rekap->sum('jumlah_terlambat');

        $pdf = Pdf::loadView('admin.rekap.pdf', [
            'rekap' => $rekap,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'totalHadir' => $totalHadir,
            'totalTerlambat' => $totalTerlambat,
            'batasTerlambat' => '08:30',
        ]);

        return $pdf->download("rekap-presensi-{$bulan}-{$tahun}.pdf");
    }

    /**
     * Ambil data rekapitulasi kehadiran per karyawan.
     */
    private function getRekapData(int $bulan, int $tahun)
    {
        return Karyawan::query()
            ->leftJoin('presensi', function ($join) use ($bulan, $tahun): void {
                $join->on('karyawan.nik', '=', 'presensi.nik')
                    ->whereMonth('presensi.tgl_presensi', $bulan)
                    ->whereYear('presensi.tgl_presensi', $tahun)
                    ->whereNotNull('presensi.jam_in');
            })
            ->select('karyawan.nik', 'karyawan.nama_lengkap', 'karyawan.jabatan')
            ->selectRaw('COUNT(presensi.id) AS jumlah_hadir')
            ->selectRaw('COUNT(CASE WHEN presensi.jam_in > ? THEN 1 END) AS jumlah_terlambat', [self::BATAS_TERLAMBAT])
            ->groupBy('karyawan.nik', 'karyawan.nama_lengkap', 'karyawan.jabatan')
            ->orderBy('karyawan.nama_lengkap')
            ->get();
    }
}
