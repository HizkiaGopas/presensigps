<?php

namespace App\Http\Controllers;

use App\Models\PengaturanKantor;
use Illuminate\Http\Request;

class AdminPengaturanController extends Controller
{
    // =============================================
    // METHOD: edit()
    // Tampilkan form pengaturan koordinat kantor.
    // Pengaturan disimpan sebagai satu baris tunggal (id = 1).
    // Jika belum ada, tampilkan form kosong.
    // =============================================
    public function edit()
    {
        $pengaturan = PengaturanKantor::ambil();

        return view('admin.pengaturan.edit', [
            'admin' => auth('web')->user(),
            'hariIni' => today(),
            'pengaturan' => $pengaturan,
        ]);
    }

    // =============================================
    // METHOD: update()
    // Simpan atau perbarui pengaturan koordinat kantor.
    // Menggunakan updateOrCreate dengan id = 1 agar
    // hanya ada satu baris pengaturan.
    // =============================================
    public function update(Request $request)
    {
        $dataValid = $request->validate([
            'lat_kantor' => ['required', 'numeric', 'between:-90,90'],
            'lng_kantor' => ['required', 'numeric', 'between:-180,180'],
            'radius_maks' => ['required', 'integer', 'min:1', 'max:50000'],
        ]);

        PengaturanKantor::updateOrCreate(
            ['id' => 1],
            $dataValid
        );

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Pengaturan lokasi kantor berhasil disimpan.');
    }
}
