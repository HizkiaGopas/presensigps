<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRekapTest extends TestCase
{
    use RefreshDatabase;

    // =============================================
    // Helper: buat karyawan dengan NIK dan nama
    // =============================================
    private function buatKaryawan(string $nik, string $nama, ?string $jabatan = null): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'jabatan' => $jabatan,
            'password' => 'password-karyawan',
        ]);
    }

    private function buatPresensi(string $nik, string $tgl, ?string $jamIn = null): Presensi
    {
        return Presensi::create([
            'nik' => $nik,
            'tgl_presensi' => $tgl,
            'jam_in' => $jamIn,
        ]);
    }

    // =============================================
    // AKSES KONTROL
    // =============================================

    public function test_guest_is_redirected_to_admin_login_from_rekap(): void
    {
        $this->get(route('admin.rekap.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_guard_cannot_access_rekap(): void
    {
        $karyawan = $this->buatKaryawan('9000000001', 'Karyawan Uji');

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.rekap.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_can_access_rekap(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index'))
            ->assertOk()
            ->assertSee('Rekap Bulanan');
    }

    // =============================================
    // FILTER BULAN DAN TAHUN
    // =============================================

    public function test_rekap_filters_data_by_selected_month_and_year(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Andi Filter');

        // Presensi bulan target (Juni 2026)
        $this->buatPresensi('1000000001', '2026-06-10', '08:00:00');
        $this->buatPresensi('1000000001', '2026-06-11', '09:00:00');

        // Presensi bulan lain (Mei 2026) – tidak boleh masuk hitungan Juni
        $this->buatPresensi('1000000001', '2026-05-20', '08:00:00');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index', ['bulan' => 6, 'tahun' => 2026]));

        $response->assertOk()
            ->assertViewHas('bulan', 6)
            ->assertViewHas('tahun', 2026);

        // Jumlah hadir di Juni harus 2, bukan 3
        $rekap = $response->viewData('rekap');
        $barisAndi = $rekap->firstWhere('nik', '1000000001');

        $this->assertEquals(2, $barisAndi->jumlah_hadir);
    }

    // =============================================
    // PERHITUNGAN RINGKASAN
    // =============================================

    public function test_rekap_counts_hadir_correctly(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Andi Hadir');
        $this->buatKaryawan('1000000002', 'Budi Tidak Hadir Bulan Ini');

        // Andi hadir 3 hari di Juli 2026
        $this->buatPresensi('1000000001', '2026-07-01', '08:00:00');
        $this->buatPresensi('1000000001', '2026-07-02', '08:15:00');
        $this->buatPresensi('1000000001', '2026-07-03', '08:30:00'); // tepat batas, bukan terlambat

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index', ['bulan' => 7, 'tahun' => 2026]));

        $rekap = $response->viewData('rekap');
        $barisAndi = $rekap->firstWhere('nik', '1000000001');
        $barisBudi = $rekap->firstWhere('nik', '1000000002');

        $this->assertEquals(3, $barisAndi->jumlah_hadir, 'Andi harus tercatat 3 kali hadir');
        $this->assertEquals(0, $barisBudi->jumlah_hadir, 'Budi tidak hadir, harus 0');
    }

    public function test_rekap_counts_terlambat_correctly(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Citra Terlambat');

        // Tepat 08:30 = tidak terlambat
        $this->buatPresensi('1000000001', '2026-08-01', '08:30:00');
        // Setelah 08:30 = terlambat
        $this->buatPresensi('1000000001', '2026-08-02', '08:30:01');
        $this->buatPresensi('1000000001', '2026-08-03', '09:00:00');
        // Lebih awal = tidak terlambat
        $this->buatPresensi('1000000001', '2026-08-04', '07:55:00');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index', ['bulan' => 8, 'tahun' => 2026]));

        $rekap = $response->viewData('rekap');
        $barisCitra = $rekap->firstWhere('nik', '1000000001');

        $this->assertEquals(4, $barisCitra->jumlah_hadir, '4 hari hadir');
        $this->assertEquals(2, $barisCitra->jumlah_terlambat, '2 hari terlambat (setelah 08:30)');
    }

    public function test_rekap_includes_all_employees_even_without_attendance(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', 'Hadir Bulan Ini');
        $this->buatKaryawan('1000000002', 'Tidak Hadir Sama Sekali');

        $this->buatPresensi('1000000001', '2026-09-05', '08:00:00');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index', ['bulan' => 9, 'tahun' => 2026]));

        $rekap = $response->viewData('rekap');

        // Kedua karyawan harus muncul
        $this->assertCount(2, $rekap);

        $tidakHadir = $rekap->firstWhere('nik', '1000000002');
        $this->assertEquals(0, $tidakHadir->jumlah_hadir);
        $this->assertEquals(0, $tidakHadir->jumlah_terlambat);
    }

    public function test_rekap_total_summary_is_correct(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('2000000001', 'A');
        $this->buatKaryawan('2000000002', 'B');

        $this->buatPresensi('2000000001', '2026-10-01', '08:00:00'); // hadir tepat
        $this->buatPresensi('2000000001', '2026-10-02', '09:30:00'); // terlambat
        $this->buatPresensi('2000000002', '2026-10-01', '08:45:00'); // terlambat

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index', ['bulan' => 10, 'tahun' => 2026]));

        $response->assertViewHas('totalHadir', 3);
        $response->assertViewHas('totalTerlambat', 2);
    }

    // =============================================
    // VALIDASI FILTER
    // =============================================

    public function test_invalid_bulan_is_rejected(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index', ['bulan' => 13]))
            ->assertRedirect()
            ->assertSessionHasErrors('bulan');
    }

    public function test_invalid_tahun_is_rejected(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index', ['tahun' => 1999]))
            ->assertRedirect()
            ->assertSessionHasErrors('tahun');
    }

    public function test_rekap_uses_current_month_and_year_as_default(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.rekap.index'));

        $response->assertOk()
            ->assertViewHas('bulan', (int) now()->month)
            ->assertViewHas('tahun', (int) now()->year);
    }
}
