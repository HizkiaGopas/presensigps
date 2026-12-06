<?php

namespace App\Imports;

use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MahasiswaImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public int $inserted = 0;

    public int $updated = 0;

    /** @var array<int, array{baris: int, nim: string, pesan: string}> */
    public array $errors = [];

    public function __construct(
        private readonly ?string $defaultPassword = null,
        private readonly bool $updateExisting = false,
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $baris = $index + 2; // Baris 1 adalah heading
            $nim = trim((string) ($row['nim'] ?? $row['nik'] ?? ''));
            $nama = trim((string) ($row['nama_lengkap'] ?? $row['nama'] ?? ''));
            $cohortRaw = trim((string) ($row['cohort'] ?? $row['angkatan'] ?? ''));
            $kelasRaw = trim((string) ($row['kelas'] ?? ''));
            $noHp = trim((string) ($row['no_hp'] ?? ''));
            $passwordRow = trim((string) ($row['password'] ?? ''));

            if ($nim === '' && $nama === '') {
                continue;
            }

            if ($nim === '' || mb_strlen($nim) > 20) {
                $this->errors[] = [
                    'baris' => $baris,
                    'nim' => $nim ?: '-',
                    'pesan' => 'NIM wajib diisi (maksimal 20 karakter).',
                ];

                continue;
            }

            if ($nama === '' || mb_strlen($nama) > 100) {
                $this->errors[] = [
                    'baris' => $baris,
                    'nim' => $nim,
                    'pesan' => 'Nama lengkap wajib diisi (maksimal 100 karakter).',
                ];

                continue;
            }

            $cohort = $this->normalisasiCohort($cohortRaw);
            if ($cohortRaw !== '' && $cohort === null) {
                $this->errors[] = [
                    'baris' => $baris,
                    'nim' => $nim,
                    'pesan' => "Cohort '{$cohortRaw}' tidak valid (gunakan Cohort-4 s/d Cohort-7).",
                ];

                continue;
            }

            $kelas = $this->normalisasiKelas($kelasRaw);
            if ($kelasRaw !== '' && ! in_array(mb_strtolower($kelasRaw), ['-', 'umum', 'gabungan'], true) && $kelas === null) {
                $this->errors[] = [
                    'baris' => $baris,
                    'nim' => $nim,
                    'pesan' => "Kelas '{$kelasRaw}' tidak valid (gunakan A, B, C, D, atau kosongkan).",
                ];

                continue;
            }

            $existing = Karyawan::find($nim);
            if ($existing && ! $this->updateExisting) {
                $this->errors[] = [
                    'baris' => $baris,
                    'nim' => $nim,
                    'pesan' => 'NIM sudah terdaftar.',
                ];

                continue;
            }

            $passwordFinal = $passwordRow !== '' ? $passwordRow : ($this->defaultPassword ?? '');
            if (! $existing && mb_strlen($passwordFinal) < 8) {
                $this->errors[] = [
                    'baris' => $baris,
                    'nim' => $nim,
                    'pesan' => 'Password baris atau password default minimal 8 karakter.',
                ];

                continue;
            }

            if ($existing) {
                $payload = [
                    'nama_lengkap' => $nama,
                    'cohort' => $cohort,
                    'kelas' => $kelas,
                    'no_hp' => $noHp !== '' ? mb_substr($noHp, 0, 20) : null,
                ];
                if ($passwordRow !== '' && mb_strlen($passwordRow) >= 8) {
                    $payload['password'] = $passwordRow;
                }
                $existing->update($payload);
                $this->updated++;
            } else {
                Karyawan::create([
                    'nik' => $nim,
                    'nama_lengkap' => $nama,
                    'cohort' => $cohort,
                    'kelas' => $kelas,
                    'no_hp' => $noHp !== '' ? mb_substr($noHp, 0, 20) : null,
                    'password' => $passwordFinal,
                ]);
                $this->inserted++;
            }
        }
    }

    private function normalisasiCohort(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^(?:cohort[-\s]*)?([4-7])$/iu', $raw, $m)) {
            $kandidat = 'Cohort-'.$m[1];

            return in_array($kandidat, JadwalKuliah::DAFTAR_COHORT, true) ? $kandidat : null;
        }

        return in_array($raw, JadwalKuliah::DAFTAR_COHORT, true) ? $raw : null;
    }

    private function normalisasiKelas(string $raw): ?string
    {
        if ($raw === '' || in_array(mb_strtolower($raw), ['-', 'umum', 'gabungan'], true)) {
            return null;
        }

        if (preg_match('/^(?:kelas\s*)?([a-d])$/iu', $raw, $m)) {
            $kandidat = strtoupper($m[1]);

            return in_array($kandidat, JadwalKuliah::DAFTAR_KELAS, true) ? $kandidat : null;
        }

        return null;
    }
}
