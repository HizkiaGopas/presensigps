@extends('layout.presensi')
@section('title', 'Form Pengajuan - E-Presensi GPS')

@section('header')
<div class="appHeader text-light">
    <div class="left">
        <a href="{{ route('pengajuan.index') }}" class="headerButton" aria-label="Kembali ke Daftar Pengajuan">
            <ion-icon name="chevron-back-outline"></ion-icon>
        </a>
    </div>
    <div class="pageTitle">Form Pengajuan</div>
    <div class="right"></div>
</div>
@endsection

@section('content')
<div id="pengajuan-create-section" class="mx-auto" style="max-width: 680px;">
    {{-- Header Desktop --}}
    <div class="hidden md:flex items-center justify-between mb-4">
        <div>
            <a href="{{ route('pengajuan.index') }}" class="text-muted small fw-semibold d-inline-block mb-1" style="text-decoration: none;">
                &larr; Kembali ke Daftar Pengajuan
            </a>
            <h1 class="mb-0 fw-bold" style="font-size: 20px; color: #0f172a;">Form Pengajuan Izin &amp; Sakit</h1>
        </div>
    </div>

    {{-- Alert Error Global --}}
    @if ($errors->any())
        <div class="alert alert-danger mb-3" role="alert" style="font-size: 13px; border-radius: 12px;">
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ux-card p-4">
        <form action="{{ route('pengajuan.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-group mb-3">
                <label for="jenis" class="fw-semibold mb-1" style="font-size: 13px; color: #1e293b;">
                    Jenis Pengajuan <span class="text-danger">*</span>
                </label>
                <select name="jenis" id="jenis" class="form-control @error('jenis') is-invalid @enderror" required
                        style="font-size: 14px; border-radius: 10px; min-height: 44px;">
                    <option value="">-- Pilih Jenis Pengajuan --</option>
                    <option value="izin" {{ old('jenis') == 'izin' ? 'selected' : '' }}>Izin</option>
                    <option value="sakit" {{ old('jenis') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                    <option value="cuti" {{ old('jenis') == 'cuti' ? 'selected' : '' }}>Cuti</option>
                </select>
                @error('jenis')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                <div>
                    <label for="tgl_mulai" class="fw-semibold mb-1 d-block" style="font-size: 13px; color: #1e293b;">
                        Tanggal Mulai <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="tgl_mulai" id="tgl_mulai"
                           class="form-control @error('tgl_mulai') is-invalid @enderror"
                           value="{{ old('tgl_mulai', date('Y-m-d')) }}" required
                           style="font-size: 13px; border-radius: 10px; min-height: 44px;">
                    @error('tgl_mulai')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div>
                    <label for="tgl_selesai" class="fw-semibold mb-1 d-block" style="font-size: 13px; color: #1e293b;">
                        Tanggal Selesai <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="tgl_selesai" id="tgl_selesai"
                           class="form-control @error('tgl_selesai') is-invalid @enderror"
                           value="{{ old('tgl_selesai', date('Y-m-d')) }}" required
                           style="font-size: 13px; border-radius: 10px; min-height: 44px;">
                    @error('tgl_selesai')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-group mb-3">
                <label for="keterangan" class="fw-semibold mb-1" style="font-size: 13px; color: #1e293b;">
                    Keterangan / Alasan <span class="text-danger">*</span>
                </label>
                <textarea name="keterangan" id="keterangan" rows="3"
                          class="form-control @error('keterangan') is-invalid @enderror"
                          placeholder="Tuliskan keterangan detail pengajuan..." required
                          style="font-size: 13px; border-radius: 10px;">{{ old('keterangan') }}</textarea>
                @error('keterangan')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group mb-4">
                <label for="lampiran" class="fw-semibold mb-1" style="font-size: 13px; color: #1e293b;">
                    Lampiran Dokumen <small class="text-muted">(Opsional, misal: surat dokter)</small>
                </label>
                <input type="file" name="lampiran" id="lampiran"
                       class="form-control @error('lampiran') is-invalid @enderror"
                       accept=".jpg,.jpeg,.png,.pdf"
                       style="font-size: 13px; border-radius: 10px; padding: 8px;">
                <small class="text-muted d-block mt-1">Format: JPG, PNG, atau PDF (maksimal 2MB).</small>
                @error('lampiran')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary btn-block ux-btn-touch w-100" style="font-size: 14px;">
                <ion-icon name="paper-plane-outline"></ion-icon> Kirim Pengajuan
            </button>
        </form>
    </div>
</div>
@endsection
