<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KaryawanFlowTest extends TestCase
{
    use RefreshDatabase;

    private function buatKaryawan(string $nik = '2024001', string $nama = 'Ahmad Fauzi'): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'jabatan' => 'Staff Operasional',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
        ]);
    }

    public function test_karyawan_can_log_in_with_valid_credentials(): void
    {
        $karyawan = $this->buatKaryawan('2024001');

        $response = $this->post(route('proseslogin'), [
            'nik' => '2024001',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($karyawan, 'karyawan');
    }

    public function test_karyawan_login_fails_with_invalid_credentials(): void
    {
        $this->buatKaryawan('2024001');

        $response = $this->from('/')->post(route('proseslogin'), [
            'nik' => '2024001',
            'password' => 'salah-password',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('nik');
        $this->assertGuest('karyawan');
    }

    public function test_karyawan_can_log_out(): void
    {
        $karyawan = $this->buatKaryawan('2024001');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('logout'));

        $response->assertRedirect('/')
            ->assertSessionHas('success');

        $this->assertGuest('karyawan');
    }

    public function test_guest_cannot_access_protected_karyawan_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect('/');
        $this->get(route('presensi.index'))->assertRedirect('/');
        $this->get(route('presensi.histori'))->assertRedirect('/');
        $this->post(route('presensi.store'), [])->assertRedirect('/');
    }

    public function test_karyawan_dashboard_shows_profile_and_today_presence(): void
    {
        $karyawan = $this->buatKaryawan('2024001', 'Ahmad Fauzi');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Staff Operasional')
            ->assertSee(route('pengajuan.index'));
    }

    public function test_presensi_masuk_records_attendance_within_radius(): void
    {
        Storage::fake('public');

        $karyawan = $this->buatKaryawan('2024001');

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 150,
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('fake-selfie-data');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'foto' => $fakeBase64,
                'latitude' => -6.200050,
                'longitude' => 106.816670,
                'jarak' => 10,
            ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $presensi = Presensi::where('nik', '2024001')
            ->whereDate('tgl_presensi', Carbon::today())
            ->first();

        $this->assertNotNull($presensi);
        $this->assertNotNull($presensi->jam_in);
        $this->assertNull($presensi->jam_out);
        $this->assertNotNull($presensi->foto_in);
        $this->assertEquals('-6.20005,106.81667', $presensi->lokasi_in);
        Storage::disk('public')->assertExists($presensi->foto_in);
    }

    public function test_presensi_pulang_updates_existing_record(): void
    {
        Storage::fake('public');

        $karyawan = $this->buatKaryawan('2024001');

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 150,
        ]);

        Presensi::create([
            'nik' => '2024001',
            'tgl_presensi' => Carbon::today()->toDateString(),
            'jam_in' => '08:00:00',
            'foto_in' => 'uploads/absensi/in.jpg',
            'lokasi_in' => '-6.200000,106.816666',
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('fake-pulang-data');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'foto' => $fakeBase64,
                'latitude' => -6.200020,
                'longitude' => 106.816670,
                'jarak' => 5,
            ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $presensi = Presensi::where('nik', '2024001')
            ->whereDate('tgl_presensi', Carbon::today())
            ->first();

        $this->assertNotNull($presensi->jam_out);
        $this->assertNotNull($presensi->foto_out);
        $this->assertEquals('-6.20002,106.81667', $presensi->lokasi_out);
        Storage::disk('public')->assertExists($presensi->foto_out);
    }

    public function test_presensi_fails_when_user_is_outside_radius(): void
    {
        $karyawan = $this->buatKaryawan('2024001');

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 100,
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('fake-selfie-data');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'foto' => $fakeBase64,
                'latitude' => -6.210000, // ~1.1 km away
                'longitude' => 106.816666,
                'jarak' => 1100,
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_presensi_rejects_submitting_after_already_pulang(): void
    {
        $karyawan = $this->buatKaryawan('2024001');

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 200,
        ]);

        Presensi::create([
            'nik' => '2024001',
            'tgl_presensi' => Carbon::today()->toDateString(),
            'jam_in' => '08:00:00',
            'jam_out' => '17:00:00',
            'foto_in' => 'uploads/absensi/in.jpg',
            'foto_out' => 'uploads/absensi/out.jpg',
            'lokasi_in' => '-6.200000,106.816666',
            'lokasi_out' => '-6.200000,106.816666',
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('fake-extra-data');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'foto' => $fakeBase64,
                'latitude' => -6.200000,
                'longitude' => 106.816666,
                'jarak' => 0,
            ]);

        $response->assertSessionHas('error');
    }

    public function test_karyawan_can_view_histori_filtered_by_month_and_year(): void
    {
        $karyawan = $this->buatKaryawan('2024001');

        Presensi::create([
            'nik' => '2024001',
            'tgl_presensi' => '2026-10-15',
            'jam_in' => '08:10:00',
            'jam_out' => '17:05:00',
        ]);

        Presensi::create([
            'nik' => '2024001',
            'tgl_presensi' => '2026-11-02',
            'jam_in' => '08:05:00',
            'jam_out' => '17:00:00',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->get(route('presensi.histori', ['bulan' => 10, 'tahun' => 2026]));

        $response->assertOk()
            ->assertSee('15')
            ->assertSee('08:10');
    }
}
