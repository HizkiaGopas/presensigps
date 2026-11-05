<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class KaryawanController extends Controller
{
    public function index(Request $request)
    {
        $dataCari = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $cari = $dataCari['cari'] ?? null;

        $karyawan = Karyawan::query()
            ->when($cari, function ($query, $cari): void {
                $query->where(function ($query) use ($cari): void {
                    $query->where('nik', 'like', '%'.$cari.'%')
                        ->orWhere('nama_lengkap', 'like', '%'.$cari.'%');
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return view('admin.karyawan.index', [
            'admin' => auth('web')->user(),
            'hariIni' => today(),
            'karyawan' => $karyawan,
            'cari' => $cari,
        ]);
    }

    public function create()
    {
        return view('admin.karyawan.create', [
            'admin' => auth('web')->user(),
            'hariIni' => today(),
        ]);
    }

    public function store(Request $request)
    {
        $dataValid = $request->validate([
            'nik' => ['required', 'string', 'max:20', 'unique:karyawan,nik'],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Karyawan::create(Arr::only($dataValid, [
            'nik',
            'nama_lengkap',
            'jabatan',
            'no_hp',
            'password',
        ]));

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data karyawan berhasil ditambahkan.');
    }

    public function edit(Karyawan $karyawan)
    {
        return view('admin.karyawan.edit', [
            'admin' => auth('web')->user(),
            'hariIni' => today(),
            'karyawan' => $karyawan,
        ]);
    }

    public function update(Request $request, Karyawan $karyawan)
    {
        $dataValid = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $dataKaryawan = [
            'nama_lengkap' => $dataValid['nama_lengkap'],
            'jabatan' => $dataValid['jabatan'] ?? null,
            'no_hp' => $dataValid['no_hp'] ?? null,
        ];

        if (! empty($dataValid['password'])) {
            $dataKaryawan['password'] = $dataValid['password'];
        }

        $karyawan->update($dataKaryawan);

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Karyawan $karyawan)
    {
        $karyawan->delete();

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data karyawan dan seluruh riwayat presensinya berhasil dihapus.');
    }
}
