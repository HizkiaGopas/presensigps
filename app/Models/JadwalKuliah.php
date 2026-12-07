<?php

namespace App\Models;

use App\Support\AkademikNormalizer;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class JadwalKuliah extends Model
{
    use HasFactory;

    public const DAFTAR_COHORT = [
        'Cohort-4',
        'Cohort-5',
        'Cohort-6',
        'Cohort-7',
    ];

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

    protected function cohort(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?string => AkademikNormalizer::cohort((is_string($value) || is_int($value)) ? $value : null),
            set: fn (mixed $value): ?string => AkademikNormalizer::cohort((is_string($value) || is_int($value)) ? $value : null),
        );
    }

    protected function kelas(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?string => AkademikNormalizer::kelas((is_string($value) || is_int($value)) ? $value : null),
            set: fn (mixed $value): ?string => AkademikNormalizer::kelas((is_string($value) || is_int($value)) ? $value : null),
        );
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'jadwal_kuliah_id');
    }

    public function dosen(): BelongsToMany
    {
        return $this->belongsToMany(Dosen::class, 'jadwal_kuliah_dosen', 'jadwal_kuliah_id', 'dosen_id')
            ->withTimestamps();
    }

    public function scopeUntukMahasiswa(Builder $query, Karyawan $mahasiswa, ?Carbon $tanggal = null): Builder
    {
        $cohort = AkademikNormalizer::cohort($mahasiswa->cohort);
        if (! $cohort) {
            return $query->whereRaw('1 = 0');
        }

        $kelas = AkademikNormalizer::kelas($mahasiswa->kelas);

        $query->where('cohort', $cohort);

        if ($kelas) {
            $query->where(function (Builder $sub) use ($kelas): void {
                $sub->where('kelas', $kelas)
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

    public function scopeUntukDosen(Builder $query, int $dosenId): Builder
    {
        return $query->whereHas('dosen', function (Builder $sub) use ($dosenId): void {
            $sub->where('dosen.id', $dosenId);
        });
    }

    public function scopeUrutWaktu(Builder $query): Builder
    {
        return $query->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('cohort')
            ->orderBy('kelas');
    }

    public function mahasiswaKelasQuery(): Builder
    {
        $cohort = AkademikNormalizer::cohort($this->cohort);
        $kelas = AkademikNormalizer::kelas($this->kelas);

        return Karyawan::query()
            ->where('cohort', $cohort)
            ->when($kelas !== null && $kelas !== '', function (Builder $q) use ($kelas): void {
                $q->where('kelas', $kelas);
            });
    }

    private function normalisasiJam(?string $jam): string
    {
        $bersih = str_replace('.', ':', trim((string) $jam));
        $bagian = explode(':', $bersih);

        $jamBagian = str_pad((string) ((int) ($bagian[0] ?? 0)), 2, '0', STR_PAD_LEFT);
        $menitBagian = str_pad((string) ((int) ($bagian[1] ?? 0)), 2, '0', STR_PAD_LEFT);
        $detikBagian = str_pad((string) ((int) ($bagian[2] ?? 0)), 2, '0', STR_PAD_LEFT);

        return "{$jamBagian}:{$menitBagian}:{$detikBagian}";
    }

    private function buatCarbonWaktu(?string $jamRaw): Carbon
    {
        $tgl = $this->tanggal instanceof CarbonInterface
            ? $this->tanggal->format('Y-m-d')
            : substr((string) $this->tanggal, 0, 10);

        $jam = $this->normalisasiJam($jamRaw);

        return Carbon::createFromFormat('Y-m-d H:i:s', "{$tgl} {$jam}", config('app.timezone'));
    }

    public function mulaiCarbon(): Carbon
    {
        return $this->buatCarbonWaktu($this->jam_mulai);
    }

    public function selesaiCarbon(): Carbon
    {
        return $this->buatCarbonWaktu($this->jam_selesai);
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

    public function isSedangBuka(?Carbon $sekarang = null): bool
    {
        $now = ($sekarang ? $sekarang->copy() : Carbon::now(config('app.timezone')))
            ->timezone(config('app.timezone'));

        return $now->betweenIncluded($this->waktuBukaPresensi(), $this->selesaiCarbon());
    }

    public function bisaPresensiSekarang(?Carbon $sekarang = null): bool
    {
        return $this->isSedangBuka($sekarang);
    }

    public function statusWaktu(?Carbon $sekarang = null): string
    {
        $now = ($sekarang ? $sekarang->copy() : Carbon::now(config('app.timezone')))
            ->timezone(config('app.timezone'));

        if ($now->lessThan($this->waktuBukaPresensi())) {
            return 'belum_buka';
        }

        if ($this->isSedangBuka($now)) {
            return 'berlangsung';
        }

        return 'selesai';
    }

    public static function pilihSesiDefault(Collection $jadwalHariIni, Collection $presensiMap, ?Carbon $sekarang = null): ?self
    {
        if ($jadwalHariIni->isEmpty()) {
            return null;
        }

        $now = ($sekarang ? $sekarang->copy() : Carbon::now(config('app.timezone')))
            ->timezone(config('app.timezone'));

        $terurut = $jadwalHariIni
            ->sortBy(fn (self $jadwal): int => $jadwal->mulaiCarbon()->timestamp)
            ->values();

        return $terurut->first(
            fn (self $jadwal): bool => ! $presensiMap->has($jadwal->id) && $jadwal->isSedangBuka($now)
        ) ?? $terurut->first(
            fn (self $jadwal): bool => $jadwal->waktuBukaPresensi()->greaterThan($now)
        ) ?? $terurut->last();
    }

    public function labelKelasLengkap(): string
    {
        return $this->kelas ? "{$this->cohort} · Kelas {$this->kelas}" : ($this->cohort ?? '-');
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
        $mulai = substr($this->normalisasiJam($this->jam_mulai), 0, 5);
        $selesai = substr($this->normalisasiJam($this->jam_selesai), 0, 5);

        return "{$mulai} - {$selesai}";
    }
}
