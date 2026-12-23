@extends('layout.admin')

@section('title', 'Edit Mahasiswa')
@section('heading', 'Edit Mahasiswa')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.karyawan.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar mahasiswa</a>
        <h2 class="h4 fw-bold mt-2 mb-1">Edit Data Mahasiswa</h2>
        <p class="text-secondary mb-0">Perbarui angkatan, kelas, profil, atau isi password baru jika ingin meresetnya.</p>
    </div>

    <section class="card admin-stat-card">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <x-avatar-3x4 :src="$karyawan->foto ? asset('storage/uploads/karyawan/' . $karyawan->foto) : null" :nama="$karyawan->nama_lengkap" variant="hero" />
                <div>
                    <div class="fw-bold">{{ $karyawan->nama_lengkap }}</div>
                    <div class="small text-secondary">NIM {{ $karyawan->nik }}</div>
                </div>
            </div>
            <form action="{{ route('admin.karyawan.update', $karyawan) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="nik" class="form-label fw-semibold">NIM</label>
                        <input
                            type="text"
                            id="nik"
                            value="{{ $karyawan->nik }}"
                            class="form-control"
                            readonly
                        >
                        <div class="form-text">NIM tidak dapat diubah karena menjadi identitas dan relasi presensi.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="nama_lengkap" class="form-label fw-semibold">Nama lengkap <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            name="nama_lengkap"
                            id="nama_lengkap"
                            value="{{ old('nama_lengkap', $karyawan->nama_lengkap) }}"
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
                                <option value="{{ $itemCohort }}" {{ old('cohort', $karyawan->cohort) === $itemCohort ? 'selected' : '' }}>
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
                                <option value="{{ $itemKelas }}" {{ old('kelas', $karyawan->kelas) === $itemKelas ? 'selected' : '' }}>
                                    Kelas {{ $itemKelas }}
                                </option>
                            @endforeach
                        </select>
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
                            value="{{ old('no_hp', $karyawan->no_hp) }}"
                            class="form-control @error('no_hp') is-invalid @enderror"
                            maxlength="20"
                            autocomplete="tel"
                        >
                        @error('no_hp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <hr class="my-2">
                        <h3 class="h6 fw-bold mb-1">Reset password (opsional)</h3>
                        <p class="small text-secondary mb-3">Biarkan kedua kolom kosong untuk mempertahankan password saat ini.</p>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label fw-semibold">Password baru</label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control @error('password') is-invalid @enderror"
                            minlength="8"
                            autocomplete="new-password"
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password baru</label>
                        <input
                            type="password"
                            name="password_confirmation"
                            id="password_confirmation"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('admin.karyawan.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </section>
@endsection
