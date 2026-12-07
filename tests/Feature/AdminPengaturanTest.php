<?php

namespace Tests\Feature;

use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatAdmin(): User
    {
        return User::factory()->create();
    }

    private function buatKaryawan(string $nik): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => 'Mahasiswa Uji',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password-karyawan',
        ]);
    }

    private function buatJadwalAktif(): JadwalKuliah
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));

        return JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Matematika Diskrit A',
        ]);
    }

    // =============================================
    // AKSES KONTROL — Halaman Edit
    // =============================================

    public function test_guest_is_redirected_to_admin_login_from_pengaturan(): void
    {
        $this->get(route('admin.pengaturan.edit'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_guard_cannot_access_pengaturan(): void
    {
        $karyawan = $this->buatKaryawan('9000000001');

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.pengaturan.edit'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_can_access_pengaturan_page(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->get(route('admin.pengaturan.edit'))
            ->assertOk()
            ->assertSee('Lokasi')
            ->assertSee('Radius');
    }

    public function test_pengaturan_page_shows_warning_when_not_configured(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->get(route('admin.pengaturan.edit'))
            ->assertOk()
            ->assertSee('Koordinat kampus belum dikonfigurasi');
    }

    public function test_pengaturan_page_shows_current_settings_when_configured(): void
    {
        PengaturanKantor::create([
            'lat_kantor' => -6.123456,
            'lng_kantor' => 106.654321,
            'radius_maks' => 200,
        ]);

        $this->actingAs($this->buatAdmin(), 'web')
            ->get(route('admin.pengaturan.edit'))
            ->assertOk()
            ->assertDontSee('belum dikonfigurasi');
    }

    // =============================================
    // AKSES KONTROL — Update
    // =============================================

    public function test_guest_cannot_update_pengaturan(): void
    {
        $this->put(route('admin.pengaturan.update'), [
            'lat_kantor' => -6.2,
            'lng_kantor' => 106.8,
            'radius_maks' => 100,
        ])->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_guard_cannot_update_pengaturan(): void
    {
        $karyawan = $this->buatKaryawan('9000000002');

        $this->actingAs($karyawan, 'karyawan')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.2,
                'lng_kantor' => 106.8,
                'radius_maks' => 100,
            ])->assertRedirect(route('admin.login'));
    }

    // =============================================
    // VALIDASI INPUT
    // =============================================

    public function test_admin_can_save_valid_settings(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.123456,
                'lng_kantor' => 106.654321,
                'radius_maks' => 150,
            ])
            ->assertRedirect(route('admin.pengaturan.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengaturan_kantor', [
            'radius_maks' => 150,
        ]);
    }

    public function test_lat_kantor_is_required(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lng_kantor' => 106.8,
                'radius_maks' => 100,
            ])
            ->assertSessionHasErrors('lat_kantor');
    }

    public function test_lng_kantor_is_required(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.2,
                'radius_maks' => 100,
            ])
            ->assertSessionHasErrors('lng_kantor');
    }

    public function test_radius_maks_is_required(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.2,
                'lng_kantor' => 106.8,
            ])
            ->assertSessionHasErrors('radius_maks');
    }

    public function test_lat_kantor_must_be_within_valid_range(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => 91.0,   // lebih dari 90
                'lng_kantor' => 106.8,
                'radius_maks' => 100,
            ])
            ->assertSessionHasErrors('lat_kantor');

        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -91.0,  // kurang dari -90
                'lng_kantor' => 106.8,
                'radius_maks' => 100,
            ])
            ->assertSessionHasErrors('lat_kantor');
    }

    public function test_lng_kantor_must_be_within_valid_range(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.2,
                'lng_kantor' => 181.0,  // lebih dari 180
                'radius_maks' => 100,
            ])
            ->assertSessionHasErrors('lng_kantor');
    }

    public function test_radius_maks_must_be_at_least_1(): void
    {
        $this->actingAs($this->buatAdmin(), 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.2,
                'lng_kantor' => 106.8,
                'radius_maks' => 0,
            ])
            ->assertSessionHasErrors('radius_maks');
    }

    public function test_saving_again_updates_not_duplicates_the_row(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.1,
                'lng_kantor' => 106.7,
                'radius_maks' => 100,
            ]);

        $this->actingAs($admin, 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.2,
                'lng_kantor' => 106.8,
                'radius_maks' => 200,
            ]);

        // Harus tetap hanya 1 baris
        $this->assertEquals(1, PengaturanKantor::count());
        $this->assertDatabaseHas('pengaturan_kantor', ['radius_maks' => 200]);
    }

    // =============================================
    // PENGGUNAAN PENGATURAN SAAT VALIDASI PRESENSI
    // =============================================

    public function test_presensi_uses_db_radius_when_configured(): void
    {
        // Simpan pengaturan dengan radius 50 meter
        PengaturanKantor::create([
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 50,
            'wajib_qr' => false,
        ]);

        $karyawan = $this->buatKaryawan('5000000001');
        $jadwal = $this->buatJadwalAktif();

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $jadwal->id,
                'foto' => 'data:image/jpeg;base64,'.base64_encode('fake-image-data'),
                'latitude' => -6.201000,  // ~111 m dari -6.200000
                'longitude' => 106.816666,
                'jarak' => 111,
            ]);

        $response->assertRedirect();

        // Harus ada pesan error radius dari DB (50 meter), bukan dari konstanta (100 meter)
        $this->assertStringContainsString(
            '50',
            session('error') ?? '',
            'Pesan error harus menyebutkan radius dari DB (50 m)'
        );
    }

    public function test_presensi_validation_uses_db_coordinates_not_hardcoded(): void
    {
        // Pengaturan dengan koordinat yang berbeda dari konstanta bawaan
        // Lokasi: Surabaya (jauh dari Jakarta bawaan di konstanta)
        PengaturanKantor::create([
            'lat_kantor' => -7.257472,   // Surabaya
            'lng_kantor' => 112.752090,
            'radius_maks' => 100,
            'wajib_qr' => false,
        ]);

        $karyawan = $this->buatKaryawan('5000000002');
        $jadwal = $this->buatJadwalAktif();

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $jadwal->id,
                'foto' => 'data:image/jpeg;base64,'.base64_encode('fake-image-data'),
                'latitude' => -6.200100, // dekat konstanta bawaan Jakarta
                'longitude' => 106.816700,
                'jarak' => 10,
            ]);

        $response->assertRedirect();

        // Harus ditolak (ada pesan error) karena koordinat user jauh dari Surabaya
        $this->assertNotNull(
            session('error'),
            'Presensi harus ditolak karena user jauh dari lokasi DB (Surabaya)'
        );
    }
}
