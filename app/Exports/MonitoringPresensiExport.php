<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MonitoringPresensiExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    protected Collection $data;

    protected string $tanggal;

    public function __construct(Collection $data, string $tanggal)
    {
        $this->data = $data;
        $this->tanggal = $tanggal;
    }

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'NIK',
            'Nama Karyawan',
            'Jabatan',
            'Jam Masuk',
            'Jam Pulang',
            'Status Kehadiran',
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
            $row->jam_in ? substr($row->jam_in, 0, 5) : '-',
            $row->jam_out ? substr($row->jam_out, 0, 5) : '-',
            $row->jam_in ? 'Hadir' : 'Belum Hadir',
        ];
    }
}
