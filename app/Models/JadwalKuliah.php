<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalKuliah extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    public const DAFTAR_COHORT = [
        'Cohort-4',
        'Cohort-5',
        'Cohort-6',
        'Cohort-7',
    ];

    /** @var array<int, string> */
    public const DAFTAR_KELAS = [
        'A',
        'B',
        'C',
        'D',
    ];

    public const DEFAULT_BUKA_SEBELUM_MENIT = 15;

    public const DEFAULT_TOLERANSI_TERLAMBAT_MENIT = 15;

    protected $table = 'jadwal_kuliah';

    protected $fillable = [
        'minggu_ke',
        'tahun_akademik',
        'tanggal',
        'cohort',
        'kelas',
        'jam_mulai',
        'jam_selesai',
        'pertemuan_ke',
        'mata_kuliah',
        'dosen_pengampu',
        'buka_sebelum_menit',
        'toleransi_terlambat_menit',
        'sumber_file',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'minggu_ke' => 'integer',
        'pertemuan_ke' => 'integer',
        'buka_sebelum_menit' => 'integer',
        'toleransi_terlambat_menit' => 'integer',
    ];

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'jadwal_kuliah_id');
    }

    public function dosen(): BelongsToMany
    {
        return $this->belongsToMany(Dosen::class, 'jadwal_kuliah_dosen', 'jadwal_kuliah_id', 'dosen_id')
            ->withTimestamps();
    }

    /**
     * Filter jadwal kuliah yang berlaku untuk angkatan dan kelas mahasiswa.
     */
    public function scopeUntukMahasiswa(Builder $query, Karyawan $mahasiswa, ?Carbon $tanggal = null): Builder
    {
        if (! $mahasiswa->cohort) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('cohort', $mahasiswa->cohort);

        if ($mahasiswa->kelas) {
            $query->where(function (Builder $sub) use ($mahasiswa): void {
                $sub->where('kelas', $mahasiswa->kelas)
                    ->orWhereNull('kelas');
            });
        } else {
            $query->whereNull('kelas');
        }

        if ($tanggal !== null) {
            $query->whereDate('tanggal', $tanggal->toDateString());
        }

        return $query;
    }

    /**
     * Filter jadwal kuliah yang diajar oleh dosen tertentu.
     */
    public function scopeUntukDosen(Builder $query, int $dosenId): Builder
    {
        return $query->whereHas('dosen', function (Builder $sub) use ($dosenId): void {
            $sub->where('dosen.id', $dosenId);
        });
    }

    /**
     * Urutkan jadwal berdasarkan tanggal, jam mulai, cohort, dan kelas.
     */
    public function scopeUrutWaktu(Builder $query): Builder
    {
        return $query->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('cohort')
            ->orderBy('kelas');
    }

    /**
     * Query mahasiswa yang terdaftar pada angkatan dan kelas sesi ini.
     */
    public function mahasiswaKelasQuery(): Builder
    {
        return Karyawan::query()
            ->where('cohort', $this->cohort)
            ->when($this->kelas !== null && $this->kelas !== '', function (Builder $q): void {
                $q->where('kelas', $this->kelas);
            });
    }

    public function mulaiCarbon(): Carbon
    {
        return Carbon::parse($this->tanggal->toDateString().' '.$this->jam_mulai);
    }

    public function selesaiCarbon(): Carbon
    {
        return Carbon::parse($this->tanggal->toDateString().' '.$this->jam_selesai);
    }

    public function waktuBukaPresensi(): Carbon
    {
        $menit = $this->buka_sebelum_menit ?? self::DEFAULT_BUKA_SEBELUM_MENIT;

        return $this->mulaiCarbon()->subMinutes($menit);
    }

    public function batasTepatWaktu(): Carbon
    {
        $menit = $this->toleransi_terlambat_menit ?? self::DEFAULT_TOLERANSI_TERLAMBAT_MENIT;

        return $this->mulaiCarbon()->addMinutes($menit);
    }

    public function bisaPresensiSekarang(?Carbon $sekarang = null): bool
    {
        $now = $sekarang ?? Carbon::now();

        return $now->greaterThanOrEqualTo($this->waktuBukaPresensi())
            && $now->lessThanOrEqualTo($this->selesaiCarbon());
    }

    public function statusWaktu(?Carbon $sekarang = null): string
    {
        $now = $sekarang ?? Carbon::now();

        if ($now->lessThan($this->waktuBukaPresensi())) {
            return 'belum_buka';
        }

        if ($now->lessThanOrEqualTo($this->selesaiCarbon())) {
            return 'berlangsung';
        }

        return 'selesai';
    }

    public function labelKelasLengkap(): string
    {
        return $this->kelas ? "{$this->cohort} · Kelas {$this->kelas}" : $this->cohort;
    }

    public function daftarNamaDosen(): string
    {
        if (! empty($this->dosen_pengampu)) {
            return $this->dosen_pengampu;
        }

        if ($this->relationLoaded('dosen') && $this->dosen->isNotEmpty()) {
            return $this->dosen->map(fn (Dosen $d): string => $d->labelNama())->implode(' & ');
        }

        return '-';
    }

    public function ringkasanJam(): string
    {
        return substr((string) $this->jam_mulai, 0, 5).' - '.substr((string) $this->jam_selesai, 0, 5);
    }
}
