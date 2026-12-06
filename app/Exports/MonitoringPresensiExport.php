<?php

namespace App\Exports;

use App\Models\JadwalKuliah;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MonitoringPresensiExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected Collection $data,
        protected string $tanggal,
        protected ?JadwalKuliah $jadwal = null,
    ) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'NIM',
            'Nama Mahasiswa',
            'Angkatan / Kelas',
            'Mata Kuliah',
            'Jam Presensi',
            'Status Kehadiran',
        ];
    }

    /**
     * @param  mixed  $row
     */
    public function map($row): array
    {
        $akademik = $row->label_akademik
            ?? (($row->cohort ?? null)
                ? ($row->kelas ? "{$row->cohort} - Kelas {$row->kelas}" : $row->cohort)
                : ($row->jabatan ?: '-'));

        $mk = $this->jadwal?->mata_kuliah
            ?? ($row->mata_kuliah ?? '-');

        $status = $row->status_teks
            ?? ($row->jam_in ? 'Hadir' : 'Belum Hadir');

        return [
            $row->nik,
            $row->nama_lengkap,
            $akademik,
            $mk,
            $row->jam_in ? substr((string) $row->jam_in, 0, 5) : '-',
            $status,
        ];
    }
}
