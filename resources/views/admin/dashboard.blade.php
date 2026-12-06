@extends('layout.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Ringkasan Presensi Perkuliahan</h2>
            <p class="text-secondary mb-0">Statistik Prodi Informatika untuk {{ $hariIni->translatedFormat('l, d F Y') }}.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.jadwal.import') }}" class="btn btn-primary btn-sm">Import Jadwal PDF</a>
            <span class="badge rounded-pill text-bg-light border px-3 py-2 align-self-center">Data hari ini</span>
        </div>
    </div>

    <div class="row g-3 g-xl-4">
        <div class="col-12 col-md-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-secondary fw-semibold">Total mahasiswa</span>
                        <span class="admin-stat-icon bg-primary-subtle text-primary" aria-hidden="true">MH</span>
                    </div>
                    <div class="display-6 fw-bold">{{ number_format($jumlahKaryawan, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-2">{{ number_format($jumlahDosen, 0, ',', '.') }} dosen terdaftar</div>
                </div>
            </section>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-secondary fw-semibold">Sesi kuliah hari ini</span>
                        <span class="admin-stat-icon bg-info-subtle text-info-emphasis" aria-hidden="true">JD</span>
                    </div>
                    <div class="display-6 fw-bold">{{ number_format($jumlahSesiHariIni, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-2">Total sesi terjadwal lintas cohort</div>
                </div>
            </section>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-secondary fw-semibold">Sudah hadir</span>
                        <span class="admin-stat-icon bg-success-subtle text-success" aria-hidden="true">H</span>
                    </div>
                    <div class="display-6 fw-bold">{{ number_format($jumlahHadir, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-2">Presensi sesi tercatat hari ini</div>
                </div>
            </section>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-secondary fw-semibold">Terlambat</span>
                        <span class="admin-stat-icon bg-warning-subtle text-warning-emphasis" aria-hidden="true">T</span>
                    </div>
                    <div class="display-6 fw-bold">{{ number_format($jumlahTerlambat, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-2">Melewati toleransi sesi (+15 menit)</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card admin-stat-card mt-4">
        <div class="card-header bg-white border-bottom-0 px-4 pt-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h3 class="h6 fw-bold mb-1">Jadwal Kuliah Hari Ini</h3>
                <p class="small text-secondary mb-0">Daftar sesi aktif yang dipantau dari mapping mingguan.</p>
            </div>
            <a href="{{ route('admin.jadwal.index', ['tanggal' => $hariIni->toDateString()]) }}" class="btn btn-sm btn-outline-primary">
                Kelola Jadwal
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Angkatan / Kelas</th>
                        <th>Jam</th>
                        <th>Mata Kuliah</th>
                        <th>Dosen</th>
                        <th class="text-center">Presensi Masuk</th>
                        <th class="text-end pe-4">Monitoring</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwalHariIni as $sesi)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $sesi->labelKelasLengkap() }}</td>
                            <td>{{ $sesi->ringkasanJam() }}</td>
                            <td>
                                @if ($sesi->pertemuan_ke)
                                    <span class="badge text-bg-light border me-1">P{{ $sesi->pertemuan_ke }}</span>
                                @endif
                                {{ $sesi->mata_kuliah }}
                            </td>
                            <td class="small text-secondary">{{ $sesi->daftarNamaDosen() }}</td>
                            <td class="text-center">
                                <span class="badge text-bg-success">{{ $sesi->presensi_count }} hadir</span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.presensi.index', ['tanggal' => $sesi->tanggal->toDateString(), 'jadwal_id' => $sesi->id]) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Lihat Kehadiran
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-secondary">
                                Belum ada sesi perkuliahan terjadwal untuk hari ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
