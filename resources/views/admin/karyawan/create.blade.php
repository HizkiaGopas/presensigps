@extends('layout.admin')

@section('title', 'Tambah Mahasiswa')
@section('heading', 'Tambah Mahasiswa')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.karyawan.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar mahasiswa</a>
        <h2 class="h4 fw-bold mt-2 mb-1">Tambah Mahasiswa</h2>
        <p class="text-secondary mb-0">Isi data mahasiswa, angkatan (Cohort), kelas, dan password awal untuk login.</p>
    </div>

    <section class="card admin-stat-card">
        <div class="card-body p-4 p-md-5">
            <form action="{{ route('admin.karyawan.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="nik" class="form-label fw-semibold">NIM <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            name="nik"
                            id="nik"
                            value="{{ old('nik') }}"
                            class="form-control @error('nik') is-invalid @enderror"
                            maxlength="20"
                            autocomplete="off"
                            required
                        >
                        @error('nik')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="nama_lengkap" class="form-label fw-semibold">Nama lengkap <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            name="nama_lengkap"
                            id="nama_lengkap"
                            value="{{ old('nama_lengkap') }}"
                            class="form-control @error('nama_lengkap') is-invalid @enderror"
                            maxlength="100"
                            required
                        >
                        @error('nama_lengkap')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="cohort" class="form-label fw-semibold">Angkatan (Cohort)</label>
                        <select name="cohort" id="cohort" class="form-select @error('cohort') is-invalid @enderror">
                            <option value="">-- Pilih Cohort --</option>
                            @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $itemCohort)
                                <option value="{{ $itemCohort }}" {{ old('cohort') === $itemCohort ? 'selected' : '' }}>
                                    {{ $itemCohort }}
                                </option>
                            @endforeach
                        </select>
                        @error('cohort')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="kelas" class="form-label fw-semibold">Kelas</label>
                        <select name="kelas" id="kelas" class="form-select @error('kelas') is-invalid @enderror">
                            <option value="">Tanpa Pembagian Kelas (Gabungan)</option>
                            @foreach (\App\Models\JadwalKuliah::DAFTAR_KELAS as $itemKelas)
                                <option value="{{ $itemKelas }}" {{ old('kelas') === $itemKelas ? 'selected' : '' }}>
                                    Kelas {{ $itemKelas }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Kosongkan untuk Cohort-4 / Cohort-5 yang tidak terbagi A–D.</div>
                        @error('kelas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="no_hp" class="form-label fw-semibold">No. HP</label>
                        <input
                            type="tel"
                            name="no_hp"
                            id="no_hp"
                            value="{{ old('no_hp') }}"
                            class="form-control @error('no_hp') is-invalid @enderror"
                            maxlength="20"
                            autocomplete="tel"
                        >
                        @error('no_hp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label fw-semibold">Password awal <span class="text-danger">*</span></label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control @error('password') is-invalid @enderror"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password <span class="text-danger">*</span></label>
                        <input
                            type="password"
                            name="password_confirmation"
                            id="password_confirmation"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('admin.karyawan.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Mahasiswa</button>
                </div>
            </form>
        </div>
    </section>
@endsection
