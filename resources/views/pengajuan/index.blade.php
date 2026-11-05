@extends('layout.presensi')

@section('content')
<div class="section" id="pengajuan-section" style="padding-bottom: 90px;">
    {{-- Header & Tombol Tambah --}}
    <div class="row" style="margin-top: 15px;">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 style="margin: 0; font-size: 17px; font-weight: 600;">
                    <ion-icon name="document-text-outline" style="vertical-align: middle; margin-right: 4px;"></ion-icon>
                    Pengajuan Izin & Sakit
                </h4>
                <a href="{{ route('pengajuan.create') }}" class="btn btn-primary btn-sm" style="font-size: 12px; border-radius: 8px;">
                    <ion-icon name="add-outline" style="vertical-align: middle;"></ion-icon> Buat Baru
                </a>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mt-1" role="alert" style="font-size: 13px; border-radius: 8px;">
            {{ session('success') }}
        </div>
    @endif

    {{-- Daftar Riwayat Pengajuan --}}
    <div class="row mt-1">
        <div class="col-12">
            @forelse($pengajuan as $item)
                <div class="card mb-2" style="border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.04);">
                    <div class="card-body" style="padding: 14px 16px;">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="badge 
                                    @if($item->jenis == 'sakit') bg-danger 
                                    @elseif($item->jenis == 'cuti') bg-info text-white
                                    @else bg-warning text-dark 
                                    @endif" 
                                    style="font-size: 11px; text-transform: uppercase;">
                                    {{ $item->jenis }}
                                </span>
                                <span class="text-muted ml-1" style="font-size: 12px;">
                                    ({{ $item->jumlah_hari }} hari)
                                </span>
                            </div>
                            <div>
                                @if($item->isDisetujui())
                                    <span class="badge bg-success" style="font-size: 11px;">Disetujui</span>
                                @elseif($item->isDitolak())
                                    <span class="badge bg-danger" style="font-size: 11px;">Ditolak</span>
                                @else
                                    <span class="badge bg-secondary" style="font-size: 11px;">{{ ucfirst($item->status) }}</span>
                                @endif
                            </div>
                        </div>

                        <div style="font-size: 13px; font-weight: 600; color: #2e3a59;">
                            <ion-icon name="calendar-outline" style="vertical-align: middle;"></ion-icon>
                            {{ \Carbon\Carbon::parse($item->tgl_mulai)->translatedFormat('d M Y') }}
                            @if($item->tgl_mulai != $item->tgl_selesai)
                                &mdash; {{ \Carbon\Carbon::parse($item->tgl_selesai)->translatedFormat('d M Y') }}
                            @endif
                        </div>

                        <p class="text-secondary mt-1 mb-2" style="font-size: 12px; line-height: 1.4;">
                            {{ $item->keterangan }}
                        </p>

                        @if($item->lampiran)
                            <div class="mb-2">
                                <a href="{{ asset('storage/' . $item->lampiran) }}" target="_blank" class="btn btn-outline-primary btn-sm" style="font-size: 11px; padding: 3px 8px;">
                                    <ion-icon name="attach-outline" style="vertical-align: middle;"></ion-icon> Lihat Lampiran
                                </a>
                            </div>
                        @endif

                        @if($item->isDitolak() && $item->alasan_tolak)
                            <div class="alert alert-danger mb-0" style="font-size: 12px; padding: 6px 10px; border-radius: 6px;">
                                <strong>Alasan Penolakan:</strong> {{ $item->alasan_tolak }}
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card mt-2" style="border-radius: 10px;">
                    <div class="card-body text-center" style="padding: 40px 20px;">
                        <ion-icon name="document-text-outline" style="font-size: 52px; color: #ccc;"></ion-icon>
                        <p class="text-muted mt-2" style="font-size: 14px;">Belum ada pengajuan izin, sakit, atau cuti.</p>
                        <a href="{{ route('pengajuan.create') }}" class="btn btn-primary btn-sm mt-1">
                            Ajukan Sekarang
                        </a>
                    </div>
                </div>
            @endforelse

            {{-- Pagination jika ada --}}
            @if($pengajuan->hasPages())
                <div class="mt-2">
                    {{ $pengajuan->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
