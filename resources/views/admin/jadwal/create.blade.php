@extends('layout.admin')

@section('title', 'Tambah Sesi Jadwal')
@section('heading', 'Tambah Sesi Jadwal')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.jadwal.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar jadwal</a>
        <h2 class="h4 fw-bold mt-2 mb-1">Tambah Sesi Jadwal Manual</h2>
        <p class="text-secondary mb-0">Gunakan form ini untuk menambahkan jadwal pengganti atau sesi tambahan.</p>
    </div>

    <section class="card admin-stat-card">
        <div class="card-body p-4 p-md-5">
            <form action="{{ route('admin.jadwal.store') }}" method="POST">
                @csrf
                @include('admin.jadwal._form', ['jadwal' => null])
                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('admin.jadwal.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </section>
@endsection
