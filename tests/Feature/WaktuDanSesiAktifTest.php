<?php

namespace Tests\Feature;

use App\Imports\MahasiswaImport;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\Presensi;
use App\Support\AkademikNormalizer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class WaktuDanSesiAktifTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatMahasiswa(string $nim, string $cohort = 'Cohort-7', ?string $kelas = 'A'): Karyawan
    {
        return Karyawan::create([
            'nik' => $nim,
            'nama_lengkap' => "Mhs {$nim}",
            'cohort' => $cohort,
            'kelas' => $kelas,
            'password' => 'rahasia123',
        ]);
    }

    public function test_application_timezone_defaults_to_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
    }

    public function test_jadwal_kuliah_carbon_methods_normalize_dot_time_and_use_asia_jakarta(): void
    {
        $jadwal = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '8.00',
            'jam_selesai' => '09.40',
            'mata_kuliah' => 'Sistem Operasi',
        ]);

        $mulai = $jadwal->mulaiCarbon();
        $selesai = $jadwal->selesaiCarbon();
        $buka = $jadwal->waktuBukaPresensi();
        $batas = $jadwal->batasTepatWaktu();

        $this->assertSame('Asia/Jakarta', $mulai->timezoneName);
        $this->assertSame('Asia/Jakarta', $selesai->timezoneName);
        $this->assertSame('Asia/Jakarta', $buka->timezoneName);
        $this->assertSame('Asia/Jakarta', $batas->timezoneName);

        $this->assertSame('2026-12-01 08:00:00', $mulai->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 09:40:00', $selesai->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 07:45:00', $buka->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 08:15:00', $batas->format('Y-m-d H:i:s'));

        $this->assertFalse($jadwal->isSedangBuka(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 07:44:59', 'Asia/Jakarta')));
        $this->assertTrue($jadwal->isSedangBuka(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 07:45:00', 'Asia/Jakarta')));
        $this->assertTrue($jadwal->isSedangBuka(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 09:40:00', 'Asia/Jakarta')));
        $this->assertFalse($jadwal->isSedangBuka(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 09:40:01', 'Asia/Jakarta')));

        $this->assertTrue($jadwal->isSedangBuka(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 01:00:00', 'UTC')));
        $this->assertFalse($jadwal->isSedangBuka(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 03:00:00', 'UTC')));
    }

    public function test_default_session_selects_with_priority_open_then_upcoming_then_last_in_presensi_and_dashboard(): void
    {
        $mhs = $this->buatMahasiswa('320260010');

        $sesiPagi = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Sesi Pagi',
        ]);

        $sesiSiang = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:40:00',
            'mata_kuliah' => 'Sesi Siang',
        ]);

        $sesiSore = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '14:40:00',
            'mata_kuliah' => 'Sesi Sore',
        ]);

        Carbon::setTestNow(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 07:00:00', 'Asia/Jakarta'));

        $this->actingAs($mhs, 'karyawan')
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertViewHas('jadwalTerpilih', fn (?JadwalKuliah $j): bool => $j?->id === $sesiPagi->id);

        $this->actingAs($mhs, 'karyawan')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Sesi Buka')
            ->assertViewHas('sesiAktif', fn (?array $s): bool => ($s['jadwal']->id ?? null) === $sesiPagi->id);

        Carbon::setTestNow(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 09:42:00', 'Asia/Jakarta'));

        $this->actingAs($mhs, 'karyawan')
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertViewHas('jadwalTerpilih', fn (?JadwalKuliah $j): bool => $j?->id === $sesiSiang->id);

        $this->actingAs($mhs, 'karyawan')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Sesi Buka')
            ->assertViewHas('sesiAktif', fn (?array $s): bool => ($s['jadwal']->id ?? null) === $sesiSiang->id);

        Carbon::setTestNow(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 09:50:00', 'Asia/Jakarta'));

        $this->actingAs($mhs, 'karyawan')
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertViewHas('jadwalTerpilih', fn (?JadwalKuliah $j): bool => $j?->id === $sesiSiang->id);

        $this->actingAs($mhs, 'karyawan')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sesi Buka')
            ->assertViewHas('sesiAktif', fn (?array $s): bool => ($s['jadwal']->id ?? null) === $sesiSiang->id);

        Presensi::create([
            'nik' => $mhs->nik,
            'jadwal_kuliah_id' => $sesiSiang->id,
            'tgl_presensi' => '2026-12-01',
            'jam_in' => '09:50:00',
        ]);

        $this->actingAs($mhs, 'karyawan')
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertViewHas('jadwalTerpilih', fn (?JadwalKuliah $j): bool => $j?->id === $sesiSore->id);

        $this->actingAs($mhs, 'karyawan')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Sesi Buka')
            ->assertViewHas('sesiAktif', fn (?array $s): bool => ($s['jadwal']->id ?? null) === $sesiSore->id);

        Carbon::setTestNow(Carbon::createFromFormat('Y-m-d H:i:s', '2026-12-01 16:00:00', 'Asia/Jakarta'));

        $this->actingAs($mhs, 'karyawan')
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertViewHas('jadwalTerpilih', fn (?JadwalKuliah $j): bool => $j?->id === $sesiSore->id);

        $this->actingAs($mhs, 'karyawan')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Sesi Buka')
            ->assertViewHas('sesiAktif', fn (?array $s): bool => ($s['jadwal']->id ?? null) === $sesiSore->id);
    }

    public function test_wib_midnight_boundary_matches_jakarta_date(): void
    {
        $mhs = $this->buatMahasiswa('320260020');

        $sesiWib = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:40:00',
            'mata_kuliah' => 'Pemrograman Web',
        ]);

        Carbon::setTestNow(Carbon::createFromFormat('Y-m-d H:i:s', '2026-11-30 23:50:00', 'UTC'));

        $this->actingAs($mhs, 'karyawan')
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertSee('Pemrograman Web')
            ->assertViewHas('jadwalTerpilih', fn (?JadwalKuliah $j): bool => $j?->id === $sesiWib->id);

        $this->actingAs($mhs, 'karyawan')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sesi Buka')
            ->assertViewHas('sesiAktif', fn (?array $s): bool => ($s['jadwal']->id ?? null) === $sesiWib->id);
    }

    public function test_akademik_normalizer_works_across_models_scope_and_import(): void
    {
        $this->assertSame('Cohort-7', AkademikNormalizer::cohort('7'));
        $this->assertSame('Cohort-7', AkademikNormalizer::cohort('cohort 7'));
        $this->assertSame('Cohort-5', AkademikNormalizer::cohort('COHORT-5'));
        $this->assertSame('Cohort-4', AkademikNormalizer::cohort('angkatan 4'));
        $this->assertNull(AkademikNormalizer::cohort(''));
        $this->assertNull(AkademikNormalizer::cohort('Tidak Valid'));

        $this->assertSame('A', AkademikNormalizer::kelas('a'));
        $this->assertSame('B', AkademikNormalizer::kelas('Kelas b'));
        $this->assertSame('D', AkademikNormalizer::kelas('  D '));
        $this->assertNull(AkademikNormalizer::kelas('umum'));
        $this->assertNull(AkademikNormalizer::kelas('-'));
        $this->assertNull(AkademikNormalizer::kelas('E'));

        $mhs = $this->buatMahasiswa('320260030', 'cohort 7', 'kelas b');
        $this->assertSame('Cohort-7', $mhs->cohort);
        $this->assertSame('B', $mhs->kelas);

        $jadwalKelasB = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => '7',
            'kelas' => 'b',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Struktur Data B',
        ]);

        $jadwalGabungan = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'COHORT 7',
            'kelas' => 'umum',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:40:00',
            'mata_kuliah' => 'Kuliah Umum',
        ]);

        JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => '7',
            'kelas' => 'c',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Struktur Data C',
        ]);

        $this->assertSame('Cohort-7', $jadwalKelasB->cohort);
        $this->assertSame('B', $jadwalKelasB->kelas);
        $this->assertNull($jadwalGabungan->kelas);

        $mahasiswaMentah = new Karyawan([
            'nik' => '320260031',
            'cohort' => 'cohort 7',
            'kelas' => 'kelas b',
        ]);

        $hasil = JadwalKuliah::query()
            ->untukMahasiswa($mahasiswaMentah)
            ->pluck('mata_kuliah')
            ->all();

        $this->assertEqualsCanonicalizing(['Struktur Data B', 'Kuliah Umum'], $hasil);

        $import = new MahasiswaImport('password123', false);
        $import->collection(new Collection([
            ['nim' => '320260040', 'nama_lengkap' => 'Budi Santoso', 'cohort' => 'cohort 6', 'kelas' => 'c'],
            ['nim' => '320260041', 'nama_lengkap' => 'Siti Aminah', 'cohort' => '5', 'kelas' => 'umum'],
            ['nim' => '320260042', 'nama_lengkap' => 'Rudi Hartono', 'cohort' => 'Cohort-9', 'kelas' => 'a'],
        ]));

        $this->assertSame(2, $import->inserted);
        $this->assertCount(1, $import->errors);

        $budi = Karyawan::findOrFail('320260040');
        $siti = Karyawan::findOrFail('320260041');
        $this->assertSame('Cohort-6', $budi->cohort);
        $this->assertSame('C', $budi->kelas);
        $this->assertSame('Cohort-5', $siti->cohort);
        $this->assertNull($siti->kelas);
    }
}
