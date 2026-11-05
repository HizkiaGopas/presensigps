<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPengajuanIzinController extends Controller
{
    /**
     * Tampilkan daftar seluruh pengajuan izin/sakit/cuti karyawan di panel admin.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'jenis' => ['nullable', Rule::in(['izin', 'sakit', 'cuti'])],
            'status' => ['nullable', Rule::in(['disetujui', 'ditolak'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = PengajuanIzin::with('karyawan');

        if (! empty($validated['bulan'])) {
            $query->whereMonth('tgl_mulai', (int) $validated['bulan']);
        }

        if (! empty($validated['tahun'])) {
            $query->whereYear('tgl_mulai', (int) $validated['tahun']);
        }

        if (! empty($validated['jenis'])) {
            $query->where('jenis', $validated['jenis']);
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['q'])) {
            $search = $validated['q'];
            $query->where(function ($sub) use ($search) {
                $sub->where('nik', 'like', "%{$search}%")
                    ->orWhereHas('karyawan', function ($k) use ($search) {
                        $k->where('nama_lengkap', 'like', "%{$search}%");
                    });
            });
        }

        $pengajuanList = $query->orderBy('tgl_mulai', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Ringkasan statistik
        $totalPengajuan = PengajuanIzin::count();
        $totalDisetujui = PengajuanIzin::where('status', 'disetujui')->count();
        $totalDitolak = PengajuanIzin::where('status', 'ditolak')->count();

        return view('admin.pengajuan.index', [
            'admin' => auth('web')->user(),
            'hariIni' => today(),
            'pengajuanList' => $pengajuanList,
            'filters' => $validated,
            'totalPengajuan' => $totalPengajuan,
            'totalDisetujui' => $totalDisetujui,
            'totalDitolak' => $totalDitolak,
        ]);
    }

    /**
     * Admin menolak pengajuan izin/sakit karyawan.
     */
    public function tolak(Request $request, PengajuanIzin $pengajuan)
    {
        $validated = $request->validate([
            'alasan_tolak' => ['nullable', 'string', 'max:500'],
        ]);

        $pengajuan->update([
            'status' => 'ditolak',
            'alasan_tolak' => $validated['alasan_tolak'] ?? 'Ditolak oleh administrator.',
        ]);

        return back()->with('success', 'Pengajuan '.ucfirst($pengajuan->jenis).' milik '.($pengajuan->karyawan->nama_lengkap ?? $pengajuan->nik).' berhasil ditolak.');
    }

    /**
     * Admin menyetujui kembali pengajuan yang sebelumnya ditolak.
     */
    public function setujui(Request $request, PengajuanIzin $pengajuan)
    {
        $pengajuan->update([
            'status' => 'disetujui',
            'alasan_tolak' => null,
        ]);

        return back()->with('success', 'Pengajuan '.ucfirst($pengajuan->jenis).' milik '.($pengajuan->karyawan->nama_lengkap ?? $pengajuan->nik).' berhasil disetujui.');
    }
}
