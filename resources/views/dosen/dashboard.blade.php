@extends('layout.dosen')

@section('title', 'Jadwal Mengajar')
@section('heading', 'Jadwal Mengajar & Kehadiran')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Selamat Datang, {{ $dosen->labelNama() }}</h2>
            <p class="text-secondary mb-0">
                Pantau jadwal mengajar Anda serta daftar kehadiran dan keterlambatan mahasiswa di setiap kelas.
            </p>
        </div>
        <span class="badge rounded-pill text-bg-light border px-3 py-2">Mode Read-Only · Jadwal diatur Admin Prodi</span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6">
            <section class="dosen-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total Sesi Mengajar</div>
                    <div class="h3 fw-bold mb-0 mt-2">{{ number_format($totalSesi, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6">
            <section class="dosen-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Sesi Mengajar Hari Ini</div>
                    <div class="h3 fw-bold mb-0 mt-2" style="color: #0f766e;">{{ number_format($sesiHariIni, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card dosen-stat-card">
        <div class="card-body p-0">
            <form action="{{ route('dosen.dashboard') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2 p-3 p-md-4 border-bottom">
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
                    <label for="cohort" class="form-label small fw-semibold mb-1">Angkatan (Cohort)</label>
                    <select name="cohort" id="cohort" class="form-select">
                        <option value="">Semua Cohort</option>
                        @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $c)
                            <option value="{{ $c }}" {{ ($filters['cohort'] ?? '') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn text-white" style="background: #0f766e;">Filter</button>
                <a href="{{ route('dosen.dashboard') }}" class="btn btn-light">Reset</a>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal &amp; Jam</th>
                            <th>Angkatan / Kelas</th>
                            <th>Mata Kuliah</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Terlambat</th>
                            <th class="text-center">Izin / Belum</th>
                            <th class="text-end pe-4">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jadwalList as $jadwal)
                            @php
                                $sum = $ringkasanPerJadwal[$jadwal->id] ?? [
                                    'total_mahasiswa' => 0, 'total_hadir' => 0, 'terlambat' => 0, 'izin_sakit' => 0, 'belum_hadir' => 0,
                                ];
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $jadwal->tanggal->translatedFormat('l, d M Y') }}</div>
                                    <div class="small text-secondary">{{ $jadwal->ringkasanJam() }} WIB</div>
                                </td>
                                <td>
                                    <span class="badge text-bg-light border text-dark">
                                        {{ $jadwal->labelKelasLengkap() }}
                                    </span>
                                </td>
                                <td>
                                    @if ($jadwal->pertemuan_ke)
                                        <span class="badge text-bg-light border me-1">P{{ $jadwal->pertemuan_ke }}</span>
                                    @endif
                                    <span class="fw-semibold">{{ $jadwal->mata_kuliah }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge text-bg-success">{{ $sum['total_hadir'] }}/{{ $sum['total_mahasiswa'] }}</span>
                                </td>
                                <td class="text-center">
                                    @if ($sum['terlambat'] > 0)
                                        <span class="badge text-bg-warning text-dark">{{ $sum['terlambat'] }}</span>
                                    @else
                                        <span class="text-secondary">0</span>
                                    @endif
                                </td>
                                <td class="text-center small text-secondary">
                                    Izin: {{ $sum['izin_sakit'] }} &middot; Belum: {{ $sum['belum_hadir'] }}
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('dosen.jadwal.show', $jadwal) }}" class="btn btn-sm btn-outline-primary">
                                        Pantau Kelas
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-5 text-center text-secondary">
                                    Belum ada sesi jadwal kuliah yang terhubung ke akun Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($jadwalList->hasPages())
                <div class="p-3 p-md-4">
                    {{ $jadwalList->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
@endsection
