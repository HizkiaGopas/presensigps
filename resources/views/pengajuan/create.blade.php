@extends('layout.presensi')

@section('content')
<div class="section" id="pengajuan-create-section" style="padding-bottom: 90px;">
    {{-- Header --}}
    <div class="row" style="margin-top: 15px;">
        <div class="col-12">
            <div class="d-flex align-items-center mb-2">
                <a href="{{ route('pengajuan.index') }}" class="btn btn-outline-secondary btn-sm mr-2" style="font-size: 13px; border-radius: 8px;">
                    <ion-icon name="arrow-back-outline" style="vertical-align: middle;"></ion-icon> Kembali
                </a>
                <h4 style="margin: 0; font-size: 17px; font-weight: 600;">Form Pengajuan</h4>
            </div>
        </div>
    </div>

    {{-- Alert Error Global --}}
    @if ($errors->any())
        <div class="alert alert-danger mt-1" role="alert" style="font-size: 13px; border-radius: 8px;">
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row mt-1">
        <div class="col-12">
            <div class="card" style="border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.04);">
                <div class="card-body" style="padding: 16px;">
                    <form action="{{ route('pengajuan.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="form-group mb-3">
                            <label for="jenis" style="font-size: 13px; font-weight: 600;">Jenis Pengajuan <span class="text-danger">*</span></label>
                            <select name="jenis" id="jenis" class="form-control @error('jenis') is-invalid @enderror" required style="font-size: 14px; border-radius: 6px;">
                                <option value="">-- Pilih Jenis --</option>
                                <option value="izin" {{ old('jenis') == 'izin' ? 'selected' : '' }}>Izin</option>
                                <option value="sakit" {{ old('jenis') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                                <option value="cuti" {{ old('jenis') == 'cuti' ? 'selected' : '' }}>Cuti</option>
                            </select>
                            @error('jenis')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-6">
                                <div class="form-group mb-3">
                                    <label for="tgl_mulai" style="font-size: 13px; font-weight: 600;">Tanggal Mulai <span class="text-danger">*</span></label>
                                    <input type="date" name="tgl_mulai" id="tgl_mulai" class="form-control @error('tgl_mulai') is-invalid @enderror" value="{{ old('tgl_mulai', date('Y-m-d')) }}" required style="font-size: 13px; border-radius: 6px;">
                                    @error('tgl_mulai')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group mb-3">
                                    <label for="tgl_selesai" style="font-size: 13px; font-weight: 600;">Tanggal Selesai <span class="text-danger">*</span></label>
                                    <input type="date" name="tgl_selesai" id="tgl_selesai" class="form-control @error('tgl_selesai') is-invalid @enderror" value="{{ old('tgl_selesai', date('Y-m-d')) }}" required style="font-size: 13px; border-radius: 6px;">
                                    @error('tgl_selesai')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="keterangan" style="font-size: 13px; font-weight: 600;">Keterangan / Alasan <span class="text-danger">*</span></label>
                            <textarea name="keterangan" id="keterangan" rows="3" class="form-control @error('keterangan') is-invalid @enderror" placeholder="Tuliskan keterangan detail pengajuan..." required style="font-size: 13px; border-radius: 6px;">{{ old('keterangan') }}</textarea>
                            @error('keterangan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-4">
                            <label for="lampiran" style="font-size: 13px; font-weight: 600;">
                                Lampiran Dokumen <small class="text-muted">(Opsional, misal: surat dokter)</small>
                            </label>
                            <input type="file" name="lampiran" id="lampiran" class="form-control @error('lampiran') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf" style="font-size: 13px; border-radius: 6px;">
                            <small class="text-muted d-block mt-1">Format: JPG, PNG, atau PDF (maksimal 2MB).</small>
                            @error('lampiran')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-block" style="font-size: 14px; padding: 10px; border-radius: 8px; font-weight: 600;">
                            <ion-icon name="paper-plane-outline" style="vertical-align: middle;"></ion-icon> Kirim Pengajuan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
