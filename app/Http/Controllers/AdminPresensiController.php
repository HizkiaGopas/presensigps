<?php

namespace App\Http\Controllers;

use App\Exports\MonitoringPresensiExport;
use App\Models\Karyawan;
use App\Models\Presensi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AdminPresensiController extends Controller
{
    public function index(Request $request)
    {
        $dataFilter = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $tanggal = $dataFilter['tanggal'] ?? today()->toDateString();

        $query = $this->buildMonitoringQuery($tanggal);

        $karyawan = $query->paginate(15)->withQueryString();

        $totalKaryawan = Karyawan::query()->count();
        $jumlahHadir = Presensi::query()
            ->whereDate('tgl_presensi', $tanggal)
            ->whereNotNull('jam_in')
            ->count();

        return view('admin.presensi.index', [
            'admin' => auth('web')->user(),
            'hariIni' => today(),
            'tanggal' => $tanggal,
            'karyawan' => $karyawan,
            'totalKaryawan' => $totalKaryawan,
            'jumlahHadir' => $jumlahHadir,
            'jumlahBelumHadir' => $totalKaryawan - $jumlahHadir,
        ]);
    }

    /**
     * Ekspor monitoring presensi harian ke Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $dataFilter = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $tanggal = $dataFilter['tanggal'] ?? today()->toDateString();

        $karyawan = $this->buildMonitoringQuery($tanggal)->get();
        $filename = "monitoring-presensi-{$tanggal}.xlsx";

        return Excel::download(new MonitoringPresensiExport($karyawan, $tanggal), $filename);
    }

    /**
     * Ekspor monitoring presensi harian ke PDF (.pdf).
     */
    public function exportPdf(Request $request)
    {
        $dataFilter = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $tanggal = $dataFilter['tanggal'] ?? today()->toDateString();

        $karyawan = $this->buildMonitoringQuery($tanggal)->get();
        $totalKaryawan = Karyawan::query()->count();
        $jumlahHadir = Presensi::query()
            ->whereDate('tgl_presensi', $tanggal)
            ->whereNotNull('jam_in')
            ->count();

        $pdf = Pdf::loadView('admin.presensi.pdf', [
            'tanggal' => $tanggal,
            'karyawan' => $karyawan,
            'totalKaryawan' => $totalKaryawan,
            'jumlahHadir' => $jumlahHadir,
            'jumlahBelumHadir' => $totalKaryawan - $jumlahHadir,
        ]);

        return $pdf->download("monitoring-presensi-{$tanggal}.pdf");
    }

    /**
     * Builder query monitoring presensi harian.
     */
    private function buildMonitoringQuery(string $tanggal)
    {
        return Karyawan::query()
            ->leftJoin('presensi', function ($join) use ($tanggal): void {
                $join->on('karyawan.nik', '=', 'presensi.nik')
                    ->whereDate('presensi.tgl_presensi', '=', $tanggal);
            })
            ->select([
                'karyawan.nik',
                'karyawan.nama_lengkap',
                'karyawan.jabatan',
                'presensi.jam_in',
                'presensi.jam_out',
                'presensi.foto_in',
                'presensi.foto_out',
                'presensi.lokasi_in',
                'presensi.lokasi_out',
            ])
            ->orderBy('karyawan.nama_lengkap');
    }
}
