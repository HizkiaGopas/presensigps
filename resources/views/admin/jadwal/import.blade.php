@extends('layout.admin')

@section('title', 'Import Jadwal PDF / Excel')
@section('heading', 'Import Jadwal Kuliah (PDF / Excel)')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.jadwal.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar jadwal</a>
        <h2 class="h4 fw-bold mt-2 mb-1">Import PDF atau Excel Jadwal Mapping Mingguan</h2>
        <p class="text-secondary mb-0">Unggah file rencana jadwal mapping Informatika (.pdf, .xlsx, atau .xls) dari Staff Prodi untuk dipratinjau sebelum diterbitkan.</p>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <section class="card admin-stat-card">
                <div class="card-body p-4 p-md-5">
                    <form action="{{ route('admin.jadwal.import.preview') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <label for="file_jadwal" class="form-label fw-semibold">File Jadwal Mingguan (PDF / Excel) <span class="text-danger">*</span></label>
                            <input
                                type="file"
                                name="file_jadwal"
                                id="file_jadwal"
                                accept=".pdf,.xlsx,.xls,application/pdf,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                                class="form-control @if ($errors->has('file_jadwal') || $errors->has('file_pdf')) is-invalid @endif"
                                required
                            >
                            @if ($errors->has('file_jadwal') || $errors->has('file_pdf'))
                                <div class="invalid-feedback">{{ $errors->first('file_jadwal') ?: $errors->first('file_pdf') }}</div>
                            @else
                                <div class="form-text">Mendukung file PDF hasil ekspor Excel maupun file Excel asli (.xlsx / .xls), maksimal 10 MB.</div>
                            @endif
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Baca &amp; Pratinjau Jadwal
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-5">
            <section class="card admin-stat-card">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-2">Cara Kerja Parser PDF &amp; Excel</h3>
                    <ul class="small text-secondary ps-3 mb-0" style="line-height: 1.8;">
                        <li>Membaca file <strong>.xlsx/.xls asli</strong> (termasuk sel gabungan/<em>merged cells</em>) maupun <strong>.pdf ekspor Excel</strong>.</li>
                        <li>Mendeteksi nomor minggu (<code>#MINGGU KE-X</code>), tahun akademik, dan tanggal harian lintas halaman/sheet.</li>
                        <li>Mendeteksi kolom <code>Cohort-4</code> s/d <code>Cohort-7</code> beserta urutan kelas (<code>KELAS A–D</code>) secara dinamis.</li>
                        <li>Otomatis menyaring <strong>blok mata kuliah reguler</strong> (mengabaikan <em>Ishoma</em>, <em>Pembersihan</em>, <em>Diskusi Umum</em>, dan <em>Persiapan Sempro</em>).</li>
                        <li>Mencocokkan teks dosen dengan akun Dosen terdaftar dan melakukan deduplikasi cerdas antar-sheet.</li>
                        <li>Seluruh baris dapat Anda periksa dan ubah di layar pratinjau sebelum disimpan.</li>
                    </ul>
                </div>
            </section>
        </div>
    </div>
@endsection
