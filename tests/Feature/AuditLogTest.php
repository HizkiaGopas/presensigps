<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function buatKaryawan(): Karyawan
    {
        return Karyawan::create([
            'nik' => '320260001',
            'nama_lengkap' => 'Mahasiswa Audit',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);
    }

    private function buatPengajuan(Karyawan $karyawan, string $status = 'menunggu'): PengajuanIzin
    {
        return PengajuanIzin::create([
            'nik' => $karyawan->nik,
            'tgl_mulai' => '2026-12-02',
            'tgl_selesai' => '2026-12-03',
            'jenis' => 'izin',
            'keterangan' => 'Keperluan keluarga',
            'status' => $status,
        ]);
    }

    public function test_perubahan_pengaturan_kantor_tercatat_di_audit_log(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.200000,
                'lng_kantor' => 106.816666,
                'radius_maks' => 150,
                'wajib_qr' => '1',
            ])
            ->assertSessionHasNoErrors();

        $log = AuditLog::where('action', 'pengaturan.created')->first();

        $this->assertNotNull($log);
        $this->assertSame(User::class, $log->actor_type);
        $this->assertSame((string) $admin->id, $log->actor_id);
        $this->assertSame(PengaturanKantor::class, $log->target_type);
        $this->assertNull($log->old_values);
        $this->assertSame(150, $log->new_values['radius_maks']);

        $this->actingAs($admin, 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.200000,
                'lng_kantor' => 106.816666,
                'radius_maks' => 200,
                'wajib_qr' => '1',
            ])
            ->assertSessionHasNoErrors();

        $logUpdate = AuditLog::where('action', 'pengaturan.updated')->first();

        $this->assertNotNull($logUpdate);
        $this->assertSame(150, $logUpdate->old_values['radius_maks']);
        $this->assertSame(200, $logUpdate->new_values['radius_maks']);
        $this->assertSame('127.0.0.1', $logUpdate->ip_address);
    }

    public function test_penolakan_pengajuan_tercatat_di_audit_log(): void
    {
        $admin = User::factory()->create();
        $karyawan = $this->buatKaryawan();
        $pengajuan = $this->buatPengajuan($karyawan);

        $this->actingAs($admin, 'web')
            ->post(route('admin.pengajuan.tolak', $pengajuan->id), [
                'alasan_tolak' => 'Surat tidak lengkap',
            ])
            ->assertSessionHas('success');

        $log = AuditLog::where('action', 'pengajuan.tolak')->first();

        $this->assertNotNull($log);
        $this->assertSame(PengajuanIzin::class, $log->target_type);
        $this->assertSame((string) $pengajuan->id, $log->target_id);
        $this->assertSame('menunggu', $log->old_values['status']);
        $this->assertSame('ditolak', $log->new_values['status']);
        $this->assertSame('Surat tidak lengkap', $log->new_values['alasan_tolak']);
    }

    public function test_persetujuan_pengajuan_tercatat_di_audit_log(): void
    {
        $admin = User::factory()->create();
        $karyawan = $this->buatKaryawan();
        $pengajuan = $this->buatPengajuan($karyawan, 'ditolak');

        $this->actingAs($admin, 'web')
            ->post(route('admin.pengajuan.setujui', $pengajuan->id))
            ->assertSessionHas('success');

        $log = AuditLog::where('action', 'pengajuan.setujui')->first();

        $this->assertNotNull($log);
        $this->assertSame('ditolak', $log->old_values['status']);
        $this->assertSame('disetujui', $log->new_values['status']);
    }
}
