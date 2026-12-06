@php
    $selectedDosenIds = old('dosen_ids', $jadwal ? $jadwal->dosen->pluck('id')->all() : []);
@endphp

<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="tanggal" class="form-label fw-semibold">Tanggal Kuliah <span class="text-danger">*</span></label>
        <input type="date" name="tanggal" id="tanggal"
               value="{{ old('tanggal', $jadwal?->tanggal?->format('Y-m-d')) }}"
               class="form-control @error('tanggal') is-invalid @enderror" required>
        @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="cohort" class="form-label fw-semibold">Angkatan (Cohort) <span class="text-danger">*</span></label>
        <select name="cohort" id="cohort" class="form-select @error('cohort') is-invalid @enderror" required>
            <option value="">-- Pilih Cohort --</option>
            @foreach (\App\Models\JadwalKuliah::DAFTAR_COHORT as $c)
                <option value="{{ $c }}" {{ old('cohort', $jadwal?->cohort) === $c ? 'selected' : '' }}>{{ $c }}</option>
            @endforeach
        </select>
        @error('cohort') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="kelas" class="form-label fw-semibold">Kelas</label>
        <select name="kelas" id="kelas" class="form-select @error('kelas') is-invalid @enderror">
            <option value="">Gabungan (Tanpa Kelas)</option>
            @foreach (\App\Models\JadwalKuliah::DAFTAR_KELAS as $k)
                <option value="{{ $k }}" {{ old('kelas', $jadwal?->kelas) === $k ? 'selected' : '' }}>Kelas {{ $k }}</option>
            @endforeach
        </select>
        @error('kelas') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="jam_mulai" class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
        <input type="time" name="jam_mulai" id="jam_mulai"
               value="{{ old('jam_mulai', $jadwal ? substr((string) $jadwal->jam_mulai, 0, 5) : '') }}"
               class="form-control @error('jam_mulai') is-invalid @enderror" required>
        @error('jam_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="jam_selesai" class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
        <input type="time" name="jam_selesai" id="jam_selesai"
               value="{{ old('jam_selesai', $jadwal ? substr((string) $jadwal->jam_selesai, 0, 5) : '') }}"
               class="form-control @error('jam_selesai') is-invalid @enderror" required>
        @error('jam_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="minggu_ke" class="form-label fw-semibold">Minggu ke-</label>
        <input type="number" name="minggu_ke" id="minggu_ke"
               value="{{ old('minggu_ke', $jadwal?->minggu_ke) }}"
               class="form-control @error('minggu_ke') is-invalid @enderror" min="1" max="53">
        @error('minggu_ke') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="pertemuan_ke" class="form-label fw-semibold">Pertemuan ke-</label>
        <input type="number" name="pertemuan_ke" id="pertemuan_ke"
               value="{{ old('pertemuan_ke', $jadwal?->pertemuan_ke) }}"
               class="form-control @error('pertemuan_ke') is-invalid @enderror" min="1" max="50">
        @error('pertemuan_ke') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-8">
        <label for="mata_kuliah" class="form-label fw-semibold">Nama Mata Kuliah <span class="text-danger">*</span></label>
        <input type="text" name="mata_kuliah" id="mata_kuliah"
               value="{{ old('mata_kuliah', $jadwal?->mata_kuliah) }}"
               class="form-control @error('mata_kuliah') is-invalid @enderror" maxlength="200" required>
        @error('mata_kuliah') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="tahun_akademik" class="form-label fw-semibold">Tahun Akademik</label>
        <input type="text" name="tahun_akademik" id="tahun_akademik"
               value="{{ old('tahun_akademik', $jadwal?->tahun_akademik) }}"
               placeholder="2026/2027"
               class="form-control @error('tahun_akademik') is-invalid @enderror" maxlength="20">
        @error('tahun_akademik') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="dosen_pengampu" class="form-label fw-semibold">Teks Dosen Pengampu (Tampilan)</label>
        <input type="text" name="dosen_pengampu" id="dosen_pengampu"
               value="{{ old('dosen_pengampu', $jadwal?->dosen_pengampu) }}"
               placeholder="Contoh: Penata III/d Dr. Ir. Aulia Khamas"
               class="form-control @error('dosen_pengampu') is-invalid @enderror" maxlength="200">
        @error('dosen_pengampu') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="buka_sebelum_menit" class="form-label fw-semibold">Buka Sebelum (Menit)</label>
        <input type="number" name="buka_sebelum_menit" id="buka_sebelum_menit"
               value="{{ old('buka_sebelum_menit', $jadwal?->buka_sebelum_menit ?? 15) }}"
               class="form-control" min="0" max="120">
    </div>

    <div class="col-12 col-md-3">
        <label for="toleransi_terlambat_menit" class="form-label fw-semibold">Toleransi Terlambat (Menit)</label>
        <input type="number" name="toleransi_terlambat_menit" id="toleransi_terlambat_menit"
               value="{{ old('toleransi_terlambat_menit', $jadwal?->toleransi_terlambat_menit ?? 15) }}"
               class="form-control" min="0" max="120">
    </div>

    <div class="col-12">
        <label for="dosen_ids" class="form-label fw-semibold">Hubungkan ke Akun Dosen (Monitoring)</label>
        <select name="dosen_ids[]" id="dosen_ids" class="form-select" multiple size="4">
            @foreach ($dosenList as $d)
                <option value="{{ $d->id }}" {{ in_array($d->id, $selectedDosenIds, true) ? 'selected' : '' }}>
                    {{ $d->labelNama() }} ({{ $d->nidn_nip }})
                </option>
            @endforeach
        </select>
        <div class="form-text">Tahan tombol Ctrl (Windows) / Cmd (Mac) untuk memilih lebih dari satu dosen (team-teaching).</div>
    </div>
</div>
