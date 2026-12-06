<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengajuanIzinKaryawanTest extends TestCase
{
    use RefreshDatabase;

    private function buatKaryawan(string $nik = '1000000001', string $nama = 'Budi Santoso'): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'jabatan' => 'Staff IT',
            'no_hp' => '081234567890',
            'password' => 'password123',
        ]);
    }

    public function test_guest_cannot_access_pengajuan_routes(): void
    {
        $this->get(route('pengajuan.index'))->assertRedirect('/');
        $this->get(route('pengajuan.create'))->assertRedirect('/');
        $this->post(route('pengajuan.store'), [])->assertRedirect('/');
    }

    public function test_admin_guard_cannot_access_karyawan_pengajuan_routes(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('pengajuan.index'))
            ->assertRedirect('/');
    }

    public function test_karyawan_can_view_their_own_pengajuan_list(): void
    {
        $karyawan1 = $this->buatKaryawan('1000000001', 'Karyawan 1');
        $karyawan2 = $this->buatKaryawan('1000000002', 'Karyawan 2');

        PengajuanIzin::create([
            'nik' => $karyawan1->nik,
            'tgl_mulai' => '2026-11-10',
            'tgl_selesai' => '2026-11-11',
            'jenis' => 'izin',
            'keterangan' => 'Keperluan keluarga',
            'status' => 'disetujui',
        ]);

        PengajuanIzin::create([
            'nik' => $karyawan2->nik,
            'tgl_mulai' => '2026-11-15',
            'tgl_selesai' => '2026-11-15',
            'jenis' => 'sakit',
            'keterangan' => 'Demam tinggi',
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($karyawan1, 'karyawan')
            ->get(route('pengajuan.index'));

        $response->assertOk()
            ->assertSee('Keperluan keluarga')
            ->assertDontSee('Demam tinggi');
    }

    public function test_karyawan_can_view_create_form(): void
    {
        $karyawan = $this->buatKaryawan();

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('pengajuan.create'))
            ->assertOk()
            ->assertSee('Form Pengajuan')
            ->assertSee('Jenis Pengajuan');
    }

    public function test_karyawan_can_submit_pengajuan_successfully_with_auto_approved_status(): void
    {
        Storage::fake('public');
        $karyawan = $this->buatKaryawan('1000000001');

        $file = UploadedFile::fake()->create('surat-dokter.pdf', 100, 'application/pdf');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('pengajuan.store'), [
                'nik' => '9999999999', // Payload NIK palsu tidak boleh dipakai
                'jenis' => 'sakit',
                'tgl_mulai' => '2026-11-20',
                'tgl_selesai' => '2026-11-22',
                'keterangan' => 'Sakit tifus rawat jalan',
                'lampiran' => $file,
            ]);

        $response->assertRedirect(route('pengajuan.index'))
            ->assertSessionHas('success');

        $pengajuan = PengajuanIzin::where('nik', '1000000001')->first();
        $this->assertNotNull($pengajuan);
        $this->assertEquals('1000000001', $pengajuan->nik);
        $this->assertEquals('sakit', $pengajuan->jenis);
        $this->assertEquals('2026-11-20', $pengajuan->tgl_mulai->format('Y-m-d'));
        $this->assertEquals('2026-11-22', $pengajuan->tgl_selesai->format('Y-m-d'));
        $this->assertEquals('disetujui', $pengajuan->status);
        $this->assertEquals(3, $pengajuan->jumlah_hari);
        $this->assertNotNull($pengajuan->lampiran);
        Storage::disk('public')->assertExists($pengajuan->lampiran);
    }

    public function test_pengajuan_fails_when_tgl_selesai_is_before_tgl_mulai(): void
    {
        $karyawan = $this->buatKaryawan();

        $response = $this->actingAs($karyawan, 'karyawan')
            ->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), [
                'jenis' => 'izin',
                'tgl_mulai' => '2026-11-25',
                'tgl_selesai' => '2026-11-20',
                'keterangan' => 'Tanggal tidak valid',
            ]);

        $response->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('tgl_selesai');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_pengajuan_fails_when_jenis_is_invalid(): void
    {
        $karyawan = $this->buatKaryawan();

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('pengajuan.store'), [
                'jenis' => 'bolos',
                'tgl_mulai' => '2026-11-25',
                'tgl_selesai' => '2026-11-25',
                'keterangan' => 'Alasan coba-coba',
            ]);

        $response->assertSessionHasErrors('jenis');
        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_pengajuan_detects_date_conflict_overlap(): void
    {
        $karyawan = $this->buatKaryawan('1000000001');

        PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-11-10',
            'tgl_selesai' => '2026-11-15',
            'jenis' => 'cuti',
            'keterangan' => 'Cuti tahunan',
            'status' => 'disetujui',
        ]);

        // Percobaan pengajuan baru yang bertabrakan (12 s/d 18 November)
        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('pengajuan.store'), [
                'jenis' => 'izin',
                'tgl_mulai' => '2026-11-12',
                'tgl_selesai' => '2026-11-18',
                'keterangan' => 'Tabrakan tanggal',
            ]);

        $response->assertSessionHasErrors('tgl_mulai');
        $this->assertDatabaseCount('pengajuan_izin', 1);
    }

    public function test_karyawan_can_reapply_on_dates_where_previous_application_was_rejected(): void
    {
        $karyawan = $this->buatKaryawan('1000000001');

        PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-11-10',
            'tgl_selesai' => '2026-11-12',
            'jenis' => 'cuti',
            'keterangan' => 'Ditolak sebelumnya',
            'status' => 'ditolak',
            'alasan_tolak' => 'Jadwal shift penting',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('pengajuan.store'), [
                'jenis' => 'sakit',
                'tgl_mulai' => '2026-11-10',
                'tgl_selesai' => '2026-11-12',
                'keterangan' => 'Ternyata sakit demam berdarah',
            ]);

        $response->assertRedirect(route('pengajuan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('pengajuan_izin', 2);
    }

    public function test_pengajuan_index_renders_distinct_category_and_status_badges(): void
    {
        $karyawan = $this->buatKaryawan('1000000001');

        PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-12-01',
            'tgl_selesai' => '2026-12-01',
            'jenis' => 'izin',
            'keterangan' => 'Urusan keluarga',
            'status' => 'disetujui',
        ]);

        PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-12-02',
            'tgl_selesai' => '2026-12-03',
            'jenis' => 'sakit',
            'keterangan' => 'Demam tinggi',
            'status' => 'pending',
        ]);

        PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-12-05',
            'tgl_selesai' => '2026-12-06',
            'jenis' => 'cuti',
            'keterangan' => 'Cuti tahunan',
            'status' => 'ditolak',
            'alasan_tolak' => 'Proyek mendesak',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->get(route('pengajuan.index'));

        $response->assertOk()
            ->assertSee('grid-cols-1 md:grid-cols-2', false)
            ->assertDontSee('add-circle-outline', false)
            ->assertSee('ux-badge-izin', false)
            ->assertSee('ux-badge-sakit', false)
            ->assertSee('ux-badge-cuti', false)
            ->assertSee('Disetujui')
            ->assertSee('Menunggu')
            ->assertSee('Ditolak');
    }
}
