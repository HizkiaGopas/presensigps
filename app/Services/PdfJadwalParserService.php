<?php

namespace App\Services;

use App\Models\Dosen;
use Carbon\Carbon;
use Smalot\PdfParser\Parser;

class PdfJadwalParserService
{
    /** @var array<string, int> */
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
        'desember' => 12,
    ];

    /** @var array<int, string> */
    private const KATA_KUNCI_DIABAIKAN = [
        'ishoma',
        'pembersihan',
        'ibadah maghrib',
        'ibadah isya',
        'makan malam',
        'diskusi umum',
        'persiapan sidang',
        'sempro',
        'skripsi',
        'panitia protokoler',
        'peserta 200 orang',
        'kaprodi informatika',
        'bogor,',
    ];

    /**
     * Parse file PDF jadwal mapping mingguan menjadi daftar sesi kuliah reguler.
     *
     * @param  iterable<int, Dosen>  $dosenList
     * @return array{
     *     meta: array{minggu_ke: ?int, tahun_akademik: ?string, jumlah_halaman: int, jumlah_terbaca: int},
     *     items: array<int, array<string, mixed>>,
     *     warnings: array<int, string>
     * }
     */
    public function parseFile(string $pdfPath, iterable $dosenList = []): array
    {
        $parser = new Parser;
        $document = $parser->parseFile($pdfPath);
        $pagesFragments = [];

        foreach ($document->getPages() as $page) {
            $fragments = [];
            foreach ($page->getDataTm() as $item) {
                $tm = $item[0] ?? [];
                $text = trim((string) ($item[1] ?? ''));
                if ($text === '' || count($tm) < 6) {
                    continue;
                }

                $fragments[] = [
                    'x' => (float) $tm[4],
                    'y' => (float) $tm[5],
                    'text' => $this->bersihkanSpasi($text),
                ];
            }

            $pagesFragments[] = $fragments;
        }

        return $this->parsePages($pagesFragments, $dosenList);
    }

    /**
     * Parse daftar fragmen teks berkoordinat (X, Y) per halaman.
     * Dipisah dari pembacaan file agar dapat diuji unit secara deterministik.
     *
     * @param  array<int, array<int, array{x: float, y: float, text: string}>>  $pagesFragments
     * @param  iterable<int, Dosen>  $dosenList
     * @return array{
     *     meta: array{minggu_ke: ?int, tahun_akademik: ?string, jumlah_halaman: int, jumlah_terbaca: int},
     *     items: array<int, array<string, mixed>>,
     *     warnings: array<int, string>
     * }
     */
    public function parsePages(array $pagesFragments, iterable $dosenList = []): array
    {
        $mingguKe = null;
        $tahunAkademik = null;
        $items = [];
        $seenKeys = [];
        $warnings = [];
        $dosenCollection = collect($dosenList);

        $activeSignature = null;
        $activeDate = null;

        foreach ($pagesFragments as $pageIndex => $fragments) {
            if ($fragments === []) {
                continue;
            }

            $fragments = $this->urutkanFragmen($fragments);

            if ($mingguKe === null) {
                $mingguKe = $this->ekstrakMingguKe($fragments);
            }
            if ($tahunAkademik === null) {
                $tahunAkademik = $this->ekstrakTahunAkademik($fragments);
            }

            $columns = $this->deteksiKolom($fragments);
            if ($columns === []) {
                $warnings[] = 'Halaman '.($pageIndex + 1).' tidak memiliki header Cohort yang dikenali.';

                continue;
            }

            $signature = implode('|', array_map(
                fn (array $col): string => $col['cohort'].':'.($col['kelas'] ?? '*'),
                $columns
            ));

            if ($signature !== $activeSignature) {
                $activeSignature = $signature;
                $activeDate = null;
            }

            $columns = $this->tentukanBatasKolom($columns, $fragments);
            $dateBanners = $this->deteksiBannerTanggal($fragments);
            $globalDividers = $this->deteksiPembatasGlobal($fragments);

            // Kumpulkan seluruh tanggal unik di halaman untuk update state lintas halaman
            $lastDateOnPage = $activeDate;
            foreach ($dateBanners as $banner) {
                $lastDateOnPage = $banner['tanggal'];
            }

            foreach ($columns as $col) {
                $colFragments = array_values(array_filter(
                    $fragments,
                    fn (array $f): bool => $f['x'] >= $col['xMin']
                        && $f['x'] < $col['xMax']
                        && $f['y'] < $col['headerMinY']
                ));

                $hasilKolom = $this->ekstrakSesiKolom(
                    $col,
                    $colFragments,
                    $dateBanners,
                    $globalDividers,
                    $activeDate
                );

                foreach ($hasilKolom as $entry) {
                    $key = implode('|', [
                        $entry['tanggal'],
                        $entry['cohort'],
                        $entry['kelas'] ?? '',
                        $entry['jam_mulai'],
                        mb_strtolower($entry['mata_kuliah']),
                    ]);

                    if (isset($seenKeys[$key])) {
                        continue;
                    }
                    $seenKeys[$key] = true;

                    $entry['minggu_ke'] = $mingguKe;
                    $entry['tahun_akademik'] = $tahunAkademik;
                    $entry['dosen_ids'] = $this->cocokkanDosenIds(
                        (string) ($entry['dosen_pengampu'] ?? ''),
                        $dosenCollection
                    );

                    $items[] = $entry;
                }
            }

            $activeDate = $lastDateOnPage;
        }

        usort($items, function (array $a, array $b): int {
            return [$a['tanggal'], $a['jam_mulai'], $a['cohort'], $a['kelas'] ?? '']
                <=> [$b['tanggal'], $b['jam_mulai'], $b['cohort'], $b['kelas'] ?? ''];
        });

        return [
            'meta' => [
                'minggu_ke' => $mingguKe,
                'tahun_akademik' => $tahunAkademik,
                'jumlah_halaman' => count($pagesFragments),
                'jumlah_terbaca' => count($items),
            ],
            'items' => array_values($items),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * Urutkan fragmen dari atas ke bawah (Y desc), lalu kiri ke kanan (X asc).
     *
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     * @return array<int, array{x: float, y: float, text: string}>
     */
    private function urutkanFragmen(array $fragments): array
    {
        usort($fragments, function (array $a, array $b): int {
            if (abs($a['y'] - $b['y']) > 2.5) {
                return $b['y'] <=> $a['y'];
            }

            return $a['x'] <=> $b['x'];
        });

        return $fragments;
    }

    /**
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     */
    private function ekstrakMingguKe(array $fragments): ?int
    {
        foreach ($fragments as $f) {
            if (preg_match('/MINGGU\s*KE[-\s]*(\d+)/iu', $f['text'], $m)) {
                return (int) $m[1];
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     */
    private function ekstrakTahunAkademik(array $fragments): ?string
    {
        foreach ($fragments as $f) {
            if (preg_match('/(20\d{2})[_\/-](20\d{2})/', $f['text'], $m)) {
                return $m[1].'/'.$m[2];
            }
        }

        return null;
    }

    /**
     * Deteksi header kolom Cohort dan Kelas pada halaman.
     *
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     * @return array<int, array{cohort: string, kelas: ?string, xCenter: float, xLeftHint: float, headerMinY: float}>
     */
    private function deteksiKolom(array $fragments): array
    {
        $cohortFragments = [];
        $kelasFragments = [];

        foreach ($fragments as $f) {
            if (preg_match('/^Cohort\s*[-]?\s*(\d+)/iu', $f['text'], $m)) {
                $cohortFragments[] = [
                    'cohort' => 'Cohort-'.$m[1],
                    'x' => $f['x'],
                    'y' => $f['y'],
                    'xCenter' => $f['x'] + (mb_strlen($f['text']) * 2.4),
                ];
            } elseif (preg_match('/^KELAS\s+([A-D])\b/iu', $f['text'], $m)) {
                $kelasFragments[] = [
                    'kelas' => strtoupper($m[1]),
                    'x' => $f['x'],
                    'y' => $f['y'],
                    'xCenter' => $f['x'] + (mb_strlen($f['text']) * 2.6),
                ];
            }
        }

        if ($cohortFragments === []) {
            return [];
        }

        usort($cohortFragments, fn (array $a, array $b): int => $a['xCenter'] <=> $b['xCenter']);
        usort($kelasFragments, fn (array $a, array $b): int => $a['xCenter'] <=> $b['xCenter']);

        $columns = [];
        $usedCohortIndexes = [];

        foreach ($kelasFragments as $kf) {
            $bestIdx = null;
            $bestDist = INF;

            foreach ($cohortFragments as $idx => $cf) {
                $dy = $cf['y'] - $kf['y'];
                if ($dy < -5 || $dy > 40) {
                    continue;
                }
                $dist = abs($cf['xCenter'] - $kf['xCenter']);
                if ($dist < $bestDist) {
                    $bestDist = $dist;
                    $bestIdx = $idx;
                }
            }

            if ($bestIdx !== null) {
                $usedCohortIndexes[$bestIdx] = true;
                $cf = $cohortFragments[$bestIdx];
                $columns[] = [
                    'cohort' => $cf['cohort'],
                    'kelas' => $kf['kelas'],
                    'xCenter' => $kf['xCenter'],
                    'xLeftHint' => min($cf['x'], $kf['x']),
                    'headerMinY' => $kf['y'] - 3.0,
                ];
            }
        }

        // Tambahkan Cohort yang tidak memiliki sub-header KELAS (seperti Cohort-5 & Cohort-4)
        foreach ($cohortFragments as $idx => $cf) {
            if (isset($usedCohortIndexes[$idx])) {
                continue;
            }
            $columns[] = [
                'cohort' => $cf['cohort'],
                'kelas' => null,
                'xCenter' => $cf['xCenter'],
                'xLeftHint' => $cf['x'],
                'headerMinY' => $cf['y'] - 6.0,
            ];
        }

        usort($columns, fn (array $a, array $b): int => $a['xCenter'] <=> $b['xCenter']);

        return $columns;
    }

    /**
     * Hitung batas horizontal [xMin, xMax) tiap kolom menggunakan midpoint & penjangkaran jam.
     *
     * @param  array<int, array{cohort: string, kelas: ?string, xCenter: float, xLeftHint: float, headerMinY: float}>  $columns
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     * @return array<int, array{cohort: string, kelas: ?string, xCenter: float, xLeftHint: float, headerMinY: float, xMin: float, xMax: float}>
     */
    private function tentukanBatasKolom(array $columns, array $fragments): array
    {
        $count = count($columns);
        $boundaries = [];

        for ($i = 0; $i < $count; $i++) {
            $xMin = $i === 0
                ? -10000.0
                : ($columns[$i - 1]['xCenter'] + $columns[$i]['xCenter']) / 2.0;

            $xMax = $i === $count - 1
                ? 100000.0
                : ($columns[$i]['xCenter'] + $columns[$i + 1]['xCenter']) / 2.0;

            $boundaries[$i] = [$xMin, $xMax];
        }

        // Kumpulkan cluster X fragmen jam di bawah header sebagai jangkar batas kiri tiap kolom
        $minHeaderY = min(array_column($columns, 'headerMinY'));
        $timeXs = [];
        foreach ($fragments as $f) {
            if ($f['y'] < $minHeaderY && $this->isFragmenJamAwal($f['text'])) {
                $timeXs[] = $f['x'];
            }
        }
        sort($timeXs);

        $timeClusters = [];
        foreach ($timeXs as $tx) {
            if ($timeClusters === [] || abs($tx - end($timeClusters)) > 12.0) {
                $timeClusters[] = $tx;
            }
        }

        // Untuk kolom i > 0, fragmen jam yang berada di antara xCenter[i-1] dan xCenter[i]
        // pasti merupakan tepi kiri dari kolom i.
        for ($i = 1; $i < $count; $i++) {
            $kandidat = array_values(array_filter(
                $timeClusters,
                fn (float $tx): bool => $tx > ($columns[$i - 1]['xCenter'] + 5.0)
                    && $tx < $columns[$i]['xCenter']
            ));
            if ($kandidat !== []) {
                $tepiKiri = min($kandidat) - 4.0;
                $boundaries[$i - 1][1] = $tepiKiri;
                $boundaries[$i][0] = $tepiKiri;
            }
        }

        foreach ($columns as $i => $col) {
            $columns[$i]['xMin'] = $boundaries[$i][0];
            $columns[$i]['xMax'] = $boundaries[$i][1];
        }

        return $columns;
    }

    /**
     * Deteksi banner tanggal Indonesia beserta posisi Y-nya (terurut Y desc).
     *
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     * @return array<int, array{y: float, tanggal: string}>
     */
    private function deteksiBannerTanggal(array $fragments): array
    {
        $banners = [];
        $lines = $this->kelompokkanBarisHorizontal($fragments, 3.0);

        foreach ($lines as $line) {
            $joined = implode(' ', array_column($line['items'], 'text'));
            $tanggal = $this->parseTanggalIndonesia($joined);
            if ($tanggal !== null) {
                $banners[] = [
                    'y' => $line['y'],
                    'tanggal' => $tanggal,
                ];
            }
        }

        usort($banners, fn (array $a, array $b): int => $b['y'] <=> $a['y']);

        return $banners;
    }

    /**
     * Deteksi garis pembatas global seperti Ishoma, Pembersihan..., atau footer tanda tangan.
     *
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     * @return array<int, float>
     */
    private function deteksiPembatasGlobal(array $fragments): array
    {
        $dividerYs = [];
        foreach ($fragments as $f) {
            $lower = mb_strtolower($f['text']);
            if (
                str_contains($lower, 'pembersihan')
                || str_contains($lower, 'ishoma')
                || str_contains($lower, 'kaprodi informatika')
                || str_starts_with($lower, 'bogor,')
            ) {
                $dividerYs[] = $f['y'];
            }
        }

        rsort($dividerYs);

        return $dividerYs;
    }

    /**
     * Ekstrak seluruh sesi kuliah reguler dalam 1 kolom.
     *
     * @param  array{cohort: string, kelas: ?string, xMin: float, xMax: float}  $col
     * @param  array<int, array{x: float, y: float, text: string}>  $colFragments
     * @param  array<int, array{y: float, tanggal: string}>  $dateBanners
     * @param  array<int, float>  $globalDividers
     * @return array<int, array<string, mixed>>
     */
    private function ekstrakSesiKolom(
        array $col,
        array $colFragments,
        array $dateBanners,
        array $globalDividers,
        ?string $initialDate
    ): array {
        if ($colFragments === []) {
            return [];
        }

        // Bangun daftar slot waktu di dalam kolom
        $timeSlots = $this->ekstrakSlotWaktuKolom($colFragments);
        if ($timeSlots === []) {
            return [];
        }

        $entries = [];

        foreach ($timeSlots as $idx => $slot) {
            $slotTopY = $slot['yTop'];
            $slotBottomY = -10000.0;
            for ($nextIdx = $idx + 1; $nextIdx < count($timeSlots); $nextIdx++) {
                if ($timeSlots[$nextIdx]['yTop'] < ($slotTopY - 3.0)) {
                    $slotBottomY = $timeSlots[$nextIdx]['yTop'] + 1.0;
                    break;
                }
            }

            // Cari tanggal aktif tepat di atas slotTopY (atau initialDate dari halaman sebelumnya)
            $tanggalSlot = $initialDate;
            $nearestDateY = INF;
            foreach ($dateBanners as $banner) {
                if ($banner['y'] > $slotTopY && $banner['y'] < $nearestDateY) {
                    $nearestDateY = $banner['y'];
                    $tanggalSlot = $banner['tanggal'];
                }
            }

            if ($tanggalSlot === null) {
                continue;
            }

            // Batasi bagian bawah slot agar tidak melintasi banner tanggal atau pembatas global di bawahnya
            foreach ($dateBanners as $banner) {
                if ($banner['y'] < $slotTopY && $banner['y'] > $slotBottomY) {
                    $slotBottomY = $banner['y'] + 1.0;
                }
            }
            foreach ($globalDividers as $divY) {
                if ($divY < $slotTopY && $divY > $slotBottomY) {
                    $slotBottomY = $divY + 1.0;
                }
            }

            // Ambil fragmen isi matkul pada rentang Y slot (sebelah kanan zona waktu)
            $contentFrags = array_values(array_filter(
                $colFragments,
                fn (array $f): bool => $f['y'] <= ($slotTopY + 3.0)
                    && $f['y'] > $slotBottomY
                    && $f['x'] >= $slot['contentMinX']
                    && ! $this->isFragmenJamMurni($f['text'])
            ));

            if ($contentFrags === []) {
                continue;
            }

            $rawText = $this->gabungkanFragmenKolom($contentFrags);
            if ($this->harusDiabaikan($rawText)) {
                continue;
            }

            $parsedCell = $this->parseTeksMataKuliah($rawText);
            if ($parsedCell === null) {
                continue;
            }

            $entries[] = [
                'tanggal' => $tanggalSlot,
                'cohort' => $col['cohort'],
                'kelas' => $col['kelas'],
                'jam_mulai' => $slot['jam_mulai'],
                'jam_selesai' => $slot['jam_selesai'],
                'pertemuan_ke' => $parsedCell['pertemuan_ke'],
                'mata_kuliah' => $parsedCell['mata_kuliah'],
                'dosen_pengampu' => $parsedCell['dosen_pengampu'],
                'raw_text' => $rawText,
            ];
        }

        return $entries;
    }

    /**
     * Ekstrak daftar slot waktu (baik 1 baris maupun 2 baris terbungkus) di dalam satu kolom.
     *
     * @param  array<int, array{x: float, y: float, text: string}>  $colFragments
     * @return array<int, array{yTop: float, jam_mulai: string, jam_selesai: string, contentMinX: float}>
     */
    private function ekstrakSlotWaktuKolom(array $colFragments): array
    {
        $slots = [];
        $count = count($colFragments);
        $skipIndexes = [];

        for ($i = 0; $i < $count; $i++) {
            if (isset($skipIndexes[$i])) {
                continue;
            }

            $f = $colFragments[$i];
            $text = $f['text'];

            // Pola 1 baris: "08.00 - 09.40" atau "08:00 - 09:40"
            if (preg_match('/^(\d{1,2})[.:](\d{2})\s*[-–]\s*(\d{1,2})[.:](\d{2})$/u', $text, $m)) {
                $slots[] = [
                    'yTop' => $f['y'],
                    'jam_mulai' => $this->formatJam($m[1], $m[2]),
                    'jam_selesai' => $this->formatJam($m[3], $m[4]),
                    'contentMinX' => $f['x'] + 20.0,
                ];

                continue;
            }

            // Pola 2 baris: baris atas "08.00 -", baris bawah (x berdekatan) "09.40"
            if (preg_match('/^(\d{1,2})[.:](\d{2})\s*[-–]$/u', $text, $mStart)) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $next = $colFragments[$j];
                    if (($f['y'] - $next['y']) > 25.0) {
                        break;
                    }
                    if (abs($next['x'] - $f['x']) <= 12.0
                        && preg_match('/^(\d{1,2})[.:](\d{2})$/u', $next['text'], $mEnd)) {
                        $skipIndexes[$j] = true;
                        $slots[] = [
                            'yTop' => $f['y'],
                            'jam_mulai' => $this->formatJam($mStart[1], $mStart[2]),
                            'jam_selesai' => $this->formatJam($mEnd[1], $mEnd[2]),
                            'contentMinX' => max($f['x'], $next['x']) + 16.0,
                        ];
                        break;
                    }
                }
            }
        }

        usort($slots, fn (array $a, array $b): int => $b['yTop'] <=> $a['yTop']);

        return $slots;
    }

    /**
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     * @return array<int, array{y: float, items: array<int, array{x: float, y: float, text: string}>}>
     */
    private function kelompokkanBarisHorizontal(array $fragments, float $toleransiY): array
    {
        $lines = [];
        foreach ($fragments as $f) {
            $matched = false;
            foreach ($lines as $idx => $line) {
                if (abs($line['y'] - $f['y']) <= $toleransiY) {
                    $lines[$idx]['items'][] = $f;
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                $lines[] = [
                    'y' => $f['y'],
                    'items' => [$f],
                ];
            }
        }

        foreach ($lines as $idx => $line) {
            usort($lines[$idx]['items'], fn (array $a, array $b): int => $a['x'] <=> $b['x']);
        }

        return $lines;
    }

    /**
     * @param  array<int, array{x: float, y: float, text: string}>  $fragments
     */
    private function gabungkanFragmenKolom(array $fragments): string
    {
        $lines = $this->kelompokkanBarisHorizontal($fragments, 2.5);
        usort($lines, fn (array $a, array $b): int => $b['y'] <=> $a['y']);

        $parts = [];
        foreach ($lines as $line) {
            $lineText = implode(' ', array_column($line['items'], 'text'));
            $lineText = $this->bersihkanSpasi($lineText);
            if ($lineText !== '') {
                $parts[] = $lineText;
            }
        }

        return $this->bersihkanSpasi(implode(' ', $parts));
    }

    private function parseTanggalIndonesia(string $teks): ?string
    {
        if (! preg_match(
            '/(?:senin|selasa|rabu|kamis|jum[\'’]?at|sabtu|minggu)\s*[-,]\s*(\d{1,2})\s+([a-z]+)\s+(\d{4})/iu',
            $teks,
            $m
        )) {
            return null;
        }

        $hari = (int) $m[1];
        $bulanNama = mb_strtolower($m[2]);
        $tahun = (int) $m[3];

        $bulan = self::BULAN_ID[$bulanNama] ?? null;
        if ($bulan === null || ! checkdate($bulan, $hari, $tahun)) {
            return null;
        }

        return Carbon::createFromDate($tahun, $bulan, $hari)->toDateString();
    }

    private function harusDiabaikan(string $teks): bool
    {
        $lower = mb_strtolower($this->bersihkanSpasi($teks));
        if ($lower === '' || preg_match('/^\d+$/', $lower) || preg_match('/^\d{1,2}:\d{2}:\d{2}\s*(am|pm)?$/i', $lower)) {
            return true;
        }

        foreach (self::KATA_KUNCI_DIABAIKAN as $kata) {
            if (str_contains($lower, $kata)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pecah teks sel jadwal menjadi nomor pertemuan, nama mata kuliah, dan dosen pengampu.
     *
     * @return array{pertemuan_ke: ?int, mata_kuliah: string, dosen_pengampu: ?string}|null
     */
    public function parseTeksMataKuliah(string $teks): ?array
    {
        $teks = $this->bersihkanSpasi($teks);
        if ($teks === '') {
            return null;
        }

        $pertemuan = null;
        if (preg_match('/^(\d{1,2})\.\s*(.+)$/u', $teks, $m)) {
            $pertemuan = (int) $m[1];
            $sisa = trim($m[2]);
        } else {
            $sisa = $teks;
        }

        if ($sisa === '') {
            return null;
        }

        $mataKuliah = $sisa;
        $dosenPengampu = null;

        // Cari pemisah terakhir " - " atau "A- Penata" agar nama MK bertanda "-" (mis. "Dasar - Dasar") tetap utuh
        if (preg_match('/^(.*)(?:\s+[-–]\s+|(?<=[A-Za-z0-9)])[-–]\s+)(.+)$/u', $sisa, $mSplit)) {
            $kandidatMk = trim($mSplit[1]);
            $kandidatDosen = trim($mSplit[2]);
            if ($kandidatMk !== '' && $kandidatDosen !== '') {
                $mataKuliah = $kandidatMk;
                $dosenPengampu = $kandidatDosen;
            }
        }

        return [
            'pertemuan_ke' => $pertemuan,
            'mata_kuliah' => $mataKuliah,
            'dosen_pengampu' => $dosenPengampu,
        ];
    }

    /**
     * Cocokkan teks dosen pengampu (bisa dipisah '&' untuk team-teaching) ke ID akun dosen.
     *
     * @param  iterable<int, Dosen>  $dosenList
     * @return array<int, int>
     */
    private function cocokkanDosenIds(string $teksDosen, iterable $dosenList): array
    {
        if (trim($teksDosen) === '') {
            return [];
        }

        $bagian = preg_split('/\s*&\s*/u', $teksDosen) ?: [$teksDosen];
        $matchedIds = [];

        foreach ($bagian as $namaPart) {
            foreach ($dosenList as $dosen) {
                if ($dosen->cocokDenganTeksPdf($namaPart)) {
                    $matchedIds[] = $dosen->id;
                }
            }
        }

        return array_values(array_unique($matchedIds));
    }

    private function isFragmenJamAwal(string $teks): bool
    {
        return (bool) preg_match('/^\d{1,2}[.:]\d{2}\s*[-–]/u', trim($teks));
    }

    private function isFragmenJamMurni(string $teks): bool
    {
        return (bool) preg_match('/^\d{1,2}[.:]\d{2}(?:\s*[-–]\s*(?:\d{1,2}[.:]\d{2})?)?$/u', trim($teks));
    }

    private function formatJam(string $jam, string $menit): string
    {
        return str_pad((string) ((int) $jam), 2, '0', STR_PAD_LEFT).':'.$menit.':00';
    }

    private function bersihkanSpasi(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }
}
