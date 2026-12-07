@extends('layout.admin')

@section('title', 'Monitoring Presensi')
@section('heading', 'Monitoring Presensi')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Monitoring Presensi Kuliah</h2>
            <p class="text-secondary mb-0">Pantau kehadiran, foto selfie, dan lokasi GPS mahasiswa per tanggal atau per sesi mata kuliah.</p>
        </div>

        <div class="dropdown">
            <button class="btn btn-outline-success dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                Ekspor
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{{ route('admin.presensi.export.excel', array_filter(['tanggal' => $tanggal, 'cohort' => $cohort, 'kelas' => $kelas, 'jadwal_id' => $jadwalId])) }}">
                        Ekspor Excel (.xlsx)
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('admin.presensi.export.pdf', array_filter(['tanggal' => $tanggal, 'cohort' => $cohort, 'kelas' => $kelas, 'jadwal_id' => $jadwalId])) }}">
                        Ekspor PDF (.pdf)
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <section class="card admin-stat-card mb-4">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('admin.presensi.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="tanggal" class="form-label small fw-semibold mb-1">Tanggal</label>
                    <input type="date" name="tanggal" id="tanggal" value="{{ $tanggal }}"
                           class="form-control @error('tanggal') is-invalid @enderror" required>
                    @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="cohort" class="form-label small fw-semibold mb-1">Cohort</label>
                    <select name="cohort" id="cohort" class="form-select">
                        <option value="">Semua Cohort</option>
                        @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $itemCohort)
                            <option value="{{ $itemCohort }}" {{ ($cohort ?? '') === $itemCohort ? 'selected' : '' }}>{{ $itemCohort }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="kelas" class="form-label small fw-semibold mb-1">Kelas</label>
                    <select name="kelas" id="kelas" class="form-select">
                        <option value="">Semua Kelas</option>
                        @foreach (\App\Models\JadwalKuliah::DAFTAR_KELAS as $itemKelas)
                            <option value="{{ $itemKelas }}" {{ ($kelas ?? '') === $itemKelas ? 'selected' : '' }}>Kelas {{ $itemKelas }}</option>
                        @endforeach
                        <option value="_null" {{ ($kelas ?? '') === '_null' ? 'selected' : '' }}>Gabungan</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="jadwal_id" class="form-label small fw-semibold mb-1">Sesi Mata Kuliah (Opsional)</label>
                    <select name="jadwal_id" id="jadwal_id" class="form-select">
                        <option value="">Ringkasan Harian (Semua Mahasiswa)</option>
                        @foreach ($jadwalTanggalIni as $sesi)
                            <option value="{{ $sesi->id }}" {{ $jadwalId == $sesi->id ? 'selected' : '' }}>
                                {{ $sesi->labelKelasLengkap() }} · {{ $sesi->ringkasanJam() }} · {{ $sesi->mata_kuliah }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Tampilkan</button>
                </div>
            </form>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total mahasiswa</div>
                    <div class="h3 fw-bold mb-0 mt-2">{{ number_format($totalKaryawan, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-4">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Sudah hadir</div>
                    <div class="h3 fw-bold text-success mb-0 mt-2">{{ number_format($jumlahHadir, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-4">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Belum hadir</div>
                    <div class="h3 fw-bold text-warning-emphasis mb-0 mt-2">{{ number_format($jumlahBelumHadir, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card admin-stat-card">
        <div class="card-header bg-white border-bottom-0 px-3 px-md-4 pt-4">
            @if ($jadwalTerpilih)
                <h3 class="h6 fw-bold mb-1">
                    Daftar hadir sesi: {{ $jadwalTerpilih->mata_kuliah }}
                    <span class="badge text-bg-primary ms-1">{{ $jadwalTerpilih->labelKelasLengkap() }}</span>
                </h3>
                <p class="small text-secondary mb-0">
                    {{ $jadwalTerpilih->tanggal->translatedFormat('l, d F Y') }} &middot;
                    Jam {{ $jadwalTerpilih->ringkasanJam() }} &middot;
                    Dosen: {{ $jadwalTerpilih->daftarNamaDosen() }}
                </p>
            @else
                <h3 class="h6 fw-bold mb-1">Daftar mahasiswa · {{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</h3>
                <p class="small text-secondary mb-0">Pilih sesi mata kuliah di atas untuk memeriksa presensi khusus satu kelas/mata kuliah.</p>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Mahasiswa</th>
                        <th scope="col">Mata Kuliah</th>
                        <th scope="col">Presensi &amp; Foto</th>
                        <th scope="col">Lokasi</th>
                        <th scope="col" class="pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($sesiRows !== null)
                        @forelse ($sesiRows as $row)
                            @php
                                $mhs = $row['mahasiswa'];
                                $p = $row['presensi'];
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $mhs->nama_lengkap }}</div>
                                    <div class="small text-secondary">NIM {{ $mhs->nik }} &middot; {{ $mhs->labelAkademik() }}</div>
                                </td>
                                <td class="small">{{ $jadwalTerpilih->mata_kuliah }}</td>
                                <td>
                                    @if ($p && $p->jam_in)
                                        <div class="fw-semibold">{{ \Illuminate\Support\Carbon::parse($p->jam_in)->format('H:i') }} WIB</div>
                                        @if ($p->foto_in)
                                            <a href="{{ route('files.absensi', $p) }}" target="_blank" rel="noopener noreferrer" class="d-inline-block mt-2">
                                                <img src="{{ route('files.absensi', $p) }}" alt="Foto selfie {{ $mhs->nama_lengkap }}"
                                                     width="68" height="68" loading="lazy" class="rounded object-fit-cover border" style="object-fit: cover;">
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($p && $p->lokasi_in)
                                        <a href="https://www.google.com/maps?q={{ urlencode($p->lokasi_in) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                            Lihat Peta
                                        </a>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td class="pe-4">
                                    @if ($row['status'] === 'hadir')
                                        <span class="badge text-bg-success">Hadir</span>
                                    @elseif ($row['status'] === 'terlambat')
                                        <span class="badge text-bg-warning text-dark">Terlambat ({{ $row['terlambat_menit'] }}m)</span>
                                    @elseif (in_array($row['status'], ['izin', 'sakit', 'cuti'], true))
                                        <span class="badge text-bg-info text-white">{{ ucfirst($row['status']) }}</span>
                                    @else
                                        <span class="badge text-bg-light border text-secondary">Belum hadir</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-5 text-center text-secondary">Belum ada mahasiswa di angkatan/kelas ini.</td>
                            </tr>
                        @endforelse
                    @else
                        @forelse ($karyawan as $mhs)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $mhs->nama_lengkap }}</div>
                                    <div class="small text-secondary">NIM {{ $mhs->nik }}</div>
                                    <div class="small text-secondary">
                                        {{ $mhs->cohort ? ($mhs->kelas ? "{$mhs->cohort} · Kelas {$mhs->kelas}" : $mhs->cohort) : ($mhs->jabatan ?: '—') }}
                                    </div>
                                </td>
                                <td class="small">
                                    @if ($mhs->mata_kuliah)
                                        <div class="fw-semibold">{{ $mhs->mata_kuliah }}</div>
                                        <div class="text-secondary">{{ substr((string) $mhs->jam_mulai, 0, 5) }} - {{ substr((string) $mhs->jam_selesai, 0, 5) }}</div>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($mhs->jam_in)
                                        <div class="fw-semibold">{{ \Illuminate\Support\Carbon::parse($mhs->jam_in)->format('H:i') }} WIB</div>
                                        @if ($mhs->foto_in && $mhs->presensi_id)
                                            <a href="{{ route('files.absensi', ['presensi' => $mhs->presensi_id]) }}" target="_blank" rel="noopener noreferrer" class="d-inline-block mt-2">
                                                <img src="{{ route('files.absensi', ['presensi' => $mhs->presensi_id]) }}" alt="Foto selfie {{ $mhs->nama_lengkap }}"
                                                     width="72" height="72" loading="lazy" class="rounded object-fit-cover border" style="object-fit: cover;">
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($mhs->lokasi_in)
                                        <a href="https://www.google.com/maps?q={{ urlencode($mhs->lokasi_in) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                            Lokasi · Peta
                                        </a>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td class="pe-4">
                                    @if ($mhs->jam_in)
                                        <span class="badge text-bg-success">Hadir</span>
                                    @else
                                        <span class="badge text-bg-light border text-secondary">Belum hadir</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-5 text-center text-secondary">Belum ada data mahasiswa.</td>
                            </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>

        @if ($karyawan && $karyawan->hasPages())
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 p-md-4">
                <span class="small text-secondary">
                    Menampilkan {{ $karyawan->firstItem() }}–{{ $karyawan->lastItem() }} dari {{ $karyawan->total() }} baris
                </span>
                {{ $karyawan->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </section>
@endsection
