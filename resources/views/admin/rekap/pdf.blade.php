<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Presensi - {{ \Carbon\Carbon::create($tahun, $bulan)->translatedFormat('F Y') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; margin: 0; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #206bc4; padding-bottom: 10px; margin-bottom: 15px; }
        .header h1 { font-size: 18px; margin: 0 0 5px 0; color: #206bc4; }
        .header p { margin: 0; font-size: 12px; color: #666; }
        .meta-table { width: 100%; margin-bottom: 15px; font-size: 11px; }
        .meta-table td { padding: 3px 0; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .data-table th, .data-table td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        .data-table th { background-color: #f5f7fb; font-weight: bold; color: #172b4d; }
        .text-center { text-align: center; }
        .footer-notes { font-size: 9px; color: #777; border-top: 1px solid #eee; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>E-PRESENSI PRODI INFORMATIKA</h1>
        <p>Rekapitulasi Presensi Bulanan &mdash; Periode: {{ \Carbon\Carbon::create($tahun, $bulan)->translatedFormat('F Y') }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 22%;"><strong>Total Mahasiswa:</strong> {{ $rekap->count() }}</td>
            <td style="width: 26%;"><strong>Total Hadir Sesi:</strong> {{ $totalHadir }}</td>
            <td style="width: 24%;"><strong>Terlambat:</strong> {{ $totalTerlambat }}</td>
            <td style="width: 28%; text-align: right;"><strong>Dicetak:</strong> {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 15%;">NIM</th>
                <th style="width: 26%;">Nama Mahasiswa</th>
                <th style="width: 18%;">Angkatan / Kelas</th>
                <th style="width: 9%;" class="text-center">Sesi</th>
                <th style="width: 9%;" class="text-center">Hadir</th>
                <th style="width: 9%;" class="text-center">Telat</th>
                <th style="width: 9%;" class="text-center">Alpa</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekap as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->nik }}</td>
                    <td><strong>{{ $item->nama_lengkap }}</strong></td>
                    <td>{{ $item->label_akademik ?: '—' }}</td>
                    <td class="text-center">{{ $item->total_sesi ?? 0 }}</td>
                    <td class="text-center">{{ $item->jumlah_hadir }}</td>
                    <td class="text-center">{{ $item->jumlah_terlambat > 0 ? $item->jumlah_terlambat : '—' }}</td>
                    <td class="text-center">{{ $item->jumlah_tidak_hadir ?? 0 }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">Tidak ada data mahasiswa.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-notes">
        <p><strong>Catatan:</strong> Keterlambatan dihitung bila melewati toleransi 15 menit dari jam mulai sesi kuliah (atau pukul {{ $batasTerlambat }} WIB untuk data non-sesi).</p>
    </div>
</body>
</html>
