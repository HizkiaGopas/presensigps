@extends('layout.admin')

@section('title', 'Jadwal Kuliah')
@section('heading', 'Jadwal Kuliah')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Manajemen Jadwal Kuliah</h2>
            <p class="text-secondary mb-0">Atur jadwal kuliah mingguan Prodi Informatika untuk Cohort-4 hingga Cohort-7.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.jadwal.import') }}" class="btn btn-primary">Import Jadwal PDF</a>
            <a href="{{ route('admin.jadwal.create') }}" class="btn btn-outline-primary">+ Tambah Sesi Manual</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total Sesi Tersimpan</div>
                    <div class="h3 fw-bold mb-0 mt-2">{{ number_format($totalSesi, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Sesi Kuliah Hari Ini</div>
                    <div class="h3 fw-bold text-primary mb-0 mt-2">{{ number_format($sesiHariIni, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card admin-stat-card">
        <div class="card-body p-0">
            <form action="{{ route('admin.jadwal.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2 p-3 p-md-4 border-bottom">
                <div>
                    <label for="minggu_ke" class="form-label small fw-semibold mb-1">Minggu ke-</label>
                    <select name="minggu_ke" id="minggu_ke" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($mingguTersedia as $m)
                            <option value="{{ $m }}" {{ ($filters['minggu_ke'] ?? '') == $m ? 'selected' : '' }}>
                                Minggu ke-{{ $m }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal" class="form-label small fw-semibold mb-1">Tanggal</label>
                    <input type="date" name="tanggal" id="tanggal" value="{{ $filters['tanggal'] ?? '' }}" class="form-control">
                </div>
                <div>
                    <label for="cohort" class="form-label small fw-semibold mb-1">Angkatan</label>
                    <select name="cohort" id="cohort" class="form-select">
                        <option value="">Semua Cohort</option>
                        @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $itemCohort)
                            <option value="{{ $itemCohort }}" {{ ($filters['cohort'] ?? '') === $itemCohort ? 'selected' : '' }}>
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
                            <option value="{{ $itemKelas }}" {{ ($filters['kelas'] ?? '') === $itemKelas ? 'selected' : '' }}>
                                Kelas {{ $itemKelas }}
                            </option>
                        @endforeach
                        <option value="_null" {{ ($filters['kelas'] ?? '') === '_null' ? 'selected' : '' }}>Gabungan</option>
                    </select>
                </div>
                <div>
                    <label for="dosen_id" class="form-label small fw-semibold mb-1">Dosen</label>
                    <select name="dosen_id" id="dosen_id" class="form-select">
                        <option value="">Semua Dosen</option>
                        @foreach ($dosenList as $d)
                            <option value="{{ $d->id }}" {{ ($filters['dosen_id'] ?? '') == $d->id ? 'selected' : '' }}>
                                {{ $d->nama_lengkap }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-outline-primary">Filter</button>
                <a href="{{ route('admin.jadwal.index') }}" class="btn btn-light">Reset</a>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal & Jam</th>
                            <th>Cohort / Kelas</th>
                            <th>Mata Kuliah</th>
                            <th>Dosen Pengampu & Akun</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jadwalList as $jadwal)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $jadwal->tanggal->translatedFormat('l, d M Y') }}</div>
                                    <div class="small text-secondary">
                                        {{ $jadwal->ringkasanJam() }}
                                        @if ($jadwal->minggu_ke)
                                            &middot; Minggu #{{ $jadwal->minggu_ke }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle">
                                        {{ $jadwal->labelKelasLengkap() }}
                                    </span>
                                </td>
                                <td>
                                    @if ($jadwal->pertemuan_ke)
                                        <span class="badge text-bg-light border me-1">P{{ $jadwal->pertemuan_ke }}</span>
                                    @endif
                                    <span class="fw-semibold">{{ $jadwal->mata_kuliah }}</span>
                                </td>
                                <td>
                                    <div class="small">{{ $jadwal->dosen_pengampu ?: '—' }}</div>
                                    <div class="mt-1">
                                        @forelse ($jadwal->dosen as $akunDosen)
                                            <span class="badge text-bg-success-subtle text-success border border-success-subtle">
                                                {{ $akunDosen->nama_lengkap }}
                                            </span>
                                        @empty
                                            <span class="badge text-bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                Belum dihubungkan ke akun dosen
                                            </span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('admin.jadwal.edit', $jadwal) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form action="{{ route('admin.jadwal.destroy', $jadwal) }}" method="POST"
                                              onsubmit="return confirm('Hapus sesi jadwal ini? Data presensi pada sesi ini juga akan terhapus.');">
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
                                    Belum ada jadwal kuliah. Klik <strong>Import Jadwal PDF</strong> untuk mengunggah jadwal mingguan dari Staff Prodi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($jadwalList->hasPages())
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 p-md-4">
                    <span class="small text-secondary">
                        Menampilkan {{ $jadwalList->firstItem() }}–{{ $jadwalList->lastItem() }} dari {{ $jadwalList->total() }} sesi
                    </span>
                    {{ $jadwalList->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
@endsection
