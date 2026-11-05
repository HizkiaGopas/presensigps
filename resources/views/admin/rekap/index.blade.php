@extends('layout.admin')

@section('title', 'Rekap Presensi Bulanan')
@section('heading', 'Rekap Presensi Bulanan')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Rekap Bulanan</h2>
            <p class="text-secondary mb-0">
                Ringkasan kehadiran dan keterlambatan karyawan per bulan.
            </p>
        </div>
        <form action="{{ route('admin.rekap.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="bulan" class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" id="bulan" class="form-select @error('bulan') is-invalid @enderror">
                    @foreach (range(1, 12) as $b)
                        <option value="{{ $b }}" {{ $bulan === $b ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($b)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>
                @error('bulan')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label for="tahun" class="form-label small fw-semibold mb-1">Tahun</label>
                <select name="tahun" id="tahun" class="form-select @error('tahun') is-invalid @enderror">
                    @foreach (range(\Carbon\Carbon::now()->year, 2000) as $t)
                        <option value="{{ $t }}" {{ $tahun === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
                @error('tahun')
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
                        <a class="dropdown-item" href="{{ route('admin.rekap.export.excel', ['bulan' => $bulan, 'tahun' => $tahun]) }}">
                            Ekspor Excel (.xlsx)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.rekap.export.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}">
                            Ekspor PDF (.pdf)
                        </a>
                    </li>
                </ul>
            </div>
        </form>
    </div>

    {{-- Ringkasan total --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total karyawan</div>
                    <div class="h3 fw-bold mb-0 mt-2">{{ number_format($rekap->count(), 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-4">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total presensi bulan ini</div>
                    <div class="h3 fw-bold text-success mb-0 mt-2">{{ number_format($totalHadir, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-1">catatan jam masuk</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-4">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total keterlambatan</div>
                    <div class="h3 fw-bold text-warning-emphasis mb-0 mt-2">{{ number_format($totalTerlambat, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-1">masuk setelah {{ $batasTerlambat }}</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card admin-stat-card">
        <div class="card-header bg-white border-bottom-0 px-3 px-md-4 pt-4">
            <h3 class="h6 fw-bold mb-1">
                Rekap per karyawan &mdash;
                {{ \Carbon\Carbon::create($tahun, $bulan)->translatedFormat('F Y') }}
            </h3>
            <p class="small text-secondary mb-0">
                Kolom <strong>Hadir</strong> = jumlah hari dengan jam masuk tercatat.
                Kolom <strong>Terlambat</strong> = masuk setelah pukul {{ $batasTerlambat }}.
                Jumlah "tidak hadir" tidak ditampilkan karena memerlukan data hari kerja / jadwal
                yang belum dikonfigurasi.
            </p>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">NIK</th>
                        <th scope="col">Nama Karyawan</th>
                        <th scope="col">Jabatan</th>
                        <th scope="col" class="text-center">Hadir</th>
                        <th scope="col" class="text-center pe-4">Terlambat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekap as $baris)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $baris->nik }}</td>
                            <td>{{ $baris->nama_lengkap }}</td>
                            <td class="text-secondary">{{ $baris->jabatan ?: '—' }}</td>
                            <td class="text-center">
                                @if ($baris->jumlah_hadir > 0)
                                    <span class="badge text-bg-success">{{ $baris->jumlah_hadir }} hari</span>
                                @else
                                    <span class="badge text-bg-light border text-secondary">0</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                @if ($baris->jumlah_terlambat > 0)
                                    <span class="badge text-bg-warning text-dark">{{ $baris->jumlah_terlambat }} kali</span>
                                @else
                                    <span class="text-secondary">—</span>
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

        <div class="px-3 px-md-4 py-3 border-top">
            <p class="small text-secondary mb-0">
                <span class="fw-semibold">Batas terlambat:</span> pukul {{ $batasTerlambat }} WIB.
                Data diambil dari catatan presensi yang masuk ke sistem pada bulan dan tahun yang dipilih.
            </p>
        </div>
    </section>
@endsection

