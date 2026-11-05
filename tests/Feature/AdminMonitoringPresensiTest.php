<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMonitoringPresensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_from_attendance_monitoring(): void
    {
        $this->get(route('admin.presensi.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_guard_cannot_access_attendance_monitoring(): void
    {
        $karyawan = $this->buatKaryawan('1000000001', 'Karyawan Uji');

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.presensi.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_filter_daily_attendance_and_see_employee_without_attendance(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Andi Hadir');
        $this->buatKaryawan('1000000002', 'Budi Belum Hadir');
        $this->buatKaryawan('1000000003', 'Citra Hadir Kemarin');

        Presensi::create([
            'nik' => '1000000001',
            'tgl_presensi' => '2026-06-15',
            'jam_in' => '08:00:00',
            'jam_out' => '17:00:00',
            'foto_in' => 'uploads/absensi/andi-in.jpg',
            'foto_out' => 'uploads/absensi/andi-out.jpg',
            'lokasi_in' => '-6.2000,106.8166',
            'lokasi_out' => '-6.2010,106.8170',
        ]);
        Presensi::create([
            'nik' => '1000000003',
            'tgl_presensi' => '2026-06-14',
            'jam_in' => '08:45:00',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.presensi.index', ['tanggal' => '2026-06-15']))
            ->assertOk()
            ->assertViewHas('totalKaryawan', 3)
            ->assertViewHas('jumlahHadir', 1)
            ->assertViewHas('jumlahBelumHadir', 2)
            ->assertSee('Andi Hadir')
            ->assertSee('Budi Belum Hadir')
            ->assertSee('Citra Hadir Kemarin')
            ->assertSee('uploads/absensi/andi-in.jpg')
            ->assertSee('uploads/absensi/andi-out.jpg')
            ->assertSee('https://www.google.com/maps?q=-6.2000%2C106.8166', false)
            ->assertSee('2026-06-15');
    }

    public function test_invalid_attendance_date_is_rejected(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.presensi.index', ['tanggal' => 'not-a-date']))
            ->assertRedirect()
            ->assertSessionHasErrors('tanggal');
    }

    private function buatKaryawan(string $nik, string $nama): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'password' => 'password-karyawan',
        ]);
    }
}
