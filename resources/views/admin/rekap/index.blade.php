@extends('layout.admin')

@section('title', 'Rekap Presensi Bulanan')
@section('heading', 'Rekap Presensi Bulanan')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Rekap Bulanan Perkuliahan</h2>
            <p class="text-secondary mb-0">
                Ringkasan kehadiran, keterlambatan, izin/sakit, dan ketidakhadiran mahasiswa terhadap jadwal kuliah.
            </p>
        </div>
        <form action="{{ route('admin.rekap.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="bulan" class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" id="bulan" class="form-select @error('bulan') is-invalid @enderror">
                    @foreach (\App\Models\Presensi::daftarBulan() as $b => $namaBulanItem)
                        <option value="{{ $b }}" {{ $bulan === $b ? 'selected' : '' }}>
                            {{ $namaBulanItem }}
                        </option>
                    @endforeach
                </select>
                @error('bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="tahun" class="form-label small fw-semibold mb-1">Tahun</label>
                <select name="tahun" id="tahun" class="form-select @error('tahun') is-invalid @enderror">
                    @foreach (range(\Carbon\Carbon::now()->year, 2000) as $t)
                        <option value="{{ $t }}" {{ $tahun === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
                @error('tahun') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="cohort" class="form-label small fw-semibold mb-1">Cohort</label>
                <select name="cohort" id="cohort" class="form-select">
                    <option value="">Semua</option>
                    @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $itemCohort)
                        <option value="{{ $itemCohort }}" {{ ($cohort ?? '') === $itemCohort ? 'selected' : '' }}>{{ $itemCohort }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kelas" class="form-label small fw-semibold mb-1">Kelas</label>
                <select name="kelas" id="kelas" class="form-select">
                    <option value="">Semua</option>
                    @foreach (\App\Models\JadwalKuliah::DAFTAR_KELAS as $itemKelas)
                        <option value="{{ $itemKelas }}" {{ ($kelas ?? '') === $itemKelas ? 'selected' : '' }}>Kelas {{ $itemKelas }}</option>
                    @endforeach
                    <option value="_null" {{ ($kelas ?? '') === '_null' ? 'selected' : '' }}>Gabungan</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Tampilkan</button>
            <div class="dropdown">
                <button class="btn btn-outline-success dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Ekspor
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.rekap.export.excel', array_filter(['bulan' => $bulan, 'tahun' => $tahun, 'cohort' => $cohort, 'kelas' => $kelas])) }}">
                            Ekspor Excel (.xlsx)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.rekap.export.pdf', array_filter(['bulan' => $bulan, 'tahun' => $tahun, 'cohort' => $cohort, 'kelas' => $kelas])) }}">
                            Ekspor PDF (.pdf)
                        </a>
                    </li>
                </ul>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total mahasiswa</div>
                    <div class="h3 fw-bold mb-0 mt-2">{{ number_format($rekap->count(), 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total sesi terjadwal</div>
                    <div class="h3 fw-bold text-primary mb-0 mt-2">{{ number_format($totalSesi, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total hadir sesi</div>
                    <div class="h3 fw-bold text-success mb-0 mt-2">{{ number_format($totalHadir, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total keterlambatan</div>
                    <div class="h3 fw-bold text-warning-emphasis mb-0 mt-2">{{ number_format($totalTerlambat, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card admin-stat-card">
        <div class="card-header bg-white border-bottom-0 px-3 px-md-4 pt-4">
            <h3 class="h6 fw-bold mb-1">
                Rekap per mahasiswa &mdash;
                {{ \Carbon\Carbon::create($tahun, $bulan)->translatedFormat('F Y') }}
            </h3>
            <p class="small text-secondary mb-0">
                Terlambat dihitung bila presensi melewati toleransi sesi (+15 menit dari jam mulai kuliah, atau {{ $batasTerlambat }} untuk data non-sesi).
            </p>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">NIM</th>
                        <th scope="col">Nama Mahasiswa</th>
                        <th scope="col">Angkatan / Kelas</th>
                        <th scope="col" class="text-center">Sesi Wajib</th>
                        <th scope="col" class="text-center">Hadir</th>
                        <th scope="col" class="text-center">Terlambat</th>
                        <th scope="col" class="text-center">Izin/Sakit</th>
                        <th scope="col" class="text-center pe-4">Tidak Hadir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekap as $baris)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $baris->nik }}</td>
                            <td>{{ $baris->nama_lengkap }}</td>
                            <td class="text-secondary small">{{ $baris->label_akademik ?: '—' }}</td>
                            <td class="text-center">{{ $baris->total_sesi }}</td>
                            <td class="text-center">
                                @if ($baris->jumlah_hadir > 0)
                                    <span class="badge text-bg-success">{{ $baris->jumlah_hadir }} sesi</span>
                                @else
                                    <span class="badge text-bg-light border text-secondary">0</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($baris->jumlah_terlambat > 0)
                                    <span class="badge text-bg-warning text-dark">{{ $baris->jumlah_terlambat }} kali</span>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($baris->jumlah_izin > 0)
                                    <span class="badge text-bg-info text-white">{{ $baris->jumlah_izin }}</span>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                @if ($baris->jumlah_tidak_hadir > 0)
                                    <span class="badge text-bg-danger-subtle text-danger">{{ $baris->jumlah_tidak_hadir }}</span>
                                @else
                                    <span class="text-secondary">0</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-5 text-center text-secondary">Belum ada data mahasiswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
