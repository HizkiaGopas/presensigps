<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateFileAccessTest extends TestCase
{
    use RefreshDatabase;

    private function buatMahasiswa(string $nik, string $nama): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);
    }

    private function buatDosen(string $nidn, string $nama): Dosen
    {
        return Dosen::create([
            'nidn_nip' => $nidn,
            'nama_lengkap' => $nama,
            'password' => 'password123',
        ]);
    }

    private function buatJadwal(): JadwalKuliah
    {
        return JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Kriptografi',
        ]);
    }

    private function buatPresensi(string $nik, ?JadwalKuliah $jadwal = null): Presensi
    {
        Storage::disk('local')->put('uploads/absensi/foto-selfie.jpg', 'isi-foto-selfie');

        return Presensi::create([
            'nik' => $nik,
            'jadwal_kuliah_id' => $jadwal?->id,
            'tgl_presensi' => '2026-12-01',
            'jam_in' => '08:05:00',
            'foto_in' => 'uploads/absensi/foto-selfie.jpg',
            'lokasi_in' => '-6.2000,106.8166',
        ]);
    }

    private function buatPengajuan(string $nik): PengajuanIzin
    {
        Storage::disk('local')->put('uploads/lampiran_izin/surat.pdf', 'isi-surat');

        return PengajuanIzin::create([
            'nik' => $nik,
            'tgl_mulai' => '2026-12-02',
            'tgl_selesai' => '2026-12-03',
            'jenis' => 'sakit',
            'keterangan' => 'Demam',
            'lampiran' => 'uploads/lampiran_izin/surat.pdf',
            'status' => 'menunggu',
        ]);
    }

    public function test_pemilik_mahasiswa_dapat_mengakses_foto_absensi(): void
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa('320260001', 'Pemilik Foto');
        $presensi = $this->buatPresensi($mahasiswa->nik);

        $this->actingAs($mahasiswa, 'karyawan')
            ->get(route('files.absensi', $presensi))
            ->assertOk();
    }

    public function test_dosen_pengampu_dapat_mengakses_foto_absensi(): void
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa('320260001', 'Mahasiswa Uji');
        $dosen = $this->buatDosen('19880101', 'Dosen Pengampu');
        $jadwal = $this->buatJadwal();
        $jadwal->dosen()->sync([$dosen->id]);
        $presensi = $this->buatPresensi($mahasiswa->nik, $jadwal);

        $this->actingAs($dosen, 'dosen')
            ->get(route('files.absensi', $presensi))
            ->assertOk();
    }

    public function test_admin_dapat_mengakses_foto_absensi(): void
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa('320260001', 'Mahasiswa Uji');
        $presensi = $this->buatPresensi($mahasiswa->nik);
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->get(route('files.absensi', $presensi))
            ->assertOk();
    }

    public function test_mahasiswa_lain_tidak_dapat_mengakses_foto_absensi(): void
    {
        Storage::fake('local');
        $pemilik = $this->buatMahasiswa('320260001', 'Pemilik');
        $lain = $this->buatMahasiswa('320260002', 'Mahasiswa Lain');
        $presensi = $this->buatPresensi($pemilik->nik);

        $this->actingAs($lain, 'karyawan')
            ->get(route('files.absensi', $presensi))
            ->assertForbidden();
    }

    public function test_dosen_lain_tidak_dapat_mengakses_foto_absensi(): void
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa('320260001', 'Mahasiswa Uji');
        $dosenPengampu = $this->buatDosen('19880101', 'Dosen Pengampu');
        $dosenLain = $this->buatDosen('19880202', 'Dosen Lain');
        $jadwal = $this->buatJadwal();
        $jadwal->dosen()->sync([$dosenPengampu->id]);
        $presensi = $this->buatPresensi($mahasiswa->nik, $jadwal);

        $this->actingAs($dosenLain, 'dosen')
            ->get(route('files.absensi', $presensi))
            ->assertForbidden();
    }

    public function test_pemilik_mahasiswa_dan_admin_dapat_mengakses_lampiran_izin(): void
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa('320260001', 'Pemilik Izin');
        $pengajuan = $this->buatPengajuan($mahasiswa->nik);

        $this->actingAs($mahasiswa, 'karyawan')
            ->get(route('files.izin', $pengajuan))
            ->assertOk();

        $this->actingAs(User::factory()->create(), 'web')
            ->get(route('files.izin', $pengajuan))
            ->assertOk();
    }

    public function test_mahasiswa_lain_dan_dosen_tidak_dapat_mengakses_lampiran_izin(): void
    {
        Storage::fake('local');
        $pemilik = $this->buatMahasiswa('320260001', 'Pemilik Izin');
        $lain = $this->buatMahasiswa('320260002', 'Mahasiswa Lain');
        $dosen = $this->buatDosen('19880101', 'Dosen Uji');
        $pengajuan = $this->buatPengajuan($pemilik->nik);

        $this->actingAs($lain, 'karyawan')
            ->get(route('files.izin', $pengajuan))
            ->assertForbidden();

        $this->actingAs($dosen, 'dosen')
            ->get(route('files.izin', $pengajuan))
            ->assertForbidden();
    }

    public function test_tamu_dan_berkas_hilang_tidak_dapat_diakses(): void
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa('320260001', 'Pemilik');
        $presensi = $this->buatPresensi($mahasiswa->nik);

        $this->get(route('files.absensi', $presensi))->assertForbidden();

        Storage::disk('local')->delete('uploads/absensi/foto-selfie.jpg');

        $this->actingAs($mahasiswa, 'karyawan')
            ->get(route('files.absensi', $presensi))
            ->assertNotFound();
    }
}
