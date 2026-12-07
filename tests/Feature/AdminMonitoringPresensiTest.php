<?php

namespace Tests\Feature;

use App\Models\JadwalKuliah;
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
        $karyawan = $this->buatKaryawan('1000000001', 'Mahasiswa Uji');

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.presensi.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_filter_daily_attendance_and_session_monitoring(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Andi Hadir', 'Cohort-7', 'A');
        $this->buatKaryawan('1000000002', 'Budi Belum Hadir', 'Cohort-7', 'A');
        $this->buatKaryawan('1000000003', 'Citra Hadir Kemarin', 'Cohort-6', 'B');

        $jadwal = JadwalKuliah::create([
            'tanggal' => '2026-06-15',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Kriptografi A',
        ]);

        $presensiAndi = Presensi::create([
            'nik' => '1000000001',
            'jadwal_kuliah_id' => $jadwal->id,
            'tgl_presensi' => '2026-06-15',
            'jam_in' => '08:05:00',
            'foto_in' => 'uploads/absensi/andi-in.jpg',
            'lokasi_in' => '-6.2000,106.8166',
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
            ->assertSee(route('files.absensi', $presensiAndi), false)
            ->assertSee('https://www.google.com/maps?q=-6.2000%2C106.8166', false)
            ->assertSee('2026-06-15');

        // Filter spesifik per sesi mata kuliah hanya menampilkan Cohort-7 Kelas A
        $this->actingAs($admin, 'web')
            ->get(route('admin.presensi.index', ['tanggal' => '2026-06-15', 'jadwal_id' => $jadwal->id]))
            ->assertOk()
            ->assertViewHas('totalKaryawan', 2)
            ->assertViewHas('jumlahHadir', 1)
            ->assertViewHas('jumlahBelumHadir', 1)
            ->assertSee('Kriptografi A')
            ->assertSee('Andi Hadir')
            ->assertSee('Budi Belum Hadir')
            ->assertDontSee('Citra Hadir Kemarin');
    }

    public function test_invalid_attendance_date_is_rejected(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.presensi.index', ['tanggal' => 'not-a-date']))
            ->assertRedirect()
            ->assertSessionHasErrors('tanggal');
    }

    private function buatKaryawan(string $nik, string $nama, ?string $cohort = null, ?string $kelas = null): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'cohort' => $cohort,
            'kelas' => $kelas,
            'password' => 'password-karyawan',
        ]);
    }
}
