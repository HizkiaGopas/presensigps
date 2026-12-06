@extends('layout.presensi')
@section('title', 'Riwayat Presensi - E-Presensi GPS')

@section('header')
<div class="appHeader text-light">
    <div class="left"></div>
    <div class="pageTitle">Riwayat Presensi</div>
    <div class="right"></div>
</div>
@endsection

@section('content')
@php
    $namaBulanList = \App\Models\Presensi::daftarBulan();
@endphp

<div id="histori-section">
    <div class="hidden md:flex items-center justify-between mb-5">
        <div>
            <h1 class="mb-1 fw-bold" style="font-size: 22px; color: #0f172a;">Riwayat Presensi Kuliah</h1>
            <p class="mb-0 text-muted" style="font-size: 13px;">
                Lihat catatan presensi sesi mata kuliah Anda berdasarkan bulan dan tahun.
            </p>
        </div>
        <span class="ux-shift-pill">
            <ion-icon name="calendar-outline"></ion-icon>
            {{ $namaBulanList[$bulan] ?? '' }} {{ $tahun }}
        </span>
    </div>

    <div class="ux-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="mb-0 fw-bold" style="font-size: 14px; color: #0f172a;">
                <ion-icon name="funnel-outline" style="vertical-align: -2px; color: #1d4ed8;"></ion-icon>
                Filter Periode
            </h2>
            <span class="text-muted md:hidden" style="font-size: 12px;">
                {{ $namaBulanList[$bulan] ?? '' }} {{ $tahun }}
            </span>
        </div>

        <form method="GET" action="{{ route('presensi.histori') }}" id="form-filter-histori">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label for="bulan" class="d-block mb-1 fw-semibold" style="font-size: 12px; color: #475569;">Bulan</label>
                    <select name="bulan" id="bulan" class="form-control" style="min-height: 44px; border-radius: 10px; font-size: 13px;">
                        @foreach($namaBulanList as $key => $nama)
                            <option value="{{ $key }}" {{ $bulan == $key ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="tahun" class="d-block mb-1 fw-semibold" style="font-size: 12px; color: #475569;">Tahun</label>
                    <select name="tahun" id="tahun" class="form-control" style="min-height: 44px; border-radius: 10px; font-size: 13px;">
                        @for($y = date('Y'); $y >= date('Y') - 3; $y--)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <button type="submit" class="btn btn-primary btn-block ux-btn-touch w-100" style="font-size: 13px;">
                        <ion-icon name="search-outline"></ion-icon> Cari
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="d-flex align-items-center justify-content-between mb-3 px-1">
        <span class="fw-bold" style="font-size: 14px; color: #1e293b;">Daftar Kehadiran</span>
        <span class="text-muted" style="font-size: 12px;">Total: <strong>{{ $presensiList->count() }}</strong> sesi</span>
    </div>

    @if($presensiList->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 ux-grid ux-grid-md-2">
            @foreach($presensiList as $index => $item)
                @php
                    $terlambat = $item->isTerlambat();
                @endphp
                <div class="ux-card p-3">
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 min-w-0 flex-1">
                            <div class="d-flex align-items-center justify-content-center text-white fw-bold {{ $terlambat ? 'bg-danger' : 'bg-primary' }}"
                                 style="width: 40px; height: 40px; min-width: 40px; border-radius: 10px; font-size: 13px;">
                                {{ $index + 1 }}
                            </div>
                            <div class="min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 14px; color: #0f172a;">
                                    {{ $item->jadwalKuliah->mata_kuliah ?? 'Presensi Harian' }}
                                </div>
                                <div class="text-muted" style="font-size: 12px;">
                                    {{ \Carbon\Carbon::parse($item->tgl_presensi)->locale('id')->translatedFormat('l, d M Y') }}
                                </div>
                                <div class="text-muted mt-1" style="font-size: 12px;">
                                    <ion-icon name="time-outline" style="vertical-align: -2px; color: #16a34a;"></ion-icon>
                                    Presensi: <strong>{{ $item->jam_in ? \Carbon\Carbon::parse($item->jam_in)->format('H:i') : '-' }} WIB</strong>
                                    @if($item->jadwalKuliah)
                                        &middot; ({{ $item->jadwalKuliah->ringkasanJam() }})
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($terlambat)
                            <span class="ux-badge ux-badge-ditolak flex-shrink-0">Terlambat</span>
                        @else
                            <span class="ux-badge ux-badge-disetujui flex-shrink-0">Hadir</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="ux-card p-5 text-center">
            <ion-icon name="document-text-outline" style="font-size: 48px; color: #cbd5e1;"></ion-icon>
            <p class="text-muted mt-2 mb-0" style="font-size: 13px;">
                Tidak ada data presensi untuk periode
                <strong>{{ $namaBulanList[$bulan] ?? '' }} {{ $tahun }}</strong>.
            </p>
        </div>
    @endif
</div>
@endsection
