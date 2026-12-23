<?php

namespace Tests\Feature;

use App\Models\JadwalKuliah;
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

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatMahasiswa(string $nik = '2024001', string $nama = 'Ahmad Fauzi'): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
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
            'dosen_pengampu' => 'Penata III/c Dananjaya',
        ]);
    }

    public function test_karyawan_can_log_in_with_valid_credentials(): void
    {
        $karyawan = $this->buatMahasiswa('2024001');

        $response = $this->post(route('proseslogin'), [
            'nik' => '2024001',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($karyawan, 'karyawan');
    }

    public function test_karyawan_login_fails_with_invalid_credentials(): void
    {
        $this->buatMahasiswa('2024001');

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
        $karyawan = $this->buatMahasiswa('2024001');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('logout'));

        $response->assertRedirect('/')
            ->assertSessionHas('success');

        $this->assertGuest('karyawan');
    }

    public function test_guest_cannot_access_protected_karyawan_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect('/');
        $this->get(route('jadwal.index'))->assertRedirect('/');
        $this->get(route('presensi.index'))->assertRedirect('/');
        $this->get(route('presensi.histori'))->assertRedirect('/');
        $this->post(route('presensi.store'), [])->assertRedirect('/');
    }

    public function test_karyawan_dashboard_shows_profile_and_today_presence(): void
    {
        $karyawan = $this->buatMahasiswa('2024001', 'Ahmad Fauzi');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Cohort-7')
            ->assertSee(route('pengajuan.index'));
    }

    public function test_presensi_masuk_records_attendance_within_radius(): void
    {
        Storage::fake('local');

        $karyawan = $this->buatMahasiswa('2024001');
        $jadwal = $this->buatJadwalAktif();

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 150,
            'wajib_qr' => false,
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('fake-selfie-data');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $jadwal->id,
                'foto' => $fakeBase64,
                'latitude' => -6.200050,
                'longitude' => 106.816670,
                'jarak' => 10,
            ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $presensi = Presensi::where('nik', '2024001')
            ->where('jadwal_kuliah_id', $jadwal->id)
            ->first();

        $this->assertNotNull($presensi);
        $this->assertNotNull($presensi->jam_in);
        $this->assertNotNull($presensi->foto_in);
        $this->assertEquals('-6.20005,106.81667', $presensi->lokasi_in);
        Storage::disk('local')->assertExists($presensi->foto_in);
    }

    public function test_presensi_fails_when_user_is_outside_radius(): void
    {
        $karyawan = $this->buatMahasiswa('2024001');
        $jadwal = $this->buatJadwalAktif();

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 100,
            'wajib_qr' => false,
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('fake-selfie-data');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $jadwal->id,
                'foto' => $fakeBase64,
                'latitude' => -6.210000,
                'longitude' => 106.816666,
                'jarak' => 1100,
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_presensi_rejects_duplicate_submission_for_same_session(): void
    {
        $karyawan = $this->buatMahasiswa('2024001');
        $jadwal = $this->buatJadwalAktif();

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 200,
            'wajib_qr' => false,
        ]);

        Presensi::create([
            'nik' => '2024001',
            'jadwal_kuliah_id' => $jadwal->id,
            'tgl_presensi' => $jadwal->tanggal->toDateString(),
            'jam_in' => '08:05:00',
            'foto_in' => 'uploads/absensi/in.jpg',
            'lokasi_in' => '-6.200000,106.816666',
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('fake-extra-data');

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $jadwal->id,
                'foto' => $fakeBase64,
                'latitude' => -6.200000,
                'longitude' => 106.816666,
                'jarak' => 0,
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('presensi', 1);
    }

    public function test_karyawan_can_view_histori_filtered_by_month_and_year(): void
    {
        $karyawan = $this->buatMahasiswa('2024001');

        Presensi::create([
            'nik' => '2024001',
            'tgl_presensi' => '2026-10-15',
            'jam_in' => '08:10:00',
        ]);

        Presensi::create([
            'nik' => '2024001',
            'tgl_presensi' => '2026-11-02',
            'jam_in' => '08:05:00',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->get(route('presensi.histori', ['bulan' => 10, 'tahun' => 2026]));

        $response->assertOk()
            ->assertSee('15')
            ->assertSee('08:10');
    }

    public function test_karyawan_views_use_responsive_layout_with_sidebar_and_bottom_nav(): void
    {
        $karyawan = $this->buatMahasiswa('2024001', 'Ahmad Fauzi');
        $this->buatJadwalAktif();

        $dashboardResponse = $this->actingAs($karyawan, 'karyawan')
            ->get(route('dashboard'));

        $dashboardResponse->assertOk()
            ->assertSee('pt-shell', false)
            ->assertDontSee('max-w-[480px]', false)
            ->assertDontSee('pt-drawer', false)
            ->assertDontSee('pt-hamburger', false)
            ->assertSee('class="appBottomMenu"', false)
            ->assertSee('pt-main-wrap', false)
            ->assertSee('lg:grid-cols-12', false)
            ->assertSee('lg:col-span-5', false)
            ->assertSee('lg:col-span-7', false)
            ->assertSee('pt-rekap-strip', false)
            ->assertSee('Ringkasan Hari Ini')
            ->assertSee('Rekap ')
            ->assertSee('Target:')
            ->assertSee('Tepat Waktu')
            ->assertDontSee('Statistik Kehadiran')
            ->assertDontSee('Ketepatan Waktu')
            ->assertDontSee('+15 Menit')
            ->assertDontSee('avatar1.jpg', false)
            ->assertSee('role="progressbar"', false)
            ->assertDontSee('id="chartdiv"', false)
            ->assertSee('Jadwal Kuliah Hari Ini')
            ->assertSee('Profil')
            ->assertDontSee('Profile')
            ->assertDontSee('people-outline');

        $presensiResponse = $this->actingAs($karyawan, 'karyawan')
            ->get(route('presensi.index'));

        $presensiResponse->assertOk()
            ->assertSee('lg:grid-cols-2', false)
            ->assertSee('h-72', false)
            ->assertSee('invalidateSize()', false)
            ->assertSee('Pusatkan Lokasi')
            ->assertSee('Berada dalam radius lokasi')
            ->assertSee('Foto selfie sudah diambil')
            ->assertSee('Presensi Hadir Sekarang')
            ->assertDontSee('class="appBottomMenu', false);

        $profilResponse = $this->actingAs($karyawan, 'karyawan')
            ->get(route('profil'));

        $profilResponse->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('2024001')
            ->assertSee(route('logout'), false);
    }

    public function test_histori_displays_dates_in_indonesian_format(): void
    {
        $karyawan = $this->buatMahasiswa('2024001');

        Presensi::create([
            'nik' => '2024001',
            'tgl_presensi' => '2026-12-01',
            'jam_in' => '08:05:00',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->get(route('presensi.histori', ['bulan' => 12, 'tahun' => 2026]));

        $response->assertOk()
            ->assertSee('Selasa, 01 Des 2026')
            ->assertDontSee('Tuesday, 01 Dec 2026');
    }

    public function test_authenticated_karyawan_visiting_root_is_redirected_to_dashboard(): void
    {
        $karyawan = $this->buatMahasiswa('2024001');

        $this->actingAs($karyawan, 'karyawan')
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_presensi_rejects_corrupted_base64_photo_payload(): void
    {
        Storage::fake('local');

        $karyawan = $this->buatMahasiswa('2024001');
        $jadwal = $this->buatJadwalAktif();

        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 150,
            'wajib_qr' => false,
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $jadwal->id,
                'foto' => 'data:image/jpeg;base64,!!!invalid-base64!!!',
                'latitude' => -6.200010,
                'longitude' => 106.816670,
                'jarak' => 5,
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_presensi_model_helpers_work_consistently(): void
    {
        $tepat = new Presensi(['jam_in' => '08:30:00']);
        $telat = new Presensi(['jam_in' => '08:31:00']);
        $kosong = new Presensi(['jam_in' => null]);

        $this->assertFalse($tepat->isTerlambat());
        $this->assertTrue($telat->isTerlambat());
        $this->assertFalse($kosong->isTerlambat());

        $bulan = Presensi::daftarBulan();
        $this->assertCount(12, $bulan);
        $this->assertEquals('Februari', $bulan[2]);
        $this->assertEquals('Desember', $bulan[12]);
    }
}
