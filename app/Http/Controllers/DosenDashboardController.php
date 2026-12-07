<?php

namespace App\Http\Controllers;

use App\Exports\DosenSesiPresensiExport;
use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Services\QrSesiService;
use App\Services\RekapKehadiranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class DosenDashboardController extends Controller
{
    public function __construct(
        private readonly RekapKehadiranService $rekapService,
    ) {}

    public function index(Request $request)
    {
        /** @var Dosen $dosen */
        $dosen = Auth::guard('dosen')->user();

        $filters = $request->validate([
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'cohort' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
        ]);

        $query = JadwalKuliah::with('dosen')
            ->untukDosen($dosen->id)
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai');

        if (! empty($filters['minggu_ke'])) {
            $query->where('minggu_ke', (int) $filters['minggu_ke']);
        }
        if (! empty($filters['tanggal'])) {
            $query->whereDate('tanggal', $filters['tanggal']);
        }
        if (! empty($filters['cohort'])) {
            $query->where('cohort', $filters['cohort']);
        }

        $jadwalList = $query->paginate(12)->withQueryString();

        $ringkasanPerJadwal = [];
        foreach ($jadwalList as $jadwal) {
            $ringkasanPerJadwal[$jadwal->id] = $this->rekapService->daftarHadirSesi($jadwal)['summary'];
        }

        $mingguTersedia = JadwalKuliah::query()
            ->untukDosen($dosen->id)
            ->whereNotNull('minggu_ke')
            ->distinct()
            ->orderByDesc('minggu_ke')
            ->pluck('minggu_ke');

        $totalSesi = JadwalKuliah::query()->untukDosen($dosen->id)->count();
        $sesiHariIni = JadwalKuliah::query()->untukDosen($dosen->id)->whereDate('tanggal', today())->count();

        return view('dosen.dashboard', [
            'jadwalList' => $jadwalList,
            'ringkasanPerJadwal' => $ringkasanPerJadwal,
            'mingguTersedia' => $mingguTersedia,
            'filters' => $filters,
            'totalSesi' => $totalSesi,
            'sesiHariIni' => $sesiHariIni,
        ]);
    }

    public function show(JadwalKuliah $jadwal)
    {
        $this->pastikanDosenPengampu($jadwal);
        $jadwal->load('dosen');

        $hasil = $this->rekapService->daftarHadirSesi($jadwal);

        return view('dosen.jadwal.show', [
            'jadwal' => $jadwal,
            'rows' => $hasil['rows'],
            'summary' => $hasil['summary'],
        ]);
    }

    public function exportExcel(JadwalKuliah $jadwal)
    {
        $this->pastikanDosenPengampu($jadwal);
        $hasil = $this->rekapService->daftarHadirSesi($jadwal);
        $filename = 'presensi-sesi-'.$jadwal->id.'-'.$jadwal->tanggal->format('Y-m-d').'.xlsx';

        return Excel::download(new DosenSesiPresensiExport($hasil['rows'], $jadwal), $filename);
    }

    public function exportPdf(JadwalKuliah $jadwal)
    {
        $this->pastikanDosenPengampu($jadwal);
        $jadwal->load('dosen');
        $hasil = $this->rekapService->daftarHadirSesi($jadwal);

        $pdf = Pdf::loadView('dosen.jadwal.pdf', [
            'jadwal' => $jadwal,
            'rows' => $hasil['rows'],
            'summary' => $hasil['summary'],
        ]);

        return $pdf->download('presensi-sesi-'.$jadwal->id.'-'.$jadwal->tanggal->format('Y-m-d').'.pdf');
    }

    public function qrToken(JadwalKuliah $jadwal, QrSesiService $qrSesiService)
    {
        $this->pastikanDosenPengampu($jadwal);

        return response()->json($qrSesiService->buatUntukJadwal($jadwal));
    }

    private function pastikanDosenPengampu(JadwalKuliah $jadwal): void
    {
        /** @var Dosen $dosen */
        $dosen = Auth::guard('dosen')->user();

        $berhak = $jadwal->dosen()->where('dosen.id', $dosen->id)->exists();
        if (! $berhak) {
            abort(403, 'Anda tidak terdaftar sebagai pengampu pada sesi perkuliahan ini.');
        }
    }
}
