@extends('layout.admin')

@section('title', 'Data Pengajuan Izin / Sakit')
@section('heading', 'Data Pengajuan Izin / Sakit')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Pengajuan Izin, Sakit &amp; Cuti</h2>
            <p class="text-secondary mb-0">Kelola dan tinjau pengajuan ketidakhadiran mahasiswa.</p>
        </div>

        <form action="{{ route('admin.pengajuan.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="q" class="form-label small fw-semibold mb-1">Cari Mahasiswa</label>
                <input type="text" name="q" id="q" class="form-control" placeholder="NIM atau Nama..." value="{{ $filters['q'] ?? '' }}">
            </div>
            <div>
                <label for="jenis" class="form-label small fw-semibold mb-1">Jenis</label>
                <select name="jenis" id="jenis" class="form-select">
                    <option value="">Semua</option>
                    <option value="izin" {{ ($filters['jenis'] ?? '') == 'izin' ? 'selected' : '' }}>Izin</option>
                    <option value="sakit" {{ ($filters['jenis'] ?? '') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                    <option value="cuti" {{ ($filters['jenis'] ?? '') == 'cuti' ? 'selected' : '' }}>Cuti</option>
                </select>
            </div>
            <div>
                <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="menunggu" {{ ($filters['status'] ?? '') == 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                    <option value="disetujui" {{ ($filters['status'] ?? '') == 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="ditolak" {{ ($filters['status'] ?? '') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div>
                <label for="bulan" class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" id="bulan" class="form-select">
                    <option value="">Semua</option>
                    @foreach (\App\Models\Presensi::daftarBulan() as $b => $namaBulanItem)
                        <option value="{{ $b }}" {{ ($filters['bulan'] ?? '') == $b ? 'selected' : '' }}>
                            {{ $namaBulanItem }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tahun" class="form-label small fw-semibold mb-1">Tahun</label>
                <select name="tahun" id="tahun" class="form-select">
                    <option value="">Semua</option>
                    @foreach (range(\Carbon\Carbon::now()->year, 2020) as $t)
                        <option value="{{ $t }}" {{ ($filters['tahun'] ?? '') == $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-outline-secondary">Reset</a>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Total Pengajuan</div>
                    <div class="h3 fw-bold mb-0 mt-2">{{ number_format($totalPengajuan, 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Menunggu</div>
                    <div class="h3 fw-bold text-warning-emphasis mb-0 mt-2">{{ number_format($totalMenunggu, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-1">perlu ditinjau</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Disetujui</div>
                    <div class="h3 fw-bold text-success mb-0 mt-2">{{ number_format($totalDisetujui, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-1">status aktif</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="admin-stat-card card">
                <div class="card-body p-3 p-md-4">
                    <div class="small text-secondary fw-semibold">Ditolak</div>
                    <div class="h3 fw-bold text-danger mb-0 mt-2">{{ number_format($totalDitolak, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-1">oleh administrator</div>
                </div>
            </section>
        </div>
    </div>

    {{-- Tabel Pengajuan --}}
    <section class="card admin-stat-card">
        <div class="card-header bg-white border-bottom-0 px-3 px-md-4 pt-4">
            <h3 class="h6 fw-bold mb-0">Daftar Pengajuan Mahasiswa</h3>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Mahasiswa</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Periode & Durasi</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Lampiran</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengajuanList as $item)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $item->karyawan->nama_lengkap ?? '—' }}</div>
                                <div class="small text-secondary">NIM: {{ $item->nik }}</div>
                            </td>
                            <td>
                                <span class="badge 
                                    @if($item->jenis == 'sakit') text-bg-danger 
                                    @elseif($item->jenis == 'cuti') text-bg-info text-white
                                    @else text-bg-warning text-dark 
                                    @endif" 
                                    style="text-transform: uppercase;">
                                    {{ $item->jenis }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $item->tgl_mulai->format('d/m/Y') }} &mdash; {{ $item->tgl_selesai->format('d/m/Y') }}</div>
                                <div class="small text-secondary">{{ $item->jumlah_hari }} hari</div>
                            </td>
                            <td>
                                <div style="max-width: 250px;" class="text-truncate" title="{{ $item->keterangan }}">
                                    {{ $item->keterangan }}
                                </div>
                                @if($item->isDitolak() && $item->alasan_tolak)
                                    <div class="small text-danger mt-1">
                                        <em>Alasan tolak: {{ $item->alasan_tolak }}</em>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($item->lampiran)
                                    <a href="{{ route('files.izin', $item) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px;">
                                        Lihat File
                                    </a>
                                @else
                                    <span class="text-secondary small">&mdash;</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($item->isDisetujui())
                                    <span class="badge text-bg-success">Disetujui</span>
                                @elseif ($item->isDitolak())
                                    <span class="badge text-bg-danger">Ditolak</span>
                                @else
                                    <span class="badge text-bg-secondary">{{ ucfirst($item->status) }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @if ($item->isDitolak())
                                    <form action="{{ route('admin.pengajuan.setujui', $item->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            Setujui
                                        </button>
                                    </form>
                                @else
                                    @if (! $item->isDisetujui())
                                        <form action="{{ route('admin.pengajuan.setujui', $item->id) }}" method="POST" class="d-inline me-1">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                Setujui
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalTolak{{ $item->id }}">
                                        Tolak
                                    </button>

                                    <div class="modal fade text-start" id="modalTolak{{ $item->id }}" tabindex="-1" aria-labelledby="modalTolakLabel{{ $item->id }}" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="{{ route('admin.pengajuan.tolak', $item->id) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="modalTolakLabel{{ $item->id }}">Tolak Pengajuan {{ ucfirst($item->jenis) }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="mb-2">Tolak pengajuan dari <strong>{{ $item->karyawan->nama_lengkap ?? $item->nik }}</strong> untuk tanggal {{ $item->tgl_mulai->format('d/m/Y') }} s/d {{ $item->tgl_selesai->format('d/m/Y') }}?</p>
                                                        <div class="form-group">
                                                            <label for="alasan_tolak_{{ $item->id }}" class="form-label small fw-semibold">Alasan Penolakan</label>
                                                            <textarea name="alasan_tolak" id="alasan_tolak_{{ $item->id }}" class="form-control" rows="3" placeholder="Masukkan alasan penolakan..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-danger">Tolak Pengajuan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-5 text-center text-secondary">Belum ada pengajuan izin/sakit yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pengajuanList->hasPages())
            <div class="p-3 border-top">
                {{ $pengajuanList->links() }}
            </div>
        @endif
    </section>
@endsection
