@extends('layout.admin')

@section('title', 'Monitoring Presensi')
@section('heading', 'Monitoring Presensi')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Presensi Harian</h2>
            <p class="text-secondary mb-0">Pantau jam masuk, jam pulang, foto selfie, dan lokasi karyawan.</p>
        </div>
        <form action="{{ route('admin.presensi.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="tanggal" class="form-label small fw-semibold mb-1">Tanggal presensi</label>
                <input
                    type="date"
                    name="tanggal"
                    id="tanggal"
                    value="{{ $tanggal }}"
                    class="form-control @error('tanggal') is-invalid @enderror"
                    required
                >
                @error('tanggal')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary">Tampilkan</button>
            <div class="dropdown">
                <button class="btn btn-outline-success dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Ekspor
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.presensi.export.excel', ['tanggal' => $tanggal]) }}">
                            Ekspor Excel (.xlsx)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.presensi.export.pdf', ['tanggal' => $tanggal]) }}">
                            Ekspor PDF (.pdf)
                        </a>
                    </li>
                </ul>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total karyawan</div>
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
            <h3 class="h6 fw-bold mb-1">Daftar karyawan · {{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</h3>
            <p class="small text-secondary mb-0">Foto selfie tampil jika file tersedia pada penyimpanan publik.</p>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Karyawan</th>
                        <th scope="col">Masuk</th>
                        <th scope="col">Pulang</th>
                        <th scope="col">Lokasi</th>
                        <th scope="col" class="pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($karyawan as $pegawai)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $pegawai->nama_lengkap }}</div>
                                <div class="small text-secondary">{{ $pegawai->nik }}</div>
                                @if ($pegawai->jabatan)
                                    <div class="small text-secondary">{{ $pegawai->jabatan }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($pegawai->jam_in)
                                    <div class="fw-semibold">{{ \Illuminate\Support\Carbon::parse($pegawai->jam_in)->format('H:i') }}</div>
                                    @if ($pegawai->foto_in)
                                        <a
                                            href="{{ asset('storage/'.ltrim($pegawai->foto_in, '/')) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="d-inline-block mt-2"
                                        >
                                            <img
                                                src="{{ asset('storage/'.ltrim($pegawai->foto_in, '/')) }}"
                                                alt="Foto selfie masuk {{ $pegawai->nama_lengkap }}"
                                                width="72"
                                                height="72"
                                                loading="lazy"
                                                class="rounded object-fit-cover border"
                                            >
                                        </a>
                                    @endif
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($pegawai->jam_out)
                                    <div class="fw-semibold">{{ \Illuminate\Support\Carbon::parse($pegawai->jam_out)->format('H:i') }}</div>
                                    @if ($pegawai->foto_out)
                                        <a
                                            href="{{ asset('storage/'.ltrim($pegawai->foto_out, '/')) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="d-inline-block mt-2"
                                        >
                                            <img
                                                src="{{ asset('storage/'.ltrim($pegawai->foto_out, '/')) }}"
                                                alt="Foto selfie pulang {{ $pegawai->nama_lengkap }}"
                                                width="72"
                                                height="72"
                                                loading="lazy"
                                                class="rounded object-fit-cover border"
                                            >
                                        </a>
                                    @endif
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-column align-items-start gap-2">
                                    @if ($pegawai->lokasi_in)
                                        <a
                                            href="https://www.google.com/maps?q={{ urlencode($pegawai->lokasi_in) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Masuk · Peta
                                        </a>
                                    @endif
                                    @if ($pegawai->lokasi_out)
                                        <a
                                            href="https://www.google.com/maps?q={{ urlencode($pegawai->lokasi_out) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-sm btn-outline-secondary"
                                        >
                                            Pulang · Peta
                                        </a>
                                    @endif
                                    @if (! $pegawai->lokasi_in && ! $pegawai->lokasi_out)
                                        <span class="text-secondary">—</span>
                                    @endif
                                </div>
                            </td>
                            <td class="pe-4">
                                @if ($pegawai->jam_in)
                                    <span class="badge text-bg-success">Hadir</span>
                                @else
                                    <span class="badge text-bg-light border text-secondary">Belum hadir</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5 text-center text-secondary">Belum ada data karyawan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($karyawan->hasPages())
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 p-md-4">
                <span class="small text-secondary">
                    Menampilkan {{ $karyawan->firstItem() }}–{{ $karyawan->lastItem() }} dari {{ $karyawan->total() }} karyawan
                </span>
                {{ $karyawan->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </section>
@endsection
