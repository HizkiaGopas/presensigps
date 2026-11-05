@extends('layout.presensi')
@section('content')

<div class="section" id="histori-section">
    <div class="row" style="margin-top: 10px;">
        <div class="col-12">
            <div class="card">
                <div class="card-header" style="padding: 12px 16px;">
                    <h4 style="margin: 0; font-size: 16px; font-weight: 600;">
                        <ion-icon name="calendar-outline" style="vertical-align: middle; margin-right: 4px;"></ion-icon>
                        Riwayat Presensi
                    </h4>
                </div>
                <div class="card-body" style="padding: 12px 16px;">
                    {{-- Filter Bulan & Tahun --}}
                    <form method="GET" action="{{ route('presensi.histori') }}" id="form-filter-histori">
                        <div class="row">
                            <div class="col-5">
                                <div class="form-group">
                                    <label for="bulan" style="font-size: 13px; font-weight: 500;">Bulan</label>
                                    <select name="bulan" id="bulan" class="form-control" style="font-size: 13px;">
                                        @php
                                            $namaBulanList = [
                                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
                                                4 => 'April', 5 => 'Mei', 6 => 'Juni',
                                                7 => 'Juli', 8 => 'Agustus', 9 => 'September',
                                                10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                                            ];
                                        @endphp
                                        @foreach($namaBulanList as $key => $nama)
                                            <option value="{{ $key }}" {{ $bulan == $key ? 'selected' : '' }}>
                                                {{ $nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-group">
                                    <label for="tahun" style="font-size: 13px; font-weight: 500;">Tahun</label>
                                    <select name="tahun" id="tahun" class="form-control" style="font-size: 13px;">
                                        @for($y = date('Y'); $y >= date('Y') - 3; $y--)
                                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>
                                                {{ $y }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="form-group">
                                    <label style="font-size: 13px;">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-block" style="font-size: 13px; padding: 6px;">
                                        <ion-icon name="search-outline"></ion-icon> Cari
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Riwayat Presensi --}}
    <div class="row mt-1">
        <div class="col-12">
            @if($presensiList->count() > 0)
                <ul class="listview image-listview" style="margin-bottom: 100px;">
                    @foreach($presensiList as $index => $item)
                    <li>
                        <div class="item" style="padding: 10px 16px;">
                            <div class="icon-box
                                @if($item->jam_in && \Carbon\Carbon::parse($item->jam_in)->gt(\Carbon\Carbon::parse('08:30:00')))
                                    bg-danger
                                @else
                                    bg-primary
                                @endif
                            " style="width: 36px; height: 36px; font-size: 16px; min-width: 36px;">
                                <span style="font-weight: 700; font-size: 13px; color: white;">{{ $index + 1 }}</span>
                            </div>
                            <div class="in">
                                <div style="line-height: 1.4;">
                                    <strong style="font-size: 13px;">
                                        {{ \Carbon\Carbon::parse($item->tgl_presensi)->translatedFormat('l, d M Y') }}
                                    </strong>
                                    <br>
                                    <small class="text-muted" style="font-size: 12px;">
                                        <ion-icon name="log-in-outline" style="vertical-align: middle;"></ion-icon>
                                        {{ $item->jam_in ? \Carbon\Carbon::parse($item->jam_in)->format('H:i') : '-' }}
                                        &nbsp;&middot;&nbsp;
                                        <ion-icon name="log-out-outline" style="vertical-align: middle;"></ion-icon>
                                        {{ $item->jam_out ? \Carbon\Carbon::parse($item->jam_out)->format('H:i') : '-' }}
                                    </small>
                                </div>
                                @if($item->jam_in && \Carbon\Carbon::parse($item->jam_in)->gt(\Carbon\Carbon::parse('08:30:00')))
                                    <span class="badge badge-danger" style="font-size: 11px;">Terlambat</span>
                                @else
                                    <span class="badge badge-success" style="font-size: 11px;">Hadir</span>
                                @endif
                            </div>
                        </div>
                    </li>
                    @endforeach
                </ul>
            @else
                <div class="card mt-1" style="margin-bottom: 100px;">
                    <div class="card-body text-center" style="padding: 40px 20px;">
                        <ion-icon name="document-text-outline" style="font-size: 56px; color: #ccc;"></ion-icon>
                        <p class="text-muted mt-2" style="font-size: 14px;">
                            Tidak ada data presensi untuk
                            <strong>{{ $namaBulanList[$bulan] ?? '' }} {{ $tahun }}</strong>.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@endsection
