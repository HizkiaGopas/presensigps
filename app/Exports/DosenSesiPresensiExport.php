<?php

namespace App\Exports;

use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DosenSesiPresensiExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected Collection $rows,
        protected JadwalKuliah $jadwal,
    ) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'NIM',
            'Nama Mahasiswa',
            'Angkatan / Kelas',
            'Mata Kuliah',
            'Tanggal',
            'Jam Presensi',
            'Status',
            'Keterangan Keterlambatan',
        ];
    }

    /**
     * @param  array{mahasiswa: Karyawan, presensi: ?Presensi, izin: ?PengajuanIzin, status: string, terlambat_menit: int}  $row
     */
    public function map($row): array
    {
        $m = $row['mahasiswa'];
        $p = $row['presensi'];

        $statusTeks = match ($row['status']) {
            'hadir' => 'Hadir',
            'terlambat' => 'Terlambat',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'cuti' => 'Cuti',
            default => 'Belum Hadir',
        };

        $ket = $row['terlambat_menit'] > 0
            ? "Terlambat {$row['terlambat_menit']} menit"
            : ($row['izin'] ? ucfirst($row['izin']->jenis).': '.$row['izin']->keterangan : '-');

        return [
            $m->nik,
            $m->nama_lengkap,
            $m->labelAkademik(),
            $this->jadwal->mata_kuliah,
            $this->jadwal->tanggal->format('Y-m-d'),
            $p?->jam_in ? substr((string) $p->jam_in, 0, 5) : '-',
            $statusTeks,
            $ket,
        ];
    }
}
