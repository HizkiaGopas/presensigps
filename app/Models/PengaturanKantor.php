<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanKantor extends Model
{
    protected $table = 'pengaturan_kantor';

    protected $fillable = [
        'lat_kantor',
        'lng_kantor',
        'radius_maks',
        'wajib_qr',
    ];

    protected $casts = [
        'lat_kantor' => 'float',
        'lng_kantor' => 'float',
        'radius_maks' => 'integer',
        'wajib_qr' => 'boolean',
    ];

    // =============================================
    // Cek apakah koordinat dan radius sudah lengkap
    // sehingga validasi presensi bisa dilakukan.
    // =============================================
    public function sudahDikonfigurasi(): bool
    {
        return $this->lat_kantor !== null
            && $this->lng_kantor !== null
            && $this->radius_maks !== null;
    }

    // =============================================
    // Ambil pengaturan aktif (baris pertama/satu-satunya).
    // Mengembalikan null jika tabel masih kosong.
    // =============================================
    public static function ambil(): ?static
    {
        return static::first();
    }
}
