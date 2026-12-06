<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir - {{ $jadwal->mata_kuliah }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; margin: 0; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #0f766e; padding-bottom: 10px; margin-bottom: 15px; }
        .header h1 { font-size: 17px; margin: 0 0 4px 0; color: #0f766e; }
        .header p { margin: 0; font-size: 11px; color: #555; }
        .meta { width: 100%; margin-bottom: 12px; font-size: 11px; }
        .meta td { padding: 2px 0; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .data-table th, .data-table td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        .data-table th { background-color: #f0fdfa; font-weight: bold; }
        .text-center { text-align: center; }
        .footer { font-size: 9px; color: #777; border-top: 1px solid #eee; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>DAFTAR HADIR PERKULIAHAN PRODI INFORMATIKA</h1>
        <p>{{ $jadwal->mata_kuliah }} ({{ $jadwal->labelKelasLengkap() }})</p>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Tanggal:</strong> {{ $jadwal->tanggal->translatedFormat('l, d F Y') }}</td>
            <td><strong>Jam:</strong> {{ $jadwal->ringkasanJam() }} WIB</td>
            <td><strong>Dosen:</strong> {{ $jadwal->daftarNamaDosen() }}</td>
        </tr>
        <tr>
            <td><strong>Total Mahasiswa:</strong> {{ $summary['total_mahasiswa'] }}</td>
            <td><strong>Hadir:</strong> {{ $summary['total_hadir'] }} (Terlambat: {{ $summary['terlambat'] }})</td>
            <td><strong>Izin:</strong> {{ $summary['izin_sakit'] }} &middot; <strong>Belum Hadir:</strong> {{ $summary['belum_hadir'] }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 6%;">No</th>
                <th style="width: 20%;">NIM</th>
                <th style="width: 34%;">Nama Mahasiswa</th>
                <th class="text-center" style="width: 15%;">Jam Presensi</th>
                <th style="width: 25%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                @php
                    $m = $row['mahasiswa'];
                    $p = $row['presensi'];
                    $statusTeks = match ($row['status']) {
                        'hadir' => 'Hadir Tepat Waktu',
                        'terlambat' => "Terlambat (+{$row['terlambat_menit']} menit)",
                        'izin', 'sakit', 'cuti' => ucfirst($row['status']),
                        default => 'Belum Hadir',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $m->nik }}</td>
                    <td><strong>{{ $m->nama_lengkap }}</strong></td>
                    <td class="text-center">{{ $p && $p->jam_in ? \Carbon\Carbon::parse($p->jam_in)->format('H:i') : '—' }}</td>
                    <td>{{ $statusTeks }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Belum ada mahasiswa di kelas ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak dari Portal Dosen E-Presensi Informatika pada {{ now()->translatedFormat('d F Y H:i') }}.
    </div>
</body>
</html>
