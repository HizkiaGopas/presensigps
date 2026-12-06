@extends('layout.dosen')

@section('title', 'Monitoring Kelas - '.$jadwal->mata_kuliah)
@section('heading', 'Daftar Hadir Sesi Perkuliahan')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <a href="{{ route('dosen.dashboard') }}" class="small text-decoration-none">&larr; Kembali ke jadwal mengajar</a>
            <h2 class="h4 fw-bold mt-2 mb-1">
                @if ($jadwal->pertemuan_ke)
                    Pertemuan {{ $jadwal->pertemuan_ke }} &middot;
                @endif
                {{ $jadwal->mata_kuliah }}
            </h2>
            <p class="text-secondary mb-0">
                {{ $jadwal->labelKelasLengkap() }} &middot;
                {{ $jadwal->tanggal->translatedFormat('l, d F Y') }} &middot;
                Jam {{ $jadwal->ringkasanJam() }} WIB (Batas tepat waktu: {{ $jadwal->batasTepatWaktu()->format('H:i') }} WIB)
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('dosen.jadwal.export.excel', $jadwal) }}" class="btn btn-outline-success btn-sm">
                Ekspor Excel (.xlsx)
            </a>
            <a href="{{ route('dosen.jadwal.export.pdf', $jadwal) }}" class="btn btn-outline-danger btn-sm">
                Ekspor PDF (.pdf)
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <section class="dosen-stat-card card">
                <div class="card-body p-3">
                    <div class="small text-secondary fw-semibold">Total Mahasiswa</div>
                    <div class="h3 fw-bold mb-0 mt-1">{{ $summary['total_mahasiswa'] }}</div>
                </div>
            </section>
        </div>
        <div class="col-6 col-md-3">
            <section class="dosen-stat-card card">
                <div class="card-body p-3">
                    <div class="small text-secondary fw-semibold">Hadir (Total)</div>
                    <div class="h3 fw-bold text-success mb-0 mt-1">{{ $summary['total_hadir'] }}</div>
                </div>
            </section>
        </div>
        <div class="col-6 col-md-3">
            <section class="dosen-stat-card card">
                <div class="card-body p-3">
                    <div class="small text-secondary fw-semibold">Terlambat</div>
                    <div class="h3 fw-bold text-warning-emphasis mb-0 mt-1">{{ $summary['terlambat'] }}</div>
                </div>
            </section>
        </div>
        <div class="col-6 col-md-3">
            <section class="dosen-stat-card card">
                <div class="card-body p-3">
                    <div class="small text-secondary fw-semibold">Izin / Belum Hadir</div>
                    <div class="h3 fw-bold text-secondary mb-0 mt-1">
                        {{ $summary['izin_sakit'] }} / {{ $summary['belum_hadir'] }}
                    </div>
                </div>
            </section>
        </div>
    </div>

    <section class="card dosen-stat-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width: 50px;">No</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Jam Presensi</th>
                        <th>Foto &amp; Lokasi</th>
                        <th class="pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $idx => $row)
                        @php
                            $mhs = $row['mahasiswa'];
                            $p = $row['presensi'];
                        @endphp
                        <tr>
                            <td class="ps-4">{{ $idx + 1 }}</td>
                            <td class="fw-semibold">{{ $mhs->nik }}</td>
                            <td>
                                <div class="fw-semibold">{{ $mhs->nama_lengkap }}</div>
                                <div class="small text-secondary">{{ $mhs->labelAkademik() }}</div>
                            </td>
                            <td>
                                {{ $p && $p->jam_in ? \Carbon\Carbon::parse($p->jam_in)->format('H:i:s').' WIB' : '—' }}
                            </td>
                            <td>
                                @if ($p)
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($p->foto_in)
                                            <a href="{{ asset('storage/'.ltrim($p->foto_in, '/')) }}" target="_blank" rel="noopener noreferrer">
                                                <img src="{{ asset('storage/'.ltrim($p->foto_in, '/')) }}" alt="Foto {{ $mhs->nama_lengkap }}"
                                                     width="48" height="48" class="rounded object-fit-cover border">
                                            </a>
                                        @endif
                                        @if ($p->lokasi_in)
                                            <a href="https://www.google.com/maps?q={{ urlencode($p->lokasi_in) }}" target="_blank" rel="noopener noreferrer"
                                               class="btn btn-sm btn-outline-primary">
                                                Peta
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="pe-4">
                                @if ($row['status'] === 'hadir')
                                    <span class="badge text-bg-success">Hadir Tepat Waktu</span>
                                @elseif ($row['status'] === 'terlambat')
                                    <span class="badge text-bg-warning text-dark">Terlambat (+{{ $row['terlambat_menit'] }} menit)</span>
                                @elseif (in_array($row['status'], ['izin', 'sakit', 'cuti'], true))
                                    <span class="badge text-bg-info text-white">{{ ucfirst($row['status']) }} (Disetujui Admin)</span>
                                @else
                                    <span class="badge text-bg-light border text-secondary">Belum Hadir</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-5 text-center text-secondary">
                                Belum ada mahasiswa terdaftar pada {{ $jadwal->labelKelasLengkap() }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
