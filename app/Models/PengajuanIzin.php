<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanIzin extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_izin';

    protected $fillable = [
        'nik',
        'tgl_mulai',
        'tgl_selesai',
        'jenis',
        'keterangan',
        'lampiran',
        'status',
        'alasan_tolak',
    ];

    protected $casts = [
        'tgl_mulai' => 'date',
        'tgl_selesai' => 'date',
    ];

    /**
     * Relasi ke model Karyawan (belongsTo via NIK).
     */
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'nik', 'nik');
    }

    /**
     * Hitung total hari pengajuan izin/sakit/cuti (inklusif).
     */
    public function getJumlahHariAttribute(): int
    {
        if (! $this->tgl_mulai || ! $this->tgl_selesai) {
            return 0;
        }

        return (int) $this->tgl_mulai->diffInDays($this->tgl_selesai) + 1;
    }

    /**
     * Cek apakah status disetujui.
     */
    public function isDisetujui(): bool
    {
        return $this->status === 'disetujui';
    }

    /**
     * Cek apakah status ditolak.
     */
    public function isDitolak(): bool
    {
        return $this->status === 'ditolak';
    }
}
