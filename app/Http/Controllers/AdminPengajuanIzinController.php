<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPengajuanIzinController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'jenis' => ['nullable', Rule::in(['izin', 'sakit', 'cuti'])],
            'status' => ['nullable', Rule::in(['menunggu', 'disetujui', 'ditolak'])],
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

        $pengajuanList = $query->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderBy('tgl_mulai', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $ringkasan = PengajuanIzin::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) AS menunggu', ['menunggu'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) AS disetujui', ['disetujui'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) AS ditolak', ['ditolak'])
            ->first();

        return view('admin.pengajuan.index', [
            'pengajuanList' => $pengajuanList,
            'filters' => $validated,
            'totalPengajuan' => (int) ($ringkasan->total ?? 0),
            'totalMenunggu' => (int) ($ringkasan->menunggu ?? 0),
            'totalDisetujui' => (int) ($ringkasan->disetujui ?? 0),
            'totalDitolak' => (int) ($ringkasan->ditolak ?? 0),
        ]);
    }

    public function tolak(Request $request, PengajuanIzin $pengajuan, AuditLogger $auditLogger)
    {
        $validated = $request->validate([
            'alasan_tolak' => ['nullable', 'string', 'max:500'],
        ]);

        $alasan = $validated['alasan_tolak'] ?? 'Ditolak oleh administrator.';
        $statusLama = $pengajuan->status;

        $pengajuan->update([
            'status' => 'ditolak',
            'alasan_tolak' => $alasan,
        ]);

        $auditLogger->catat(
            'pengajuan.tolak',
            $pengajuan,
            ['status' => $statusLama],
            ['status' => 'ditolak', 'alasan_tolak' => $alasan]
        );

        return back()->with('success', 'Pengajuan '.ucfirst($pengajuan->jenis).' milik '.($pengajuan->karyawan->nama_lengkap ?? $pengajuan->nik).' berhasil ditolak.');
    }

    public function setujui(Request $request, PengajuanIzin $pengajuan, AuditLogger $auditLogger)
    {
        $statusLama = $pengajuan->status;

        $pengajuan->update([
            'status' => 'disetujui',
            'alasan_tolak' => null,
        ]);

        $auditLogger->catat(
            'pengajuan.setujui',
            $pengajuan,
            ['status' => $statusLama],
            ['status' => 'disetujui']
        );

        return back()->with('success', 'Pengajuan '.ucfirst($pengajuan->jenis).' milik '.($pengajuan->karyawan->nama_lengkap ?? $pengajuan->nik).' berhasil disetujui.');
    }
}
