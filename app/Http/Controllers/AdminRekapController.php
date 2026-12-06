<?php

namespace App\Http\Controllers;

use App\Exports\RekapPresensiExport;
use App\Models\JadwalKuliah;
use App\Models\Presensi;
use App\Services\RekapKehadiranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class AdminRekapController extends Controller
{
    public function __construct(
        private readonly RekapKehadiranService $rekapService,
    ) {}

    /**
     * Tampilkan rekap presensi bulanan per mahasiswa.
     */
    public function index(Request $request)
    {
        [$bulan, $tahun, $cohort, $kelas] = $this->parseFilters($request);

        $rekap = $this->rekapService->rekapBulanan($bulan, $tahun, $cohort, $kelas);
        $totalHadir = $rekap->sum('jumlah_hadir');
        $totalTerlambat = $rekap->sum('jumlah_terlambat');
        $totalSesi = $rekap->sum('total_sesi');

        return view('admin.rekap.index', [
            'rekap' => $rekap,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'cohort' => $cohort,
            'kelas' => $kelas,
            'totalSesi' => $totalSesi,
            'totalHadir' => $totalHadir,
            'totalTerlambat' => $totalTerlambat,
            'batasTerlambat' => substr(Presensi::BATAS_TERLAMBAT, 0, 5),
        ]);
    }

    /**
     * Ekspor rekap presensi bulanan ke format Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        [$bulan, $tahun, $cohort, $kelas] = $this->parseFilters($request);

        $rekap = $this->rekapService->rekapBulanan($bulan, $tahun, $cohort, $kelas);
        $filename = "rekap-presensi-{$bulan}-{$tahun}.xlsx";

        return Excel::download(new RekapPresensiExport($rekap, $bulan, $tahun), $filename);
    }

    /**
     * Ekspor rekap presensi bulanan ke format PDF (.pdf).
     */
    public function exportPdf(Request $request)
    {
        [$bulan, $tahun, $cohort, $kelas] = $this->parseFilters($request);

        $rekap = $this->rekapService->rekapBulanan($bulan, $tahun, $cohort, $kelas);
        $totalHadir = $rekap->sum('jumlah_hadir');
        $totalTerlambat = $rekap->sum('jumlah_terlambat');
        $totalSesi = $rekap->sum('total_sesi');

        $pdf = Pdf::loadView('admin.rekap.pdf', [
            'rekap' => $rekap,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'cohort' => $cohort,
            'kelas' => $kelas,
            'totalSesi' => $totalSesi,
            'totalHadir' => $totalHadir,
            'totalTerlambat' => $totalTerlambat,
            'batasTerlambat' => substr(Presensi::BATAS_TERLAMBAT, 0, 5),
        ]);

        return $pdf->download("rekap-presensi-{$bulan}-{$tahun}.pdf");
    }

    /**
     * @return array{0: int, 1: int, 2: ?string, 3: ?string}
     */
    private function parseFilters(Request $request): array
    {
        $dataFilter = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'cohort' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'kelas' => ['nullable', Rule::in(array_merge(JadwalKuliah::DAFTAR_KELAS, ['_null']))],
        ]);

        return [
            (int) ($dataFilter['bulan'] ?? Carbon::now()->month),
            (int) ($dataFilter['tahun'] ?? Carbon::now()->year),
            $dataFilter['cohort'] ?? null,
            $dataFilter['kelas'] ?? null,
        ];
    }
}
