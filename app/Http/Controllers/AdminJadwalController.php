<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Services\ExcelJadwalParserService;
use App\Services\PdfJadwalParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminJadwalController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'cohort' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'kelas' => ['nullable', Rule::in(array_merge(JadwalKuliah::DAFTAR_KELAS, ['_null']))],
            'dosen_id' => ['nullable', 'integer', 'exists:dosen,id'],
        ]);

        $query = JadwalKuliah::with('dosen')->urutWaktu();

        if (! empty($filters['minggu_ke'])) {
            $query->where('minggu_ke', (int) $filters['minggu_ke']);
        }
        if (! empty($filters['tanggal'])) {
            $query->whereDate('tanggal', $filters['tanggal']);
        }
        if (! empty($filters['cohort'])) {
            $query->where('cohort', $filters['cohort']);
        }
        if (! empty($filters['kelas'])) {
            if ($filters['kelas'] === '_null') {
                $query->whereNull('kelas');
            } else {
                $query->where('kelas', $filters['kelas']);
            }
        }
        if (! empty($filters['dosen_id'])) {
            $query->untukDosen((int) $filters['dosen_id']);
        }

        $jadwalList = $query->paginate(20)->withQueryString();
        $mingguTersedia = JadwalKuliah::query()
            ->whereNotNull('minggu_ke')
            ->distinct()
            ->orderByDesc('minggu_ke')
            ->pluck('minggu_ke');

        return view('admin.jadwal.index', [
            'jadwalList' => $jadwalList,
            'filters' => $filters,
            'mingguTersedia' => $mingguTersedia,
            'dosenList' => Dosen::orderBy('nama_lengkap')->get(),
            'totalSesi' => JadwalKuliah::count(),
            'sesiHariIni' => JadwalKuliah::whereDate('tanggal', today())->count(),
        ]);
    }

    public function importForm()
    {
        return view('admin.jadwal.import');
    }

    public function importPreview(Request $request, PdfJadwalParserService $pdfParser, ExcelJadwalParserService $excelParser)
    {
        $request->validate([
            'file_jadwal' => ['nullable', 'required_without:file_pdf', 'file', 'mimes:pdf,xlsx,xls', 'max:10240'],
            'file_pdf' => ['nullable', 'required_without:file_jadwal', 'file', 'mimes:pdf,xlsx,xls', 'max:10240'],
        ], [
            'file_jadwal.required_without' => 'Silakan pilih file jadwal mingguan (PDF atau Excel) terlebih dahulu.',
            'file_jadwal.mimes' => 'File harus berformat PDF (.pdf) atau Excel (.xlsx/.xls).',
            'file_jadwal.max' => 'Ukuran file jadwal maksimal 10 MB.',
            'file_pdf.required_without' => 'Silakan pilih file jadwal mingguan (PDF atau Excel) terlebih dahulu.',
            'file_pdf.mimes' => 'File harus berformat PDF (.pdf) atau Excel (.xlsx/.xls).',
            'file_pdf.max' => 'Ukuran file jadwal maksimal 10 MB.',
        ]);

        $file = $request->file('file_jadwal') ?? $request->file('file_pdf');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $isExcel = in_array($ext, ['xlsx', 'xls'], true);

        $storedPath = $file->store($isExcel ? 'uploads/jadwal_excel' : 'uploads/jadwal_pdf', 'public');
        $fullPath = Storage::disk('public')->path($storedPath);

        $dosenList = Dosen::orderBy('nama_lengkap')->get();
        $hasil = $isExcel
            ? $excelParser->parseFile($fullPath, $dosenList, $file->getClientOriginalName())
            : $pdfParser->parseFile($fullPath, $dosenList);

        return view('admin.jadwal.preview', [
            'meta' => $hasil['meta'],
            'items' => $hasil['items'],
            'warnings' => $hasil['warnings'],
            'sumberFile' => $storedPath,
            'dosenList' => $dosenList,
            'formatSumber' => $isExcel ? 'Excel' : 'PDF',
        ]);
    }

    public function importStore(Request $request)
    {
        $validated = $request->validate([
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'tahun_akademik' => ['nullable', 'string', 'max:20'],
            'sumber_file' => ['nullable', 'string', 'max:255'],
            'replace_existing' => ['nullable', 'boolean'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.include' => ['nullable'],
            'rows.*.tanggal' => ['required_with:rows.*.include', 'nullable', 'date_format:Y-m-d'],
            'rows.*.cohort' => ['required_with:rows.*.include', 'nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'rows.*.kelas' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_KELAS)],
            'rows.*.jam_mulai' => ['required_with:rows.*.include', 'nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'rows.*.jam_selesai' => ['required_with:rows.*.include', 'nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'rows.*.pertemuan_ke' => ['nullable', 'integer', 'min:1', 'max:50'],
            'rows.*.mata_kuliah' => ['required_with:rows.*.include', 'nullable', 'string', 'max:200'],
            'rows.*.dosen_pengampu' => ['nullable', 'string', 'max:200'],
            'rows.*.dosen_ids' => ['nullable', 'array'],
            'rows.*.dosen_ids.*' => ['integer', 'exists:dosen,id'],
        ]);

        $barisDipilih = array_values(array_filter(
            $validated['rows'],
            fn (array $row): bool => ! empty($row['include'])
        ));

        if ($barisDipilih === []) {
            return redirect()
                ->route('admin.jadwal.import')
                ->with('error', 'Tidak ada baris jadwal yang dipilih untuk disimpan.');
        }

        $mingguKe = $validated['minggu_ke'] ?? null;
        $tahunAkademik = $validated['tahun_akademik'] ?? null;
        $sumberFile = $validated['sumber_file'] ?? null;
        $replaceExisting = $request->boolean('replace_existing');

        $jumlahTersimpan = DB::transaction(function () use (
            $barisDipilih,
            $mingguKe,
            $tahunAkademik,
            $sumberFile,
            $replaceExisting
        ): int {
            if ($replaceExisting && $mingguKe !== null) {
                $cohorts = array_values(array_unique(array_column($barisDipilih, 'cohort')));
                JadwalKuliah::where('minggu_ke', $mingguKe)
                    ->whereIn('cohort', $cohorts)
                    ->delete();
            }

            $saved = 0;
            foreach ($barisDipilih as $row) {
                $jamMulai = $this->normalisasiJam((string) $row['jam_mulai']);
                $jamSelesai = $this->normalisasiJam((string) $row['jam_selesai']);
                $kelas = ! empty($row['kelas']) ? $row['kelas'] : null;

                $jadwal = JadwalKuliah::updateOrCreate(
                    [
                        'tanggal' => $row['tanggal'],
                        'cohort' => $row['cohort'],
                        'kelas' => $kelas,
                        'jam_mulai' => $jamMulai,
                        'mata_kuliah' => $row['mata_kuliah'],
                    ],
                    [
                        'minggu_ke' => $mingguKe,
                        'tahun_akademik' => $tahunAkademik,
                        'jam_selesai' => $jamSelesai,
                        'pertemuan_ke' => $row['pertemuan_ke'] ?? null,
                        'dosen_pengampu' => $row['dosen_pengampu'] ?? null,
                        'sumber_file' => $sumberFile,
                    ]
                );

                $dosenIds = array_values(array_unique(array_map('intval', $row['dosen_ids'] ?? [])));
                $jadwal->dosen()->sync($dosenIds);
                $saved++;
            }

            return $saved;
        });

        return redirect()
            ->route('admin.jadwal.index', array_filter(['minggu_ke' => $mingguKe]))
            ->with('success', "{$jumlahTersimpan} sesi jadwal kuliah berhasil diterbitkan.");
    }

    public function create()
    {
        return view('admin.jadwal.create', [
            'dosenList' => Dosen::orderBy('nama_lengkap')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $dataValid = $this->validasiJadwal($request);
        $dosenIds = $dataValid['dosen_ids'] ?? [];
        unset($dataValid['dosen_ids']);

        $jadwal = JadwalKuliah::create($dataValid);
        $jadwal->dosen()->sync($dosenIds);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Sesi jadwal kuliah berhasil ditambahkan.');
    }

    public function edit(JadwalKuliah $jadwal)
    {
        $jadwal->load('dosen');

        return view('admin.jadwal.edit', [
            'jadwal' => $jadwal,
            'dosenList' => Dosen::orderBy('nama_lengkap')->get(),
        ]);
    }

    public function update(Request $request, JadwalKuliah $jadwal)
    {
        $dataValid = $this->validasiJadwal($request);
        $dosenIds = $dataValid['dosen_ids'] ?? [];
        unset($dataValid['dosen_ids']);

        $jadwal->update($dataValid);
        $jadwal->dosen()->sync($dosenIds);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Sesi jadwal kuliah berhasil diperbarui.');
    }

    public function destroy(JadwalKuliah $jadwal)
    {
        $jadwal->delete();

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Sesi jadwal kuliah berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiJadwal(Request $request): array
    {
        $data = $request->validate([
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'tahun_akademik' => ['nullable', 'string', 'max:20'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'cohort' => ['required', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'kelas' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_KELAS)],
            'jam_mulai' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'jam_selesai' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'pertemuan_ke' => ['nullable', 'integer', 'min:1', 'max:50'],
            'mata_kuliah' => ['required', 'string', 'max:200'],
            'dosen_pengampu' => ['nullable', 'string', 'max:200'],
            'buka_sebelum_menit' => ['nullable', 'integer', 'min:0', 'max:120'],
            'toleransi_terlambat_menit' => ['nullable', 'integer', 'min:0', 'max:120'],
            'dosen_ids' => ['nullable', 'array'],
            'dosen_ids.*' => ['integer', 'exists:dosen,id'],
        ]);

        $data['kelas'] = ! empty($data['kelas']) ? $data['kelas'] : null;
        $data['jam_mulai'] = $this->normalisasiJam($data['jam_mulai']);
        $data['jam_selesai'] = $this->normalisasiJam($data['jam_selesai']);
        $data['buka_sebelum_menit'] = (int) ($data['buka_sebelum_menit'] ?? JadwalKuliah::DEFAULT_BUKA_SEBELUM_MENIT);
        $data['toleransi_terlambat_menit'] = (int) ($data['toleransi_terlambat_menit'] ?? JadwalKuliah::DEFAULT_TOLERANSI_TERLAMBAT_MENIT);

        return $data;
    }

    private function normalisasiJam(string $jam): string
    {
        return strlen($jam) === 5 ? $jam.':00' : $jam;
    }
}
