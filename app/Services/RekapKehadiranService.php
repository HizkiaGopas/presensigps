<?php

namespace App\Services;

use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RekapKehadiranService
{
    /**
     * Susun daftar hadir seluruh mahasiswa pada satu sesi jadwal kuliah.
     *
     * @return array{
     *     rows: Collection<int, array{
     *         mahasiswa: Karyawan,
     *         presensi: ?Presensi,
     *         izin: ?PengajuanIzin,
     *         status: string,
     *         terlambat_menit: int
     *     }>,
     *     summary: array{
     *         total_mahasiswa: int,
     *         hadir_tepat: int,
     *         terlambat: int,
     *         total_hadir: int,
     *         izin_sakit: int,
     *         belum_hadir: int
     *     }
     * }
     */
    public function daftarHadirSesi(JadwalKuliah $jadwal): array
    {
        $mahasiswaList = $jadwal->mahasiswaKelasQuery()
            ->orderBy('nama_lengkap')
            ->get();

        $nims = $mahasiswaList->pluck('nik')->all();

        $presensiMap = Presensi::where('jadwal_kuliah_id', $jadwal->id)
            ->whereIn('nik', $nims)
            ->get()
            ->map(function (Presensi $item) use ($jadwal): Presensi {
                $item->setRelation('jadwalKuliah', $jadwal);

                return $item;
            })
            ->keyBy('nik');

        $tanggalStr = $jadwal->tanggal->toDateString();
        $izinMap = PengajuanIzin::whereIn('nik', $nims)
            ->where('status', 'disetujui')
            ->whereDate('tgl_mulai', '<=', $tanggalStr)
            ->whereDate('tgl_selesai', '>=', $tanggalStr)
            ->get()
            ->keyBy('nik');

        $hadirTepat = 0;
        $terlambat = 0;
        $izinSakit = 0;
        $belumHadir = 0;

        $rows = $mahasiswaList->map(function (Karyawan $mahasiswa) use (
            $presensiMap,
            $izinMap,
            &$hadirTepat,
            &$terlambat,
            &$izinSakit,
            &$belumHadir
        ): array {
            /** @var ?Presensi $presensi */
            $presensi = $presensiMap->get($mahasiswa->nik);
            /** @var ?PengajuanIzin $izin */
            $izin = $izinMap->get($mahasiswa->nik);

            if ($presensi && $presensi->jam_in) {
                if ($presensi->isTerlambat()) {
                    $status = 'terlambat';
                    $terlambat++;
                } else {
                    $status = 'hadir';
                    $hadirTepat++;
                }
            } elseif ($izin) {
                $status = $izin->jenis; // izin | sakit | cuti
                $izinSakit++;
            } else {
                $status = 'belum_hadir';
                $belumHadir++;
            }

            return [
                'mahasiswa' => $mahasiswa,
                'presensi' => $presensi,
                'izin' => $izin,
                'status' => $status,
                'terlambat_menit' => $presensi ? $presensi->terlambatMenit() : 0,
            ];
        });

        return [
            'rows' => $rows,
            'summary' => [
                'total_mahasiswa' => $mahasiswaList->count(),
                'hadir_tepat' => $hadirTepat,
                'terlambat' => $terlambat,
                'total_hadir' => $hadirTepat + $terlambat,
                'izin_sakit' => $izinSakit,
                'belum_hadir' => $belumHadir,
            ],
        ];
    }

    /**
     * Hitung rekapitulasi presensi bulanan per mahasiswa terhadap jadwal kuliah masing-masing.
     *
     * @return Collection<int, object>
     */
    public function rekapBulanan(
        int $bulan,
        int $tahun,
        ?string $cohort = null,
        ?string $kelas = null
    ): Collection {
        $mahasiswaList = Karyawan::query()
            ->filterCohortKelas($cohort, $kelas)
            ->orderBy('cohort')
            ->orderBy('kelas')
            ->orderBy('nama_lengkap')
            ->get();

        if ($mahasiswaList->isEmpty()) {
            return collect();
        }

        $nims = $mahasiswaList->pluck('nik')->all();

        $jadwalBulanIni = JadwalKuliah::query()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->when($cohort, fn ($q, string $c) => $q->where('cohort', $c))
            ->get();

        $presensiBulanIni = Presensi::with('jadwalKuliah')
            ->whereIn('nik', $nims)
            ->whereMonth('tgl_presensi', $bulan)
            ->whereYear('tgl_presensi', $tahun)
            ->whereNotNull('jam_in')
            ->get()
            ->groupBy('nik');

        $awalBulan = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $izinBulanIni = PengajuanIzin::query()
            ->whereIn('nik', $nims)
            ->where('status', 'disetujui')
            ->whereDate('tgl_mulai', '<=', $akhirBulan->toDateString())
            ->whereDate('tgl_selesai', '>=', $awalBulan->toDateString())
            ->get()
            ->groupBy('nik');

        return $mahasiswaList->map(function (Karyawan $mhs) use ($jadwalBulanIni, $presensiBulanIni, $izinBulanIni): object {
            $jadwalMhs = $mhs->cohort
                ? $jadwalBulanIni->filter(function (JadwalKuliah $j) use ($mhs): bool {
                    if ($j->cohort !== $mhs->cohort) {
                        return false;
                    }
                    if ($mhs->kelas) {
                        return $j->kelas === null || $j->kelas === $mhs->kelas;
                    }

                    return $j->kelas === null;
                })
                : collect();

            /** @var Collection<int, Presensi> $presensiMhs */
            $presensiMhs = $presensiBulanIni->get($mhs->nik, collect());
            /** @var Collection<int, PengajuanIzin> $izinMhs */
            $izinMhs = $izinBulanIni->get($mhs->nik, collect());

            $jumlahHadir = $presensiMhs->count();
            $jumlahTerlambat = $presensiMhs->filter(fn (Presensi $p): bool => $p->isTerlambat())->count();
            $jumlahTepatWaktu = max(0, $jumlahHadir - $jumlahTerlambat);

            $hadirJadwalIds = $presensiMhs->pluck('jadwal_kuliah_id')->filter()->all();
            $sesiIzin = 0;

            if ($jadwalMhs->isNotEmpty() && $izinMhs->isNotEmpty()) {
                foreach ($jadwalMhs as $sesi) {
                    if (in_array($sesi->id, $hadirJadwalIds, true)) {
                        continue;
                    }
                    $tglSesi = $sesi->tanggal->toDateString();
                    $adaIzin = $izinMhs->contains(fn (PengajuanIzin $iz): bool => $iz->tgl_mulai->toDateString() <= $tglSesi
                        && $iz->tgl_selesai->toDateString() >= $tglSesi);
                    if ($adaIzin) {
                        $sesiIzin++;
                    }
                }
            }

            $totalSesi = $jadwalMhs->count();
            $tidakHadir = max(0, $totalSesi - $jumlahHadir - $sesiIzin);

            return (object) [
                'nik' => $mhs->nik,
                'nama_lengkap' => $mhs->nama_lengkap,
                'jabatan' => $mhs->jabatan,
                'cohort' => $mhs->cohort,
                'kelas' => $mhs->kelas,
                'label_akademik' => $mhs->labelAkademik(),
                'total_sesi' => $totalSesi,
                'jumlah_hadir' => $jumlahHadir,
                'jumlah_tepat_waktu' => $jumlahTepatWaktu,
                'jumlah_terlambat' => $jumlahTerlambat,
                'jumlah_izin' => $sesiIzin,
                'jumlah_tidak_hadir' => $tidakHadir,
            ];
        });
    }
}
