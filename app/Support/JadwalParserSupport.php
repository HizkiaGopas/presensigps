<?php

namespace App\Support;

use App\Models\Dosen;

class JadwalParserSupport
{
    private const BULAN_ID = [
        'januari' => 1,
        'februari' => 2,
        'maret' => 3,
        'april' => 4,
        'mei' => 5,
        'juni' => 6,
        'juli' => 7,
        'agustus' => 8,
        'september' => 9,
        'oktober' => 10,
        'november' => 11,
        'nopember' => 11,
        'desember' => 12,
    ];

    private const POLA_PANGKAT_GELAR = '(?:(?:Penata|Pembina|PPPK|Kolonel|Letkol|Lettu|Pratu|Mayjen|Marsda|Laksma)\b|(?:Dr|Prof|Ir)\.)';

    public static function ekstrakMingguKe(string $teks): ?int
    {
        if (preg_match('/#?\s*MINGGU\s*KE[\s\-:]*(\d{1,2})/iu', $teks, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    public static function ekstrakTahunAkademik(string $teks): ?string
    {
        if (preg_match('/(20\d{2})\s*[_\-\/]\s*(20\d{2})/u', $teks, $m)) {
            return $m[1].'/'.$m[2];
        }

        return null;
    }

    public static function parseTanggalIndonesia(string $teks): ?string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($teks));
        if ($clean === '') {
            return null;
        }

        $bulanPattern = implode('|', array_keys(self::BULAN_ID));
        $regex = '/\b(?:senin|selasa|rabu|kamis|jum[\'\x{2019}\s]?at|sabtu|minggu)\s*[,\-\x{2013}\s]*\s*(\d{1,2})\s*('.$bulanPattern.')\s*(20\d{2})\b/iu';

        if (! preg_match($regex, $clean, $m)) {
            return null;
        }

        $hari = (int) $m[1];
        $bulan = self::BULAN_ID[mb_strtolower($m[2])] ?? null;
        $tahun = (int) $m[3];

        if ($bulan === null || ! checkdate($bulan, $hari, $tahun)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
    }

    public static function parseRentangWaktu(string $teks): ?array
    {
        $clean = preg_replace('/\s+/u', ' ', trim($teks));
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[.:](\d{2})\s*[-–]+\s*(\d{1,2})[.:](\d{2})$/u', $clean, $m)) {
            return self::formatRentangWaktu((int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4]);
        }

        if (preg_match('/^(\d{1,2})[.:](\d{2})\s*(\d{1,2})[.:](\d{2})$/u', $clean, $m)) {
            return self::formatRentangWaktu((int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4]);
        }

        return null;
    }

    public static function cocokJamAwal(string $teks): ?string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($teks));
        if (preg_match('/^(\d{1,2})[.:](\d{2})\s*[-–]+$/u', $clean, $m)) {
            return self::formatJam((int) $m[1], (int) $m[2]);
        }

        return null;
    }

    public static function cocokJamTunggal(string $teks): ?string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($teks));
        if (preg_match('/^[-–]*\s*(\d{1,2})[.:](\d{2})$/u', $clean, $m)) {
            return self::formatJam((int) $m[1], (int) $m[2]);
        }

        return null;
    }

    public static function apakahTokenWaktu(string $teks): bool
    {
        $clean = preg_replace('/\s+/u', ' ', trim($teks));

        return self::parseRentangWaktu($clean) !== null
            || self::cocokJamAwal($clean) !== null
            || preg_match('/^(\d{1,2})[.:](\d{2})$/u', $clean) === 1;
    }

    public static function formatRentangWaktu(int $jam1, int $menit1, int $jam2, int $menit2): ?array
    {
        $mulai = self::formatJam($jam1, $menit1);
        $selesai = self::formatJam($jam2, $menit2);

        if ($mulai === null || $selesai === null || $mulai >= $selesai) {
            return null;
        }

        return [$mulai, $selesai];
    }

    public static function formatJam(int $jam, int $menit): ?string
    {
        if ($jam < 0 || $jam > 23 || $menit < 0 || $menit > 59) {
            return null;
        }

        return sprintf('%02d:%02d:00', $jam, $menit);
    }

    public static function harusDiabaikan(string $teks): bool
    {
        $clean = preg_replace('/\s+/u', ' ', trim($teks));
        if ($clean === '') {
            return true;
        }

        $polaDiabaikan = [
            '/^ishoma$/iu',
            '/pembersihan|persiapan\s+ibadah|ibadah\s+maghrib|maghrib,\s*ibadah|makan\s+malam|ibadah\s+isya/iu',
            '/diskusi\s+umum|persiapan\s+sidang|\bsempro\b|hotel\s+harris|peserta\s+\d+\s+orang|panitia\s+protokoler/iu',
            '/^rencana\s+jadwal|^#?\s*minggu\s+ke-/iu',
            '/^kaprodi\b|^nrp\.?\s*\d+|^bogor,\s*\d{1,2}\s+/iu',
            '/^\d{1,2}:\d{2}:\d{2}\s*(?:AM|PM)$/iu',
        ];

        foreach ($polaDiabaikan as $pola) {
            if (preg_match($pola, $clean) === 1) {
                return true;
            }
        }

        return false;
    }

    public static function parseTeksMataKuliah(string $raw): ?array
    {
        $clean = preg_replace('/\s+/u', ' ', trim($raw));
        if ($clean === '' || self::harusDiabaikan($clean)) {
            return null;
        }

        if (self::parseRentangWaktu($clean) !== null || self::cocokJamTunggal($clean) !== null || self::cocokJamAwal($clean) !== null) {
            return null;
        }

        $clean = str_replace('|', 'I', $clean);
        $clean = preg_replace('/\s+/u', ' ', trim($clean));

        $pertemuanKe = null;
        $body = $clean;
        if (preg_match('/^(\d{1,2})\.\s*(.+)$/u', $clean, $m)) {
            $pertemuanKe = (int) $m[1];
            $body = trim($m[2]);
        }

        if ($body === '') {
            return null;
        }

        $mataKuliah = $body;
        $dosenPengampu = null;
        $ranks = self::POLA_PANGKAT_GELAR;

        if (preg_match('/^(.+?)\s*[-–]\s*('.$ranks.'.*)$/iu', $body, $m)) {
            $mataKuliah = trim($m[1]);
            $dosenPengampu = trim($m[2]);
        } elseif (preg_match('/^(.+?)(?:\.\s+|\s+)('.$ranks.'.*)$/iu', $body, $m)) {
            $mataKuliah = trim($m[1]);
            $dosenPengampu = trim($m[2]);
        } elseif (preg_match('/^(.+)\s+[-–]\s+(.+)$/u', $body, $m)) {
            $kandidatMk = trim($m[1]);
            $kandidatDosen = trim($m[2]);
            if ($kandidatMk !== '' && $kandidatDosen !== '' && ! preg_match('/^Dasar\b/iu', $kandidatDosen)) {
                $mataKuliah = $kandidatMk;
                $dosenPengampu = $kandidatDosen;
            }
        }

        $mataKuliah = rtrim(preg_replace('/\s+/u', ' ', $mataKuliah), " \t\n\r\0\x0B-–");
        if ($mataKuliah === '') {
            return null;
        }

        if ($dosenPengampu !== null) {
            $dosenPengampu = preg_replace('/\s+/u', ' ', trim($dosenPengampu));
            if ($dosenPengampu === '') {
                $dosenPengampu = null;
            }
        }

        return [
            'pertemuan_ke' => $pertemuanKe,
            'mata_kuliah' => $mataKuliah,
            'dosen_pengampu' => $dosenPengampu,
        ];
    }

    public static function cocokkanDosenIds(?string $dosenTeks, iterable $dosenList): array
    {
        if ($dosenTeks === null || trim($dosenTeks) === '') {
            return [];
        }

        $ids = [];
        foreach ($dosenList as $dosen) {
            if ($dosen instanceof Dosen && $dosen->cocokDenganTeksPdf($dosenTeks)) {
                $ids[] = (int) $dosen->id;
            }
        }

        return array_values(array_unique($ids));
    }

    public static function bangunItem(
        string $tanggal,
        string $cohort,
        ?string $kelas,
        string $jamMulai,
        string $jamSelesai,
        array $parsedMk,
        string $rawText,
        ?int $mingguKe,
        ?string $tahunAkademik,
        iterable $dosenList = []
    ): array {
        $cohortNorm = AkademikNormalizer::cohort($cohort) ?? $cohort;
        $kelasNorm = AkademikNormalizer::kelas($kelas);

        return [
            'tanggal' => $tanggal,
            'cohort' => $cohortNorm,
            'kelas' => $kelasNorm,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'pertemuan_ke' => $parsedMk['pertemuan_ke'],
            'mata_kuliah' => $parsedMk['mata_kuliah'],
            'dosen_pengampu' => $parsedMk['dosen_pengampu'],
            'raw_text' => preg_replace('/\s+/u', ' ', trim($rawText)),
            'minggu_ke' => $mingguKe,
            'tahun_akademik' => $tahunAkademik,
            'dosen_ids' => self::cocokkanDosenIds($parsedMk['dosen_pengampu'], $dosenList),
        ];
    }

    public static function normalisasiMataKuliahUntukDedup(string $mataKuliah): string
    {
        $clean = str_replace('|', 'I', $mataKuliah);
        $clean = mb_strtolower(trim($clean));
        $clean = preg_replace('/\s*[-–]+\s*/u', ' ', $clean);
        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string) $clean);
        $clean = preg_replace('/\s+/u', ' ', (string) $clean);

        return trim((string) $clean);
    }

    public static function skorKelengkapanItem(array $item): int
    {
        $skor = 0;

        if (($item['pertemuan_ke'] ?? null) !== null) {
            $skor += 100;
        }

        $dosen = trim((string) ($item['dosen_pengampu'] ?? ''));
        if ($dosen !== '') {
            $skor += 50 + min(30, mb_strlen($dosen));
        }

        if (! empty($item['dosen_ids'])) {
            $skor += 20;
        }

        $skor += min(19, mb_strlen(trim((string) ($item['mata_kuliah'] ?? ''))));

        return $skor;
    }

    public static function deduplikasiItems(array $items): array
    {
        $terpilih = [];

        foreach ($items as $item) {
            $key = sprintf(
                '%s|%s|%s|%s|%s',
                $item['tanggal'],
                $item['cohort'],
                $item['kelas'] ?? '',
                $item['jam_mulai'],
                self::normalisasiMataKuliahUntukDedup((string) ($item['mata_kuliah'] ?? ''))
            );

            if (! isset($terpilih[$key])) {
                $terpilih[$key] = $item;
                continue;
            }

            $skorBaru = self::skorKelengkapanItem($item);
            $skorLama = self::skorKelengkapanItem($terpilih[$key]);

            if ($skorBaru > $skorLama) {
                $gabungIds = array_values(array_unique(array_merge($item['dosen_ids'] ?? [], $terpilih[$key]['dosen_ids'] ?? [])));
                $item['dosen_ids'] = $gabungIds;
                $terpilih[$key] = $item;
            } else {
                $gabungIds = array_values(array_unique(array_merge($terpilih[$key]['dosen_ids'] ?? [], $item['dosen_ids'] ?? [])));
                $terpilih[$key]['dosen_ids'] = $gabungIds;
            }
        }

        $hasil = array_values($terpilih);
        self::urutkanItems($hasil);

        return $hasil;
    }

    public static function urutkanItems(array &$items): void
    {
        usort($items, function (array $a, array $b): int {
            return [$a['tanggal'], $a['jam_mulai'], $a['cohort'], $a['kelas'] ?? '']
                <=> [$b['tanggal'], $b['jam_mulai'], $b['cohort'], $b['kelas'] ?? ''];
        });
    }
}
