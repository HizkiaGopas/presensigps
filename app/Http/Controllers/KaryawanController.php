<?php

namespace App\Http\Controllers;

use App\Exports\MahasiswaTemplateExport;
use App\Imports\MahasiswaImport;
use App\Models\JadwalKuliah;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class KaryawanController extends Controller
{
    public function index(Request $request)
    {
        $dataCari = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'cohort' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'kelas' => ['nullable', Rule::in(array_merge(JadwalKuliah::DAFTAR_KELAS, ['_null']))],
        ]);

        $cari = $dataCari['cari'] ?? null;
        $cohort = $dataCari['cohort'] ?? null;
        $kelas = $dataCari['kelas'] ?? null;

        $karyawan = Karyawan::query()
            ->filterCohortKelas($cohort, $kelas)
            ->when($cari, function ($query, $cari): void {
                $query->where(function ($query) use ($cari): void {
                    $query->where('nik', 'like', '%'.$cari.'%')
                        ->orWhere('nama_lengkap', 'like', '%'.$cari.'%');
                });
            })
            ->orderBy('cohort')
            ->orderBy('kelas')
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return view('admin.karyawan.index', [
            'karyawan' => $karyawan,
            'cari' => $cari,
            'cohort' => $cohort,
            'kelas' => $kelas,
        ]);
    }

    public function create()
    {
        return view('admin.karyawan.create');
    }

    public function store(Request $request)
    {
        $dataValid = $request->validate([
            'nik' => ['required', 'string', 'max:20', 'unique:karyawan,nik'],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'cohort' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'kelas' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_KELAS)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $dataValid['kelas'] = ! empty($dataValid['kelas']) ? $dataValid['kelas'] : null;

        Karyawan::create(Arr::only($dataValid, [
            'nik',
            'nama_lengkap',
            'cohort',
            'kelas',
            'jabatan',
            'no_hp',
            'password',
        ]));

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function edit(Karyawan $karyawan)
    {
        return view('admin.karyawan.edit', [
            'karyawan' => $karyawan,
        ]);
    }

    public function update(Request $request, Karyawan $karyawan)
    {
        $dataValid = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'cohort' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_COHORT)],
            'kelas' => ['nullable', Rule::in(JadwalKuliah::DAFTAR_KELAS)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $dataMahasiswa = [
            'nama_lengkap' => $dataValid['nama_lengkap'],
            'cohort' => $dataValid['cohort'] ?? null,
            'kelas' => ! empty($dataValid['kelas']) ? $dataValid['kelas'] : null,
            'jabatan' => $dataValid['jabatan'] ?? null,
            'no_hp' => $dataValid['no_hp'] ?? null,
        ];

        if (! empty($dataValid['password'])) {
            $dataMahasiswa['password'] = $dataValid['password'];
        }

        $karyawan->update($dataMahasiswa);

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data mahasiswa berhasil diperbarui.');
    }

    public function destroy(Karyawan $karyawan)
    {
        $karyawan->delete();

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data mahasiswa dan seluruh riwayat presensinya berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $validated = $request->validate([
            'file_mahasiswa' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'default_password' => ['nullable', 'string', 'min:8', 'max:100'],
            'update_existing' => ['nullable', 'boolean'],
        ], [
            'file_mahasiswa.required' => 'Pilih file Excel atau CSV terlebih dahulu.',
            'file_mahasiswa.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'default_password.min' => 'Password default minimal 8 karakter.',
        ]);

        $importer = new MahasiswaImport(
            $validated['default_password'] ?? null,
            $request->boolean('update_existing'),
        );

        Excel::import($importer, $request->file('file_mahasiswa'));

        $pesan = "Import selesai: {$importer->inserted} ditambahkan, {$importer->updated} diperbarui.";
        $redirect = redirect()->route('admin.karyawan.index')->with('success', $pesan);

        if ($importer->errors !== []) {
            $redirect->with('import_errors', $importer->errors);
        }

        return $redirect;
    }

    public function template()
    {
        return Excel::download(new MahasiswaTemplateExport, 'template-import-mahasiswa.xlsx');
    }
}
