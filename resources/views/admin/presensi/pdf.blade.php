<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Presensi Harian - {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #206bc4;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0 0 5px 0;
            color: #206bc4;
        }
        .header p {
            margin: 0;
            font-size: 12px;
            color: #666;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 15px;
            font-size: 11px;
        }
        .meta-table td {
            padding: 3px 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .data-table th, .data-table td {
            border: 1px solid #ddd;
            padding: 6px 8px;
            text-align: left;
        }
        .data-table th {
            background-color: #f5f7fb;
            font-weight: bold;
            color: #172b4d;
        }
        .text-center {
            text-align: center;
        }
        .status-hadir {
            color: #2fb344;
            font-weight: bold;
        }
        .status-belum {
            color: #d63939;
        }
        .footer-notes {
            font-size: 9px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>E-PRESENSI GPS & SELFIE</h1>
        <p>Laporan Monitoring Presensi Harian &mdash; {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 25%;"><strong>Total Karyawan:</strong> {{ $totalKaryawan }} orang</td>
            <td style="width: 25%;"><strong>Hadir:</strong> {{ $jumlahHadir }} orang</td>
            <td style="width: 25%;"><strong>Belum Hadir:</strong> {{ $jumlahBelumHadir }} orang</td>
            <td style="width: 25%; text-align: right;"><strong>Dicetak pada:</strong> {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 20%;">NIK</th>
                <th style="width: 30%;">Nama Karyawan</th>
                <th style="width: 15%;">Jabatan</th>
                <th style="width: 10%;" class="text-center">Masuk</th>
                <th style="width: 10%;" class="text-center">Pulang</th>
                <th style="width: 10%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($karyawan as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->nik }}</td>
                    <td><strong>{{ $item->nama_lengkap }}</strong></td>
                    <td>{{ $item->jabatan ?: '—' }}</td>
                    <td class="text-center">{{ $item->jam_in ? \Carbon\Carbon::parse($item->jam_in)->format('H:i') : '—' }}</td>
                    <td class="text-center">{{ $item->jam_out ? \Carbon\Carbon::parse($item->jam_out)->format('H:i') : '—' }}</td>
                    <td class="text-center">
                        @if($item->jam_in)
                            <span class="status-hadir">Hadir</span>
                        @else
                            <span class="status-belum">Belum Hadir</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px;">Tidak ada data karyawan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-notes">
        <p>Laporan ini dihasilkan secara otomatis oleh Sistem E-Presensi GPS & Selfie.</p>
    </div>
</body>
</html>
