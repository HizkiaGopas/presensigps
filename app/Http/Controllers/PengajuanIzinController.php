<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengajuanIzinController extends Controller
{
    /**
     * Tampilkan riwayat pengajuan izin/sakit milik karyawan yang sedang login.
     */
    public function index()
    {
        $nik = auth('karyawan')->user()->nik;

        $pengajuan = PengajuanIzin::where('nik', $nik)
            ->orderBy('tgl_mulai', 'desc')
            ->paginate(10);

        return view('pengajuan.index', [
            'karyawan' => auth('karyawan')->user(),
            'pengajuan' => $pengajuan,
        ]);
    }

    /**
     * Tampilkan form pengajuan izin/sakit baru.
     */
    public function create()
    {
        return view('pengajuan.create', [
            'karyawan' => auth('karyawan')->user(),
        ]);
    }

    /**
     * Simpan pengajuan izin/sakit baru ke database.
     */
    public function store(Request $request)
    {
        $nik = auth('karyawan')->user()->nik;

        $validated = $request->validate([
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'jenis' => ['required', Rule::in(['izin', 'sakit', 'cuti'])],
            'keterangan' => ['required', 'string', 'max:500'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'tgl_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'lampiran.max' => 'Ukuran file lampiran maksimal 2MB.',
            'lampiran.mimes' => 'Format file lampiran harus berupa JPG, PNG, atau PDF.',
        ]);

        $tglMulai = $validated['tgl_mulai'];
        $tglSelesai = $validated['tgl_selesai'];

        // Cek konflik / tanggal tumpang tindih dengan pengajuan aktif milik karyawan yang sama
        $adaKonflik = PengajuanIzin::where('nik', $nik)
            ->where('status', '!=', 'ditolak')
            ->where(function ($query) use ($tglMulai, $tglSelesai) {
                $query->whereBetween('tgl_mulai', [$tglMulai, $tglSelesai])
                    ->orWhereBetween('tgl_selesai', [$tglMulai, $tglSelesai])
                    ->orWhere(function ($sub) use ($tglMulai, $tglSelesai) {
                        $sub->where('tgl_mulai', '<=', $tglMulai)
                            ->where('tgl_selesai', '>=', $tglSelesai);
                    });
            })
            ->exists();

        if ($adaKonflik) {
            return back()
                ->withInput()
                ->withErrors(['tgl_mulai' => 'Anda sudah memiliki pengajuan izin/sakit aktif pada rentang tanggal tersebut.']);
        }

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');
            $filename = $nik.'-'.date('YmdHis').'.'.$file->getClientOriginalExtension();
            $lampiranPath = $file->storeAs('uploads/lampiran_izin', $filename, 'public');
        }

        PengajuanIzin::create([
            'nik' => $nik,
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'jenis' => $validated['jenis'],
            'keterangan' => $validated['keterangan'],
            'lampiran' => $lampiranPath,
            'status' => 'disetujui',
        ]);

        return redirect()->route('pengajuan.index')
            ->with('success', 'Pengajuan '.ucfirst($validated['jenis']).' berhasil dikirim.');
    }
}
