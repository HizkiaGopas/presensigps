<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengaturanKantor;
use App\Models\User;
use App\Services\QrSesiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrPresensiSesiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatMahasiswa(): Karyawan
    {
        return Karyawan::create([
            'nik' => '320260001',
            'nama_lengkap' => 'Mahasiswa QR',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'rahasia123',
        ]);
    }

    private function buatJadwal(string $mataKuliah = 'Kriptografi'): JadwalKuliah
    {
        return JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => $mataKuliah,
        ]);
    }

    private function aturKampus(bool $wajibQr = true): void
    {
        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 150,
            'wajib_qr' => $wajibQr,
        ]);
    }

    private function payloadPresensi(JadwalKuliah $jadwal, string $qrToken): array
    {
        return [
            'jadwal_kuliah_id' => $jadwal->id,
            'foto' => 'data:image/jpeg;base64,'.base64_encode('selfie-jpg'),
            'latitude' => -6.200010,
            'longitude' => 106.816670,
            'jarak' => 2,
            'qr_token' => $qrToken,
        ];
    }

    public function test_dosen_endpoint_returns_valid_qr_payload_and_mahasiswa_can_use_it(): void
    {
        Storage::fake('public');
        $this->aturKampus();

        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));

        $dosen = Dosen::create([
            'nidn_nip' => '19880101',
            'nama_lengkap' => 'Dosen QR',
            'password' => 'password123',
        ]);

        $mahasiswa = $this->buatMahasiswa();
        $jadwal = $this->buatJadwal();
        $jadwal->dosen()->sync([$dosen->id]);

        $respons = $this->actingAs($dosen, 'dosen')
            ->getJson(route('dosen.jadwal.qr-token', $jadwal))
            ->assertOk()
            ->assertJsonStructure([
                'jadwal_kuliah_id',
                'qr_payload',
                'kode_6_digit',
                'jendela',
                'berlaku_sampai',
                'detik_tersisa',
            ]);

        $payload = $respons->json('qr_payload');

        $this->assertSame($jadwal->id, $respons->json('jadwal_kuliah_id'));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $respons->json('kode_6_digit'));

        $this->actingAs($mahasiswa, 'karyawan')
            ->post(route('presensi.store'), $this->payloadPresensi($jadwal, $payload))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('presensi', [
            'nik' => $mahasiswa->nik,
            'jadwal_kuliah_id' => $jadwal->id,
        ]);
    }

    public function test_six_digit_code_is_accepted_for_the_bound_session(): void
    {
        Storage::fake('public');
        $this->aturKampus();

        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));

        $mahasiswa = $this->buatMahasiswa();
        $jadwal = $this->buatJadwal();
        $kode = app(QrSesiService::class)->buatUntukJadwal($jadwal)['kode_6_digit'];

        $this->actingAs($mahasiswa, 'karyawan')
            ->post(route('presensi.store'), $this->payloadPresensi($jadwal, $kode))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('presensi', 1);
    }

    public function test_previous_time_window_token_is_still_accepted(): void
    {
        $sekarang = Carbon::parse('2026-12-01 08:10:00');
        Carbon::setTestNow($sekarang);

        $jadwal = $this->buatJadwal();
        $layanan = app(QrSesiService::class);
        $tokenSebelumnya = $layanan->buatUntukJadwal($jadwal, $sekarang->getTimestamp() - 30);

        $this->assertTrue($layanan->validasi($jadwal, $tokenSebelumnya['qr_payload']));
        $this->assertTrue($layanan->validasi($jadwal, $tokenSebelumnya['kode_6_digit']));
        $this->assertFalse(
            $layanan->validasi($jadwal, $tokenSebelumnya['qr_payload'], $sekarang->getTimestamp() + 60)
        );
    }

    public function test_expired_qr_token_and_code_are_rejected(): void
    {
        Storage::fake('public');
        $this->aturKampus();

        $sekarang = Carbon::parse('2026-12-01 08:10:00');
        Carbon::setTestNow($sekarang);

        $mahasiswa = $this->buatMahasiswa();
        $jadwal = $this->buatJadwal();
        $layanan = app(QrSesiService::class);

        $kedaluwarsa = $layanan->buatUntukJadwal($jadwal, $sekarang->getTimestamp() - 90);

        $this->actingAs($mahasiswa, 'karyawan')
            ->post(route('presensi.store'), $this->payloadPresensi($jadwal, $kedaluwarsa['qr_payload']))
            ->assertSessionHas('error');

        $this->actingAs($mahasiswa, 'karyawan')
            ->post(route('presensi.store'), $this->payloadPresensi($jadwal, $kedaluwarsa['kode_6_digit']))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_qr_token_from_another_session_is_rejected(): void
    {
        Storage::fake('public');
        $this->aturKampus();

        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));

        $mahasiswa = $this->buatMahasiswa();
        $jadwalSendiri = $this->buatJadwal('Kriptografi');
        $jadwalLain = $this->buatJadwal('Basis Data');

        $tokenSesiLain = app(QrSesiService::class)->buatUntukJadwal($jadwalLain)['qr_payload'];

        $this->actingAs($mahasiswa, 'karyawan')
            ->post(route('presensi.store'), $this->payloadPresensi($jadwalSendiri, $tokenSesiLain))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_presensi_without_qr_is_allowed_when_wajib_qr_is_disabled(): void
    {
        Storage::fake('public');
        $this->aturKampus(false);

        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));

        $mahasiswa = $this->buatMahasiswa();
        $jadwal = $this->buatJadwal();

        $this->actingAs($mahasiswa, 'karyawan')
            ->post(route('presensi.store'), $this->payloadPresensi($jadwal, ''))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('presensi', 1);
    }

    public function test_admin_can_toggle_wajib_qr_setting(): void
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

        $this->assertTrue(PengaturanKantor::ambil()->wajib_qr);

        $this->actingAs($admin, 'web')
            ->put(route('admin.pengaturan.update'), [
                'lat_kantor' => -6.200000,
                'lng_kantor' => 106.816666,
                'radius_maks' => 150,
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse(PengaturanKantor::ambil()->wajib_qr);
    }

    public function test_dosen_cannot_request_qr_token_for_another_lecturer_session(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));

        $dosen1 = Dosen::create([
            'nidn_nip' => '111111',
            'nama_lengkap' => 'Dosen Satu',
            'password' => 'password123',
        ]);
        $dosen2 = Dosen::create([
            'nidn_nip' => '222222',
            'nama_lengkap' => 'Dosen Dua',
            'password' => 'password123',
        ]);

        $jadwal = $this->buatJadwal();
        $jadwal->dosen()->sync([$dosen2->id]);

        $this->actingAs($dosen1, 'dosen')
            ->getJson(route('dosen.jadwal.qr-token', $jadwal))
            ->assertForbidden();
    }
}
