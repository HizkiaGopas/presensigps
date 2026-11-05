@extends('layout.admin')

@section('title', 'Data Karyawan')
@section('heading', 'Data Karyawan')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Daftar Karyawan</h2>
            <p class="text-secondary mb-0">Kelola data dan akses akun karyawan.</p>
        </div>
        <a href="{{ route('admin.karyawan.create') }}" class="btn btn-primary">+ Tambah Karyawan</a>
    </div>

    <section class="card admin-stat-card">
        <div class="card-body p-0">
            <form action="{{ route('admin.karyawan.index') }}" method="GET" class="d-flex flex-wrap gap-2 p-3 p-md-4 border-bottom">
                <label for="cari" class="visually-hidden">Cari nama atau NIK</label>
                <input
                    type="search"
                    name="cari"
                    id="cari"
                    value="{{ $cari }}"
                    class="form-control"
                    placeholder="Cari nama atau NIK..."
                    maxlength="100"
                    style="max-width: 360px"
                >
                <button type="submit" class="btn btn-outline-primary">Cari</button>
                @if ($cari)
                    <a href="{{ route('admin.karyawan.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">NIK</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Jabatan</th>
                            <th scope="col">No. HP</th>
                            <th scope="col" class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($karyawan as $pegawai)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ $pegawai->nik }}</td>
                                <td>{{ $pegawai->nama_lengkap }}</td>
                                <td>{{ $pegawai->jabatan ?: '—' }}</td>
                                <td>{{ $pegawai->no_hp ?: '—' }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <a href="{{ route('admin.karyawan.edit', $pegawai) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form
                                            action="{{ route('admin.karyawan.destroy', $pegawai) }}"
                                            method="POST"
                                            onsubmit="return confirm('Hapus karyawan ini? Seluruh riwayat presensinya juga akan dihapus dan tindakan ini tidak dapat dibatalkan.');"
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
                                    @if ($cari)
                                        Tidak ada karyawan yang cocok dengan pencarian.
                                    @else
                                        Belum ada data karyawan.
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
                        Menampilkan {{ $karyawan->firstItem() }}–{{ $karyawan->lastItem() }} dari {{ $karyawan->total() }} karyawan
                    </span>
                    {{ $karyawan->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
@endsection
