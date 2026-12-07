<?php

namespace App\Services;

use App\Support\AkademikNormalizer;
use App\Support\JadwalParserSupport;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelJadwalParserService
{
    public function parseFile(string $path, iterable $dosenList = [], ?string $namaFileAsli = null): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheets = $spreadsheet->getAllSheets();

        $teksMetadata = [$namaFileAsli ?? basename($path)];
        $sheetGrids = [];

        foreach ($sheets as $sheet) {
            $teksMetadata[] = $sheet->getTitle();
            $hf = $sheet->getHeaderFooter();
            $teksMetadata[] = $hf->getOddHeader();
            $teksMetadata[] = $hf->getEvenHeader();
            $teksMetadata[] = $hf->getFirstHeader();

            $grid = $this->bacaGridSheet($sheet);
            $sheetGrids[] = [
                'title' => $sheet->getTitle(),
                'grid' => $grid,
            ];

            for ($r = 1; $r <= min(8, $grid['maxRow']); $r++) {
                for ($c = 1; $c <= $grid['maxCol']; $c++) {
                    $txt = $grid['cells'][$r][$c]['text'] ?? '';
                    if ($txt !== '') {
                        $teksMetadata[] = $txt;
                    }
                }
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheets);
        gc_collect_cycles();

        $teksGabungan = implode("\n", array_filter($teksMetadata, fn (?string $t): bool => $t !== null && $t !== ''));
        $mingguKe = JadwalParserSupport::ekstrakMingguKe($teksGabungan);
        $tahunAkademik = JadwalParserSupport::ekstrakTahunAkademik($teksGabungan);

        $semuaItems = [];
        $warnings = [];

        foreach ($sheetGrids as $sheetIdx => $info) {
            $grid = $info['grid'];
            if ($grid['maxRow'] === 0 || $grid['maxCol'] === 0) {
                continue;
            }

            [$columns, $headerBottomRow] = $this->deteksiKolomSheet($grid);
            if ($columns === []) {
                $warnings[] = 'Sheet '.($info['title'] ?: ($sheetIdx + 1)).': header kolom Cohort/KELAS tidak terdeteksi.';
                continue;
            }

            $activeDate = null;
            $maxRow = $grid['maxRow'];
            $sudahDiproses = [];

            for ($row = $headerBottomRow + 1; $row <= $maxRow; $row++) {
                $bannerDate = $this->deteksiTanggalBaris($grid, $row);
                if ($bannerDate !== null) {
                    $activeDate = $bannerDate;
                    continue;
                }

                foreach ($columns as $colIdx => $kolom) {
                    if (! empty($sudahDiproses[$colIdx][$row])) {
                        continue;
                    }

                    [$slot, $usedRows] = $this->ekstrakSlotBarisKolom($grid, $row, $maxRow, $kolom['timeCols'], $kolom['subjectCols']);
                    if ($slot === null) {
                        continue;
                    }

                    for ($rDone = $row; $rDone < $row + $usedRows; $rDone++) {
                        $sudahDiproses[$colIdx][$rDone] = true;
                    }

                    if ($activeDate === null) {
                        $warnings[] = 'Sheet '.$info['title'].' baris '.$row.' kolom '.$kolom['cohort'].($kolom['kelas'] ? ' '.$kolom['kelas'] : '').': tanggal aktif belum terdeteksi.';
                        continue;
                    }

                    $parsedMk = JadwalParserSupport::parseTeksMataKuliah($slot['text']);
                    if ($parsedMk === null) {
                        continue;
                    }

                    $semuaItems[] = JadwalParserSupport::bangunItem(
                        $activeDate,
                        $kolom['cohort'],
                        $kolom['kelas'],
                        $slot['jam_mulai'],
                        $slot['jam_selesai'],
                        $parsedMk,
                        $slot['text'],
                        $mingguKe,
                        $tahunAkademik,
                        $dosenList
                    );
                }
            }
        }

        $itemsAkhir = JadwalParserSupport::deduplikasiItems($semuaItems);

        return [
            'meta' => [
                'minggu_ke' => $mingguKe,
                'tahun_akademik' => $tahunAkademik,
                'jumlah_halaman' => count($sheetGrids),
                'jumlah_terbaca' => count($itemsAkhir),
            ],
            'items' => $itemsAkhir,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    private function bacaGridSheet(Worksheet $sheet): array
    {
        $maxRow = $sheet->getHighestDataRow();
        $maxCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($maxRow < 1 || $maxCol < 1) {
            return ['maxRow' => 0, 'maxCol' => 0, 'cells' => []];
        }

        $cells = [];
        for ($r = 1; $r <= $maxRow; $r++) {
            $cells[$r] = [];
            for ($c = 1; $c <= $maxCol; $c++) {
                $cell = $sheet->getCell([$c, $r]);
                [$text, $excelDate] = $this->ekstrakNilaiSel($cell);
                $cells[$r][$c] = [
                    'text' => $text,
                    'excelDate' => $excelDate,
                    'topRow' => $r,
                    'bottomRow' => $r,
                    'leftCol' => $c,
                    'rightCol' => $c,
                    'isOrigin' => true,
                ];
            }
        }

        foreach ($sheet->getMergeCells() as $mergeRange) {
            $ranges = Coordinate::splitRange($mergeRange);
            if (! isset($ranges[0][0], $ranges[0][1])) {
                continue;
            }
            [$c1Str, $r1] = Coordinate::coordinateFromString($ranges[0][0]);
            [$c2Str, $r2] = Coordinate::coordinateFromString($ranges[0][1]);
            $c1 = Coordinate::columnIndexFromString($c1Str);
            $c2 = Coordinate::columnIndexFromString($c2Str);
            $r1 = (int) $r1;
            $r2 = (int) $r2;

            $origin = $cells[$r1][$c1] ?? ['text' => '', 'excelDate' => null];
            for ($r = $r1; $r <= min($r2, $maxRow); $r++) {
                for ($c = $c1; $c <= min($c2, $maxCol); $c++) {
                    $cells[$r][$c] = [
                        'text' => $origin['text'],
                        'excelDate' => $origin['excelDate'],
                        'topRow' => $r1,
                        'bottomRow' => min($r2, $maxRow),
                        'leftCol' => $c1,
                        'rightCol' => min($c2, $maxCol),
                        'isOrigin' => ($r === $r1 && $c === $c1),
                    ];
                }
            }
        }

        return [
            'maxRow' => $maxRow,
            'maxCol' => $maxCol,
            'cells' => $cells,
        ];
    }

    private function ekstrakNilaiSel(Cell $cell): array
    {
        $rawValue = $cell->getValue();
        if ($rawValue === null || $rawValue === '') {
            return ['', null];
        }

        if ($rawValue instanceof RichText) {
            $text = preg_replace('/\s+/u', ' ', trim($rawValue->getPlainText()));
            return [(string) $text, null];
        }

        $excelDate = null;
        $dataType = $cell->getDataType();
        if ($dataType === DataType::TYPE_FORMULA) {
            $calculated = $cell->getCalculatedValue();
            if (is_numeric($calculated) && ExcelDate::isDateTime($cell)) {
                $dt = ExcelDate::excelToDateTimeObject((float) $calculated);
                $excelDate = Carbon::instance($dt)->format('Y-m-d');
            }
            $text = preg_replace('/\s+/u', ' ', trim((string) $calculated));
            return [(string) $text, $excelDate];
        }

        if ($dataType === DataType::TYPE_NUMERIC && ExcelDate::isDateTime($cell)) {
            $dt = ExcelDate::excelToDateTimeObject((float) $rawValue);
            $excelDate = Carbon::instance($dt)->format('Y-m-d');
            $formatted = trim((string) $cell->getFormattedValue());
            $text = $formatted !== '' ? preg_replace('/\s+/u', ' ', $formatted) : $excelDate;
            return [(string) $text, $excelDate];
        }

        if ($dataType === DataType::TYPE_NUMERIC) {
            $formatted = trim((string) $cell->getFormattedValue());
            $text = $formatted !== '' ? preg_replace('/\s+/u', ' ', $formatted) : trim((string) $rawValue);
            return [(string) $text, null];
        }

        $text = preg_replace('/\s+/u', ' ', trim((string) $rawValue));

        return [(string) $text, null];
    }

    private function deteksiKolomSheet(array $grid): array
    {
        $maxRow = min(15, $grid['maxRow']);
        $maxCol = $grid['maxCol'];
        $cohortHeaderRow = null;
        $kelasHeaderRow = null;

        for ($r = 1; $r <= $maxRow; $r++) {
            for ($c = 1; $c <= $maxCol; $c++) {
                $text = $grid['cells'][$r][$c]['text'];
                if ($text === '') {
                    continue;
                }
                if ($cohortHeaderRow === null && preg_match('/Cohort[\s\-:_]*\d+/iu', $text) === 1) {
                    $cohortHeaderRow = $r;
                } elseif ($cohortHeaderRow !== null && $r > $cohortHeaderRow && $r <= $cohortHeaderRow + 2 && preg_match('/^KELAS\s*[A-D]$/iu', $text) === 1) {
                    $kelasHeaderRow = $r;
                }
            }
        }

        if ($cohortHeaderRow === null) {
            return [[], 0];
        }

        $cohortBlok = [];
        $c = 1;
        while ($c <= $maxCol) {
            $sel = $grid['cells'][$cohortHeaderRow][$c];
            if (preg_match('/Cohort[\s\-:_]*(\d+)/iu', $sel['text'], $m)) {
                $cohortNorm = AkademikNormalizer::cohort($m[1]);
                if ($cohortNorm !== null) {
                    $cohortBlok[] = [
                        'cohort' => $cohortNorm,
                        'leftCol' => $sel['leftCol'],
                        'rightCol' => $sel['rightCol'],
                    ];
                }
                $c = $sel['rightCol'] + 1;
                continue;
            }
            $c++;
        }

        if ($cohortBlok === []) {
            return [[], 0];
        }

        $blokCount = count($cohortBlok);
        for ($b = 0; $b < $blokCount; $b++) {
            $nextLeft = $b + 1 < $blokCount ? $cohortBlok[$b + 1]['leftCol'] : ($maxCol + 1);
            $cohortBlok[$b]['effectiveRight'] = max($cohortBlok[$b]['rightCol'], $nextLeft - 1);
        }

        $rawKolom = [];
        if ($kelasHeaderRow !== null) {
            foreach ($cohortBlok as $blok) {
                $adaKelasDalamBlok = false;
                $colCursor = $blok['leftCol'];
                while ($colCursor <= $blok['effectiveRight']) {
                    $selKelas = $grid['cells'][$kelasHeaderRow][$colCursor];
                    if (preg_match('/^KELAS\s*([A-D])$/iu', $selKelas['text'], $mk)) {
                        $kelasNorm = AkademikNormalizer::kelas($mk[1]);
                        if ($kelasNorm !== null) {
                            $rawKolom[] = [
                                'cohort' => $blok['cohort'],
                                'kelas' => $kelasNorm,
                                'leftCol' => $selKelas['leftCol'],
                                'rightCol' => $selKelas['rightCol'],
                            ];
                            $adaKelasDalamBlok = true;
                        }
                        $colCursor = $selKelas['rightCol'] + 1;
                        continue;
                    }
                    $colCursor++;
                }

                if (! $adaKelasDalamBlok) {
                    $rawKolom[] = [
                        'cohort' => $blok['cohort'],
                        'kelas' => null,
                        'leftCol' => $blok['leftCol'],
                        'rightCol' => $blok['rightCol'],
                    ];
                }
            }
        } else {
            foreach ($cohortBlok as $blok) {
                $rawKolom[] = [
                    'cohort' => $blok['cohort'],
                    'kelas' => null,
                    'leftCol' => $blok['leftCol'],
                    'rightCol' => $blok['rightCol'],
                ];
            }
        }

        $headerBottomRow = $kelasHeaderRow ?? $cohortHeaderRow;
        foreach ($rawKolom as $k) {
            for ($cCheck = $k['leftCol']; $cCheck <= $k['rightCol']; $cCheck++) {
                $headerBottomRow = max($headerBottomRow, $grid['cells'][$cohortHeaderRow][$cCheck]['bottomRow']);
                if ($kelasHeaderRow !== null) {
                    $headerBottomRow = max($headerBottomRow, $grid['cells'][$kelasHeaderRow][$cCheck]['bottomRow']);
                }
            }
        }

        $columns = $this->petaKolomJamDanMatkul($grid, $rawKolom, $headerBottomRow);

        return [$columns, $headerBottomRow];
    }

    private function petaKolomJamDanMatkul(array $grid, array $rawKolom, int $headerBottomRow): array
    {
        $maxRow = $grid['maxRow'];
        $maxCol = $grid['maxCol'];
        $timeScorePerCol = array_fill(1, $maxCol, 0);

        for ($r = $headerBottomRow + 1; $r <= $maxRow; $r++) {
            for ($c = 1; $c <= $maxCol; $c++) {
                $text = $grid['cells'][$r][$c]['text'];
                if ($text !== '' && $this->apakahTokenWaktuExcel($text)) {
                    $timeScorePerCol[$c]++;
                }
            }
        }

        $columns = [];
        $count = count($rawKolom);

        for ($i = 0; $i < $count; $i++) {
            $curr = $rawKolom[$i];
            $prevRight = $i === 0 ? 0 : $rawKolom[$i - 1]['rightCol'];
            $nextLeft = $i === $count - 1 ? ($maxCol + 1) : $rawKolom[$i + 1]['leftCol'];

            $searchLeft = max(1, $curr['leftCol'] - ($curr['leftCol'] - $prevRight > 1 ? 1 : 0));
            $searchRight = min($maxCol, $curr['rightCol']);
            if ($curr['leftCol'] === $curr['rightCol'] && $curr['rightCol'] + 1 < $nextLeft) {
                $searchRight = $curr['rightCol'] + 1;
            }

            $timeCols = [];
            $subjectCols = [];

            for ($c = $searchLeft; $c <= $searchRight; $c++) {
                if ($timeScorePerCol[$c] > 0 && $c <= $curr['rightCol']) {
                    $timeCols[] = $c;
                }
            }

            if ($timeCols === [] && $curr['leftCol'] > 1 && ($curr['leftCol'] - $prevRight) > 1 && $timeScorePerCol[$curr['leftCol'] - 1] > 0) {
                $timeCols[] = $curr['leftCol'] - 1;
            }

            for ($c = $curr['leftCol']; $c <= $searchRight; $c++) {
                if (! in_array($c, $timeCols, true)) {
                    $subjectCols[] = $c;
                }
            }

            if ($subjectCols === []) {
                $subjectCols[] = $curr['rightCol'];
            }

            $columns[] = [
                'cohort' => $curr['cohort'],
                'kelas' => $curr['kelas'],
                'timeCols' => $timeCols,
                'subjectCols' => $subjectCols,
            ];
        }

        return $columns;
    }

    private function deteksiTanggalBaris(array $grid, int $row): ?string
    {
        $maxCol = $grid['maxCol'];
        $potongan = [];

        for ($c = 1; $c <= $maxCol; $c++) {
            $sel = $grid['cells'][$row][$c];
            if ($sel['excelDate'] !== null && preg_match('/^(?:senin|selasa|rabu|kamis|jum|sabtu|minggu|\d{4}-)/iu', $sel['text']) === 1) {
                return $sel['excelDate'];
            }

            if ($sel['text'] === '') {
                continue;
            }

            $langsung = JadwalParserSupport::parseTanggalIndonesia($sel['text']);
            if ($langsung !== null) {
                return $langsung;
            }

            if (! JadwalParserSupport::apakahTokenWaktu($sel['text'])) {
                $potongan[] = $sel['text'];
            }
        }

        if ($potongan !== []) {
            $gabungan = implode(' ', array_unique($potongan));
            $parsed = JadwalParserSupport::parseTanggalIndonesia($gabungan);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    private function ekstrakSlotBarisKolom(array $grid, int $row, int $maxRow, array $timeCols, array $subjectCols): array
    {
        if ($timeCols === []) {
            return [null, 1];
        }

        $jamMulai = null;
        $jamSelesai = null;
        $endRow = $row;

        foreach ($timeCols as $tCol) {
            $sel = $grid['cells'][$row][$tCol];
            if ($sel['text'] === '' || ! $sel['isOrigin']) {
                continue;
            }

            $range = JadwalParserSupport::parseRentangWaktu($sel['text']);
            if ($range !== null) {
                [$jamMulai, $jamSelesai] = $range;
                $endRow = max($endRow, $sel['bottomRow']);
                break;
            }

            $awal = JadwalParserSupport::cocokJamAwal($sel['text']) ?? $this->cocokJamTunggalExcel($sel['text']);
            if ($awal !== null && $row + 1 <= $maxRow) {
                $nextSel = $grid['cells'][$row + 1][$tCol];
                $akhir = $this->cocokJamTunggalExcel($nextSel['text']);
                if ($akhir !== null && $akhir > $awal) {
                    $jamMulai = $awal;
                    $jamSelesai = $akhir;
                    $endRow = max($row + 1, $nextSel['bottomRow']);
                    break;
                }
            }
        }

        if ($jamMulai === null || $jamSelesai === null) {
            return [null, 1];
        }

        $barisTeks = [];
        $dikunjungiMerge = [];

        for ($r = $row; $r <= $endRow; $r++) {
            $teksBaris = $this->kumpulkanTeksBaris($grid, $r, $subjectCols, $dikunjungiMerge);
            if ($teksBaris !== '') {
                $barisTeks[] = $teksBaris;
            }
        }

        if ($endRow === $row) {
            $peekRow = $row + 1;
            while ($peekRow <= min($maxRow, $row + 3)) {
                if ($this->deteksiTanggalBaris($grid, $peekRow) !== null || $this->adaWaktuDiKolom($grid, $peekRow, $timeCols)) {
                    break;
                }
                $lanjutan = $this->kumpulkanTeksBaris($grid, $peekRow, $subjectCols, $dikunjungiMerge);
                if ($lanjutan === '' || ($barisTeks !== [] && preg_match('/^\d{1,2}\./', $lanjutan) === 1)) {
                    break;
                }
                $barisTeks[] = $lanjutan;
                $endRow = $peekRow;
                $peekRow++;
            }
        }

        $gabungan = preg_replace('/\s+/u', ' ', trim(implode(' ', $barisTeks)));
        if ($gabungan === '') {
            return [null, $endRow - $row + 1];
        }

        return [[
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'text' => $gabungan,
        ], $endRow - $row + 1];
    }

    private function apakahTokenWaktuExcel(string $teks): bool
    {
        if (JadwalParserSupport::apakahTokenWaktu($teks)) {
            return true;
        }

        $clean = preg_replace('/\s+/u', ' ', trim($teks));

        return preg_match('/^\d{1,2}[.:][0-5]$/u', $clean) === 1;
    }

    private function cocokJamTunggalExcel(string $teks): ?string
    {
        $ketat = JadwalParserSupport::cocokJamTunggal($teks);
        if ($ketat !== null) {
            return $ketat;
        }

        $clean = preg_replace('/\s+/u', ' ', trim($teks));
        if (preg_match('/^[-–]*\s*(\d{1,2})[.:]([0-5])$/u', $clean, $m)) {
            return JadwalParserSupport::formatJam((int) $m[1], (int) $m[2] * 10);
        }

        if (preg_match('/^(\d{1,2})$/u', $clean, $m)) {
            $jam = (int) $m[1];
            if ($jam >= 6 && $jam <= 23) {
                return JadwalParserSupport::formatJam($jam, 0);
            }
        }

        return null;
    }

    private function adaWaktuDiKolom(array $grid, int $row, array $timeCols): bool
    {
        foreach ($timeCols as $tCol) {
            $sel = $grid['cells'][$row][$tCol];
            if ($sel['text'] !== '' && $this->apakahTokenWaktuExcel($sel['text'])) {
                return true;
            }
        }

        return false;
    }

    private function kumpulkanTeksBaris(array $grid, int $row, array $subjectCols, array &$dikunjungiMerge): string
    {
        $bagian = [];
        foreach ($subjectCols as $sCol) {
            $sel = $grid['cells'][$row][$sCol];
            if ($sel['text'] === '') {
                continue;
            }
            $mergeKey = $sel['topRow'].':'.$sel['leftCol'];
            if (isset($dikunjungiMerge[$mergeKey])) {
                continue;
            }
            $dikunjungiMerge[$mergeKey] = true;
            if (! JadwalParserSupport::harusDiabaikan($sel['text'])) {
                $bagian[] = $sel['text'];
            }
        }

        return trim(implode(' ', $bagian));
    }
}
