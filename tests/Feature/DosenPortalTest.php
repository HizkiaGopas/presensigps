<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DosenPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_can_log_in_with_nidn_nip_and_logout_without_invalidating_karyawan_guard(): void
    {
        $dosenUser = User::factory()->create([
            'email' => 'dosen@kantor.com',
            'nim' => '123456',
            'role' => 'dosen',
            'password' => 'rahasia123',
        ]);

        $this->post(route('proseslogin'), [
            'nim' => '123456',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dosen.dashboard'));

        $this->assertAuthenticatedAs($dosenUser, 'web');
        Auth::guard('web')->logout();

        $dosen = Dosen::create([
            'nidn_nip' => '198701012010',
            'nama_lengkap' => 'Dr. Jonson',
            'password' => 'rahasia123',
        ]);

        $mahasiswa = Karyawan::create([
            'nik' => '320260001',
            'nama_lengkap' => 'Mahasiswa Uji',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);

        $this->get(route('dosen.dashboard'))->assertRedirect(route('dosen.login'));

        $this->post(route('dosen.login.proses'), [
            'nidn_nip' => '198701012010',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dosen.dashboard'));

        $this->assertAuthenticatedAs($dosen, 'dosen');

        $this->actingAs($mahasiswa, 'karyawan');
        $this->post(route('dosen.logout'))
            ->assertRedirect(route('dosen.login'));

        $this->assertGuest('dosen');
        $this->assertAuthenticatedAs($mahasiswa, 'karyawan');
    }

    public function test_dosen_can_monitor_class_attendance_and_is_blocked_from_other_lecturers_classes(): void
    {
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

        $mhsHadir = Karyawan::create([
            'nik' => '320260001',
            'nama_lengkap' => 'Andi Tepat',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);
        $mhsTelat = Karyawan::create([
            'nik' => '320260002',
            'nama_lengkap' => 'Budi Telat',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);
        $mhsIzin = Karyawan::create([
            'nik' => '320260003',
            'nama_lengkap' => 'Citra Sakit',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);
        Karyawan::create([
            'nik' => '320260004',
            'nama_lengkap' => 'Doni Alpa',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);

        $jadwal1 = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Kriptografi',
        ]);
        $jadwal1->dosen()->sync([$dosen1->id]);

        $jadwal2 = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-6',
            'kelas' => 'B',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:40:00',
            'mata_kuliah' => 'Basis Data',
        ]);
        $jadwal2->dosen()->sync([$dosen2->id]);

        Presensi::create([
            'nik' => $mhsHadir->nik,
            'jadwal_kuliah_id' => $jadwal1->id,
            'tgl_presensi' => '2026-12-01',
            'jam_in' => '08:05:00',
        ]);
        Presensi::create([
            'nik' => $mhsTelat->nik,
            'jadwal_kuliah_id' => $jadwal1->id,
            'tgl_presensi' => '2026-12-01',
            'jam_in' => '08:25:00',
        ]);
        PengajuanIzin::create([
            'nik' => $mhsIzin->nik,
            'tgl_mulai' => '2026-12-01',
            'tgl_selesai' => '2026-12-02',
            'jenis' => 'sakit',
            'keterangan' => 'Demam',
            'status' => 'disetujui',
        ]);

        // Dashboard dosen1 hanya menampilkan jadwal1
        $this->actingAs($dosen1, 'dosen')
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Kriptografi')
            ->assertDontSee('Basis Data');

        // Detail sesi jadwal1 menampilkan keempat status dengan tepat
        $showResp = $this->actingAs($dosen1, 'dosen')
            ->get(route('dosen.jadwal.show', $jadwal1));

        $showResp->assertOk()
            ->assertSee('Andi Tepat')
            ->assertSee('Hadir Tepat Waktu')
            ->assertSee('Budi Telat')
            ->assertSee('Terlambat (+10 menit)')
            ->assertSee('Citra Sakit')
            ->assertSee('Sakit (Disetujui Admin)')
            ->assertSee('Doni Alpa')
            ->assertSee('Belum Hadir');

        // Ekspor Excel & PDF sesi
        $this->actingAs($dosen1, 'dosen')
            ->get(route('dosen.jadwal.export.excel', $jadwal1))
            ->assertOk();

        $this->actingAs($dosen1, 'dosen')
            ->get(route('dosen.jadwal.export.pdf', $jadwal1))
            ->assertOk();

        // Dosen1 dilarang melihat kelas milik Dosen2 (403)
        $this->actingAs($dosen1, 'dosen')
            ->get(route('dosen.jadwal.show', $jadwal2))
            ->assertForbidden();
    }
}
