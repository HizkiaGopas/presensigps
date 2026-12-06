<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presensi extends Model
{
    use HasFactory;

    /**
     * Batas standar jam masuk sebelum dianggap terlambat (fallback jika tidak terikat jadwal kuliah).
     */
    public const BATAS_TERLAMBAT = '08:30:00';

    protected $table = 'presensi';

    protected $fillable = [
        'nik',
        'jadwal_kuliah_id',
        'tgl_presensi',
        'jam_in',
        'jam_out',
        'foto_in',
        'foto_out',
        'lokasi_in',
        'lokasi_out',
    ];

    protected $casts = [
        'tgl_presensi' => 'date',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'nik', 'nik');
    }

    public function jadwalKuliah(): BelongsTo
    {
        return $this->belongsTo(JadwalKuliah::class, 'jadwal_kuliah_id');
    }

    /**
     * Cek apakah jam presensi melewati batas toleransi jadwal kuliah (atau BATAS_TERLAMBAT fallback).
     */
    public function isTerlambat(): bool
    {
        if (! $this->jam_in) {
            return false;
        }

        $batas = $this->batasJamTepatWaktu();

        return Carbon::parse($this->jam_in)->format('H:i:s') > $batas;
    }

    /**
     * Hitung keterlambatan dalam menit (0 jika tepat waktu atau belum hadir).
     */
    public function terlambatMenit(): int
    {
        if (! $this->isTerlambat()) {
            return 0;
        }

        $masuk = Carbon::parse($this->jam_in);
        $batas = Carbon::parse($this->batasJamTepatWaktu());

        return max(1, (int) $batas->diffInMinutes($masuk));
    }

    /**
     * Ambil batas waktu tepat waktu (format H:i:s) berdasarkan jadwal atau konstanta fallback.
     */
    public function batasJamTepatWaktu(): string
    {
        if ($this->jadwal_kuliah_id) {
            $jadwal = $this->relationLoaded('jadwalKuliah')
                ? $this->jadwalKuliah
                : $this->jadwalKuliah()->first();

            if ($jadwal) {
                return $jadwal->batasTepatWaktu()->format('H:i:s');
            }
        }

        return self::BATAS_TERLAMBAT;
    }

    /**
     * Daftar nama bulan (1-12) dalam Bahasa Indonesia.
     *
     * @return array<int, string>
     */
    public static function daftarBulan(): array
    {
        $bulan = [];
        for ($m = 1; $m <= 12; $m++) {
            $bulan[$m] = Carbon::createFromDate(2000, $m, 1)
                ->locale('id')
                ->translatedFormat('F');
        }

        return $bulan;
    }
}
