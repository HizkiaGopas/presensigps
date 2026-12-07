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
            [
                ['x' => 30.0, 'y' => 580.0, 'text' => 'Rencana Jadwal Mapping Informatika 2026_2027-1.xlsx'],
                ['x' => 760.0, 'y' => 580.0, 'text' => '#MINGGU KE-9'],
                ['x' => 35.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 55.0, 'y' => 528.0, 'text' => 'KELAS A'],
                ['x' => 155.0, 'y' => 540.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 175.0, 'y' => 528.0, 'text' => 'KELAS B'],
                ['x' => 280.0, 'y' => 540.0, 'text' => 'Cohort-6 : 12 MK - 22 SKS'],
                ['x' => 300.0, 'y' => 528.0, 'text' => 'KELAS A'],
                ['x' => 420.0, 'y' => 540.0, 'text' => 'Cohort-5 : 10 MK - 20 SKS'],
                ['x' => 560.0, 'y' => 540.0, 'text' => 'Cohort-4 : 2 MK - 10SKS'],
                ['x' => 100.0, 'y' => 505.0, 'text' => 'Senin - 30 November 2026'],
                ['x' => 25.0, 'y' => 480.0, 'text' => '08.00 - 09.40'],
                ['x' => 145.0, 'y' => 480.0, 'text' => '08.00 -'],
                ['x' => 145.0, 'y' => 468.0, 'text' => '09.40'],
                ['x' => 180.0, 'y' => 480.0, 'text' => '9. Pengantar Teknologi Informasi Militer Teori B - Kolonel Laut (KH) Dr. Hondor'],
                ['x' => 300.0, 'y' => 480.0, 'text' => 'Diskusi Umum FTTP Unhan RI di Hotel Harris Cibinong'],
                ['x' => 560.0, 'y' => 480.0, 'text' => 'PERSIAPAN SIDANG SEMPRO SKRIPSI'],
                ['x' => 100.0, 'y' => 440.0, 'text' => 'Ishoma'],
                ['x' => 100.0, 'y' => 410.0, 'text' => 'Selasa, 01 Desember 2026'],
                ['x' => 25.0, 'y' => 385.0, 'text' => '08.00 - 09.40'],
                ['x' => 60.0, 'y' => 385.0, 'text' => '9. Matematika Diskrit A - Penata III/c Dananjaya'],
                ['x' => 145.0, 'y' => 385.0, 'text' => '13.20 - 15.00'],
                ['x' => 180.0, 'y' => 385.0, 'text' => '9. Dasar - Dasar Pemrograman Teori B - Penata III/d Dr. Ir. Aulia Khamas'],
                ['x' => 415.0, 'y' => 385.0, 'text' => '08.00 - 09.40'],
                ['x' => 450.0, 'y' => 385.0, 'text' => '9. Metodologi Penelitian - Penata III/d Dr. Ir. Aulia Khamas'],
                ['x' => 100.0, 'y' => 350.0, 'text' => '17.00 - 18.45'],
                ['x' => 200.0, 'y' => 350.0, 'text' => "Pembersihan, Persiapan Ibadah Maghrib, Ibadah Maghrib, Makan Malam, Ibadah Isya'"],
                ['x' => 100.0, 'y' => 120.0, 'text' => 'Kamis, 03 Desember 2026'],
            ],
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
        $this->assertCount(5, $hasil['items']);

        $senin7B = collect($hasil['items'])->firstWhere('mata_kuliah', 'Pengantar Teknologi Informasi Militer Teori B');
        $this->assertNotNull($senin7B);
        $this->assertSame('2026-11-30', $senin7B['tanggal']);
        $this->assertSame('Cohort-7', $senin7B['cohort']);
        $this->assertSame('B', $senin7B['kelas']);
        $this->assertSame('08:00:00', $senin7B['jam_mulai']);
        $this->assertSame('09:40:00', $senin7B['jam_selesai']);
        $this->assertSame(9, $senin7B['pertemuan_ke']);

        $selasa7B = collect($hasil['items'])->firstWhere('mata_kuliah', 'Dasar - Dasar Pemrograman Teori B');
        $this->assertNotNull($selasa7B);
        $this->assertSame('Penata III/d Dr. Ir. Aulia Khamas', $selasa7B['dosen_pengampu']);
        $this->assertSame([$dosenAulia->id], $selasa7B['dosen_ids']);

        $cohort5 = collect($hasil['items'])->firstWhere('cohort', 'Cohort-5');
        $this->assertNotNull($cohort5);
        $this->assertNull($cohort5['kelas']);
        $this->assertSame('Metodologi Penelitian', $cohort5['mata_kuliah']);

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

    public function test_handles_split_headers_non_alphabetical_classes_time_variations_and_smart_dedup(): void
    {
        $pages = [
            [
                ['x' => 30.0, 'y' => 600.0, 'text' => 'Rencana Jadwal Mapping Informatika 2026_2027-1.xlsx'],
                ['x' => 700.0, 'y' => 600.0, 'text' => '#MINGGU KE-9'],
                ['x' => 50.0, 'y' => 560.0, 'text' => 'Cohort'],
                ['x' => 82.0, 'y' => 561.0, 'text' => '-7: 10 MK-19 SKS'],
                ['x' => 55.0, 'y' => 545.0, 'text' => 'KELAS A'],
                ['x' => 195.0, 'y' => 545.0, 'text' => 'KELAS C'],
                ['x' => 335.0, 'y' => 545.0, 'text' => 'KELAS D'],
                ['x' => 475.0, 'y' => 545.0, 'text' => 'KELAS B'],
                ['x' => 610.0, 'y' => 560.0, 'text' => 'Cohort'],
                ['x' => 642.0, 'y' => 559.0, 'text' => '-5: 10 MK-20 SKS'],
                ['x' => 80.0, 'y' => 515.0, 'text' => 'Senin - 30'],
                ['x' => 135.0, 'y' => 513.5, 'text' => 'November'],
                ['x' => 195.0, 'y' => 517.0, 'text' => '2026'],
                ['x' => 25.0, 'y' => 480.0, 'text' => '08.00-09.40'],
                ['x' => 55.0, 'y' => 480.0, 'text' => 'Kalkulus | A'],
                ['x' => 165.0, 'y' => 480.0, 'text' => '10.00--'],
                ['x' => 165.0, 'y' => 468.0, 'text' => '11.40'],
                ['x' => 195.0, 'y' => 480.0, 'text' => '10. Kewarganegaraan C Marsda TNI Purn. Prof. Dr. Ir. Asep Adang'],
                ['x' => 305.0, 'y' => 480.0, 'text' => '13.2015.20'],
                ['x' => 335.0, 'y' => 480.0, 'text' => '9. Matematika Diskrit D. Kolonel Inf Adam'],
                ['x' => 445.0, 'y' => 480.0, 'text' => '08.00 - 09.40'],
                ['x' => 475.0, 'y' => 480.0, 'text' => '8. Basis Data B PPPK Gol. X Eryan'],
                ['x' => 580.0, 'y' => 480.0, 'text' => '13.20 - 15.00'],
                ['x' => 610.0, 'y' => 480.0, 'text' => 'Sistem Terdistribusi Lettu Cpl Rochedi'],
                ['x' => 210.0, 'y' => 366.0, 'text' => '2026'],
                ['x' => 80.0, 'y' => 363.0, 'text' => 'Rabu, 02 Desember'],
                ['x' => 25.0, 'y' => 330.0, 'text' => '10.00 - 11.40'],
                ['x' => 55.0, 'y' => 330.0, 'text' => '9. Dasar - Dasar Pemrograman Teori A Dr. Ir. Aulia Khamas'],
            ],
            [
                ['x' => 50.0, 'y' => 560.0, 'text' => 'Cohort-7 : 10 MK - 19 SKS'],
                ['x' => 55.0, 'y' => 545.0, 'text' => 'KELAS A'],
                ['x' => 80.0, 'y' => 515.0, 'text' => 'Senin, 30 November 2026'],
                ['x' => 25.0, 'y' => 480.0, 'text' => '08.00 - 09.40'],
                ['x' => 55.0, 'y' => 480.0, 'text' => '9. Kalkulus | A. Penata III/c Nadiza'],
            ],
        ];

        $parser = new PdfJadwalParserService;
        $hasil = $parser->parsePages($pages);

        $this->assertCount(6, $hasil['items']);

        $kalkulus = collect($hasil['items'])->firstWhere('mata_kuliah', 'Kalkulus I A');
        $this->assertNotNull($kalkulus);
        $this->assertSame('2026-11-30', $kalkulus['tanggal']);
        $this->assertSame('08:00:00', $kalkulus['jam_mulai']);
        $this->assertSame('09:40:00', $kalkulus['jam_selesai']);
        $this->assertSame(9, $kalkulus['pertemuan_ke']);
        $this->assertSame('Penata III/c Nadiza', $kalkulus['dosen_pengampu']);

        $kewarganegaraanC = collect($hasil['items'])->firstWhere('mata_kuliah', 'Kewarganegaraan C');
        $this->assertNotNull($kewarganegaraanC);
        $this->assertSame('C', $kewarganegaraanC['kelas']);
        $this->assertSame('10:00:00', $kewarganegaraanC['jam_mulai']);
        $this->assertSame('11:40:00', $kewarganegaraanC['jam_selesai']);
        $this->assertSame(10, $kewarganegaraanC['pertemuan_ke']);
        $this->assertSame('Marsda TNI Purn. Prof. Dr. Ir. Asep Adang', $kewarganegaraanC['dosen_pengampu']);

        $diskritD = collect($hasil['items'])->firstWhere('mata_kuliah', 'Matematika Diskrit D');
        $this->assertNotNull($diskritD);
        $this->assertSame('D', $diskritD['kelas']);
        $this->assertSame('13:20:00', $diskritD['jam_mulai']);
        $this->assertSame('15:20:00', $diskritD['jam_selesai']);
        $this->assertSame('Kolonel Inf Adam', $diskritD['dosen_pengampu']);

        $basisB = collect($hasil['items'])->firstWhere('mata_kuliah', 'Basis Data B');
        $this->assertNotNull($basisB);
        $this->assertSame('B', $basisB['kelas']);
        $this->assertSame('PPPK Gol. X Eryan', $basisB['dosen_pengampu']);

        $terdistribusi = collect($hasil['items'])->firstWhere('cohort', 'Cohort-5');
        $this->assertNotNull($terdistribusi);
        $this->assertNull($terdistribusi['kelas']);
        $this->assertNull($terdistribusi['pertemuan_ke']);
        $this->assertSame('Sistem Terdistribusi', $terdistribusi['mata_kuliah']);
        $this->assertSame('Lettu Cpl Rochedi', $terdistribusi['dosen_pengampu']);

        $rabuAulia = collect($hasil['items'])->firstWhere('tanggal', '2026-12-02');
        $this->assertNotNull($rabuAulia);
        $this->assertSame('Dasar - Dasar Pemrograman Teori A', $rabuAulia['mata_kuliah']);
        $this->assertSame('Dr. Ir. Aulia Khamas', $rabuAulia['dosen_pengampu']);
    }

    public function test_parses_real_jadwal_minggu_9_pdf_fixture_accurately(): void
    {
        $fixturePath = base_path('tests/Fixtures/jadwal_minggu_9.pdf');
        $this->assertFileExists($fixturePath);

        $dosenHondor = Dosen::create([
            'nidn_nip' => '1980010101',
            'nama_lengkap' => 'Dr. Hondor',
            'alias_pdf' => 'Hondor',
            'password' => 'password123',
        ]);

        $dosenRochedi = Dosen::create([
            'nidn_nip' => '1980010102',
            'nama_lengkap' => 'Lettu Cpl Rochedi',
            'alias_pdf' => 'Rochedi',
            'password' => 'password123',
        ]);

        $dosenAdam = Dosen::create([
            'nidn_nip' => '1980010103',
            'nama_lengkap' => 'Kolonel Inf Adam',
            'alias_pdf' => 'Adam',
            'password' => 'password123',
        ]);

        $parser = new PdfJadwalParserService;
        $hasil = $parser->parseFile($fixturePath, [$dosenHondor, $dosenRochedi, $dosenAdam]);

        $this->assertSame(9, $hasil['meta']['minggu_ke']);
        $this->assertSame('2026/2027', $hasil['meta']['tahun_akademik']);
        $this->assertSame(10, $hasil['meta']['jumlah_halaman']);
        $this->assertSame(89, $hasil['meta']['jumlah_terbaca']);
        $this->assertSame([], $hasil['warnings']);

        $items = collect($hasil['items']);

        $this->assertEquals(
            ['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'],
            $items->pluck('tanggal')->unique()->sort()->values()->all()
        );

        $this->assertTrue($items->every(fn (array $item): bool => $item['pertemuan_ke'] !== null && ! empty($item['dosen_pengampu'])));
        $this->assertNull($items->first(fn (array $item): bool => str_contains(mb_strtolower($item['mata_kuliah']), 'ishoma')));
        $this->assertNull($items->first(fn (array $item): bool => str_contains(mb_strtolower($item['mata_kuliah']), 'maghrib')));
        $this->assertNull($items->first(fn (array $item): bool => str_contains(mb_strtolower($item['mata_kuliah']), 'diskusi umum')));

        $senin7C = $items->first(fn (array $i): bool => $i['tanggal'] === '2026-11-30' && $i['cohort'] === 'Cohort-7' && $i['kelas'] === 'C' && $i['jam_mulai'] === '08:00:00');
        $this->assertNotNull($senin7C);
        $this->assertSame('Pengantar Teknologi Informasi Militer Teori C', $senin7C['mata_kuliah']);
        $this->assertSame([$dosenHondor->id], $senin7C['dosen_ids']);

        $kamis5 = $items->first(fn (array $i): bool => $i['tanggal'] === '2026-12-03' && $i['cohort'] === 'Cohort-5');
        $this->assertNotNull($kamis5);
        $this->assertNull($kamis5['kelas']);
        $this->assertSame('Network Centric Warfare & Tactical Data Link Systems Pemodelan', $kamis5['mata_kuliah']);
        $this->assertSame([$dosenRochedi->id], $kamis5['dosen_ids']);

        $jumat7D = $items->first(fn (array $i): bool => $i['tanggal'] === '2026-12-04' && $i['cohort'] === 'Cohort-7' && $i['kelas'] === 'D');
        $this->assertNotNull($jumat7D);
        $this->assertSame('Dasar - Dasar Filsafat Ilmu Pertahanan D', $jumat7D['mata_kuliah']);
        $this->assertSame([$dosenAdam->id], $jumat7D['dosen_ids']);
    }
}
