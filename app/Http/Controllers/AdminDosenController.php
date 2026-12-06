<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminDosenController extends Controller
{
    public function index(Request $request)
    {
        $dataCari = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $cari = $dataCari['cari'] ?? null;

        $dosenList = Dosen::query()
            ->when($cari, function ($query, string $cari): void {
                $query->where(function ($sub) use ($cari): void {
                    $sub->where('nidn_nip', 'like', '%'.$cari.'%')
                        ->orWhere('nama_lengkap', 'like', '%'.$cari.'%')
                        ->orWhere('alias_pdf', 'like', '%'.$cari.'%');
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return view('admin.dosen.index', [
            'dosenList' => $dosenList,
            'cari' => $cari,
        ]);
    }

    public function create()
    {
        return view('admin.dosen.create');
    }

    public function store(Request $request)
    {
        $dataValid = $request->validate([
            'nidn_nip' => ['required', 'string', 'max:30', 'unique:dosen,nidn_nip'],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'gelar_atau_jabatan' => ['nullable', 'string', 'max:120'],
            'alias_pdf' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', 'unique:dosen,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Dosen::create([
            'nidn_nip' => $dataValid['nidn_nip'],
            'nama_lengkap' => $dataValid['nama_lengkap'],
            'gelar_atau_jabatan' => $dataValid['gelar_atau_jabatan'] ?? null,
            'alias_pdf' => $dataValid['alias_pdf'] ?: $dataValid['nama_lengkap'],
            'email' => $dataValid['email'] ?? null,
            'no_hp' => $dataValid['no_hp'] ?? null,
            'password' => $dataValid['password'],
        ]);

        return redirect()
            ->route('admin.dosen.index')
            ->with('success', 'Akun dosen berhasil ditambahkan.');
    }

    public function edit(Dosen $dosen)
    {
        return view('admin.dosen.edit', [
            'dosen' => $dosen,
        ]);
    }

    public function update(Request $request, Dosen $dosen)
    {
        $dataValid = $request->validate([
            'nidn_nip' => ['required', 'string', 'max:30', Rule::unique('dosen', 'nidn_nip')->ignore($dosen->id)],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'gelar_atau_jabatan' => ['nullable', 'string', 'max:120'],
            'alias_pdf' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('dosen', 'email')->ignore($dosen->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $payload = [
            'nidn_nip' => $dataValid['nidn_nip'],
            'nama_lengkap' => $dataValid['nama_lengkap'],
            'gelar_atau_jabatan' => $dataValid['gelar_atau_jabatan'] ?? null,
            'alias_pdf' => $dataValid['alias_pdf'] ?? null,
            'email' => $dataValid['email'] ?? null,
            'no_hp' => $dataValid['no_hp'] ?? null,
        ];

        if (! empty($dataValid['password'])) {
            $payload['password'] = $dataValid['password'];
        }

        $dosen->update($payload);

        return redirect()
            ->route('admin.dosen.index')
            ->with('success', 'Data dosen berhasil diperbarui.');
    }

    public function destroy(Dosen $dosen)
    {
        $dosen->delete();

        return redirect()
            ->route('admin.dosen.index')
            ->with('success', 'Data dosen berhasil dihapus.');
    }
}
