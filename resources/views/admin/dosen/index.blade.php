@extends('layout.admin')

@section('title', 'Data Dosen')
@section('heading', 'Data Dosen')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Daftar Dosen Pengampu</h2>
            <p class="text-secondary mb-0">Kelola akun dosen untuk pemantauan kehadiran mahasiswa per mata kuliah.</p>
        </div>
        <a href="{{ route('admin.dosen.create') }}" class="btn btn-primary">+ Tambah Dosen</a>
    </div>

    <section class="card admin-stat-card">
        <div class="card-body p-0">
            <form action="{{ route('admin.dosen.index') }}" method="GET" class="d-flex flex-wrap gap-2 p-3 p-md-4 border-bottom">
                <input
                    type="search"
                    name="cari"
                    value="{{ $cari }}"
                    class="form-control"
                    placeholder="Cari NIDN/NIP, nama, atau alias PDF..."
                    maxlength="100"
                    style="max-width: 360px"
                >
                <button type="submit" class="btn btn-outline-primary">Cari</button>
                @if ($cari)
                    <a href="{{ route('admin.dosen.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">NIDN / NIP</th>
                            <th scope="col">Nama Dosen</th>
                            <th scope="col">Kata Kunci PDF</th>
                            <th scope="col">Email / No. HP</th>
                            <th scope="col" class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dosenList as $dosen)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ $dosen->nidn_nip }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $dosen->nama_lengkap }}</div>
                                    @if ($dosen->gelar_atau_jabatan)
                                        <div class="small text-secondary">{{ $dosen->gelar_atau_jabatan }}</div>
                                    @endif
                                </td>
                                <td class="small text-secondary">{{ $dosen->alias_pdf ?: '—' }}</td>
                                <td class="small text-secondary">
                                    <div>{{ $dosen->email ?: '—' }}</div>
                                    <div>{{ $dosen->no_hp ?: '' }}</div>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('admin.dosen.edit', $dosen) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form
                                            action="{{ route('admin.dosen.destroy', $dosen) }}"
                                            method="POST"
                                            onsubmit="return confirm('Hapus akun dosen ini? Jadwal kuliah tetap tersimpan.');"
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
                                <td colspan="5" class="py-5 text-center text-secondary">Belum ada data dosen.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($dosenList->hasPages())
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 p-md-4">
                    <span class="small text-secondary">
                        Menampilkan {{ $dosenList->firstItem() }}–{{ $dosenList->lastItem() }} dari {{ $dosenList->total() }} dosen
                    </span>
                    {{ $dosenList->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
@endsection
