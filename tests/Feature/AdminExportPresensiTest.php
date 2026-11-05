<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExportPresensiTest extends TestCase
{
    use RefreshDatabase;

    private function buatKaryawan(string $nik, string $nama): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'jabatan' => 'Staff',
            'password' => 'password123',
        ]);
    }

    private function buatPresensi(string $nik, string $tgl, ?string $jamIn = null, ?string $jamOut = null): Presensi
    {
        return Presensi::create([
            'nik' => $nik,
            'tgl_presensi' => $tgl,
            'jam_in' => $jamIn,
            'jam_out' => $jamOut,
        ]);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.rekap.export.excel'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.rekap.export.pdf'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.presensi.export.excel'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.presensi.export.pdf'))->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_cannot_access_export_routes(): void
    {
        $karyawan = $this->buatKaryawan('1000000001', 'Karyawan Biasa');

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.rekap.export.excel'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.presensi.export.pdf'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_export_rekap_excel(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Andi');
        $this->buatPresensi('1000000001', '2026-11-01', '08:00:00', '17:00:00');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.export.excel', ['bulan' => 11, 'tahun' => 2026]));

        $response->assertOk();
        $this->assertTrue($response->headers->has('content-disposition'));
        $this->assertStringContainsString('rekap-presensi-11-2026.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_admin_can_export_rekap_pdf(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Budi');
        $this->buatPresensi('1000000001', '2026-11-02', '08:35:00', '17:00:00');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.export.pdf', ['bulan' => 11, 'tahun' => 2026]));

        $response->assertOk();
        $this->assertTrue($response->headers->has('content-disposition'));
        $this->assertStringContainsString('rekap-presensi-11-2026.pdf', $response->headers->get('content-disposition'));
    }

    public function test_admin_can_export_monitoring_excel(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Citra');
        $this->buatPresensi('1000000001', '2026-11-04', '07:55:00', '17:00:00');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.presensi.export.excel', ['tanggal' => '2026-11-04']));

        $response->assertOk();
        $this->assertTrue($response->headers->has('content-disposition'));
        $this->assertStringContainsString('monitoring-presensi-2026-11-04.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_admin_can_export_monitoring_pdf(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Doni');
        $this->buatPresensi('1000000001', '2026-11-04', '08:00:00', '17:00:00');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.presensi.export.pdf', ['tanggal' => '2026-11-04']));

        $response->assertOk();
        $this->assertTrue($response->headers->has('content-disposition'));
        $this->assertStringContainsString('monitoring-presensi-2026-11-04.pdf', $response->headers->get('content-disposition'));
    }

    public function test_export_rejects_invalid_parameters(): void
    {
        $admin = User::factory()->create();

        // Bulan tidak valid
        $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.export.excel', ['bulan' => 99]))
            ->assertRedirect()
            ->assertSessionHasErrors('bulan');

        // Tanggal tidak valid
        $this->actingAs($admin, 'web')
            ->get(route('admin.presensi.export.pdf', ['tanggal' => 'bukan-tanggal']))
            ->assertRedirect()
            ->assertSessionHasErrors('tanggal');
    }
}
