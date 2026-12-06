@extends('layout.admin')

@section('title', 'Edit Dosen')
@section('heading', 'Edit Dosen')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.dosen.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar dosen</a>
        <h2 class="h4 fw-bold mt-2 mb-1">Edit Data Dosen</h2>
        <p class="text-secondary mb-0">Perbarui profil dosen atau reset password bila diperlukan.</p>
    </div>

    <section class="card admin-stat-card">
        <div class="card-body p-4 p-md-5">
            <form action="{{ route('admin.dosen.update', $dosen) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="nidn_nip" class="form-label fw-semibold">NIDN / NIP <span class="text-danger">*</span></label>
                        <input type="text" name="nidn_nip" id="nidn_nip" value="{{ old('nidn_nip', $dosen->nidn_nip) }}"
                               class="form-control @error('nidn_nip') is-invalid @enderror" maxlength="30" required>
                        @error('nidn_nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama_lengkap" id="nama_lengkap" value="{{ old('nama_lengkap', $dosen->nama_lengkap) }}"
                               class="form-control @error('nama_lengkap') is-invalid @enderror" maxlength="120" required>
                        @error('nama_lengkap') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="gelar_atau_jabatan" class="form-label fw-semibold">Pangkat / Golongan</label>
                        <input type="text" name="gelar_atau_jabatan" id="gelar_atau_jabatan"
                               value="{{ old('gelar_atau_jabatan', $dosen->gelar_atau_jabatan) }}"
                               class="form-control @error('gelar_atau_jabatan') is-invalid @enderror" maxlength="120">
                        @error('gelar_atau_jabatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="alias_pdf" class="form-label fw-semibold">Kata Kunci Pencocokan PDF</label>
                        <input type="text" name="alias_pdf" id="alias_pdf" value="{{ old('alias_pdf', $dosen->alias_pdf) }}"
                               class="form-control @error('alias_pdf') is-invalid @enderror" maxlength="120">
                        @error('alias_pdf') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $dosen->email) }}"
                               class="form-control @error('email') is-invalid @enderror" maxlength="150">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="no_hp" class="form-label fw-semibold">No. HP</label>
                        <input type="tel" name="no_hp" id="no_hp" value="{{ old('no_hp', $dosen->no_hp) }}"
                               class="form-control @error('no_hp') is-invalid @enderror" maxlength="20">
                        @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <hr class="my-2">
                        <h3 class="h6 fw-bold mb-1">Reset password (opsional)</h3>
                        <p class="small text-secondary mb-3">Biarkan kedua kolom kosong untuk mempertahankan password saat ini.</p>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label fw-semibold">Password baru</label>
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror" minlength="8">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password baru</label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               class="form-control" minlength="8">
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('admin.dosen.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </section>
@endsection
