<?php

namespace App\Http\Controllers;

use App\Models\JadwalKuliah;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JadwalMahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $mahasiswa = Auth::guard('karyawan')->user();

        $validated = $request->validate([
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $mingguTersedia = JadwalKuliah::query()
            ->untukMahasiswa($mahasiswa)
            ->whereNotNull('minggu_ke')
            ->distinct()
            ->orderByDesc('minggu_ke')
            ->pluck('minggu_ke');

        $query = JadwalKuliah::with('dosen')
            ->untukMahasiswa($mahasiswa)
            ->urutWaktu();

        if (! empty($validated['tanggal'])) {
            $query->whereDate('tanggal', $validated['tanggal']);
        } elseif (! empty($validated['minggu_ke'])) {
            $query->where('minggu_ke', (int) $validated['minggu_ke']);
        } else {
            // Default tampilkan minggu berjalan (Senin s/d Minggu) atau minggu terbaru jika kosong
            $awalMinggu = Carbon::today()->startOfWeek();
            $akhirMinggu = Carbon::today()->endOfWeek();
            $adaMingguIni = (clone $query)->whereBetween('tanggal', [
                $awalMinggu->toDateString(),
                $akhirMinggu->toDateString(),
            ])->exists();

            if ($adaMingguIni) {
                $query->whereBetween('tanggal', [$awalMinggu->toDateString(), $akhirMinggu->toDateString()]);
            } elseif ($mingguTersedia->isNotEmpty()) {
                $query->where('minggu_ke', $mingguTersedia->first());
            }
        }

        $jadwalList = $query->get();
        $jadwalIds = $jadwalList->pluck('id')->all();

        $presensiMap = $jadwalIds !== []
            ? Presensi::where('nik', $mahasiswa->nik)
                ->whereIn('jadwal_kuliah_id', $jadwalIds)
                ->get()
                ->keyBy('jadwal_kuliah_id')
            : collect();

        $sekarang = Carbon::now();
        $groupedByTanggal = $jadwalList
            ->map(function (JadwalKuliah $jadwal) use ($presensiMap, $sekarang): array {
                $presensi = $presensiMap->get($jadwal->id);
                if ($presensi) {
                    $presensi->setRelation('jadwalKuliah', $jadwal);
                }

                return [
                    'jadwal' => $jadwal,
                    'presensi' => $presensi,
                    'status_waktu' => $jadwal->statusWaktu($sekarang),
                    'bisa_presensi' => ! $presensi && $jadwal->bisaPresensiSekarang($sekarang),
                ];
            })
            ->groupBy(fn (array $item): string => $item['jadwal']->tanggal->toDateString());

        return view('jadwal.index', [
            'mahasiswa' => $mahasiswa,
            'groupedByTanggal' => $groupedByTanggal,
            'mingguTersedia' => $mingguTersedia,
            'filters' => $validated,
        ]);
    }
}
