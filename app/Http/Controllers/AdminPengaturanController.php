<?php

namespace App\Http\Controllers;

use App\Models\PengaturanKantor;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class AdminPengaturanController extends Controller
{
    private const KOLOM_AUDIT = ['lat_kantor', 'lng_kantor', 'radius_maks', 'wajib_qr'];

    public function edit()
    {
        $pengaturan = PengaturanKantor::ambil();

        return view('admin.pengaturan.edit', [
            'pengaturan' => $pengaturan,
        ]);
    }

    public function update(Request $request, AuditLogger $auditLogger)
    {
        $dataValid = $request->validate([
            'lat_kantor' => ['required', 'numeric', 'between:-90,90'],
            'lng_kantor' => ['required', 'numeric', 'between:-180,180'],
            'radius_maks' => ['required', 'integer', 'min:1', 'max:50000'],
            'wajib_qr' => ['nullable', 'boolean'],
        ]);

        $dataValid['wajib_qr'] = $request->boolean('wajib_qr');

        $sebelum = PengaturanKantor::ambil();
        $nilaiLama = $sebelum?->only(self::KOLOM_AUDIT);

        $pengaturan = PengaturanKantor::updateOrCreate(
            ['id' => 1],
            $dataValid
        );

        $auditLogger->catat(
            $sebelum ? 'pengaturan.updated' : 'pengaturan.created',
            $pengaturan,
            $nilaiLama,
            $pengaturan->only(self::KOLOM_AUDIT)
        );

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Pengaturan lokasi kantor berhasil disimpan.');
    }
}
