@extends('layout.admin')

@section('title', 'Pratinjau Import Jadwal')
@section('heading', 'Pratinjau Import Jadwal Kuliah')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <a href="{{ route('admin.jadwal.import') }}" class="small text-decoration-none">&larr; Unggah ulang file lain</a>
            <h2 class="h4 fw-bold mt-2 mb-1">Pratinjau Hasil Pembacaan {{ $formatSumber ?? 'Jadwal' }}</h2>
            <p class="text-secondary mb-0">
                Terbaca <strong>{{ $meta['jumlah_terbaca'] }}</strong> sesi mata kuliah reguler dari
                <strong>{{ $meta['jumlah_halaman'] }}</strong> {{ ($formatSumber ?? 'PDF') === 'Excel' ? 'sheet' : 'halaman' }}.
                @if ($meta['minggu_ke'])
                    &middot; <span class="badge text-bg-primary">Minggu ke-{{ $meta['minggu_ke'] }}</span>
                @endif
                @if ($meta['tahun_akademik'])
                    &middot; <span class="badge text-bg-light border">TA {{ $meta['tahun_akademik'] }}</span>
                @endif
            </p>
        </div>
        <button type="button" id="btn-toggle-semua" class="btn btn-outline-secondary btn-sm">Pilih / Batal Semua</button>
    </div>

    @if (! empty($warnings))
        <div class="alert alert-warning mb-4">
            <div class="fw-bold mb-1">Catatan Pembacaan File:</div>
            <ul class="mb-0 small">
                @foreach ($warnings as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (empty($items))
        <div class="card admin-stat-card">
            <div class="card-body p-5 text-center">
                <h3 class="h5 fw-bold mb-2">Tidak ada sesi mata kuliah reguler yang terbaca otomatis</h3>
                <p class="text-secondary mb-4">Pastikan file Excel (.xlsx/.xls) atau PDF berasal dari template mapping Informatika dengan teks dapat diseleksi (bukan hasil scan gambar).</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ route('admin.jadwal.import') }}" class="btn btn-primary">Coba Unggah Ulang</a>
                    <a href="{{ route('admin.jadwal.create') }}" class="btn btn-outline-secondary">Tambah Manual</a>
                </div>
            </div>
        </div>
    @else
        <form action="{{ route('admin.jadwal.import.store') }}" method="POST">
            @csrf
            <input type="hidden" name="sumber_file" value="{{ $sumberFile }}">

            <div class="card admin-stat-card mb-4">
                <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-end gap-3">
                    <div>
                        <label for="minggu_ke" class="form-label small fw-semibold mb-1">Minggu ke-</label>
                        <input type="number" name="minggu_ke" id="minggu_ke" value="{{ old('minggu_ke', $meta['minggu_ke']) }}"
                               class="form-control" min="1" max="53" style="width: 110px;">
                    </div>
                    <div>
                        <label for="tahun_akademik" class="form-label small fw-semibold mb-1">Tahun Akademik</label>
                        <input type="text" name="tahun_akademik" id="tahun_akademik"
                               value="{{ old('tahun_akademik', $meta['tahun_akademik']) }}"
                               class="form-control" placeholder="2026/2027" style="width: 140px;">
                    </div>
                    <div class="form-check ms-md-2 pb-2">
                        <input class="form-check-input" type="checkbox" name="replace_existing" id="replace_existing" value="1">
                        <label class="form-check-label small fw-semibold" for="replace_existing">
                            Ganti jadwal lama pada Minggu &amp; Cohort yang sama (cegah bentrok revisi)
                        </label>
                    </div>
                </div>
            </div>

            <div class="card admin-stat-card mb-4">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 40px;">Pilih</th>
                                <th style="width: 135px;">Tanggal</th>
                                <th style="width: 120px;">Cohort</th>
                                <th style="width: 85px;">Kelas</th>
                                <th style="width: 105px;">Mulai</th>
                                <th style="width: 105px;">Selesai</th>
                                <th style="width: 75px;">Pert.</th>
                                <th>Mata Kuliah</th>
                                <th>Dosen Pengampu (Sumber)</th>
                                <th class="pe-3" style="min-width: 220px;">Hubungkan Akun Dosen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $idx => $item)
                                <tr>
                                    <td class="ps-3 text-center">
                                        <input type="checkbox" class="form-check-input js-row-check"
                                               name="rows[{{ $idx }}][include]" value="1" checked>
                                    </td>
                                    <td>
                                        <input type="date" name="rows[{{ $idx }}][tanggal]"
                                               value="{{ $item['tanggal'] }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <select name="rows[{{ $idx }}][cohort]" class="form-select form-select-sm" required>
                                            @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $c)
                                                <option value="{{ $c }}" {{ $item['cohort'] === $c ? 'selected' : '' }}>{{ $c }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="rows[{{ $idx }}][kelas]" class="form-select form-select-sm">
                                            <option value="">Gab.</option>
                                            @foreach (\App\Models\JadwalKuliah::DAFTAR_KELAS as $k)
                                                <option value="{{ $k }}" {{ ($item['kelas'] ?? '') === $k ? 'selected' : '' }}>{{ $k }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="time" name="rows[{{ $idx }}][jam_mulai]"
                                               value="{{ substr($item['jam_mulai'], 0, 5) }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <input type="time" name="rows[{{ $idx }}][jam_selesai]"
                                               value="{{ substr($item['jam_selesai'], 0, 5) }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <input type="number" name="rows[{{ $idx }}][pertemuan_ke]"
                                               value="{{ $item['pertemuan_ke'] }}" class="form-control form-control-sm" min="1" max="50">
                                    </td>
                                    <td>
                                        <input type="text" name="rows[{{ $idx }}][mata_kuliah]"
                                               value="{{ $item['mata_kuliah'] }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <input type="text" name="rows[{{ $idx }}][dosen_pengampu]"
                                               value="{{ $item['dosen_pengampu'] }}" class="form-control form-control-sm">
                                    </td>
                                    <td class="pe-3">
                                        <select name="rows[{{ $idx }}][dosen_ids][]" class="form-select form-select-sm" multiple size="2">
                                            @foreach ($dosenList as $d)
                                                <option value="{{ $d->id }}"
                                                    {{ in_array($d->id, $item['dosen_ids'] ?? [], true) ? 'selected' : '' }}>
                                                    {{ $d->nama_lengkap }} ({{ $d->nidn_nip }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="form-text" style="font-size: 10px;">Ctrl+klik untuk memilih >1 dosen</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('admin.jadwal.import') }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary btn-lg">Terbitkan Jadwal Kuliah</button>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
<script>
    document.getElementById('btn-toggle-semua')?.addEventListener('click', function () {
        const boxes = document.querySelectorAll('.js-row-check');
        const semuaTerpilih = Array.from(boxes).every((b) => b.checked);
        boxes.forEach((b) => { b.checked = !semuaTerpilih; });
    });
</script>
@endpush
