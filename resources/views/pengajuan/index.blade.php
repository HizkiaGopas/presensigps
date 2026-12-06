@extends('layout.presensi')
@section('title', 'Pengajuan Izin & Sakit - E-Presensi GPS')

@section('header')
<div class="appHeader text-light">
    <div class="left"></div>
    <div class="pageTitle">Pengajuan Izin &amp; Sakit</div>
    <div class="right"></div>
</div>
@endsection

@section('content')
<div id="pengajuan-section">
    {{-- Header Halaman & Satu Tombol Utama Buat Baru --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-0 fw-bold" style="font-size: 20px; color: #0f172a;">Pengajuan Izin &amp; Sakit</h1>
            <p class="text-muted mb-0" style="font-size: 13px;">Kelola riwayat pengajuan izin, sakit, dan cuti Anda.</p>
        </div>
        <a href="{{ route('pengajuan.create') }}" class="btn btn-primary ux-btn-touch px-3"
           style="font-size: 13px; min-height: 42px;">
            <ion-icon name="add-outline"></ion-icon> Buat Baru
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-4" role="alert" style="font-size: 13px; border-radius: 12px;">
            <ion-icon name="checkmark-circle-outline" style="vertical-align: -2px;"></ion-icon>
            {{ session('success') }}
        </div>
    @endif

    {{-- Daftar Riwayat Pengajuan (2 Kolom di Desktop) --}}
    @if($pengajuan->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 ux-grid ux-grid-md-2">
            @foreach($pengajuan as $item)
                @php
                    $jenis = strtolower($item->jenis);
                    $kategoriBadge = match ($jenis) {
                        'sakit' => 'ux-badge-sakit',
                        'cuti' => 'ux-badge-cuti',
                        default => 'ux-badge-izin',
                    };
                @endphp
                <div class="ux-card p-4 flex flex-col justify-between">
                    <div>
                        {{-- Baris 1: Badge Kategori & Badge Status Persetujuan --}}
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="ux-badge {{ $kategoriBadge }}">
                                {{ strtoupper($item->jenis) }}
                            </span>

                            @if($item->isDisetujui())
                                <span class="ux-badge ux-badge-disetujui">
                                    <ion-icon name="checkmark-circle-outline"></ion-icon> Disetujui
                                </span>
                            @elseif($item->isDitolak())
                                <span class="ux-badge ux-badge-ditolak">
                                    <ion-icon name="close-circle-outline"></ion-icon> Ditolak
                                </span>
                            @else
                                <span class="ux-badge ux-badge-menunggu">
                                    <ion-icon name="time-outline"></ion-icon> Menunggu
                                </span>
                            @endif
                        </div>

                        {{-- Baris 2: Tanggal Pengajuan & Durasi Hari --}}
                        <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-2"
                             style="border-bottom: 1px solid #f1f5f9;">
                            <div class="fw-bold" style="font-size: 14px; color: #0f172a;">
                                <ion-icon name="calendar-outline" style="vertical-align: -2px; color: #1d4ed8;"></ion-icon>
                                {{ \Carbon\Carbon::parse($item->tgl_mulai)->locale('id')->translatedFormat('d M Y') }}
                                @if($item->tgl_mulai != $item->tgl_selesai)
                                    &mdash; {{ \Carbon\Carbon::parse($item->tgl_selesai)->locale('id')->translatedFormat('d M Y') }}
                                @endif
                            </div>
                            <span class="fw-semibold px-2 py-1"
                                  style="font-size: 11px; background: #f1f5f9; color: #334155; border-radius: 8px; flex-shrink: 0;">
                                {{ $item->jumlah_hari }} hari
                            </span>
                        </div>

                        {{-- Baris 3: Keterangan / Alasan --}}
                        <p class="mb-0" style="font-size: 13px; line-height: 1.5; color: #475569;">
                            {{ $item->keterangan }}
                        </p>
                    </div>

                    <div>
                        {{-- Lampiran Dokumen jika ada --}}
                        @if($item->lampiran)
                            <div class="mt-3 pt-2" style="border-top: 1px solid #f8fafc;">
                                <a href="{{ asset('storage/' . $item->lampiran) }}" target="_blank"
                                   class="btn btn-outline-primary btn-sm" style="font-size: 12px; border-radius: 8px; padding: 4px 10px;">
                                    <ion-icon name="attach-outline" style="vertical-align: -2px;"></ion-icon> Lihat Lampiran
                                </a>
                            </div>
                        @endif

                        {{-- Alasan Penolakan jika ditolak --}}
                        @if($item->isDitolak() && $item->alasan_tolak)
                            <div class="alert alert-danger mt-3 mb-0" style="font-size: 12px; padding: 8px 10px; border-radius: 8px;">
                                <strong>Alasan Penolakan:</strong> {{ $item->alasan_tolak }}
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="ux-card p-5 text-center">
            <ion-icon name="document-text-outline" style="font-size: 48px; color: #cbd5e1;"></ion-icon>
            <p class="text-muted mt-2 mb-3" style="font-size: 13px;">
                Belum ada pengajuan izin, sakit, atau cuti.
            </p>
            <a href="{{ route('pengajuan.create') }}" class="btn btn-primary btn-sm ux-btn-touch px-4">
                <ion-icon name="add-outline"></ion-icon> Ajukan Sekarang
            </a>
        </div>
    @endif

    {{-- Pagination jika ada --}}
    @if($pengajuan->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $pengajuan->links() }}
        </div>
    @endif
</div>
@endsection
