<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nik', 'nama_lengkap', 'jabatan', 'cohort', 'kelas', 'no_hp', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Karyawan extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'karyawan';

    protected $primaryKey = 'nik';

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'nik', 'nik');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'nik', 'nik');
    }

    public function labelAkademik(): string
    {
        if ($this->cohort && $this->kelas) {
            return "{$this->cohort} · Kelas {$this->kelas}";
        }

        if ($this->cohort) {
            return $this->cohort;
        }

        return $this->jabatan ?: 'Mahasiswa Informatika';
    }

    public function scopeFilterCohortKelas(Builder $query, ?string $cohort = null, ?string $kelas = null): Builder
    {
        return $query
            ->when($cohort, fn (Builder $q, string $c): Builder => $q->where('cohort', $c))
            ->when($kelas, function (Builder $q, string $k): Builder {
                if ($k === '_null') {
                    return $q->whereNull('kelas');
                }

                return $q->where('kelas', $k);
            });
    }
}
