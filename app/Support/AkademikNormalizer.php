<?php

namespace App\Support;

class AkademikNormalizer
{
    public static function cohort(string|int|null $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim((string) $raw);
        if ($trimmed === '' || in_array(mb_strtolower($trimmed), ['-', 'null'], true)) {
            return null;
        }

        if (preg_match('/^(?:(?:cohort|angkatan)[\s\-_]*)?(\d+)$/iu', $trimmed, $matches)) {
            return 'Cohort-'.((int) $matches[1]);
        }

        return null;
    }

    public static function kelas(string|int|null $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim((string) $raw);
        if ($trimmed === '' || in_array(mb_strtolower($trimmed), ['-', 'umum', 'gabungan', 'semua', 'all', 'null'], true)) {
            return null;
        }

        if (preg_match('/^(?:kelas[\s\-_]*)?([a-d])$/iu', $trimmed, $matches)) {
            return strtoupper($matches[1]);
        }

        return null;
    }
}
