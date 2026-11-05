@extends('layout.presensi')
@section('content')
<div class="section" id="user-section">
    <div id="user-detail">
        <div class="avatar">
            @if($karyawan->foto)
                <img src="{{ asset('storage/uploads/karyawan/' . $karyawan->foto) }}" alt="avatar"
                    class="imaged w64 rounded-circle"
                    style="width: 64px; height: 64px; object-fit: cover; display: block;">
            @else
                <img src="{{ asset('assets/img/sample/avatar/avatar1.jpg') }}" alt="avatar"
                    class="imaged w64 rounded-circle"
                    style="width: 64px; height: 64px; object-fit: cover; display: block;">
            @endif
        </div>
        <div id="user-info">
            <h2 id="user-name">{{ $karyawan->nama_lengkap }}</h2>
            <span id="user-role">{{ $karyawan->jabatan ?? '-' }}</span>
        </div>
    </div>
</div>

<div class="section" id="menu-section">
    <div class="card">
        <div class="card-body text-center">
            <div class="list-menu">
                <div class="item-menu text-center">
                    <div class="menu-icon">
                        <a href="" class="green" style="font-size: 40px;">
                            <ion-icon name="person-sharp"></ion-icon>
                        </a>
                    </div>
                    <div class="menu-name">
                        <span class="text-center">Profil</span>
                    </div>
                </div>
                <div class="item-menu text-center">
                    <div class="menu-icon">
                        <a href="{{ route('pengajuan.index') }}" class="danger" style="font-size: 40px;">
                            <ion-icon name="calendar-outline"></ion-icon>
                        </a>
                    </div>
                    <div class="menu-name">
                        <span class="text-center">Cuti</span>
                    </div>
                </div>
                <div class="item-menu text-center">
                    <div class="menu-icon">
                        <a href="{{ route('presensi.histori') }}" class="warning" style="font-size: 40px;">
                            <ion-icon name="document-text"></ion-icon>
                        </a>
                    </div>
                    <div class="menu-name">
                        <span class="text-center">Histori</span>
                    </div>
                </div>
                <div class="item-menu text-center">
                    <div class="menu-icon">
                        <a href="" class="orange" style="font-size: 40px;">
                            <ion-icon name="location"></ion-icon>
                        </a>
                    </div>
                    <div class="menu-name">
                        Lokasi
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="section mt-2" id="presence-section">
    <div class="todaypresence">
        <div class="row">
            <div class="col-6">
                <div class="card gradasigreen">
                    <div class="card-body">
                        <div class="presencecontent">
                            <div class="iconpresence">
                                <ion-icon name="camera"></ion-icon>
                            </div>
                            <div class="presencedetail">
                                <h4 class="presencetitle">Masuk</h4>
                                <span>{{ $presensiHariIni && $presensiHariIni->jam_in ? \Carbon\Carbon::parse($presensiHariIni->jam_in)->format('H:i') : 'Belum' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card gradasired">
                    <div class="card-body">
                        <div class="presencecontent">
                            <div class="iconpresence">
                                <ion-icon name="camera"></ion-icon>
                            </div>
                            <div class="presencedetail">
                                <h4 class="presencetitle">Pulang</h4>
                                <span>{{ $presensiHariIni && $presensiHariIni->jam_out ? \Carbon\Carbon::parse($presensiHariIni->jam_out)->format('H:i') : 'Belum' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="rekappresence">
        <div id="chartdiv"></div>
        <div class="row mt-2">
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="presencecontent">
                            <div class="iconpresence primary">
                                <ion-icon name="log-in"></ion-icon>
                            </div>
                            <div class="presencedetail">
                                <h4 class="rekappresencetitle">Hadir</h4>
                                <span class="rekappresencedetail">{{ $rekapHadir }} Hari</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="presencecontent">
                            <div class="iconpresence green">
                                <ion-icon name="document-text"></ion-icon>
                            </div>
                            <div class="presencedetail">
                                <h4 class="rekappresencetitle">Izin</h4>
                                <span class="rekappresencedetail">0 Hari</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row mt-1">
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="presencecontent">
                            <div class="iconpresence warning">
                                <ion-icon name="sad"></ion-icon>
                            </div>
                            <div class="presencedetail">
                                <h4 class="rekappresencetitle">Sakit</h4>
                                <span class="rekappresencedetail">0 Hari</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="presencecontent">
                            <div class="iconpresence danger">
                                <ion-icon name="alarm"></ion-icon>
                            </div>
                            <div class="presencedetail">
                                <h4 class="rekappresencetitle">Terlambat</h4>
                                <span class="rekappresencedetail">{{ $rekapTerlambat }} Hari</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="presencetab mt-2">
        <div class="tab-pane fade show active" id="pilled" role="tabpanel">
            <ul class="nav nav-tabs style1" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="tab" href="#home" role="tab">
                        Bulan Ini
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#profile" role="tab">
                        Leaderboard
                    </a>
                </li>
            </ul>
        </div>
        <div class="tab-content mt-2" style="margin-bottom:100px;">
            <div class="tab-pane fade show active" id="home" role="tabpanel">
                @if($rekapHadir > 0)
                    <ul class="listview image-listview">
                        @php
                            // Query presensi bulan ini untuk ditampilkan di list
                            $presensiList = \App\Models\Presensi::where('nik', $karyawan->nik)
                                ->whereMonth('tgl_presensi', \Carbon\Carbon::today()->month)
                                ->whereYear('tgl_presensi', \Carbon\Carbon::today()->year)
                                ->orderBy('tgl_presensi', 'desc')
                                ->get();
                        @endphp
                        @foreach($presensiList as $item)
                        <li>
                            <div class="item">
                                <div class="icon-box {{ $item->jam_in && \Carbon\Carbon::parse($item->jam_in)->gt(\Carbon\Carbon::parse('08:30:00')) ? 'bg-danger' : 'bg-primary' }}">
                                    <ion-icon name="{{ $item->jam_in && \Carbon\Carbon::parse($item->jam_in)->gt(\Carbon\Carbon::parse('08:30:00')) ? 'alarm-outline' : 'checkmark-done-outline' }}" role="img" class="md hydrated"></ion-icon>
                                </div>
                                <div class="in">
                                    <div>
                                        {{ \Carbon\Carbon::parse($item->tgl_presensi)->translatedFormat('l, d M Y') }}
                                        <br>
                                        <small class="text-muted">
                                            Masuk: {{ $item->jam_in ? \Carbon\Carbon::parse($item->jam_in)->format('H:i') : '-' }}
                                            |
                                            Pulang: {{ $item->jam_out ? \Carbon\Carbon::parse($item->jam_out)->format('H:i') : '-' }}
                                        </small>
                                    </div>
                                    @if($item->jam_in && \Carbon\Carbon::parse($item->jam_in)->gt(\Carbon\Carbon::parse('08:30:00')))
                                        <span class="badge badge-danger">Terlambat</span>
                                    @else
                                        <span class="badge badge-success">Hadir</span>
                                    @endif
                                </div>
                            </div>
                        </li>
                        @endforeach
                    </ul>
                @else
                    <div class="text-center mt-3 mb-3">
                        <ion-icon name="calendar-outline" style="font-size: 48px; color: #ccc;"></ion-icon>
                        <p class="text-muted mt-1">Belum ada data presensi bulan ini.</p>
                    </div>
                @endif
            </div>
            <div class="tab-pane fade" id="profile" role="tabpanel">
                <div class="text-center mt-3 mb-3">
                    <ion-icon name="trophy-outline" style="font-size: 48px; color: #ccc;"></ion-icon>
                    <p class="text-muted mt-1">Fitur leaderboard akan segera hadir.</p>
                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
    // Update chart amCharts dengan data REAL dari database
    am4core.ready(function() {
        am4core.useTheme(am4themes_animated);

        var chart = am4core.create("chartdiv", am4charts.PieChart3D);
        chart.hiddenState.properties.opacity = 0;
        chart.legend = new am4charts.Legend();

        chart.data = [
            { country: "Hadir", litres: {{ $rekapHadir }} },
            { country: "Sakit", litres: 0 },
            { country: "Izin", litres: 0 },
            { country: "Terlambat", litres: {{ $rekapTerlambat }} },
        ];

        var series = chart.series.push(new am4charts.PieSeries3D());
        series.dataFields.value = "litres";
        series.dataFields.category = "country";
        series.alignLabels = false;
        series.labels.template.text = "{value.percent.formatNumber('#.0')}%";
        series.labels.template.radius = am4core.percent(-40);
        series.labels.template.fill = am4core.color("white");
        series.colors.list = [
            am4core.color("#1171ba"),
            am4core.color("#fca903"),
            am4core.color("#37db63"),
            am4core.color("#ba113b"),
        ];
    });
</script>
@endpush
@endsection