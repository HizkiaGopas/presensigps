<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nik', 'nama_lengkap', 'jabatan', 'no_hp', 'password'])]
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

    public function presensi()
    {
        return $this->hasMany(Presensi::class, 'nik', 'nik');
    }

    public function pengajuanIzin()
    {
        return $this->hasMany(PengajuanIzin::class, 'nik', 'nik');
    }
}
