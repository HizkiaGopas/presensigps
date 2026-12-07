<?php

namespace App\Services;

use App\Support\AkademikNormalizer;
use App\Support\JadwalParserSupport;
use Smalot\PdfParser\Parser;

class PdfJadwalParserService
{
    public function parseFile(string $path, iterable $dosenList = []): array
    {
        $parser = new Parser;
        $pdf = $parser->parseFile($path);
        $pages = $pdf->getPages();
        $teksCadangan = $pdf->getText();

        $pagesFragments = [];
        foreach ($pages as $page) {
            $pagesFragments[] = $this->bangunFragmenDariTm($page->getDataTm());
        }

        unset($pages, $pdf, $parser);
        gc_collect_cycles();

        return $this->parsePages($pagesFragments, $dosenList, $teksCadangan);
    }

    public function parsePages(array $pagesFragments, iterable $dosenList = [], ?string $teksCadangan = null): array
    {
        $teksGabungan = $this->kumpulkanTeksGlobal($pagesFragments, $teksCadangan);
        $mingguKe = JadwalParserSupport::ekstrakMingguKe($teksGabungan);
        $tahunAkademik = JadwalParserSupport::ekstrakTahunAkademik($teksGabungan);

        $semuaItems = [];
        $warnings = [];
        $activeDate = null;
        $prevSignature = null;

        foreach ($pagesFragments as $idx => $rawFragments) {
            $fragments = $this->normalisasiFragmen($rawFragments);
            if ($fragments === []) {
                continue;
            }

            $logicalRows = $this->kelompokkanBarisLogis($fragments);
            $logicalRows = $this->buangNoiseHeaderFooter($logicalRows);

            [$columns, $headerBottomY] = $this->deteksiKolom($logicalRows);
            if ($columns === []) {
                $warnings[] = 'Halaman '.($idx + 1).': header kolom Cohort/KELAS tidak terdeteksi.';
                $prevSignature = null;
                $activeDate = null;
                continue;
            }

            $signature = $this->buatSignatureKolom($columns);
            if ($signature !== $prevSignature) {
                $activeDate = null;
            }
            $prevSignature = $signature;

            $bounds = $this->tentukanBatasKolom($columns, $logicalRows, $headerBottomY);
            $dividers = $this->deteksiBannerTanggal($logicalRows, $headerBottomY);
            $regions = $this->bangunRegionTanggal($dividers, $activeDate, $headerBottomY);

            foreach ($regions as $region) {
                foreach ($columns as $colIdx => $kolom) {
                    $leftBound = $bounds[$colIdx]['left'];
                    $rightBound = $bounds[$colIdx]['right'];

                    $regionFragments = $this->kumpulkanFragmenRegionKolom(
                        $logicalRows,
                        $leftBound,
                        $rightBound,
                        $region['topY'],
                        $region['bottomY']
                    );

                    if ($regionFragments['time'] === [] && $regionFragments['content'] === []) {
                        continue;
                    }

                    $slots = $this->ekstrakSlotWaktuKolom($regionFragments['time']);
                    $contentLines = $this->bangunBarisKontenKolom($regionFragments['content']);
                    if ($slots === [] || $contentLines === []) {
                        continue;
                    }

                    if ($region['tanggal'] === null) {
                        $warnings[] = 'Halaman '.($idx + 1).' kolom '.$kolom['cohort'].($kolom['kelas'] ? ' '.$kolom['kelas'] : '').': sesi dilewati karena tanggal aktif belum terdeteksi.';
                        continue;
                    }

                    $dipasangkan = $this->pasangkanKontenKeSlot(
                        $slots,
                        $contentLines,
                        $region['topY'],
                        $region['bottomY']
                    );

                    foreach ($dipasangkan as $blok) {
                        $parsedMk = JadwalParserSupport::parseTeksMataKuliah($blok['text']);
                        if ($parsedMk === null) {
                            continue;
                        }

                        $semuaItems[] = JadwalParserSupport::bangunItem(
                            $region['tanggal'],
                            $kolom['cohort'],
                            $kolom['kelas'],
                            $blok['jam_mulai'],
                            $blok['jam_selesai'],
                            $parsedMk,
                            $blok['text'],
                            $mingguKe,
                            $tahunAkademik,
                            $dosenList
                        );
                    }
                }
            }

            if ($dividers !== []) {
                $activeDate = $dividers[count($dividers) - 1]['tanggal'];
            }
        }

        $itemsAkhir = JadwalParserSupport::deduplikasiItems($semuaItems);

        return [
            'meta' => [
                'minggu_ke' => $mingguKe,
                'tahun_akademik' => $tahunAkademik,
                'jumlah_halaman' => count($pagesFragments),
                'jumlah_terbaca' => count($itemsAkhir),
            ],
            'items' => $itemsAkhir,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    private function bangunFragmenDariTm(array $dataTm): array
    {
        $glyphs = [];
        foreach ($dataTm as $item) {
            $tm = $item[0] ?? [];
            $text = (string) ($item[1] ?? '');
            if ($text === '' || ! is_array($tm) || count($tm) < 6) {
                continue;
            }

            $glyphs[] = [
                'x' => (float) $tm[4],
                'y' => (float) $tm[5],
                'scale' => max(0.20, abs((float) $tm[0])),
                'text' => $text,
            ];
        }

        if ($glyphs === []) {
            return [];
        }

        usort($glyphs, fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);

        $baselines = [];
        foreach ($glyphs as $glyph) {
            $ditempatkan = false;
            for ($i = count($baselines) - 1; $i >= 0; $i--) {
                if (abs($baselines[$i]['y'] - $glyph['y']) <= 1.2) {
                    $baselines[$i]['items'][] = $glyph;
                    $ditempatkan = true;
                    break;
                }
                if ($baselines[$i]['y'] - $glyph['y'] > 3.0) {
                    break;
                }
            }

            if (! $ditempatkan) {
                $baselines[] = [
                    'y' => $glyph['y'],
                    'items' => [$glyph],
                ];
            }
        }

        $fragments = [];
        foreach ($baselines as $baris) {
            $items = $baris['items'];
            usort($items, fn (array $a, array $b): int => $a['x'] <=> $b['x']);

            $runs = [];
            foreach ($items as $g) {
                $lebar = $this->estimasiLebarTeks($g['text'], $g['scale']);
                if ($runs === []) {
                    $runs[] = [
                        'x' => $g['x'],
                        'y' => $g['y'],
                        'xEnd' => $g['x'] + $lebar,
                        'scale' => $g['scale'],
                        'text' => $g['text'],
                    ];
                    continue;
                }

                $lastIdx = count($runs) - 1;
                $prev = $runs[$lastIdx];
                $gap = $g['x'] - $prev['xEnd'];
                $skalaMaks = max($prev['scale'], $g['scale']);

                if (abs($g['scale'] - $prev['scale']) <= 0.15 && $gap <= 6.0 * $skalaMaks) {
                    $runs[$lastIdx]['text'] .= $g['text'];
                    $runs[$lastIdx]['xEnd'] = max($prev['xEnd'], $g['x'] + $lebar);
                } else {
                    $runs[] = [
                        'x' => $g['x'],
                        'y' => $g['y'],
                        'xEnd' => $g['x'] + $lebar,
                        'scale' => $g['scale'],
                        'text' => $g['text'],
                    ];
                }
            }

            foreach ($runs as $run) {
                $clean = preg_replace('/\s+/u', ' ', trim($run['text']));
                if ($clean !== '') {
                    $fragments[] = [
                        'x' => $run['x'],
                        'y' => $run['y'],
                        'text' => $clean,
                    ];
                }
            }
        }

        return $fragments;
    }

    private function estimasiLebarTeks(string $text, float $scale): float
    {
        $len = mb_strlen($text);
        if ($scale >= 0.95 && $len > 3) {
            return $len * 5.2 * $scale;
        }

        $totalUnit = 0.0;
        for ($i = 0; $i < $len; $i++) {
            $ch = mb_substr($text, $i, 1);
            if ($ch === ' ' || str_contains('ilIjtf r.,:;!\'|()/', $ch)) {
                $totalUnit += 6.0;
            } elseif (str_contains('MWmw@%', $ch)) {
                $totalUnit += 14.5;
            } elseif (preg_match('/^[A-Z&]$/u', $ch) === 1) {
                $totalUnit += 12.0;
            } else {
                $totalUnit += 9.6;
            }
        }

        return $totalUnit * $scale;
    }

    private function kumpulkanTeksGlobal(array $pagesFragments, ?string $teksCadangan): string
    {
        $potongan = [];
        if ($teksCadangan !== null && trim($teksCadangan) !== '') {
            $potongan[] = $teksCadangan;
        }

        foreach ($pagesFragments as $pageFragments) {
            foreach ($pageFragments as $frag) {
                $teks = trim((string) ($frag['text'] ?? ''));
                if ($teks !== '') {
                    $potongan[] = $teks;
                }
            }
        }

        return implode("\n", $potongan);
    }

    private function normalisasiFragmen(array $rawFragments): array
    {
        $hasil = [];
        foreach ($rawFragments as $frag) {
            $text = preg_replace('/\s+/u', ' ', trim((string) ($frag['text'] ?? '')));
            if ($text === '') {
                continue;
            }

            $hasil[] = [
                'x' => (float) ($frag['x'] ?? 0.0),
                'y' => (float) ($frag['y'] ?? 0.0),
                'text' => $text,
                'consumed' => false,
            ];
        }

        return $hasil;
    }

    private function kelompokkanBarisLogis(array $fragments, float $toleransiY = 4.5): array
    {
        usort($fragments, fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);

        $rows = [];
        foreach ($fragments as $frag) {
            $placed = false;
            for ($i = count($rows) - 1; $i >= 0; $i--) {
                if (abs($rows[$i]['y'] - $frag['y']) <= $toleransiY) {
                    $rows[$i]['items'][] = $frag;
                    $placed = true;
                    break;
                }
                if ($rows[$i]['y'] - $frag['y'] > $toleransiY * 2.0) {
                    break;
                }
            }

            if (! $placed) {
                $rows[] = [
                    'y' => $frag['y'],
                    'items' => [$frag],
                ];
            }
        }

        foreach ($rows as &$row) {
            usort($row['items'], fn (array $a, array $b): int => $a['x'] <=> $b['x']);
        }
        unset($row);

        return $rows;
    }

    private function buangNoiseHeaderFooter(array $logicalRows): array
    {
        $bersih = [];

        foreach ($logicalRows as $row) {
            $adaJamAmPm = false;
            foreach ($row['items'] as $item) {
                if (preg_match('/^\d{1,2}:\d{2}:\d{2}\s*(?:AM|PM)$/iu', $item['text']) === 1) {
                    $adaJamAmPm = true;
                    break;
                }
            }

            $itemsTersisa = [];
            foreach ($row['items'] as $item) {
                $teks = $item['text'];
                if (preg_match('/^Rencana\s+Jadwal|^#?\s*MINGGU\s+KE-/iu', $teks) === 1) {
                    continue;
                }
                if (preg_match('/^\d{1,2}:\d{2}:\d{2}\s*(?:AM|PM)$/iu', $teks) === 1) {
                    continue;
                }
                if ($adaJamAmPm && preg_match('/^\d{1,3}$/', $teks) === 1) {
                    continue;
                }
                $itemsTersisa[] = $item;
            }

            if ($itemsTersisa !== []) {
                $row['items'] = $itemsTersisa;
                $bersih[] = $row;
            }
        }

        return $bersih;
    }

    private function deteksiKolom(array $logicalRows): array
    {
        $cohortTokens = [];
        $kelasTokens = [];
        $maxCohortY = null;
        $minHeaderY = null;

        foreach ($logicalRows as $row) {
            $mergedItems = $this->gabungFragmenHeaderBaris($row['items']);
            $hasCohort = false;
            $hasKelas = false;

            foreach ($mergedItems as $item) {
                if (preg_match('/Cohort[\s\-:_]*(\d+)/iu', $item['text'], $m)) {
                    $cohortNorm = AkademikNormalizer::cohort($m[1]);
                    if ($cohortNorm !== null) {
                        $cohortTokens[] = [
                            'x' => $item['x'],
                            'y' => $item['y'],
                            'cohort' => $cohortNorm,
                        ];
                        $hasCohort = true;
                    }
                } elseif (preg_match('/^KELAS\s*([A-D])$/iu', $item['text'], $m)) {
                    $kelasNorm = AkademikNormalizer::kelas($m[1]);
                    if ($kelasNorm !== null) {
                        $kelasTokens[] = [
                            'x' => $item['x'],
                            'y' => $item['y'],
                            'kelas' => $kelasNorm,
                        ];
                        $hasKelas = true;
                    }
                }
            }

            if ($hasCohort) {
                $maxCohortY = $maxCohortY === null ? $row['y'] : max($maxCohortY, $row['y']);
                $minHeaderY = $minHeaderY === null ? $row['y'] : min($minHeaderY, $row['y']);
            } elseif ($hasKelas) {
                if ($maxCohortY === null || abs($maxCohortY - $row['y']) <= 50.0) {
                    $minHeaderY = $minHeaderY === null ? $row['y'] : min($minHeaderY, $row['y']);
                }
            }
        }

        if ($cohortTokens === []) {
            return [[], 0.0];
        }

        if ($maxCohortY !== null) {
            $kelasTokens = array_values(array_filter(
                $kelasTokens,
                fn (array $k): bool => $k['y'] <= $maxCohortY + 5.0 && $k['y'] >= $maxCohortY - 60.0
            ));
        }

        usort($cohortTokens, fn (array $a, array $b): int => $a['x'] <=> $b['x']);
        usort($kelasTokens, fn (array $a, array $b): int => $a['x'] <=> $b['x']);

        $minJarakCohort = INF;
        for ($i = 1; $i < count($cohortTokens); $i++) {
            $minJarakCohort = min($minJarakCohort, $cohortTokens[$i]['x'] - $cohortTokens[$i - 1]['x']);
        }
        $tolKiri = is_finite($minJarakCohort) ? min(35.0, $minJarakCohort * 0.35) : 35.0;

        $terpasangKelas = array_fill(0, count($cohortTokens), []);
        foreach ($kelasTokens as $kelas) {
            $chosenIdx = null;
            foreach ($cohortTokens as $cIdx => $cohort) {
                if ($cohort['x'] <= $kelas['x'] + $tolKiri) {
                    $chosenIdx = $cIdx;
                }
            }

            if ($chosenIdx === null) {
                $bestDist = INF;
                foreach ($cohortTokens as $cIdx => $cohort) {
                    $dist = abs($cohort['x'] - $kelas['x']);
                    if ($dist < $bestDist) {
                        $bestDist = $dist;
                        $chosenIdx = $cIdx;
                    }
                }
            }

            if ($chosenIdx !== null) {
                $terpasangKelas[$chosenIdx][] = $kelas;
            }
        }

        $columns = [];
        foreach ($cohortTokens as $cIdx => $cohort) {
            if ($terpasangKelas[$cIdx] === []) {
                $columns[] = [
                    'cohort' => $cohort['cohort'],
                    'kelas' => null,
                    'anchorX' => $cohort['x'],
                    'cohortX' => $cohort['x'],
                ];
            } else {
                foreach ($terpasangKelas[$cIdx] as $kelas) {
                    $columns[] = [
                        'cohort' => $cohort['cohort'],
                        'kelas' => $kelas['kelas'],
                        'anchorX' => $kelas['x'],
                        'cohortX' => $cohort['x'],
                    ];
                }
            }
        }

        usort($columns, fn (array $a, array $b): int => $a['anchorX'] <=> $b['anchorX']);
        $headerBottomY = ($minHeaderY ?? $cohortTokens[0]['y']) - 4.5;

        return [$columns, $headerBottomY];
    }

    private function gabungFragmenHeaderBaris(array $items): array
    {
        $items = array_values($items);
        $merged = [];
        $count = count($items);

        for ($i = 0; $i < $count; $i++) {
            $curr = $items[$i];

            if (preg_match('/^Cohort[\s\-:]*$/iu', $curr['text']) === 1 && $i + 1 < $count) {
                $next = $items[$i + 1];
                if (preg_match('/^[-:\d]/u', $next['text']) === 1) {
                    $curr['text'] .= $next['text'];
                    $merged[] = $curr;
                    $i++;
                    continue;
                }
            }

            if (preg_match('/^KELAS$/iu', $curr['text']) === 1 && $i + 1 < $count) {
                $next = $items[$i + 1];
                if (preg_match('/^[A-D]$/iu', $next['text']) === 1 && ($next['x'] - $curr['x']) <= 60.0) {
                    $curr['text'] .= ' '.$next['text'];
                    $merged[] = $curr;
                    $i++;
                    continue;
                }
            }

            $merged[] = $curr;
        }

        return $merged;
    }

    private function buatSignatureKolom(array $columns): string
    {
        $parts = array_map(
            fn (array $c): string => $c['cohort'].':'.($c['kelas'] ?? ''),
            $columns
        );

        return implode('|', $parts);
    }

    private function tentukanBatasKolom(array $columns, array $logicalRows, float $headerBottomY): array
    {
        $timeXs = [];
        foreach ($logicalRows as $row) {
            if ($row['y'] >= $headerBottomY) {
                continue;
            }
            foreach ($row['items'] as $item) {
                if (JadwalParserSupport::apakahTokenWaktu($item['text'])) {
                    $timeXs[] = $item['x'];
                }
            }
        }

        sort($timeXs);
        $clusterTimeXs = [];
        foreach ($timeXs as $tx) {
            if ($clusterTimeXs === [] || ($tx - $clusterTimeXs[count($clusterTimeXs) - 1]) > 14.0) {
                $clusterTimeXs[] = $tx;
            }
        }

        $kolomTimeX = array_fill(0, count($columns), null);
        foreach ($columns as $idx => $kolom) {
            $minLeft = $idx === 0 ? -INF : $columns[$idx - 1]['anchorX'] + 5.0;
            $maxRight = $kolom['anchorX'] + 10.0;

            $kandidat = null;
            foreach ($clusterTimeXs as $tx) {
                if ($tx >= $minLeft && $tx <= $maxRight) {
                    $kandidat = $tx;
                }
            }
            $kolomTimeX[$idx] = $kandidat;
        }

        $count = count($columns);
        $sekat = [];
        for ($i = 1; $i < $count; $i++) {
            $fallback = ($columns[$i - 1]['anchorX'] + $columns[$i]['anchorX']) / 2.0;
            if ($kolomTimeX[$i] !== null) {
                $calon = $kolomTimeX[$i] - 4.0;
                $sekat[$i] = $calon > $columns[$i - 1]['anchorX'] - 20.0 ? $calon : $fallback;
            } else {
                $sekat[$i] = $fallback;
            }
        }

        for ($i = 2; $i < $count; $i++) {
            if ($sekat[$i] <= $sekat[$i - 1]) {
                $sekat[$i] = ($columns[$i - 1]['anchorX'] + $columns[$i]['anchorX']) / 2.0;
            }
        }

        $bounds = [];
        for ($i = 0; $i < $count; $i++) {
            $bounds[] = [
                'left' => $i === 0 ? -INF : $sekat[$i],
                'right' => $i === $count - 1 ? INF : $sekat[$i + 1],
            ];
        }

        return $bounds;
    }

    private function deteksiBannerTanggal(array &$logicalRows, float $headerBottomY): array
    {
        $dividers = [];
        $count = count($logicalRows);

        for ($r = 0; $r < $count; $r++) {
            if ($logicalRows[$r]['y'] >= $headerBottomY) {
                continue;
            }

            $items = $logicalRows[$r]['items'];
            $itemCount = count($items);
            $rowTanggal = null;

            for ($start = 0; $start < $itemCount; $start++) {
                if ($items[$start]['consumed']) {
                    continue;
                }

                $gabungan = $items[$start]['text'];
                $end = $start;
                $parsed = JadwalParserSupport::parseTanggalIndonesia($gabungan);

                if ($parsed === null && $this->mulaiDenganHari($items[$start]['text'])) {
                    for ($step = 1; $step <= 3 && ($start + $step) < $itemCount; $step++) {
                        $cand = $items[$start + $step];
                        if ($cand['consumed'] || JadwalParserSupport::apakahTokenWaktu($cand['text'])) {
                            break;
                        }
                        if (($cand['x'] - $items[$start + $step - 1]['x']) > 180.0) {
                            break;
                        }
                        $gabungan .= ' '.$cand['text'];
                        $end = $start + $step;
                        $parsed = JadwalParserSupport::parseTanggalIndonesia($gabungan);
                        if ($parsed !== null) {
                            break;
                        }
                    }

                    if ($parsed === null) {
                        $parsed = $this->cobaGabungBannerLintasBaris($logicalRows, $r, $start, $gabungan);
                    }
                }

                if ($parsed !== null) {
                    for ($k = $start; $k <= $end; $k++) {
                        $logicalRows[$r]['items'][$k]['consumed'] = true;
                    }
                    $rowTanggal = $parsed;
                }
            }

            if ($rowTanggal !== null) {
                $sudahAda = false;
                if ($dividers !== []) {
                    $lastIdx = count($dividers) - 1;
                    if ($dividers[$lastIdx]['tanggal'] === $rowTanggal && abs($dividers[$lastIdx]['y'] - $logicalRows[$r]['y']) <= 8.0) {
                        $sudahAda = true;
                    }
                }

                if (! $sudahAda) {
                    $dividers[] = [
                        'y' => $logicalRows[$r]['y'],
                        'tanggal' => $rowTanggal,
                    ];
                }
            }
        }

        usort($dividers, fn (array $a, array $b): int => $b['y'] <=> $a['y']);

        return $dividers;
    }

    private function mulaiDenganHari(string $teks): bool
    {
        return preg_match('/^(?:senin|selasa|rabu|kamis|jum[\'\x{2019}\s]?at|sabtu|minggu)\b/iu', trim($teks)) === 1;
    }

    private function cobaGabungBannerLintasBaris(array &$logicalRows, int $rowIdx, int $itemIdx, string $baseText): ?string
    {
        $anchor = $logicalRows[$rowIdx]['items'][$itemIdx];
        $anchorY = $logicalRows[$rowIdx]['y'];
        $consumedCoords = [];
        $kandidatTeks = $baseText;

        if ($rowIdx > 0 && abs($logicalRows[$rowIdx - 1]['y'] - $anchorY) <= 22.0) {
            foreach ($logicalRows[$rowIdx - 1]['items'] as $pIdx => $prevItem) {
                if (! $prevItem['consumed'] && abs($prevItem['x'] - $anchor['x']) <= 140.0 && preg_match('/^20\d{2}$/', $prevItem['text']) === 1) {
                    $coba = $kandidatTeks.' '.$prevItem['text'];
                    $parsed = JadwalParserSupport::parseTanggalIndonesia($coba);
                    if ($parsed !== null) {
                        $logicalRows[$rowIdx - 1]['items'][$pIdx]['consumed'] = true;
                        return $parsed;
                    }
                }
            }
        }

        $totalRows = count($logicalRows);
        for ($nextRow = $rowIdx + 1; $nextRow <= min($totalRows - 1, $rowIdx + 2); $nextRow++) {
            if (abs($logicalRows[$nextRow]['y'] - $anchorY) > 36.0) {
                break;
            }
            foreach ($logicalRows[$nextRow]['items'] as $nIdx => $nextItem) {
                if ($nextItem['consumed'] || abs($nextItem['x'] - $anchor['x']) > 140.0) {
                    continue;
                }
                if (preg_match('/^(?:januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|nopember|desember|20\d{2}|(?:januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|nopember|desember)\s+20\d{2})$/iu', $nextItem['text']) === 1) {
                    $kandidatTeks .= ' '.$nextItem['text'];
                    $consumedCoords[] = [$nextRow, $nIdx];
                    $parsed = JadwalParserSupport::parseTanggalIndonesia($kandidatTeks);
                    if ($parsed !== null) {
                        foreach ($consumedCoords as [$cr, $ci]) {
                            $logicalRows[$cr]['items'][$ci]['consumed'] = true;
                        }
                        return $parsed;
                    }
                }
            }
        }

        return null;
    }

    private function bangunRegionTanggal(array $dividers, ?string $activeDate, float $headerBottomY): array
    {
        if ($dividers === []) {
            return [[
                'tanggal' => $activeDate,
                'topY' => $headerBottomY,
                'bottomY' => -INF,
            ]];
        }

        $regions = [[
            'tanggal' => $activeDate,
            'topY' => $headerBottomY,
            'bottomY' => $dividers[0]['y'],
        ]];

        $count = count($dividers);
        for ($i = 0; $i < $count; $i++) {
            $regions[] = [
                'tanggal' => $dividers[$i]['tanggal'],
                'topY' => $dividers[$i]['y'],
                'bottomY' => $i + 1 < $count ? $dividers[$i + 1]['y'] : -INF,
            ];
        }

        return $regions;
    }

    private function kumpulkanFragmenRegionKolom(
        array $logicalRows,
        float $leftBound,
        float $rightBound,
        float $topY,
        float $bottomY
    ): array {
        $time = [];
        $content = [];

        foreach ($logicalRows as $row) {
            if ($row['y'] > $topY || $row['y'] <= $bottomY) {
                continue;
            }

            foreach ($row['items'] as $item) {
                if ($item['consumed']) {
                    continue;
                }
                if ($item['x'] < $leftBound || $item['x'] >= $rightBound) {
                    continue;
                }

                if (JadwalParserSupport::apakahTokenWaktu($item['text'])) {
                    $time[] = $item;
                } else {
                    $content[] = $item;
                }
            }
        }

        return [
            'time' => $time,
            'content' => $content,
        ];
    }

    private function ekstrakSlotWaktuKolom(array $timeFragments): array
    {
        if ($timeFragments === []) {
            return [];
        }

        usort($timeFragments, fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);

        $slots = [];
        $used = array_fill(0, count($timeFragments), false);
        $count = count($timeFragments);

        for ($i = 0; $i < $count; $i++) {
            if ($used[$i]) {
                continue;
            }

            $curr = $timeFragments[$i];
            $range = JadwalParserSupport::parseRentangWaktu($curr['text']);
            if ($range !== null) {
                $used[$i] = true;
                $slots[] = [
                    'jam_mulai' => $range[0],
                    'jam_selesai' => $range[1],
                    'yMid' => $curr['y'],
                ];
                continue;
            }

            $jamAwal = JadwalParserSupport::cocokJamAwal($curr['text']) ?? JadwalParserSupport::cocokJamTunggal($curr['text']);
            if ($jamAwal === null) {
                continue;
            }

            for ($j = $i + 1; $j < $count; $j++) {
                if ($used[$j]) {
                    continue;
                }
                $next = $timeFragments[$j];
                if (abs($curr['y'] - $next['y']) > 32.0) {
                    break;
                }
                if (abs($curr['x'] - $next['x']) > 35.0) {
                    continue;
                }

                $jamAkhir = JadwalParserSupport::cocokJamTunggal($next['text']);
                if ($jamAkhir !== null && $jamAkhir > $jamAwal) {
                    $used[$i] = true;
                    $used[$j] = true;
                    $slots[] = [
                        'jam_mulai' => $jamAwal,
                        'jam_selesai' => $jamAkhir,
                        'yMid' => ($curr['y'] + $next['y']) / 2.0,
                    ];
                    break;
                }
            }
        }

        usort($slots, fn (array $a, array $b): int => $b['yMid'] <=> $a['yMid']);

        return $slots;
    }

    private function bangunBarisKontenKolom(array $contentFragments): array
    {
        if ($contentFragments === []) {
            return [];
        }

        $grouped = $this->kelompokkanBarisLogis($contentFragments, 4.5);
        $lines = [];

        foreach ($grouped as $row) {
            $teks = implode(' ', array_map(fn (array $f): string => $f['text'], $row['items']));
            $clean = preg_replace('/\s+/u', ' ', trim($teks));
            if ($clean === '' || JadwalParserSupport::harusDiabaikan($clean)) {
                continue;
            }
            $lines[] = [
                'y' => $row['y'],
                'text' => $clean,
            ];
        }

        return $lines;
    }

    private function pasangkanKontenKeSlot(array $slots, array $contentLines, float $topY, float $bottomY): array
    {
        $slotCount = count($slots);
        $pitch = 48.0;
        if ($slotCount >= 2) {
            $diffs = [];
            for ($i = 1; $i < $slotCount; $i++) {
                $diffs[] = $slots[$i - 1]['yMid'] - $slots[$i]['yMid'];
            }
            sort($diffs);
            $pitch = max(18.0, $diffs[(int) floor(count($diffs) / 2)]);
        }
        $outerReach = min(48.0, max(28.0, $pitch * 0.58));

        $slotRanges = [];
        for ($i = 0; $i < $slotCount; $i++) {
            $upper = $i === 0
                ? min($topY, $slots[$i]['yMid'] + $outerReach)
                : ($slots[$i - 1]['yMid'] + $slots[$i]['yMid']) / 2.0;
            $lower = $i === $slotCount - 1
                ? max($bottomY, $slots[$i]['yMid'] - $outerReach)
                : ($slots[$i]['yMid'] + $slots[$i + 1]['yMid']) / 2.0;

            $slotRanges[$i] = [
                'upper' => $upper,
                'lower' => $lower,
                'lines' => [],
            ];
        }

        foreach ($contentLines as $line) {
            $y = $line['y'];
            $chosen = null;
            $bestDist = INF;

            for ($i = 0; $i < $slotCount; $i++) {
                if ($y <= $slotRanges[$i]['upper'] && $y >= $slotRanges[$i]['lower']) {
                    $dist = abs($y - $slots[$i]['yMid']);
                    if ($dist < $bestDist) {
                        $bestDist = $dist;
                        $chosen = $i;
                    }
                }
            }

            if ($chosen !== null) {
                $slotRanges[$chosen]['lines'][] = $line['text'];
            }
        }

        $hasil = [];
        for ($i = 0; $i < $slotCount; $i++) {
            if ($slotRanges[$i]['lines'] === []) {
                continue;
            }
            $hasil[] = [
                'jam_mulai' => $slots[$i]['jam_mulai'],
                'jam_selesai' => $slots[$i]['jam_selesai'],
                'text' => implode(' ', $slotRanges[$i]['lines']),
            ];
        }

        return $hasil;
    }
}
