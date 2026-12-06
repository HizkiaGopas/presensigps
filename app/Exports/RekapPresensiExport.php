<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RekapPresensiExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected Collection $rekap,
        protected int $bulan,
        protected int $tahun,
    ) {}

    public function collection(): Collection
    {
        return $this->rekap;
    }

    public function headings(): array
    {
        return [
            'NIM',
            'Nama Mahasiswa',
            'Angkatan / Kelas',
            'Total Sesi Jadwal',
            'Hadir (Sesi)',
            'Tepat Waktu',
            'Terlambat (> 15 Menit)',
            'Izin / Sakit',
            'Belum / Tidak Hadir',
        ];
    }

    /**
     * @param  mixed  $row
     */
    public function map($row): array
    {
        return [
            $row->nik,
            $row->nama_lengkap,
            $row->label_akademik ?: '-',
            (int) ($row->total_sesi ?? 0),
            (int) $row->jumlah_hadir,
            (int) ($row->jumlah_tepat_waktu ?? $row->jumlah_hadir),
            (int) $row->jumlah_terlambat,
            (int) ($row->jumlah_izin ?? 0),
            (int) ($row->jumlah_tidak_hadir ?? 0),
        ];
    }
}
