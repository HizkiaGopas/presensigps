<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RekapPresensiExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    protected Collection $rekap;

    protected int $bulan;

    protected int $tahun;

    public function __construct(Collection $rekap, int $bulan, int $tahun)
    {
        $this->rekap = $rekap;
        $this->bulan = $bulan;
        $this->tahun = $tahun;
    }

    public function collection(): Collection
    {
        return $this->rekap;
    }

    public function headings(): array
    {
        return [
            'NIK',
            'Nama Karyawan',
            'Jabatan',
            'Jumlah Hadir (Hari)',
            'Jumlah Terlambat (> 08:30)',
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
            $row->jabatan ?: '-',
            (int) $row->jumlah_hadir,
            (int) $row->jumlah_terlambat,
        ];
    }
}
