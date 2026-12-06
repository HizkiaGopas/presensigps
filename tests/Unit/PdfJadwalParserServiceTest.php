<?php

namespace Tests\Unit;

use App\Models\Dosen;
use App\Services\PdfJadwalParserService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfJadwalParserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_parses_multi_cohort_coordinates_deduplicates_sheets_and_ignores_non_regular_blocks(): void
    {
        $dosenAulia = Dosen::create([
            'nidn_nip' => '0011223344',
            'nama_lengkap' => 'Dr. Ir. Aulia Khamas',
            'gelar_atau_jabatan' => 'Penata III/d',
            'alias_pdf' => 'Aulia Khamas',
            'password' => 'password123',
        ]);

        $dosenAntok = Dosen::create([
            'nidn_nip' => '0011223345',
            'nama_lengkap' => 'Lettu Czi Antok',
            'alias_pdf' => 'Antok',
            'password' => 'password123',
        ]);

        $pages = [
            // Halaman 1: Cohort-7 Kelas A & B, Cohort-6 Kelas A, Cohort-5 (Gabungan), Cohort-4 (Gabungan)
            [
                ['x' => 30.0, 'y' => 580.0, 'text' => 'Rencana Jadwal Mapping Informatika 2026_2027-1.xlsx'],
                ['x' => 760.0, 'y' => 580.0, 'text' => '#MINGGU KE-9'],

                // Header kolom
                ['x' => 35.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 55.0, 'y' => 528.0, 'text' => 'KELAS A'],
                ['x' => 155.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 175.0, 'y' => 528.0, 'text' => 'KELAS B'],
                ['x' => 280.0, 'y' => 540.0, 'text' => 'Cohort-6 : 12 MK - 22 SKS'],
                ['x' => 300.0, 'y' => 528.0, 'text' => 'KELAS A'],
                ['x' => 420.0, 'y' => 540.0, 'text' => 'Cohort-5 : 10 MK - 20 SKS'],
                ['x' => 560.0, 'y' => 540.0, 'text' => 'Cohort-4 : 2 MK - 10SKS'],

                // Senin 30 Nov 2026
                ['x' => 100.0, 'y' => 505.0, 'text' => 'Senin - 30 November 2026'],
                ['x' => 25.0, 'y' => 480.0, 'text' => '08.00 - 09.40'],
                ['x' => 145.0, 'y' => 480.0, 'text' => '08.00 -'],
                ['x' => 145.0, 'y' => 468.0, 'text' => '09.40'],
                ['x' => 180.0, 'y' => 480.0, 'text' => '9. Pengantar Teknologi Informasi Militer Teori B - Kolonel Laut (KH) Dr. Hondor'],

                // Agenda khusus harus diabaikan
                ['x' => 300.0, 'y' => 480.0, 'text' => 'Diskusi Umum FTTP Unhan RI di Hotel Harris Cibinong'],
                ['x' => 560.0, 'y' => 480.0, 'text' => 'PERSIAPAN SIDANG SEMPRO SKRIPSI'],

                // Ishoma
                ['x' => 100.0, 'y' => 440.0, 'text' => 'Ishoma'],

                // Selasa 01 Des 2026
                ['x' => 100.0, 'y' => 410.0, 'text' => 'Selasa, 01 Desember 2026'],
                ['x' => 25.0, 'y' => 385.0, 'text' => '08.00 - 09.40'],
                ['x' => 60.0, 'y' => 385.0, 'text' => '9. Matematika Diskrit A - Penata III/c Dananjaya'],
                ['x' => 145.0, 'y' => 385.0, 'text' => '13.20 - 15.00'],
                ['x' => 180.0, 'y' => 385.0, 'text' => '9. Dasar - Dasar Pemrograman Teori B - Penata III/d Dr. Ir. Aulia Khamas'],
                ['x' => 415.0, 'y' => 385.0, 'text' => '08.00 - 09.40'],
                ['x' => 450.0, 'y' => 385.0, 'text' => '9. Metodologi Penelitian - Penata III/d Dr. Ir. Aulia Khamas'],

                // Pembersihan
                ['x' => 100.0, 'y' => 350.0, 'text' => '17.00 - 18.45'],
                ['x' => 200.0, 'y' => 350.0, 'text' => "Pembersihan, Persiapan Ibadah Maghrib, Ibadah Maghrib, Makan Malam, Ibadah Isya'"],

                // Banner Kamis di paling bawah halaman 1 (slotnya ada di halaman 2)
                ['x' => 100.0, 'y' => 120.0, 'text' => 'Kamis, 03 Desember 2026'],
            ],
            // Halaman 2: lanjutan sheet yang sama (harus mewarisi tanggal Kamis 2026-12-03)
            [
                ['x' => 35.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 55.0, 'y' => 528.0, 'text' => 'KELAS A'],
                ['x' => 155.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 175.0, 'y' => 528.0, 'text' => 'KELAS B'],
                ['x' => 280.0, 'y' => 540.0, 'text' => 'Cohort-6 : 12 MK - 22 SKS'],
                ['x' => 300.0, 'y' => 528.0, 'text' => 'KELAS A'],
                ['x' => 420.0, 'y' => 540.0, 'text' => 'Cohort-5 : 10 MK - 20 SKS'],
                ['x' => 560.0, 'y' => 540.0, 'text' => 'Cohort-4 : 2 MK - 10SKS'],

                ['x' => 270.0, 'y' => 490.0, 'text' => '08.00 - 09.40'],
                ['x' => 305.0, 'y' => 490.0, 'text' => '8. Pemrograman Berorientasi Objek Teori A - Penata III/d Dr. Ir. Aulia Khamas & Lettu Czi Antok'],
            ],
            // Halaman 3: Sheet khusus Cohort-7 yang mengulang jadwal Selasa (harus terdeduplikasi)
            [
                ['x' => 35.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 55.0, 'y' => 528.0, 'text' => 'KELAS A'],
                ['x' => 235.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 255.0, 'y' => 528.0, 'text' => 'KELAS B'],

                ['x' => 100.0, 'y' => 505.0, 'text' => 'Selasa, 01 Desember 2026'],
                ['x' => 25.0, 'y' => 480.0, 'text' => '08.00 - 09.40'],
                ['x' => 60.0, 'y' => 480.0, 'text' => '9. Matematika Diskrit A - Penata III/c Dananjaya'],
            ],
        ];

        $parser = new PdfJadwalParserService;
        $hasil = $parser->parsePages($pages, [$dosenAulia, $dosenAntok]);

        $this->assertSame(9, $hasil['meta']['minggu_ke']);
        $this->assertSame('2026/2027', $hasil['meta']['tahun_akademik']);
        $this->assertCount(5, $hasil['items']); // Terdeduplikasi dari 6 jadi 5

        // Verifikasi Senin Cohort-7 B (wrapped time 08.00 - / 09.40)
        $senin7B = collect($hasil['items'])->firstWhere('mata_kuliah', 'Pengantar Teknologi Informasi Militer Teori B');
        $this->assertNotNull($senin7B);
        $this->assertSame('2026-11-30', $senin7B['tanggal']);
        $this->assertSame('Cohort-7', $senin7B['cohort']);
        $this->assertSame('B', $senin7B['kelas']);
        $this->assertSame('08:00:00', $senin7B['jam_mulai']);
        $this->assertSame('09:40:00', $senin7B['jam_selesai']);
        $this->assertSame(9, $senin7B['pertemuan_ke']);

        // Verifikasi mata kuliah dengan tanda '-' ("Dasar - Dasar Pemrograman Teori B") tidak terpotong
        $selasa7B = collect($hasil['items'])->firstWhere('mata_kuliah', 'Dasar - Dasar Pemrograman Teori B');
        $this->assertNotNull($selasa7B);
        $this->assertSame('Penata III/d Dr. Ir. Aulia Khamas', $selasa7B['dosen_pengampu']);
        $this->assertSame([$dosenAulia->id], $selasa7B['dosen_ids']);

        // Verifikasi Cohort-5 tanpa kelas (kelas === null)
        $cohort5 = collect($hasil['items'])->firstWhere('cohort', 'Cohort-5');
        $this->assertNotNull($cohort5);
        $this->assertNull($cohort5['kelas']);
        $this->assertSame('Metodologi Penelitian', $cohort5['mata_kuliah']);

        // Verifikasi page-break date carry-forward ke halaman 2 + team-teaching match
        $kamis6A = collect($hasil['items'])->firstWhere('tanggal', '2026-12-03');
        $this->assertNotNull($kamis6A);
        $this->assertSame('Cohort-6', $kamis6A['cohort']);
        $this->assertSame('A', $kamis6A['kelas']);
        $this->assertEqualsCanonicalizing([$dosenAulia->id, $dosenAntok->id], $kamis6A['dosen_ids']);
    }

    public function test_parse_file_extracts_from_real_generated_pdf_binary(): void
    {
        $html = <<<'HTML'
<!doctype html>
<html>
<head><meta charset="utf-8"><style>
body { font-family: Helvetica, sans-serif; font-size: 9px; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid #333; padding: 4px; vertical-align: top; }
</style></head>
<body>
<div>Rencana Jadwal Mapping Informatika 2026_2027-1.xlsx &nbsp;&nbsp;&nbsp; #MINGGU KE-9</div>
<table>
    <tr>
        <th colspan="2">Cohort-7 : 10 MK - 19 SKS<br>KELAS A</th>
        <th colspan="2">Cohort-5 : 10 MK - 20 SKS</th>
    </tr>
    <tr>
        <td colspan="4">Senin - 30 November 2026</td>
    </tr>
    <tr>
        <td style="width: 12%;">08.00 - 09.40</td>
        <td style="width: 38%;">9. Matematika Diskrit A - Penata III/c Dananjaya</td>
        <td style="width: 12%;">10.00 - 11.40</td>
        <td style="width: 38%;">9. Sistem Terdistribusi - Lettu Cpl Rochedi</td>
    </tr>
</table>
</body>
</html>
HTML;

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jadwal_uji_'.uniqid().'.pdf';
        Pdf::loadHTML($html)->setPaper('a4', 'landscape')->save($tmpPath);

        try {
            $parser = new PdfJadwalParserService;
            $hasil = $parser->parseFile($tmpPath);

            $this->assertSame(9, $hasil['meta']['minggu_ke']);
            $this->assertSame('2026/2027', $hasil['meta']['tahun_akademik']);
            $this->assertCount(2, $hasil['items']);

            $item7A = collect($hasil['items'])->firstWhere('cohort', 'Cohort-7');
            $this->assertNotNull($item7A);
            $this->assertSame('A', $item7A['kelas']);
            $this->assertSame('Matematika Diskrit A', $item7A['mata_kuliah']);
            $this->assertSame('08:00:00', $item7A['jam_mulai']);

            $item5 = collect($hasil['items'])->firstWhere('cohort', 'Cohort-5');
            $this->assertNotNull($item5);
            $this->assertNull($item5['kelas']);
            $this->assertSame('Sistem Terdistribusi', $item5['mata_kuliah']);
        } finally {
            @unlink($tmpPath);
        }
    }
}
