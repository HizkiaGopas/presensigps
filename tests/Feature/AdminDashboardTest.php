<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_from_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_is_redirected_to_dashboard_from_login(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_karyawan_guard_cannot_access_admin_dashboard(): void
    {
        $karyawan = Karyawan::create([
            'nik' => '9876543210',
            'nama_lengkap' => 'Karyawan Uji',
            'password' => 'password-karyawan',
        ]);

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_dashboard_shows_today_employee_attendance_statistics(): void
    {
        $admin = User::factory()->create();
        Karyawan::create([
            'nik' => '1000000001',
            'nama_lengkap' => 'Hadir Tepat Waktu',
            'password' => 'password-karyawan',
        ]);
        Karyawan::create([
            'nik' => '1000000002',
            'nama_lengkap' => 'Hadir Terlambat',
            'password' => 'password-karyawan',
        ]);
        Karyawan::create([
            'nik' => '1000000003',
            'nama_lengkap' => 'Belum Hadir',
            'password' => 'password-karyawan',
        ]);

        Presensi::create([
            'nik' => '1000000001',
            'tgl_presensi' => today(),
            'jam_in' => '08:30:00',
        ]);
        Presensi::create([
            'nik' => '1000000002',
            'tgl_presensi' => today(),
            'jam_in' => '08:30:01',
        ]);
        Presensi::create([
            'nik' => '1000000003',
            'tgl_presensi' => today(),
            'jam_in' => null,
        ]);
        Presensi::create([
            'nik' => '1000000001',
            'tgl_presensi' => today()->subDay(),
            'jam_in' => '09:00:00',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('jumlahKaryawan', 3)
            ->assertViewHas('jumlahHadir', 2)
            ->assertViewHas('jumlahTerlambat', 1)
            ->assertSee('Total mahasiswa')
            ->assertSee('Sudah hadir')
            ->assertSee('Terlambat');
    }
}
