@extends('layout.presensi')
@section('title', 'Jadwal Kuliah - E-Presensi GPS')

@section('header')
<div class="appHeader text-light">
    <div class="left">
        <a href="{{ route('dashboard') }}" class="headerButton" aria-label="Kembali ke Beranda">
            <ion-icon name="chevron-back-outline"></ion-icon>
        </a>
    </div>
    <div class="pageTitle">Jadwal Kuliah</div>
    <div class="right"></div>
</div>
@endsection

@section('content')
<div>
    <div class="hidden md:flex items-center justify-between mb-5">
        <div>
            <h1 class="mb-1 fw-bold" style="font-size: 22px; color: #0f172a;">Jadwal Kuliah Prodi Informatika</h1>
            <p class="mb-0 text-muted" style="font-size: 13px;">
                Menampilkan jadwal untuk <strong>{{ $mahasiswa->labelAkademik() }}</strong> (NIM {{ $mahasiswa->nik }}).
            </p>
        </div>
        <span class="ux-shift-pill">
            <ion-icon name="school-outline"></ion-icon>
            {{ $mahasiswa->labelAkademik() }}
        </span>
    </div>

    @if (!$mahasiswa->cohort)
        <div class="alert alert-warning mb-4" role="alert" style="border-radius: 12px; font-size: 13px;">
            <ion-icon name="warning-outline" style="vertical-align: -2px;"></ion-icon>
            Angkatan (Cohort) Anda belum diatur oleh admin prodi. Silakan hubungi admin untuk menetapkan Cohort &amp; Kelas.
        </div>
    @endif

    <div class="ux-card p-4 mb-4">
        <form method="GET" action="{{ route('jadwal.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label for="minggu_ke" class="d-block mb-1 fw-semibold" style="font-size: 12px; color: #475569;">Minggu ke-</label>
                <select name="minggu_ke" id="minggu_ke" class="form-control" style="min-height: 44px; border-radius: 10px; font-size: 13px;">
                    <option value="">Minggu Aktif / Terbaru</option>
                    @foreach ($mingguTersedia as $m)
                        <option value="{{ $m }}" {{ ($filters['minggu_ke'] ?? '') == $m ? 'selected' : '' }}>
                            Minggu ke-{{ $m }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-5">
                <label for="tanggal" class="d-block mb-1 fw-semibold" style="font-size: 12px; color: #475569;">Atau Tanggal Spesifik</label>
                <input type="date" name="tanggal" id="tanggal" value="{{ $filters['tanggal'] ?? '' }}"
                       class="form-control" style="min-height: 44px; border-radius: 10px; font-size: 13px;">
            </div>
            <div class="sm:col-span-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary ux-btn-touch w-100" style="font-size: 13px;">
                    <ion-icon name="search-outline"></ion-icon> Tampilkan
                </button>
            </div>
        </form>
    </div>

    @forelse ($groupedByTanggal as $tanggalKey => $sesiList)
        @php
            $tanggalObj = \Carbon\Carbon::parse($tanggalKey);
            $isHariIni = $tanggalObj->isToday();
        @endphp
        <div class="mb-4">
            <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                <h2 class="mb-0 fw-bold" style="font-size: 15px; color: #0f172a;">
                    {{ $tanggalObj->locale('id')->translatedFormat('l, d F Y') }}
                </h2>
                @if ($isHariIni)
                    <span class="ux-badge ux-badge-disetujui">Hari Ini</span>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 ux-grid ux-grid-md-2">
                @foreach ($sesiList as $item)
                    @php
                        $jadwal = $item['jadwal'];
                        $presensi = $item['presensi'];
                    @endphp
                    <div class="ux-card p-4 flex flex-col justify-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="ux-shift-pill">
                                    <ion-icon name="time-outline"></ion-icon>
                                    {{ $jadwal->ringkasanJam() }} WIB
                                </span>

                                @if ($presensi)
                                    @if ($presensi->isTerlambat())
                                        <span class="ux-badge ux-badge-izin">Terlambat ({{ \Carbon\Carbon::parse($presensi->jam_in)->format('H:i') }})</span>
                                    @else
                                        <span class="ux-badge ux-badge-disetujui">Hadir ({{ \Carbon\Carbon::parse($presensi->jam_in)->format('H:i') }})</span>
                                    @endif
                                @elseif ($item['bisa_presensi'])
                                    <span class="ux-badge ux-badge-disetujui">Sedang Buka</span>
                                @elseif ($item['status_waktu'] === 'belum_buka')
                                    <span class="ux-badge ux-badge-menunggu">Akan Datang</span>
                                @else
                                    <span class="ux-badge ux-badge-ditolak">Belum Presensi</span>
                                @endif
                            </div>

                            <div class="fw-bold mt-2" style="font-size: 15px; color: #0f172a;">
                                @if ($jadwal->pertemuan_ke)
                                    <span class="text-primary">Pert. {{ $jadwal->pertemuan_ke }} &middot;</span>
                                @endif
                                {{ $jadwal->mata_kuliah }}
                            </div>

                            <div class="text-muted mt-1" style="font-size: 12px;">
                                <ion-icon name="person-outline" style="vertical-align: -2px;"></ion-icon>
                                {{ $jadwal->daftarNamaDosen() }}
                            </div>
                        </div>

                        @if ($item['bisa_presensi'])
                            <div class="mt-3 pt-2" style="border-top: 1px solid #f1f5f9;">
                                <a href="{{ route('presensi.index', ['jadwal_id' => $jadwal->id]) }}"
                                   class="btn btn-primary btn-sm ux-btn-touch w-100" style="font-size: 13px;">
                                    <ion-icon name="camera-outline"></ion-icon> Presensi Sesi Ini
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="ux-card p-5 text-center">
            <ion-icon name="calendar-outline" style="font-size: 48px; color: #cbd5e1;"></ion-icon>
            <p class="text-muted mt-2 mb-0" style="font-size: 13px;">
                Belum ada jadwal kuliah yang dipublikasikan untuk kriteria tersebut.
            </p>
        </div>
    @endforelse
</div>
@endsection
