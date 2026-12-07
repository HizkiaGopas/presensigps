<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function absensi(Presensi $presensi): StreamedResponse
    {
        $this->pastikanBolehLihatAbsensi($presensi);

        return $this->kirimBerkas($presensi->foto_in);
    }

    public function izin(PengajuanIzin $pengajuan): StreamedResponse
    {
        $this->pastikanBolehLihatIzin($pengajuan);

        return $this->kirimBerkas($pengajuan->lampiran);
    }

    private function pastikanBolehLihatAbsensi(Presensi $presensi): void
    {
        if (Auth::guard('web')->check()) {
            return;
        }

        $mahasiswa = Auth::guard('karyawan')->user();
        if ($mahasiswa && (string) $mahasiswa->nik === (string) $presensi->nik) {
            return;
        }

        $dosen = Auth::guard('dosen')->user();
        if ($dosen && $presensi->jadwalKuliah) {
            $pengampu = $presensi->jadwalKuliah->dosen()
                ->where('dosen.id', $dosen->id)
                ->exists();

            if ($pengampu) {
                return;
            }
        }

        abort(403, 'Anda tidak berhak mengakses berkas presensi ini.');
    }

    private function pastikanBolehLihatIzin(PengajuanIzin $pengajuan): void
    {
        if (Auth::guard('web')->check()) {
            return;
        }

        $mahasiswa = Auth::guard('karyawan')->user();
        if ($mahasiswa && (string) $mahasiswa->nik === (string) $pengajuan->nik) {
            return;
        }

        abort(403, 'Anda tidak berhak mengakses lampiran pengajuan ini.');
    }

    private function kirimBerkas(?string $path): StreamedResponse
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        return Storage::disk('local')->response($path);
    }
}
