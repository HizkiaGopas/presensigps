<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPengajuanIzinTest extends TestCase
{
    use RefreshDatabase;

    private function buatKaryawan(string $nik, string $nama): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'jabatan' => 'Staff Operasional',
            'password' => 'password123',
        ]);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.pengajuan.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_cannot_access_admin_pengajuan_panel(): void
    {
        $karyawan = $this->buatKaryawan('1000000001', 'Karyawan Uji');

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.pengajuan.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_all_pengajuan_and_stats(): void
    {
        $admin = User::factory()->create();
        $karyawan1 = $this->buatKaryawan('1000000001', 'Andi');
        $karyawan2 = $this->buatKaryawan('1000000002', 'Budi');

        PengajuanIzin::create([
            'nik' => $karyawan1->nik,
            'tgl_mulai' => '2026-11-01',
            'tgl_selesai' => '2026-11-02',
            'jenis' => 'izin',
            'keterangan' => 'Urusan pribadi Andi',
            'status' => 'disetujui',
        ]);

        PengajuanIzin::create([
            'nik' => $karyawan2->nik,
            'tgl_mulai' => '2026-11-05',
            'tgl_selesai' => '2026-11-06',
            'jenis' => 'sakit',
            'keterangan' => 'Sakit Budi',
            'status' => 'ditolak',
            'alasan_tolak' => 'Tidak ada surat',
        ]);

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.pengajuan.index'));

        $response->assertOk()
            ->assertSee('Urusan pribadi Andi')
            ->assertSee('Sakit Budi')
            ->assertViewHas('totalPengajuan', 2)
            ->assertViewHas('totalDisetujui', 1)
            ->assertViewHas('totalDitolak', 1);
    }

    public function test_admin_can_filter_pengajuan_by_jenis_and_search(): void
    {
        $admin = User::factory()->create();
        $karyawan1 = $this->buatKaryawan('1000000001', 'Citra Permata');
        $karyawan2 = $this->buatKaryawan('1000000002', 'Doni Pratama');

        PengajuanIzin::create([
            'nik' => $karyawan1->nik,
            'tgl_mulai' => '2026-11-01',
            'tgl_selesai' => '2026-11-02',
            'jenis' => 'cuti',
            'keterangan' => 'Cuti Citra',
            'status' => 'disetujui',
        ]);

        PengajuanIzin::create([
            'nik' => $karyawan2->nik,
            'tgl_mulai' => '2026-11-03',
            'tgl_selesai' => '2026-11-04',
            'jenis' => 'sakit',
            'keterangan' => 'Sakit Doni',
            'status' => 'disetujui',
        ]);

        // Filter jenis=cuti
        $responseJenis = $this->actingAs($admin, 'web')
            ->get(route('admin.pengajuan.index', ['jenis' => 'cuti']));
        $responseJenis->assertOk()
            ->assertSee('Cuti Citra')
            ->assertDontSee('Sakit Doni');

        // Pencarian q=Doni
        $responseCari = $this->actingAs($admin, 'web')
            ->get(route('admin.pengajuan.index', ['q' => 'Doni']));
        $responseCari->assertOk()
            ->assertSee('Sakit Doni')
            ->assertDontSee('Cuti Citra');
    }

    public function test_admin_can_reject_pengajuan(): void
    {
        $admin = User::factory()->create();
        $karyawan = $this->buatKaryawan('1000000001', 'Eko');

        $pengajuan = PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-11-10',
            'tgl_selesai' => '2026-11-12',
            'jenis' => 'izin',
            'keterangan' => 'Izin keperluan',
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($admin, 'web')
            ->post(route('admin.pengajuan.tolak', $pengajuan->id), [
                'alasan_tolak' => 'Sedang ada audit penting',
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $pengajuan->refresh();
        $this->assertEquals('ditolak', $pengajuan->status);
        $this->assertEquals('Sedang ada audit penting', $pengajuan->alasan_tolak);
    }

    public function test_admin_can_approve_previously_rejected_pengajuan(): void
    {
        $admin = User::factory()->create();
        $karyawan = $this->buatKaryawan('1000000001', 'Farhan');

        $pengajuan = PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-11-10',
            'tgl_selesai' => '2026-11-12',
            'jenis' => 'sakit',
            'keterangan' => 'Sakit flu',
            'status' => 'ditolak',
            'alasan_tolak' => 'Surat belum ada',
        ]);

        $response = $this->actingAs($admin, 'web')
            ->post(route('admin.pengajuan.setujui', $pengajuan->id));

        $response->assertRedirect()
            ->assertSessionHas('success');

        $pengajuan->refresh();
        $this->assertEquals('disetujui', $pengajuan->status);
        $this->assertNull($pengajuan->alasan_tolak);
    }
}
