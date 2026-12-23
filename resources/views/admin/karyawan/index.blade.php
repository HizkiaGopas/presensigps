@extends('layout.admin')

@section('title', 'Data Mahasiswa')
@section('heading', 'Data Mahasiswa')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Daftar Mahasiswa</h2>
            <p class="text-secondary mb-0">Kelola data mahasiswa, angkatan (Cohort), kelas, dan akses akun Prodi Informatika.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.karyawan.template') }}" class="btn btn-outline-secondary">Unduh Template Excel</a>
            <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalImportMahasiswa">
                Import Excel/CSV
            </button>
            <a href="{{ route('admin.karyawan.create') }}" class="btn btn-primary">+ Tambah Mahasiswa</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            <ul class="mb-0">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('import_errors'))
        <div class="alert alert-warning mb-4">
            <div class="fw-bold mb-1">Beberapa baris dilewati saat import:</div>
            <ul class="mb-0 small">
                @foreach (session('import_errors') as $err)
                    <li>Baris {{ $err['baris'] }} (NIM: {{ $err['nim'] }}): {{ $err['pesan'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card admin-stat-card">
        <div class="card-body p-0">
            <form action="{{ route('admin.karyawan.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2 p-3 p-md-4 border-bottom">
                <div style="min-width: 240px; flex: 1; max-width: 340px;">
                    <label for="cari" class="form-label small fw-semibold mb-1">Cari NIM atau Nama</label>
                    <input
                        type="search"
                        name="cari"
                        id="cari"
                        value="{{ $cari }}"
                        class="form-control"
                        placeholder="Cari nama atau NIM..."
                        maxlength="100"
                    >
                </div>
                <div>
                    <label for="cohort" class="form-label small fw-semibold mb-1">Angkatan (Cohort)</label>
                    <select name="cohort" id="cohort" class="form-select">
                        <option value="">Semua Cohort</option>
                        @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $itemCohort)
                            <option value="{{ $itemCohort }}" {{ ($cohort ?? '') === $itemCohort ? 'selected' : '' }}>
                                {{ $itemCohort }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kelas" class="form-label small fw-semibold mb-1">Kelas</label>
                    <select name="kelas" id="kelas" class="form-select">
                        <option value="">Semua Kelas</option>
                        @foreach (\App\Models\JadwalKuliah::DAFTAR_KELAS as $itemKelas)
                            <option value="{{ $itemKelas }}" {{ ($kelas ?? '') === $itemKelas ? 'selected' : '' }}>
                                Kelas {{ $itemKelas }}
                            </option>
                        @endforeach
                        <option value="_null" {{ ($kelas ?? '') === '_null' ? 'selected' : '' }}>Tanpa Kelas (Gabungan)</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-outline-primary">Filter</button>
                @if ($cari || $cohort || $kelas)
                    <a href="{{ route('admin.karyawan.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">NIM</th>
                            <th scope="col">Nama Mahasiswa</th>
                            <th scope="col">Angkatan / Kelas</th>
                            <th scope="col">No. HP</th>
                            <th scope="col" class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($karyawan as $mhs)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ $mhs->nik }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <x-avatar-3x4 :src="$mhs->foto ? asset('storage/uploads/karyawan/' . $mhs->foto) : null" :nama="$mhs->nama_lengkap" variant="table" />
                                        <span>{{ $mhs->nama_lengkap }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($mhs->cohort)
                                        <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle">
                                            {{ $mhs->labelAkademik() }}
                                        </span>
                                    @else
                                        <span class="text-secondary small">{{ $mhs->jabatan ?: 'Belum diatur' }}</span>
                                    @endif
                                </td>
                                <td>{{ $mhs->no_hp ?: '—' }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <a href="{{ route('admin.karyawan.edit', $mhs) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form
                                            action="{{ route('admin.karyawan.destroy', $mhs) }}"
                                            method="POST"
                                            onsubmit="return confirm('Hapus mahasiswa ini? Seluruh riwayat presensinya juga akan dihapus dan tindakan ini tidak dapat dibatalkan.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-5 text-center text-secondary">
                                    @if ($cari || $cohort || $kelas)
                                        Tidak ada mahasiswa yang cocok dengan pencarian/filter.
                                    @else
                                        Belum ada data mahasiswa.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($karyawan->hasPages())
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 p-md-4">
                    <span class="small text-secondary">
                        Menampilkan {{ $karyawan->firstItem() }}–{{ $karyawan->lastItem() }} dari {{ $karyawan->total() }} mahasiswa
                    </span>
                    {{ $karyawan->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>

    {{-- Modal Import Excel/CSV Mahasiswa --}}
    <div class="modal fade" id="modalImportMahasiswa" tabindex="-1" aria-labelledby="modalImportMahasiswaLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('admin.karyawan.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h3 class="h5 modal-title fw-bold" id="modalImportMahasiswaLabel">Import Daftar Mahasiswa</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-secondary">
                            Unggah file Excel (<code>.xlsx</code>/<code>.xls</code>) atau <code>.csv</code> dengan kolom:
                            <code>nim</code>, <code>nama_lengkap</code>, <code>cohort</code>, <code>kelas</code>, <code>no_hp</code>, <code>password</code>.
                            <a href="{{ route('admin.karyawan.template') }}" class="text-decoration-none fw-semibold">Unduh template Excel</a>.
                        </p>

                        <div class="mb-3">
                            <label for="file_mahasiswa" class="form-label fw-semibold">File Excel / CSV <span class="text-danger">*</span></label>
                            <input type="file" name="file_mahasiswa" id="file_mahasiswa" class="form-control" accept=".xlsx,.xls,.csv" required>
                        </div>

                        <div class="mb-3">
                            <label for="default_password" class="form-label fw-semibold">Password Default (Opsional)</label>
                            <input type="text" name="default_password" id="default_password" class="form-control" minlength="8" placeholder="Dipakai jika kolom password di Excel kosong">
                            <div class="form-text">Minimal 8 karakter apabila kolom <code>password</code> pada Excel dikosongkan.</div>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="update_existing" id="update_existing" value="1">
                            <label class="form-check-label small" for="update_existing">
                                Perbarui nama/cohort/kelas jika NIM sudah terdaftar
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Proses Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
