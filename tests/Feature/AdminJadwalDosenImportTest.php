<?php

namespace Tests\Feature;

use App\Exports\MahasiswaTemplateExport;
use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class AdminJadwalDosenImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_dosen_accounts(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->post(route('admin.dosen.store'), [
                'nidn_nip' => '198501012010011001',
                'nama_lengkap' => 'Dr. Ir. Aulia Khamas',
                'gelar_atau_jabatan' => 'Penata III/d',
                'alias_pdf' => 'Aulia Khamas',
                'email' => 'aulia@unhan.ac.id',
                'no_hp' => '08123456789',
                'password' => 'dosenrahasia123',
                'password_confirmation' => 'dosenrahasia123',
            ])
            ->assertRedirect(route('admin.dosen.index'))
            ->assertSessionHas('success');

        $dosen = Dosen::where('nidn_nip', '198501012010011001')->firstOrFail();
        $this->assertTrue(Hash::check('dosenrahasia123', $dosen->password));

        $this->actingAs($admin, 'web')
            ->put(route('admin.dosen.update', $dosen), [
                'nidn_nip' => '198501012010011001',
                'nama_lengkap' => 'Dr. Ir. Aulia Khamas, M.T.',
                'gelar_atau_jabatan' => 'Penata III/d',
                'alias_pdf' => 'Aulia Khamas',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.dosen.index'));

        $this->assertSame('Dr. Ir. Aulia Khamas, M.T.', $dosen->fresh()->nama_lengkap);
    }

    public function test_admin_can_download_mahasiswa_excel_template_and_import_students(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.karyawan.template'))
            ->assertOk();

        // Buat file Excel uji memakai template yang sama
        $xlsxBinary = Excel::raw(new MahasiswaTemplateExport, \Maatwebsite\Excel\Excel::XLSX);
        $upload = UploadedFile::fake()->createWithContent('daftar-mahasiswa.xlsx', $xlsxBinary);

        $response = $this->actingAs($admin, 'web')
            ->post(route('admin.karyawan.import'), [
                'file_mahasiswa' => $upload,
                'default_password' => 'rahasia1234',
                'update_existing' => '0',
            ]);

        $response->assertRedirect(route('admin.karyawan.index'))
            ->assertSessionHas('success');

        $mhs7A = Karyawan::find('3202601001');
        $mhs5 = Karyawan::find('3202401001');

        $this->assertNotNull($mhs7A);
        $this->assertSame('Cohort-7', $mhs7A->cohort);
        $this->assertSame('A', $mhs7A->kelas);
        $this->assertTrue(Hash::check('mahasiswa123', $mhs7A->password));

        $this->assertNotNull($mhs5);
        $this->assertSame('Cohort-5', $mhs5->cohort);
        $this->assertNull($mhs5->kelas);
        $this->assertTrue(Hash::check('rahasia1234', $mhs5->password));
    }

    public function test_admin_can_preview_and_publish_pdf_schedule_with_dosen_mapping(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        $dosen = Dosen::create([
            'nidn_nip' => '199001012015011001',
            'nama_lengkap' => 'Dananjaya',
            'gelar_atau_jabatan' => 'Penata III/c',
            'alias_pdf' => 'Dananjaya',
            'password' => 'password123',
        ]);

        $html = <<<'HTML'
<!doctype html>
<html>
<head><meta charset="utf-8"><style>
body { font-family: Helvetica, sans-serif; font-size: 9px; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid #333; padding: 4px; }
</style></head>
<body>
<div>Rencana Jadwal Mapping Informatika 2026_2027-1.xlsx #MINGGU KE-9</div>
<table>
    <tr>
        <th colspan="2">Cohort-7 : 10 MK - 19 SKS<br>KELAS A</th>
        <th colspan="2">Cohort-5 : 10 MK - 20 SKS</th>
    </tr>
    <tr><td colspan="4">Selasa, 01 Desember 2026</td></tr>
    <tr>
        <td>08.00 - 09.40</td>
        <td>9. Matematika Diskrit A - Penata III/c Dananjaya</td>
        <td>10.00 - 11.40</td>
        <td>9. Sistem Terdistribusi - Lettu Cpl Rochedi</td>
    </tr>
</table>
</body>
</html>
HTML;

        $pdfBytes = Pdf::loadHTML($html)->setPaper('a4', 'landscape')->output();
        $pdfFile = UploadedFile::fake()->createWithContent('jadwal-minggu-9.pdf', $pdfBytes);

        $previewResponse = $this->actingAs($admin, 'web')
            ->post(route('admin.jadwal.import.preview'), [
                'file_pdf' => $pdfFile,
            ]);

        $previewResponse->assertOk()
            ->assertSee('Matematika Diskrit A')
            ->assertSee('Sistem Terdistribusi');

        $items = $previewResponse->viewData('items');
        $this->assertCount(2, $items);

        $rowsPayload = [];
        foreach ($items as $idx => $item) {
            $rowsPayload[$idx] = [
                'include' => '1',
                'tanggal' => $item['tanggal'],
                'cohort' => $item['cohort'],
                'kelas' => $item['kelas'],
                'jam_mulai' => substr($item['jam_mulai'], 0, 5),
                'jam_selesai' => substr($item['jam_selesai'], 0, 5),
                'pertemuan_ke' => $item['pertemuan_ke'],
                'mata_kuliah' => $item['mata_kuliah'],
                'dosen_pengampu' => $item['dosen_pengampu'],
                'dosen_ids' => $item['dosen_ids'],
            ];
        }

        $storeResponse = $this->actingAs($admin, 'web')
            ->post(route('admin.jadwal.import.store'), [
                'minggu_ke' => 9,
                'tahun_akademik' => '2026/2027',
                'sumber_file' => $previewResponse->viewData('sumberFile'),
                'replace_existing' => '1',
                'rows' => $rowsPayload,
            ]);

        $storeResponse->assertRedirect(route('admin.jadwal.index', ['minggu_ke' => 9]))
            ->assertSessionHas('success');

        $jadwal7A = JadwalKuliah::where('cohort', 'Cohort-7')->where('kelas', 'A')->firstOrFail();
        $this->assertSame('Matematika Diskrit A', $jadwal7A->mata_kuliah);
        $this->assertTrue($jadwal7A->dosen()->where('dosen.id', $dosen->id)->exists());

        $jadwal5 = JadwalKuliah::where('cohort', 'Cohort-5')->firstOrFail();
        $this->assertNull($jadwal5->kelas);
        $this->assertSame('Sistem Terdistribusi', $jadwal5->mata_kuliah);
    }

    public function test_admin_can_import_jadwal_from_excel_preview_and_store(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();

        $dosen = Dosen::create([
            'nidn_nip' => '0011229900',
            'nama_lengkap' => 'Dr. Ir. Aulia Khamas',
            'gelar_atau_jabatan' => 'Penata III/d',
            'alias_pdf' => 'Aulia Khamas',
            'password' => 'password123',
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getHeaderFooter()->setOddHeader('Rencana Jadwal Mapping Informatika 2026_2027-1.xlsx #MINGGU KE-9');
        $sheet->setCellValue('A1', 'Cohort-7 : 10 MK - 19 SKS');
        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A2', 'KELAS B');
        $sheet->mergeCells('A2:B2');
        $sheet->setCellValue('A3', 'Selasa, 01 Desember 2026');
        $sheet->mergeCells('A3:B3');
        $sheet->setCellValue('A4', '13.20 - 15.00');
        $sheet->setCellValue('B4', '9. Dasar - Dasar Pemrograman Teori B - Penata III/d Dr. Ir. Aulia Khamas');

        $tmpXlsx = sys_get_temp_dir().DIRECTORY_SEPARATOR.'feature_jadwal_'.uniqid().'.xlsx';
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($tmpXlsx);

        try {
            $excelBytes = file_get_contents($tmpXlsx);
        } finally {
            @unlink($tmpXlsx);
        }

        $excelFile = UploadedFile::fake()->createWithContent('jadwal-minggu-9.xlsx', $excelBytes);

        $previewResponse = $this->actingAs($admin, 'web')
            ->post(route('admin.jadwal.import.preview'), [
                'file_jadwal' => $excelFile,
            ]);

        $previewResponse->assertOk()
            ->assertSee('Dasar - Dasar Pemrograman Teori B')
            ->assertSee('Excel');

        $items = $previewResponse->viewData('items');
        $this->assertCount(1, $items);
        $this->assertSame([$dosen->id], $items[0]['dosen_ids']);

        $storeResponse = $this->actingAs($admin, 'web')
            ->post(route('admin.jadwal.import.store'), [
                'minggu_ke' => 9,
                'tahun_akademik' => '2026/2027',
                'sumber_file' => $previewResponse->viewData('sumberFile'),
                'replace_existing' => '1',
                'rows' => [
                    [
                        'include' => '1',
                        'tanggal' => $items[0]['tanggal'],
                        'cohort' => $items[0]['cohort'],
                        'kelas' => $items[0]['kelas'],
                        'jam_mulai' => substr($items[0]['jam_mulai'], 0, 5),
                        'jam_selesai' => substr($items[0]['jam_selesai'], 0, 5),
                        'pertemuan_ke' => $items[0]['pertemuan_ke'],
                        'mata_kuliah' => $items[0]['mata_kuliah'],
                        'dosen_pengampu' => $items[0]['dosen_pengampu'],
                        'dosen_ids' => $items[0]['dosen_ids'],
                    ],
                ],
            ]);

        $storeResponse->assertRedirect(route('admin.jadwal.index', ['minggu_ke' => 9]))
            ->assertSessionHas('success');

        $jadwal = JadwalKuliah::where('cohort', 'Cohort-7')->where('kelas', 'B')->firstOrFail();
        $this->assertSame('Dasar - Dasar Pemrograman Teori B', $jadwal->mata_kuliah);
        $this->assertTrue($jadwal->dosen()->where('dosen.id', $dosen->id)->exists());
    }
}
