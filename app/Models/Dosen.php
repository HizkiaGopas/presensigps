<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nidn_nip',
    'nama_lengkap',
    'gelar_atau_jabatan',
    'alias_pdf',
    'email',
    'no_hp',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class Dosen extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'dosen';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function jadwalKuliah(): BelongsToMany
    {
        return $this->belongsToMany(JadwalKuliah::class, 'jadwal_kuliah_dosen', 'dosen_id', 'jadwal_kuliah_id')
            ->withTimestamps();
    }

    public function labelNama(): string
    {
        return $this->gelar_atau_jabatan
            ? trim($this->gelar_atau_jabatan.' '.$this->nama_lengkap)
            : $this->nama_lengkap;
    }

    /**
     * Cek apakah teks nama dosen dari PDF cocok dengan profil dosen ini.
     */
    public function cocokDenganTeksPdf(string $teksDosen): bool
    {
        $teksNorm = self::normalisasiNama($teksDosen);
        if ($teksNorm === '') {
            return false;
        }

        $kandidat = [];
        if ($this->alias_pdf) {
            foreach (explode(',', $this->alias_pdf) as $alias) {
                $aliasNorm = self::normalisasiNama($alias);
                if ($aliasNorm !== '') {
                    $kandidat[] = $aliasNorm;
                }
            }
        }

        $namaNorm = self::normalisasiNama($this->nama_lengkap);
        if ($namaNorm !== '') {
            $kandidat[] = $namaNorm;
        }

        foreach ($kandidat as $needle) {
            if (mb_strlen($needle) >= 3 && str_contains($teksNorm, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hilangkan gelar/pangkat umum & karakter tanda baca untuk pencocokan nama dosen.
     */
    public static function normalisasiNama(string $teks): string
    {
        $bersih = mb_strtolower(trim($teks));
        $bersih = preg_replace('/\b(prof|dr|ir|h|hj|m\.?\s*kom|m\.?\s*t|m\.?\s*han|m\.?\s*si|s\.?\s*kom|s\.?\s*t|purn|tnipurn|tni|pol|kolonel|letkol|mayjen|laksma|marsda|lettu|pratu|cpl|czi|inf|arm|laut|kh|s\/w|penata|muda|tk\.?\s*i|iii\/[a-d]|iv\/[a-d]|pppk|gol\.?\s*[ivx]+)\b\.?/iu', ' ', $bersih);
        $bersih = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string) $bersih);
        $bersih = preg_replace('/\s+/', ' ', (string) $bersih);

        return trim((string) $bersih);
    }
}
