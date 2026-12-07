<?php

namespace Tests\Unit;

use App\Models\Dosen;
use App\Services\ExcelJadwalParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class ExcelJadwalParserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_parses_excel_with_merged_cells_non_alphabetical_classes_and_cross_sheet_dedup(): void
    {
        $dosenDananjaya = Dosen::create([
            'nidn_nip' => '0099887701',
            'nama_lengkap' => 'Dananjaya',
            'gelar_atau_jabatan' => 'Penata III/c',
            'alias_pdf' => 'Dananjaya',
            'password' => 'password123',
        ]);

        $dosenRochedi = Dosen::create([
            'nidn_nip' => '0099887702',
            'nama_lengkap' => 'Lettu Cpl Rochedi',
            'alias_pdf' => 'Rochedi',
            'password' => 'password123',
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Mapping');
        $sheet1->getHeaderFooter()->setOddHeader('Rencana Jadwal Mapping Informatika 2026_2027-1.xlsx #MINGGU KE-9');

        $sheet1->setCellValue('A1', 'Cohort-7 : 10 MK - 19 SKS');
        $sheet1->mergeCells('A1:F1');
        $sheet1->setCellValue('G1', 'Cohort-5 : 10 MK - 20 SKS');
        $sheet1->mergeCells('G1:H1');

        $sheet1->setCellValue('A2', 'KELAS A');
        $sheet1->mergeCells('A2:B2');
        $sheet1->setCellValue('C2', 'KELAS C');
        $sheet1->mergeCells('C2:D2');
        $sheet1->setCellValue('E2', 'KELAS B');
        $sheet1->mergeCells('E2:F2');

        $sheet1->setCellValue('A3', 'Senin - 30 November 2026');
        $sheet1->mergeCells('A3:H3');

        $sheet1->setCellValue('A4', '08.00 -');
        $sheet1->setCellValue('A5', '09.40');
        $sheet1->setCellValue('B4', 'Matematika Diskrit A');
        $sheet1->mergeCells('B4:B5');

        $sheet1->setCellValue('C4', '10.00--');
        $sheet1->setCellValue('C5', '11.40');
        $sheet1->setCellValue('D4', '9. Kalkulus | C. Penata III/c Nadiza');
        $sheet1->mergeCells('D4:D5');

        $sheet1->setCellValue('E4', '13.2015.20');
        $sheet1->setCellValue('F4', '9. Kriptografi B Dr. Jonson');

        $sheet1->setCellValue('G4', '08.00 - 09.40');
        $sheet1->setCellValue('H4', '9. Sistem Terdistribusi - Lettu Cpl Rochedi');

        $sheet1->setCellValue('A6', 'Ishoma');
        $sheet1->mergeCells('A6:H6');

        $sheet1->setCellValue('A7', 'Selasa, 01 Desember 2026');
        $sheet1->mergeCells('A7:H7');
        $sheet1->setCellValue('A8', '08.00 - 09.40');
        $sheet1->setCellValue('B8', '9. Basis Data Teori A - PPPK Gol. X Ajeng');

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Cohort-7');

        $sheet2->setCellValue('A1', 'Cohort-7 : 10 MK - 19 SKS');
        $sheet2->mergeCells('A1:B1');
        $sheet2->setCellValue('A2', 'KELAS A');
        $sheet2->mergeCells('A2:B2');
        $sheet2->setCellValue('A3', 'Senin, 30 November 2026');
        $sheet2->mergeCells('A3:B3');
        $sheet2->setCellValue('A4', '08.00 - 09.40');
        $sheet2->setCellValue('B4', '9. Matematika Diskrit A - Penata III/c Dananjaya');

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jadwal_uji_excel_'.uniqid().'.xlsx';
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($tmpPath);
        $spreadsheet->disconnectWorksheets();
        unset($sheet1, $sheet2, $spreadsheet, $writer);
        gc_collect_cycles();

        try {
            $parser = new ExcelJadwalParserService;
            $hasil = $parser->parseFile($tmpPath, [$dosenDananjaya, $dosenRochedi]);

            $this->assertSame(9, $hasil['meta']['minggu_ke']);
            $this->assertSame('2026/2027', $hasil['meta']['tahun_akademik']);
            $this->assertSame(2, $hasil['meta']['jumlah_halaman']);
            $this->assertCount(5, $hasil['items']);

            $diskritA = collect($hasil['items'])->firstWhere('mata_kuliah', 'Matematika Diskrit A');
            $this->assertNotNull($diskritA);
            $this->assertSame('2026-11-30', $diskritA['tanggal']);
            $this->assertSame('Cohort-7', $diskritA['cohort']);
            $this->assertSame('A', $diskritA['kelas']);
            $this->assertSame(9, $diskritA['pertemuan_ke']);
            $this->assertSame('Penata III/c Dananjaya', $diskritA['dosen_pengampu']);
            $this->assertSame([$dosenDananjaya->id], $diskritA['dosen_ids']);

            $kalkulusC = collect($hasil['items'])->firstWhere('mata_kuliah', 'Kalkulus I C');
            $this->assertNotNull($kalkulusC);
            $this->assertSame('C', $kalkulusC['kelas']);
            $this->assertSame('10:00:00', $kalkulusC['jam_mulai']);
            $this->assertSame('11:40:00', $kalkulusC['jam_selesai']);
            $this->assertSame('Penata III/c Nadiza', $kalkulusC['dosen_pengampu']);

            $kriptografiB = collect($hasil['items'])->firstWhere('mata_kuliah', 'Kriptografi B');
            $this->assertNotNull($kriptografiB);
            $this->assertSame('B', $kriptografiB['kelas']);
            $this->assertSame('13:20:00', $kriptografiB['jam_mulai']);
            $this->assertSame('15:20:00', $kriptografiB['jam_selesai']);
            $this->assertSame('Dr. Jonson', $kriptografiB['dosen_pengampu']);

            $cohort5 = collect($hasil['items'])->firstWhere('cohort', 'Cohort-5');
            $this->assertNotNull($cohort5);
            $this->assertNull($cohort5['kelas']);
            $this->assertSame([$dosenRochedi->id], $cohort5['dosen_ids']);

            $selasa7A = collect($hasil['items'])->firstWhere('tanggal', '2026-12-01');
            $this->assertNotNull($selasa7A);
            $this->assertSame('Basis Data Teori A', $selasa7A['mata_kuliah']);
        } finally {
            @unlink($tmpPath);
        }
    }
}
