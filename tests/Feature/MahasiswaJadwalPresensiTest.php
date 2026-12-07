<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaJadwalPresensiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatMahasiswa(string $nim, string $cohort, ?string $kelas): Karyawan
    {
        return Karyawan::create([
            'nik' => $nim,
            'nama_lengkap' => "Mhs {$nim}",
            'cohort' => $cohort,
            'kelas' => $kelas,
            'password' => 'rahasia123',
        ]);
    }

    private function aturKampus(): void
    {
        PengaturanKantor::create([
            'id' => 1,
            'lat_kantor' => -6.200000,
            'lng_kantor' => 106.816666,
            'radius_maks' => 150,
            'wajib_qr' => false,
        ]);
    }

    public function test_mahasiswa_only_sees_schedule_matching_their_cohort_and_kelas(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));

        $mhs7A = $this->buatMahasiswa('320260001', 'Cohort-7', 'A');

        JadwalKuliah::create([
            'minggu_ke' => 9,
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Matematika Diskrit A',
        ]);

        JadwalKuliah::create([
            'minggu_ke' => 9,
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'B',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:40:00',
            'mata_kuliah' => 'Matematika Diskrit B',
        ]);

        JadwalKuliah::create([
            'minggu_ke' => 9,
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-6',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Basis Data Teori A',
        ]);

        $this->actingAs($mhs7A, 'karyawan')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Matematika Diskrit A')
            ->assertDontSee('Matematika Diskrit B')
            ->assertDontSee('Basis Data Teori A');

        $this->actingAs($mhs7A, 'karyawan')
            ->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('Matematika Diskrit A')
            ->assertDontSee('Matematika Diskrit B')
            ->assertDontSee('Basis Data Teori A');
    }

    public function test_mahasiswa_can_attend_multiple_sessions_in_one_day_and_lateness_uses_session_start(): void
    {
        Storage::fake('public');
        $this->aturKampus();

        $mhs7A = $this->buatMahasiswa('320260001', 'Cohort-7', 'A');
        $dosen = Dosen::create([
            'nidn_nip' => '19880101',
            'nama_lengkap' => 'Dosen Uji',
            'password' => 'password123',
        ]);

        $sesiPagi = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Matematika Diskrit A',
        ]);
        $sesiPagi->dosen()->sync([$dosen->id]);

        $sesiSiang = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '13:20:00',
            'jam_selesai' => '15:20:00',
            'mata_kuliah' => 'Kalkulus I A',
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('selfie-jpg');

        // 1. Pukul 08:10 (dalam toleransi 15 menit -> tepat waktu)
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));
        $this->actingAs($mhs7A, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $sesiPagi->id,
                'foto' => $fakeBase64,
                'latitude' => -6.200010,
                'longitude' => 106.816670,
                'jarak' => 2,
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $presensiPagi = Presensi::where('nik', $mhs7A->nik)
            ->where('jadwal_kuliah_id', $sesiPagi->id)
            ->firstOrFail();
        $this->assertFalse($presensiPagi->isTerlambat());

        // 2. Tolak presensi ganda pada sesi yang sama
        $this->actingAs($mhs7A, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $sesiPagi->id,
                'foto' => $fakeBase64,
                'latitude' => -6.200010,
                'longitude' => 106.816670,
                'jarak' => 2,
            ])
            ->assertSessionHas('error');

        // 3. Pukul 13:40 untuk sesi siang (mulai 13:20 + 15m = 13:35 -> terlambat 5 menit)
        Carbon::setTestNow(Carbon::parse('2026-12-01 13:40:00'));
        $this->actingAs($mhs7A, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $sesiSiang->id,
                'foto' => $fakeBase64,
                'latitude' => -6.200010,
                'longitude' => 106.816670,
                'jarak' => 2,
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $presensiSiang = Presensi::where('nik', $mhs7A->nik)
            ->where('jadwal_kuliah_id', $sesiSiang->id)
            ->firstOrFail();
        $this->assertTrue($presensiSiang->isTerlambat());
        $this->assertSame(5, $presensiSiang->terlambatMenit());

        // Kedua file selfie tersimpan terpisah
        $this->assertNotSame($presensiPagi->foto_in, $presensiSiang->foto_in);
        Storage::disk('public')->assertExists($presensiPagi->foto_in);
        Storage::disk('public')->assertExists($presensiSiang->foto_in);
    }

    public function test_presensi_rejects_outside_time_window_and_wrong_class(): void
    {
        $this->aturKampus();
        $mhs7A = $this->buatMahasiswa('320260001', 'Cohort-7', 'A');

        $sesi7A = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Matematika Diskrit A',
        ]);

        $sesi7B = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'B',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Matematika Diskrit B',
        ]);

        $fakeBase64 = 'data:image/jpeg;base64,'.base64_encode('selfie-jpg');

        // Terlalu awal (07:30, padahal baru buka 07:45)
        Carbon::setTestNow(Carbon::parse('2026-12-01 07:30:00'));
        $this->actingAs($mhs7A, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $sesi7A->id,
                'foto' => $fakeBase64,
                'latitude' => -6.200010,
                'longitude' => 106.816670,
                'jarak' => 2,
            ])
            ->assertSessionHas('error');

        // Mencoba absen di kelas B saat jam buka
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:05:00'));
        $this->actingAs($mhs7A, 'karyawan')
            ->post(route('presensi.store'), [
                'jadwal_kuliah_id' => $sesi7B->id,
                'foto' => $fakeBase64,
                'latitude' => -6.200010,
                'longitude' => 106.816670,
                'jarak' => 2,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('presensi', 0);
    }
}
