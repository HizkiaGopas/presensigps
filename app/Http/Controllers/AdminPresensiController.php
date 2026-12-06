<?php

namespace App\Http\Controllers;

use App\Exports\MonitoringPresensiExport;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\Presensi;
use App\Services\RekapKehadiranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class AdminPresensiController extends Controller
{
    public function __construct(
        private readonly RekapKehadiranService $rekapService,
    ) {}

    public function index(Request $request)
    {
        $filters = $this->parseFilters($request);
        $tanggal = $filters['tanggal'];
        $cohort = $filters['cohort'];
        $kelas = $filters['kelas'];
        $jadwalId = $filters['jadwal_id'];

        $jadwalTanggalIni = JadwalKuliah::query()
            ->whereDate('tanggal', $tanggal)
            ->when($cohort, fn ($q, string $c) => $q->where('cohort', $c))
            ->when($kelas, function ($q, string $k): void {
                if ($k === '_null') {
                    $q->whereNull('kelas');
                } else {
                    $q->where('kelas', $k);
                }
            })
            ->urutWaktu()
            ->get();

        $jadwalTerpilih = $jadwalId
            ? JadwalKuliah::with('dosen')->find($jadwalId)
            : null;

        if ($jadwalTerpilih) {
            $hasil = $this->rekapService->daftarHadirSesi($jadwalTerpilih);

            return view('admin.presensi.index', [
                'tanggal' => $tanggal,
                'cohort' => $cohort,
                'kelas' => $kelas,
                'jadwalId' => $jadwalTerpilih->id,
                'jadwalTerpilih' => $jadwalTerpilih,
                'jadwalTanggalIni' => $jadwalTanggalIni,
                'sesiRows' => $hasil['rows'],
                'karyawan' => null,
                'totalKaryawan' => $hasil['summary']['total_mahasiswa'],
                'jumlahHadir' => $hasil['summary']['total_hadir'],
                'jumlahTerlambat' => $hasil['summary']['terlambat'],
                'jumlahIzin' => $hasil['summary']['izin_sakit'],
                'jumlahBelumHadir' => $hasil['summary']['belum_hadir'],
            ]);
        }

        $query = $this->buildMonitoringQuery($tanggal, $cohort, $kelas);
        $karyawan = $query->paginate(15)->withQueryString();

        $mahasiswaFilterIds = Karyawan::query()
            ->filterCohortKelas($cohort, $kelas)
            ->pluck('nik');

        $totalKaryawan = $mahasiswaFilterIds->count();
        $jumlahHadir = Presensi::query()
            ->whereIn('nik', $mahasiswaFilterIds)
            ->whereDate('tgl_presensi', $tanggal)
            ->whereNotNull('jam_in')
            ->distinct('nik')
            ->count('nik');

        return view('admin.presensi.index', [
            'tanggal' => $tanggal,
            'cohort' => $cohort,
            'kelas' => $kelas,
            'jadwalId' => null,
            'jadwalTerpilih' => null,
            'jadwalTanggalIni' => $jadwalTanggalIni,
            'sesiRows' => null,
            'karyawan' => $karyawan,
            'totalKaryawan' => $totalKaryawan,
            'jumlahHadir' => $jumlahHadir,
            'jumlahTerlambat' => 0,
            'jumlahIzin' => 0,
            'jumlahBelumHadir' => max(0, $totalKaryawan - $jumlahHadir),
        ]);
    }

    /**
     * Ekspor monitoring presensi ke Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $filters = $this->parseFilters($request);
        $data = $this->ambilDataEkspor($filters);
        $filename = "monitoring-presensi-{$filters['tanggal']}.xlsx";

        return Excel::download(
            new MonitoringPresensiExport($data['rows'], $filters['tanggal'], $data['jadwal']),
            $filename
        );
    }

    /**
     * Ekspor monitoring presensi ke PDF (.pdf).
     */
    public function exportPdf(Request $request)
    {
        $filters = $this->parseFilters($request);
        $data = $this->ambilDataEkspor($filters);

        $pdf = Pdf::loadView('admin.presensi.pdf', [
            'tanggal' => $filters['tanggal'],
            'jadwalTerpilih' => $data['jadwal'],
            'karyawan' => $data['rows'],
            'totalKaryawan' => $data['total'],
            'jumlahHadir' => $data['hadir'],
            'jumlahBelumHadir' => $data['belumHadir'],
        ]);

        return $pdf->download("monitoring-presensi-{$filters['tanggal']}.pdf");
    }

    /**
     * @return array{tanggal: string, cohort: ?string, kelas: ?string, jadwal_id: ?int}
     */
    private function parseFilters(Request $request): array
    {
        $dataFilter = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'cohort' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'kelas' => ['nullable', Rule::in(array_merge(JadwalKuliah::DAFTAR_KELAS, ['_null']))],
            'jadwal_id' => ['nullable', 'integer', 'exists:jadwal_kuliah,id'],
        ]);

        return [
            'tanggal' => $dataFilter['tanggal'] ?? today()->toDateString(),
            'cohort' => $dataFilter['cohort'] ?? null,
            'kelas' => $dataFilter['kelas'] ?? null,
            'jadwal_id' => isset($dataFilter['jadwal_id']) ? (int) $dataFilter['jadwal_id'] : null,
        ];
    }

    /**
     * @param  array{tanggal: string, cohort: ?string, kelas: ?string, jadwal_id: ?int}  $filters
     * @return array{rows: Collection, jadwal: ?JadwalKuliah, total: int, hadir: int, belumHadir: int}
     */
    private function ambilDataEkspor(array $filters): array
    {
        if ($filters['jadwal_id']) {
            $jadwal = JadwalKuliah::with('dosen')->find($filters['jadwal_id']);
            if ($jadwal) {
                $hasil = $this->rekapService->daftarHadirSesi($jadwal);
                $rows = $hasil['rows']->map(function (array $row): object {
                    $m = $row['mahasiswa'];
                    $p = $row['presensi'];

                    return (object) [
                        'nik' => $m->nik,
                        'nama_lengkap' => $m->nama_lengkap,
                        'cohort' => $m->cohort,
                        'kelas' => $m->kelas,
                        'label_akademik' => $m->labelAkademik(),
                        'jam_in' => $p?->jam_in,
                        'lokasi_in' => $p?->lokasi_in,
                        'status_teks' => match ($row['status']) {
                            'hadir' => 'Hadir',
                            'terlambat' => "Terlambat ({$row['terlambat_menit']}m)",
                            'izin' => 'Izin',
                            'sakit' => 'Sakit',
                            'cuti' => 'Cuti',
                            default => 'Belum Hadir',
                        },
                    ];
                });

                return [
                    'rows' => $rows,
                    'jadwal' => $jadwal,
                    'total' => $hasil['summary']['total_mahasiswa'],
                    'hadir' => $hasil['summary']['total_hadir'],
                    'belumHadir' => $hasil['summary']['belum_hadir'],
                ];
            }
        }

        $rows = $this->buildMonitoringQuery($filters['tanggal'], $filters['cohort'], $filters['kelas'])->get();
        $total = $rows->unique('nik')->count();
        $hadir = $rows->whereNotNull('jam_in')->unique('nik')->count();

        return [
            'rows' => $rows,
            'jadwal' => null,
            'total' => $total,
            'hadir' => $hadir,
            'belumHadir' => max(0, $total - $hadir),
        ];
    }

    private function buildMonitoringQuery(string $tanggal, ?string $cohort, ?string $kelas)
    {
        return Karyawan::query()
            ->filterCohortKelas($cohort, $kelas)
            ->leftJoin('presensi', function ($join) use ($tanggal): void {
                $join->on('karyawan.nik', '=', 'presensi.nik')
                    ->whereDate('presensi.tgl_presensi', '=', $tanggal);
            })
            ->leftJoin('jadwal_kuliah', 'presensi.jadwal_kuliah_id', '=', 'jadwal_kuliah.id')
            ->select([
                'karyawan.nik',
                'karyawan.nama_lengkap',
                'karyawan.jabatan',
                'karyawan.cohort',
                'karyawan.kelas',
                'presensi.jam_in',
                'presensi.jam_out',
                'presensi.foto_in',
                'presensi.foto_out',
                'presensi.lokasi_in',
                'presensi.lokasi_out',
                'presensi.jadwal_kuliah_id',
                'jadwal_kuliah.mata_kuliah',
                'jadwal_kuliah.jam_mulai',
                'jadwal_kuliah.jam_selesai',
            ])
            ->orderBy('karyawan.cohort')
            ->orderBy('karyawan.kelas')
            ->orderBy('karyawan.nama_lengkap')
            ->orderBy('jadwal_kuliah.jam_mulai');
    }
}
