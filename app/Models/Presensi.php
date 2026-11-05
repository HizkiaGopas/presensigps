<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Presensi extends Model
{
    use HasFactory;

    // Nama tabel — sesuai konvensi snake_case bahasa indonesia (CONTEXT.md)
    protected $table = 'presensi';

    // Kolom yang boleh diisi via mass assignment
    protected $fillable = [
        'nik',
        'tgl_presensi',
        'jam_in',
        'jam_out',
        'foto_in',
        'foto_out',
        'lokasi_in',
        'lokasi_out',
    ];

    /**
     * Casting tipe data otomatis.
     * tgl_presensi di-cast ke 'date' agar bisa dipakai whereDate(), today(), dsb.
     */
    protected $casts = [
        'tgl_presensi' => 'date',
    ];

    // =============================================
    // RELASI: Presensi belongsTo Karyawan
    // Foreign Key: 'nik' → references 'nik' on karyawan
    // =============================================
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'nik', 'nik');
    }
}
