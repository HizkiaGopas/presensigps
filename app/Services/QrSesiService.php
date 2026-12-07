<?php

namespace App\Services;

use App\Models\JadwalKuliah;
use Carbon\Carbon;

class QrSesiService
{
    public const DURASI_JENDELA = 30;

    private const PANJANG_TANDA_TANGAN = 16;

    private string $rahasia;

    public function __construct(?string $rahasia = null)
    {
        $this->rahasia = ($rahasia !== null && $rahasia !== '')
            ? $rahasia
            : (string) config('app.key');
    }

    public function jendelaSaatIni(?int $timestamp = null): int
    {
        return intdiv($this->waktu($timestamp), self::DURASI_JENDELA);
    }

    public function buatUntukJadwal(JadwalKuliah|int $jadwal, ?int $timestamp = null): array
    {
        $jadwalId = $this->jadwalId($jadwal);
        $waktu = $this->waktu($timestamp);
        $jendela = intdiv($waktu, self::DURASI_JENDELA);
        $berlakuSampai = ($jendela + 1) * self::DURASI_JENDELA;

        return [
            'jadwal_kuliah_id' => $jadwalId,
            'qr_payload' => $this->payload($jadwalId, $jendela),
            'kode_6_digit' => $this->kode($jadwalId, $jendela),
            'jendela' => $jendela,
            'durasi_detik' => self::DURASI_JENDELA,
            'berlaku_sampai' => Carbon::createFromTimestamp($berlakuSampai, config('app.timezone'))->toIso8601String(),
            'detik_tersisa' => max(0, $berlakuSampai - $waktu),
        ];
    }

    public function validasi(JadwalKuliah|int|null $jadwal, ?string $token, ?int $timestamp = null): bool
    {
        if ($jadwal === null) {
            return false;
        }

        $token = trim((string) $token);
        if ($token === '' || strlen($token) > 128) {
            return false;
        }

        $jadwalId = $this->jadwalId($jadwal);
        $jendela = intdiv($this->waktu($timestamp), self::DURASI_JENDELA);
        $tokenKode = preg_match('/^\d{6}$/', $token) === 1;

        foreach ([$jendela, $jendela - 1] as $jendelaUji) {
            $diharapkan = $tokenKode
                ? $this->kode($jadwalId, $jendelaUji)
                : $this->payload($jadwalId, $jendelaUji);

            if (hash_equals($diharapkan, $token)) {
                return true;
            }
        }

        return false;
    }

    private function payload(int $jadwalId, int $jendela): string
    {
        return $jadwalId.'.'.$jendela.'.'.$this->tandaTangan('qr', $jadwalId, $jendela);
    }

    private function kode(int $jadwalId, int $jendela): string
    {
        $tandaTangan = $this->tandaTangan('kode', $jadwalId, $jendela);
        $nilai = (int) (hexdec(substr($tandaTangan, 0, 8)) % 1000000);

        return str_pad((string) $nilai, 6, '0', STR_PAD_LEFT);
    }

    private function tandaTangan(string $konteks, int $jadwalId, int $jendela): string
    {
        $pesan = $konteks.'|'.$jadwalId.'|'.$jendela;

        return substr(hash_hmac('sha256', $pesan, $this->rahasia), 0, self::PANJANG_TANDA_TANGAN);
    }

    private function jadwalId(JadwalKuliah|int $jadwal): int
    {
        return $jadwal instanceof JadwalKuliah ? (int) $jadwal->getKey() : (int) $jadwal;
    }

    private function waktu(?int $timestamp = null): int
    {
        return $timestamp ?? Carbon::now(config('app.timezone'))->getTimestamp();
    }
}
