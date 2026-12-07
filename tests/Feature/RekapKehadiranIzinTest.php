<?php

namespace Tests\Feature;

use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Services\RekapKehadiranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapKehadiranIzinTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_pengajuan_disetujui_yang_dihitung_sebagai_izin(): void
    {
        $mahasiswa = Karyawan::create([
            'nik' => '320260001',
            'nama_lengkap' => 'Mahasiswa Izin',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'password' => 'password123',
        ]);

        $jadwal = JadwalKuliah::create([
            'tanggal' => '2026-12-01',
            'cohort' => 'Cohort-7',
            'kelas' => 'A',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'mata_kuliah' => 'Kriptografi',
        ]);

        $pengajuan = PengajuanIzin::create([
            'nik' => $mahasiswa->nik,
            'tgl_mulai' => '2026-12-01',
            'tgl_selesai' => '2026-12-01',
            'jenis' => 'izin',
            'keterangan' => 'Keperluan keluarga',
            'status' => 'menunggu',
        ]);

        $layanan = app(RekapKehadiranService::class);

        $hasilMenunggu = $layanan->daftarHadirSesi($jadwal);
        $this->assertSame(0, $hasilMenunggu['summary']['izin_sakit']);
        $this->assertSame('belum_hadir', $hasilMenunggu['rows']->first()['status']);

        $pengajuan->update(['status' => 'disetujui']);

        $hasilDisetujui = $layanan->daftarHadirSesi($jadwal->fresh());
        $this->assertSame(1, $hasilDisetujui['summary']['izin_sakit']);
        $this->assertSame('izin', $hasilDisetujui['rows']->first()['status']);
    }
}
