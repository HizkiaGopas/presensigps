<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $lokasiKampus = '-6.5269000,106.8763000';
        PengaturanKantor::firstOrCreate(
            ['id' => 1],
            [
                'lat_kantor' => -6.5269000,
                'lng_kantor' => 106.8763000,
                'radius_maks' => 150,
                'wajib_qr' => false,
            ],
        );

        $dosenData = [
            [
                'nidn_nip' => '123456',
                'nama_lengkap' => 'Budi Santoso',
                'gelar_atau_jabatan' => 'Dr.',
                'alias_pdf' => 'Budi Santoso',
                'email' => 'dosen@kantor.com',
                'no_hp' => '081210000001',
                'password' => 'password123',
            ],
            [
                'nidn_nip' => '198204152010',
                'nama_lengkap' => 'Siti Rahmawati',
                'gelar_atau_jabatan' => 'Dr. Ir.',
                'alias_pdf' => 'Siti Rahmawati',
                'email' => 'siti.rahmawati@unhan.ac.id',
                'no_hp' => '081210000002',
                'password' => 'password123',
            ],
            [
                'nidn_nip' => '198911032018',
                'nama_lengkap' => 'Hendra Wijaya',
                'gelar_atau_jabatan' => 'M.Kom.',
                'alias_pdf' => 'Hendra Wijaya',
                'email' => 'hendra.wijaya@unhan.ac.id',
                'no_hp' => '081210000003',
                'password' => 'password123',
            ],
        ];

        $dosenMap = [];
        foreach ($dosenData as $item) {
            $dosenMap[$item['nidn_nip']] = Dosen::firstOrCreate(
                ['nidn_nip' => $item['nidn_nip']],
                $item,
            );
        }

        $mahasiswaData = [
            ['nik' => '320260001', 'nama_lengkap' => 'Ahmad Fauzi', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260001', 'profil' => 'utama'],
            ['nik' => '320260002', 'nama_lengkap' => 'Nadia Putri Lestari', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260002', 'profil' => 'teladan'],
            ['nik' => '320260003', 'nama_lengkap' => 'Rizky Pratama', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260003', 'profil' => 'teladan'],
            ['nik' => '320260004', 'nama_lengkap' => 'Dewi Kartika Sari', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260004', 'profil' => 'campuran'],
            ['nik' => '320260005', 'nama_lengkap' => 'Bagas Saputra', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260005', 'profil' => 'campuran'],
            ['nik' => '320260006', 'nama_lengkap' => 'Intan Permata', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260006', 'profil' => 'teladan'],
            ['nik' => '320260007', 'nama_lengkap' => 'Fajar Nugroho', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260007', 'profil' => 'rawan'],
            ['nik' => '320260008', 'nama_lengkap' => 'Salsa Billa Zahra', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260008', 'profil' => 'campuran'],
            ['nik' => '320260009', 'nama_lengkap' => 'Dimas Arya Kusuma', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260009', 'profil' => 'rawan'],
            ['nik' => '320260010', 'nama_lengkap' => 'Putri Maharani', 'cohort' => 'Cohort-7', 'kelas' => 'A', 'no_hp' => '081320260010', 'profil' => 'teladan'],
            ['nik' => '320250001', 'nama_lengkap' => 'Muhammad Ilham', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250001', 'profil' => 'teladan'],
            ['nik' => '320250002', 'nama_lengkap' => 'Aulia Rahma', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250002', 'profil' => 'campuran'],
            ['nik' => '320250003', 'nama_lengkap' => 'Galih Prakoso', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250003', 'profil' => 'rawan'],
            ['nik' => '320250004', 'nama_lengkap' => 'Tiara Anindita', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250004', 'profil' => 'teladan'],
            ['nik' => '320250005', 'nama_lengkap' => 'Bayu Setiawan', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250005', 'profil' => 'campuran'],
            ['nik' => '320250006', 'nama_lengkap' => 'Rina Marlina', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250006', 'profil' => 'teladan'],
            ['nik' => '320250007', 'nama_lengkap' => 'Eko Prasetyo', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250007', 'profil' => 'rawan'],
            ['nik' => '320250008', 'nama_lengkap' => 'Maya Puspita', 'cohort' => 'Cohort-6', 'kelas' => 'B', 'no_hp' => '081320250008', 'profil' => 'campuran'],
        ];

        $profilMap = [];
        $mahasiswaByKelas = [
            'Cohort-7|A' => [],
            'Cohort-6|B' => [],
        ];

        foreach ($mahasiswaData as $mhs) {
            $profilMap[$mhs['nik']] = $mhs['profil'];
            $record = Karyawan::firstOrCreate(
                ['nik' => $mhs['nik']],
                [
                    'nama_lengkap' => $mhs['nama_lengkap'],
                    'jabatan' => 'Mahasiswa Informatika',
                    'cohort' => $mhs['cohort'],
                    'kelas' => $mhs['kelas'],
                    'no_hp' => $mhs['no_hp'],
                    'password' => 'password123',
                ],
            );
            $key = $mhs['cohort'].'|'.$mhs['kelas'];
            $mahasiswaByKelas[$key][] = $record;
        }

        $mataKuliahList = [
            [
                'nama' => 'Keamanan Siber dan Kriptografi Pertahanan',
                'dosen_nidn' => '123456',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:40:00',
            ],
            [
                'nama' => 'Rekayasa Perangkat Lunak Berbasis Arsitektur Microservices Terdistribusi',
                'dosen_nidn' => '198204152010',
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:40:00',
            ],
            [
                'nama' => 'Kecerdasan Buatan untuk Analisis Intelijen',
                'dosen_nidn' => '198911032018',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:40:00',
            ],
            [
                'nama' => 'Jaringan Komputer dan Komunikasi Taktis',
                'dosen_nidn' => '123456',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:40:00',
            ],
            [
                'nama' => 'Basis Data Terdistribusi',
                'dosen_nidn' => '198204152010',
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:40:00',
            ],
        ];

        $pengajuanData = [
            [
                'nik' => '320260001',
                'tgl_mulai' => '2026-12-07',
                'tgl_selesai' => '2026-12-07',
                'jenis' => 'izin',
                'keterangan' => 'Mengikuti kegiatan seminar nasional ketahanan siber sebagai perwakilan mahasiswa Prodi Informatika.',
                'status' => 'disetujui',
                'alasan_tolak' => null,
            ],
            [
                'nik' => '320260001',
                'tgl_mulai' => '2026-12-14',
                'tgl_selesai' => '2026-12-14',
                'jenis' => 'sakit',
                'keterangan' => 'Demam tinggi dan istirahat sesuai surat keterangan dokter dari poliklinik kampus.',
                'status' => 'disetujui',
                'alasan_tolak' => null,
            ],
            [
                'nik' => '320260001',
                'tgl_mulai' => '2026-12-21',
                'tgl_selesai' => '2026-12-22',
                'jenis' => 'izin',
                'keterangan' => 'Permohonan izin menghadiri kegiatan keluarga mendesak di luar kota sekaligus mendampingi orang tua untuk pemeriksaan kesehatan lanjutan di rumah sakit rujukan provinsi sehingga tidak dapat mengikuti perkuliahan tatap muka sementara waktu.',
                'status' => 'menunggu',
                'alasan_tolak' => null,
            ],
            [
                'nik' => '320260004',
                'tgl_mulai' => '2026-11-16',
                'tgl_selesai' => '2026-11-17',
                'jenis' => 'sakit',
                'keterangan' => 'Rawat jalan akibat infeksi saluran pernapasan akut dan disarankan istirahat dua hari.',
                'status' => 'disetujui',
                'alasan_tolak' => null,
            ],
            [
                'nik' => '320260005',
                'tgl_mulai' => '2026-12-09',
                'tgl_selesai' => '2026-12-09',
                'jenis' => 'izin',
                'keterangan' => 'Keperluan administrasi kependudukan di kantor kecamatan domisili asal.',
                'status' => 'ditolak',
                'alasan_tolak' => 'Mohon lampirkan surat pengantar atau bukti jadwal resmi dari instansi terkait.',
            ],
            [
                'nik' => '320260008',
                'tgl_mulai' => '2026-11-23',
                'tgl_selesai' => '2026-11-23',
                'jenis' => 'izin',
                'keterangan' => 'Menjadi panitia kegiatan pengabdian masyarakat tingkat fakultas.',
                'status' => 'disetujui',
                'alasan_tolak' => null,
            ],
            [
                'nik' => '320260007',
                'tgl_mulai' => '2026-12-02',
                'tgl_selesai' => '2026-12-03',
                'jenis' => 'sakit',
                'keterangan' => 'Sakit perut akut dan harus menjalani pemeriksaan laboratorium.',
                'status' => 'ditolak',
                'alasan_tolak' => 'Surat keterangan dokter belum dilampirkan pada pengajuan.',
            ],
            [
                'nik' => '320250002',
                'tgl_mulai' => '2026-11-19',
                'tgl_selesai' => '2026-11-19',
                'jenis' => 'izin',
                'keterangan' => 'Mengikuti wawancara beasiswa penelitian tugas akhir bersama mitra industri.',
                'status' => 'disetujui',
                'alasan_tolak' => null,
            ],
            [
                'nik' => '320250005',
                'tgl_mulai' => '2026-12-10',
                'tgl_selesai' => '2026-12-11',
                'jenis' => 'sakit',
                'keterangan' => 'Migrain berat disertai demam dan membutuhkan istirahat penuh di asrama.',
                'status' => 'disetujui',
                'alasan_tolak' => null,
            ],
            [
                'nik' => '320250008',
                'tgl_mulai' => '2026-12-17',
                'tgl_selesai' => '2026-12-17',
                'jenis' => 'izin',
                'keterangan' => 'Menghadiri upacara wisuda saudara kandung di luar kota dengan izin orang tua.',
                'status' => 'menunggu',
                'alasan_tolak' => null,
            ],
        ];

        $approvedIzinDates = [];
        foreach ($pengajuanData as $item) {
            PengajuanIzin::updateOrCreate(
                [
                    'nik' => $item['nik'],
                    'tgl_mulai' => $item['tgl_mulai'],
                    'tgl_selesai' => $item['tgl_selesai'],
                    'jenis' => $item['jenis'],
                ],
                [
                    'keterangan' => $item['keterangan'],
                    'status' => $item['status'],
                    'alasan_tolak' => $item['alasan_tolak'],
                ],
            );

            if ($item['status'] === 'disetujui') {
                $cursor = Carbon::parse($item['tgl_mulai']);
                $end = Carbon::parse($item['tgl_selesai']);
                while ($cursor->lessThanOrEqualTo($end)) {
                    $approvedIzinDates[$item['nik']][$cursor->toDateString()] = true;
                    $cursor->addDay();
                }
            }
        }

        $startDate = Carbon::parse('2026-11-02');
        $endDate = Carbon::parse('2026-12-23');
        $pertemuanCounter = [];
        $sessionIndexByKelas = [
            'Cohort-7|A' => 0,
            'Cohort-6|B' => 0,
        ];

        $date = $startDate->copy();
        while ($date->lessThanOrEqualTo($endDate)) {
            $dayOfWeek = $date->dayOfWeekIso;
            $tglStr = $date->toDateString();
            $mingguKe = (int) $date->weekOfYear;

            $slotConfigs = [];
            if ($dayOfWeek === 1) {
                $slotConfigs[] = ['cohort' => 'Cohort-7', 'kelas' => 'A', 'mk' => $mataKuliahList[0]];
            } elseif ($dayOfWeek === 2) {
                $slotConfigs[] = ['cohort' => 'Cohort-6', 'kelas' => 'B', 'mk' => $mataKuliahList[3]];
            } elseif ($dayOfWeek === 3) {
                $slotConfigs[] = ['cohort' => 'Cohort-7', 'kelas' => 'A', 'mk' => $mataKuliahList[1]];
                $slotConfigs[] = ['cohort' => 'Cohort-6', 'kelas' => 'B', 'mk' => $mataKuliahList[4]];
            } elseif ($dayOfWeek === 4) {
                $slotConfigs[] = ['cohort' => 'Cohort-6', 'kelas' => 'B', 'mk' => $mataKuliahList[1]];
            } elseif ($dayOfWeek === 5) {
                $slotConfigs[] = ['cohort' => 'Cohort-7', 'kelas' => 'A', 'mk' => $mataKuliahList[2]];
            }

            foreach ($slotConfigs as $slot) {
                $mk = $slot['mk'];
                $dosen = $dosenMap[$mk['dosen_nidn']];
                $kelasKey = $slot['cohort'].'|'.$slot['kelas'];
                $pertemuanKey = $kelasKey.'|'.$mk['nama'];
                $pertemuanCounter[$pertemuanKey] = ($pertemuanCounter[$pertemuanKey] ?? 0) + 1;
                $sessionIndex = $sessionIndexByKelas[$kelasKey];
                $sessionIndexByKelas[$kelasKey]++;

                $jadwal = JadwalKuliah::updateOrCreate(
                    [
                        'tanggal' => $tglStr,
                        'cohort' => $slot['cohort'],
                        'kelas' => $slot['kelas'],
                        'jam_mulai' => $mk['jam_mulai'],
                        'sumber_file' => 'demo-seeder',
                    ],
                    [
                        'minggu_ke' => $mingguKe,
                        'tahun_akademik' => '2026/2027',
                        'jam_selesai' => $mk['jam_selesai'],
                        'pertemuan_ke' => $pertemuanCounter[$pertemuanKey],
                        'mata_kuliah' => $mk['nama'],
                        'dosen_pengampu' => $dosen->labelNama(),
                        'buka_sebelum_menit' => 15,
                        'toleransi_terlambat_menit' => 15,
                    ],
                );

                $jadwal->dosen()->syncWithoutDetaching([$dosen->id]);

                $isTodaySession = $tglStr === '2026-12-23';
                $mulai = Carbon::createFromFormat('Y-m-d H:i:s', "{$tglStr} {$mk['jam_mulai']}");
                $dosenTerlambatBuka = $mk['dosen_nidn'] === '198204152010' && ($sessionIndex % 4 === 2);

                foreach ($mahasiswaByKelas[$kelasKey] as $mhsIndex => $mhs) {
                    $nik = $mhs->nik;
                    if (! empty($approvedIzinDates[$nik][$tglStr])) {
                        continue;
                    }

                    if ($isTodaySession && $nik === '320260001') {
                        continue;
                    }

                    $profil = $profilMap[$nik];
                    $seed = ($sessionIndex * 7 + $mhsIndex * 3 + (int) substr($nik, -2)) % 10;
                    $hadir = true;
                    $terlambatMenit = 0;

                    if ($profil === 'utama') {
                        if (in_array($tglStr, ['2026-11-13', '2026-12-04', '2026-12-16'], true)) {
                            $terlambatMenit = 22 + ($sessionIndex % 8);
                        } else {
                            $terlambatMenit = 4 + ($sessionIndex % 6);
                        }
                    } elseif ($profil === 'teladan') {
                        $hadir = true;
                        $terlambatMenit = 2 + ($seed % 9);
                    } elseif ($profil === 'campuran') {
                        if ($seed === 9) {
                            $hadir = false;
                        } elseif ($seed >= 6) {
                            $terlambatMenit = 20 + ($seed % 14);
                        } else {
                            $terlambatMenit = 3 + ($seed % 9);
                        }
                    } else {
                        if ($seed >= 5) {
                            $hadir = false;
                        } elseif ($seed >= 3) {
                            $terlambatMenit = 24 + ($seed % 12);
                        } else {
                            $terlambatMenit = 6 + ($seed % 6);
                        }
                    }

                    if ($dosenTerlambatBuka && $hadir && $terlambatMenit < 20) {
                        $terlambatMenit = 18 + ($seed % 6);
                    }

                    if (! $hadir) {
                        continue;
                    }

                    $jamIn = $mulai->copy()->addMinutes($terlambatMenit)->format('H:i:s');

                    Presensi::updateOrCreate(
                        [
                            'nik' => $nik,
                            'jadwal_kuliah_id' => $jadwal->id,
                        ],
                        [
                            'tgl_presensi' => $tglStr,
                            'jam_in' => $jamIn,
                            'foto_in' => null,
                            'lokasi_in' => $lokasiKampus,
                        ],
                    );
                }
            }

            $date->addDay();
        }
    }
}
