@extends('layout.admin')

@section('title', 'Import Jadwal PDF')
@section('heading', 'Import Jadwal Kuliah PDF')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.jadwal.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar jadwal</a>
        <h2 class="h4 fw-bold mt-2 mb-1">Import PDF Jadwal Mapping Mingguan</h2>
        <p class="text-secondary mb-0">Unggah PDF rencana jadwal mapping Informatika dari Staff Prodi untuk dipratinjau sebelum diterbitkan.</p>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <section class="card admin-stat-card">
                <div class="card-body p-4 p-md-5">
                    <form action="{{ route('admin.jadwal.import.preview') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <label for="file_pdf" class="form-label fw-semibold">File PDF Jadwal Mingguan <span class="text-danger">*</span></label>
                            <input
                                type="file"
                                name="file_pdf"
                                id="file_pdf"
                                accept=".pdf,application/pdf"
                                class="form-control @error('file_pdf') is-invalid @enderror"
                                required
                            >
                            @error('file_pdf')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <div class="form-text">Format PDF hasil ekspor Excel mapping mingguan (maksimal 10 MB).</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Baca &amp; Pratinjau Jadwal PDF
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-5">
            <section class="card admin-stat-card">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-2">Cara Kerja Parser PDF</h3>
                    <ul class="small text-secondary ps-3 mb-0" style="line-height: 1.8;">
                        <li>Membaca nomor minggu (<code>#MINGGU KE-X</code>), tahun akademik, dan tanggal harian.</li>
                        <li>Mendeteksi kolom <code>Cohort-4</code> s/d <code>Cohort-7</code> (termasuk <code>KELAS A–D</code>).</li>
                        <li>Otomatis menyaring <strong>blok mata kuliah reguler</strong> (mengabaikan <em>Ishoma</em>, <em>Pembersihan</em>, <em>Diskusi Umum</em>, dan <em>Persiapan Sempro</em>).</li>
                        <li>Mencocokkan teks dosen dengan akun Dosen terdaftar dan menghindari duplikasi halaman gabungan vs per-cohort.</li>
                        <li>Seluruh baris dapat Anda periksa dan ubah di layar pratinjau sebelum disimpan.</li>
                    </ul>
                </div>
            </section>
        </div>
    </div>
@endsection
