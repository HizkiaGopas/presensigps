<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Presensi - {{ \Carbon\Carbon::create($tahun, $bulan)->translatedFormat('F Y') }}</title>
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
        .text-end {
            text-align: right;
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
        <p>Laporan Rekapitulasi Presensi Bulanan &mdash; Periode: {{ \Carbon\Carbon::create($tahun, $bulan)->translatedFormat('F Y') }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 20%;"><strong>Total Karyawan:</strong> {{ $rekap->count() }} orang</td>
            <td style="width: 25%;"><strong>Total Presensi Hadir:</strong> {{ $totalHadir }} hari</td>
            <td style="width: 25%;"><strong>Total Keterlambatan:</strong> {{ $totalTerlambat }} kali</td>
            <td style="width: 30%; text-align: right;"><strong>Dicetak pada:</strong> {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 20%;">NIK</th>
                <th style="width: 35%;">Nama Karyawan</th>
                <th style="width: 20%;">Jabatan</th>
                <th style="width: 10%;" class="text-center">Hadir</th>
                <th style="width: 10%;" class="text-center">Terlambat</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekap as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->nik }}</td>
                    <td><strong>{{ $item->nama_lengkap }}</strong></td>
                    <td>{{ $item->jabatan ?: '—' }}</td>
                    <td class="text-center">{{ $item->jumlah_hadir }} hari</td>
                    <td class="text-center">{{ $item->jumlah_terlambat > 0 ? $item->jumlah_terlambat . ' kali' : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 20px;">Tidak ada data karyawan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-notes">
        <p><strong>Catatan:</strong></p>
        <p>1. Kolom Hadir menghitung jumlah hari presensi dengan jam masuk tercatat pada bulan berjalan.</p>
        <p>2. Kolom Terlambat menghitung kehadiran dengan jam masuk setelah pukul {{ $batasTerlambat }} WIB.</p>
        <p>3. Jumlah "Tidak Hadir" tidak dicantumkan karena sistem tidak memiliki jadwal shift atau kalender hari kerja.</p>
    </div>
</body>
</html>
