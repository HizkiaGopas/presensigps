@extends('layout.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Ringkasan Presensi</h2>
            <p class="text-secondary mb-0">Statistik karyawan untuk {{ $hariIni->format('d/m/Y') }}.</p>
        </div>
        <span class="badge rounded-pill text-bg-light border px-3 py-2">Data hari ini</span>
    </div>

    <div class="row g-3 g-xl-4">
        <div class="col-12 col-md-4">
            <section class="admin-stat-card card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <span class="text-secondary fw-semibold">Total karyawan</span>
                        <span class="admin-stat-icon bg-primary-subtle text-primary" aria-hidden="true">KR</span>
                    </div>
                    <div class="display-6 fw-bold">{{ number_format($jumlahKaryawan, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-2">Karyawan terdaftar</div>
                </div>
            </section>
        </div>

        <div class="col-12 col-md-4">
            <section class="admin-stat-card card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <span class="text-secondary fw-semibold">Sudah hadir</span>
                        <span class="admin-stat-icon bg-success-subtle text-success" aria-hidden="true">H</span>
                    </div>
                    <div class="display-6 fw-bold">{{ number_format($jumlahHadir, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-2">Memiliki catatan jam masuk hari ini</div>
                </div>
            </section>
        </div>

        <div class="col-12 col-md-4">
            <section class="admin-stat-card card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <span class="text-secondary fw-semibold">Terlambat</span>
                        <span class="admin-stat-icon bg-warning-subtle text-warning-emphasis" aria-hidden="true">T</span>
                    </div>
                    <div class="display-6 fw-bold">{{ number_format($jumlahTerlambat, 0, ',', '.') }}</div>
                    <div class="small text-secondary mt-2">Jam masuk setelah pukul 08:30</div>
                </div>
            </section>
        </div>
    </div>

    <section class="card admin-stat-card mt-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 p-4">
            <div>
                <h3 class="h6 fw-bold mb-1">Status dashboard</h3>
                <p class="small text-secondary mb-0">Ringkasan diperbarui berdasarkan catatan presensi di database.</p>
            </div>
            <span class="small text-secondary">Batas terlambat: <strong>08:30</strong></span>
        </div>
    </section>
@endsection
