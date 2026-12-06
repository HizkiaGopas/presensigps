<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MahasiswaTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'nim',
            'nama_lengkap',
            'cohort',
            'kelas',
            'no_hp',
            'password',
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [
            ['3202601001', 'Contoh Mahasiswa Cohort 7A', 'Cohort-7', 'A', '081234567890', 'mahasiswa123'],
            ['3202501001', 'Contoh Mahasiswa Cohort 6B', 'Cohort-6', 'B', '081234567891', 'mahasiswa123'],
            ['3202401001', 'Contoh Mahasiswa Cohort 5 (Tanpa Kelas)', 'Cohort-5', '', '081234567892', ''],
        ];
    }
}
