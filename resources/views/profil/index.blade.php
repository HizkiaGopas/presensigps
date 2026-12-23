@extends('layout.presensi')
@section('title', 'Profil Saya - E-Presensi GPS')
@section('heading', 'Profil Saya')

@section('content')
<div>
    <div class="hidden md:flex items-center justify-between mb-5">
        <div>
            <h1 class="mb-1 fw-bold" style="font-size: 22px; color: #0f172a;">Profil Saya</h1>
            <p class="mb-0 text-muted" style="font-size: 13px;">
                Informasi akun akademik, ringkasan kehadiran, dan pengaturan sesi Anda.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 ux-grid ux-grid-lg-12">
        <div class="lg:col-span-7 ux-lg-span-7 flex flex-col gap-4">
            <div class="ux-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <x-avatar-3x4 :src="$karyawan->foto ? asset('storage/uploads/karyawan/' . $karyawan->foto) : null" :nama="$karyawan->nama_lengkap" variant="profile" />
                    <div class="min-w-0 flex-1">
                        <h2 class="mb-0 fw-bold" style="font-size: 18px; color: #0f172a;">{{ $karyawan->nama_lengkap }}</h2>
                        <div class="text-muted mt-1" style="font-size: 13px;">{{ $karyawan->labelAkademik() }}</div>
                        <span class="ux-badge ux-badge-izin mt-2" style="background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE;">NIM: {{ $karyawan->nik }}</span>
                    </div>
                </div>
            </div>

            <div class="ux-card p-4">
                <h3 class="mb-3 fw-bold" style="font-size: 14px; color: #1e293b;">Informasi Akademik</h3>
                <div class="d-flex justify-content-between py-2" style="border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                    <span class="text-muted">NIM</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->nik }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                    <span class="text-muted">Angkatan (Cohort)</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->cohort ?? '-' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                    <span class="text-muted">Kelas</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->kelas ? 'Kelas '.$karyawan->kelas : 'Gabungan / Belum Diatur' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="font-size: 13px;">
                    <span class="text-muted">Nomor HP</span>
                    <span class="fw-semibold" style="color: #0f172a;">{{ $karyawan->no_hp ?? '-' }}</span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 ux-lg-span-5 flex flex-col gap-4">
            <div class="ux-card p-4">
                <h3 class="mb-3 fw-bold" style="font-size: 14px; color: #1e293b;">Ringkasan {{ $namaBulan }}</h3>
                <div class="grid grid-cols-2 gap-3 ux-grid-2-fixed">
                    <div class="ux-mini-stat">
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">TOTAL HADIR</div>
                        <div class="fw-bold mt-1" style="font-size: 18px; color: #1d4ed8;">{{ $rekapHadir }} Sesi</div>
                    </div>
                    <div class="ux-mini-stat">
                        <div class="text-muted" style="font-size: 11px; font-weight: 600;">TERLAMBAT</div>
                        <div class="fw-bold mt-1" style="font-size: 18px; color: #b91c1c;">{{ $rekapTerlambat }} Sesi</div>
                    </div>
                </div>
            </div>

            <div class="ux-card p-4">
                <h3 class="mb-3 fw-bold" style="font-size: 14px; color: #1e293b;">Aksi Cepat</h3>
                <a href="{{ route('jadwal.index') }}"
                   class="btn btn-outline-primary btn-block ux-btn-touch w-100 mb-2" style="font-size: 14px;">
                    <ion-icon name="book-outline"></ion-icon> Lihat Jadwal Kuliah
                </a>
                <a href="{{ route('presensi.histori') }}"
                   class="btn btn-outline-primary btn-block ux-btn-touch w-100 mb-2" style="font-size: 14px;">
                    <ion-icon name="calendar-outline"></ion-icon> Lihat Riwayat Presensi
                </a>
                <a href="{{ route('pengajuan.index') }}"
                   class="btn btn-outline-secondary btn-block ux-btn-touch w-100 mb-3" style="font-size: 14px;">
                    <ion-icon name="document-text-outline"></ion-icon> Pengajuan Izin
                </a>

                <form action="{{ route('logout') }}" method="POST" id="form-logout-mahasiswa">
                    @csrf
                    <button type="button" id="btn-trigger-logout" class="btn btn-danger btn-block ux-btn-touch w-100" style="font-size: 14px; background-color: #B91C1C; border-color: #B91C1C;">
                        <ion-icon name="log-out-outline"></ion-icon> Keluar dari Akun
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="pt-confirm-backdrop" id="modal-konfirmasi-logout" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi-logout">
    <div class="pt-confirm-dialog">
        <h3 id="judul-konfirmasi-logout" class="mb-2 fw-bold" style="font-size: 16px; color: #111827;">Konfirmasi Keluar</h3>
        <p class="mb-4 text-muted" style="font-size: 13px; line-height: 1.5;">
            Apakah Anda yakin ingin keluar dari akun E-Presensi GPS? Anda perlu masuk kembali untuk melakukan presensi.
        </p>
        <div class="d-flex gap-2 justify-content-end">
            <button type="button" id="btn-batal-logout" class="btn btn-light border px-3" style="border-radius: 10px; font-size: 13px; font-weight: 600;">Batal</button>
            <button type="button" id="btn-ya-logout" class="btn btn-danger px-3" style="border-radius: 10px; font-size: 13px; font-weight: 600; background-color: #B91C1C; border-color: #B91C1C;">Ya, Keluar</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        var triggerBtn = document.getElementById('btn-trigger-logout');
        var modal = document.getElementById('modal-konfirmasi-logout');
        var batalBtn = document.getElementById('btn-batal-logout');
        var yaBtn = document.getElementById('btn-ya-logout');
        var form = document.getElementById('form-logout-mahasiswa');

        function tutupModal() {
            if (modal) modal.classList.remove('is-open');
        }

        if (triggerBtn && modal) {
            triggerBtn.addEventListener('click', function () {
                modal.classList.add('is-open');
            });
        }
        if (batalBtn) {
            batalBtn.addEventListener('click', tutupModal);
        }
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) tutupModal();
            });
        }
        if (yaBtn && form) {
            yaBtn.addEventListener('click', function () {
                form.submit();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') tutupModal();
        });
    })();
</script>
@endpush
@endsection
