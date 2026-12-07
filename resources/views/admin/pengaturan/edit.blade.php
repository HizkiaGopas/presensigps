@extends('layout.admin')

@section('title', 'Pengaturan Lokasi Kampus')
@section('heading', 'Pengaturan Lokasi Kampus')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Lokasi &amp; Radius Kampus</h2>
            <p class="text-secondary mb-0">
                Koordinat dan radius ini digunakan untuk memvalidasi presensi mahasiswa di backend.
            </p>
        </div>
    </div>

    {{-- Peringatan jika konfigurasi belum diisi --}}
    @if (! $pengaturan || ! $pengaturan->sudahDikonfigurasi())
        <div class="alert alert-warning mb-4" role="alert">
            <strong>Perhatian:</strong> Koordinat kampus belum dikonfigurasi.
            Sistem saat ini menggunakan koordinat <em>placeholder</em> bawaan yang kemungkinan besar
            tidak sesuai dengan lokasi kampus Anda. Presensi mahasiswa berpotensi gagal atau
            diterima secara tidak tepat. Segera isi dan simpan koordinat di bawah.
        </div>
    @endif

    <div class="row g-4">
        {{-- Form pengaturan --}}
        <div class="col-12 col-lg-6">
            <section class="card admin-stat-card h-100">
                <div class="card-header bg-white pt-4 px-4 border-bottom-0">
                    <h3 class="h6 fw-bold mb-0">Koordinat &amp; Radius</h3>
                </div>
                <div class="card-body px-4 pb-4">
                    <form action="{{ route('admin.pengaturan.update') }}" method="POST" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="lat_kantor" class="form-label fw-semibold">
                                Latitude Kampus
                            </label>
                            <input
                                type="number"
                                name="lat_kantor"
                                id="lat_kantor"
                                value="{{ old('lat_kantor', $pengaturan?->lat_kantor) }}"
                                step="any"
                                class="form-control @error('lat_kantor') is-invalid @enderror"
                                placeholder="Contoh: -6.200000"
                                required
                            >
                            @error('lat_kantor')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <div class="form-text">Rentang valid: -90 hingga 90.</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="lng_kantor" class="form-label fw-semibold">
                                Longitude Kampus
                            </label>
                            <input
                                type="number"
                                name="lng_kantor"
                                id="lng_kantor"
                                value="{{ old('lng_kantor', $pengaturan?->lng_kantor) }}"
                                step="any"
                                class="form-control @error('lng_kantor') is-invalid @enderror"
                                placeholder="Contoh: 106.816666"
                                required
                            >
                            @error('lng_kantor')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <div class="form-text">Rentang valid: -180 hingga 180.</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="radius_maks" class="form-label fw-semibold">
                                Radius Maksimum (meter)
                            </label>
                            <input
                                type="number"
                                name="radius_maks"
                                id="radius_maks"
                                value="{{ old('radius_maks', $pengaturan?->radius_maks) }}"
                                min="1"
                                max="50000"
                                step="1"
                                class="form-control @error('radius_maks') is-invalid @enderror"
                                placeholder="Contoh: 100"
                                required
                            >
                            @error('radius_maks')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <div class="form-text">Jarak maksimum mahasiswa dari titik kampus agar presensi diterima.</div>
                            @enderror
                        </div>

                        <div class="mb-4 p-3 rounded-3 bg-light border">
                            <div class="form-check form-switch">
                                <input
                                    type="checkbox"
                                    name="wajib_qr"
                                    id="wajib_qr"
                                    value="1"
                                    class="form-check-input @error('wajib_qr') is-invalid @enderror"
                                    {{ old('wajib_qr', $pengaturan?->wajib_qr ?? true) ? 'checked' : '' }}
                                >
                                <label for="wajib_qr" class="form-check-label fw-semibold">
                                    Wajibkan QR Presensi Kelas
                                </label>
                                @error('wajib_qr')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text mt-2">
                                Jika aktif, mahasiswa harus memindai QR dinamis dari dosen atau memasukkan
                                kode 6 digit yang berlaku sebelum presensi dapat dikirim. Jika nonaktif,
                                presensi cukup memakai GPS dan foto selfie.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Simpan Pengaturan
                        </button>
                    </form>
                </div>
            </section>
        </div>

        {{-- Panduan cara mendapatkan koordinat --}}
        <div class="col-12 col-lg-6">
            <section class="card admin-stat-card h-100">
                <div class="card-header bg-white pt-4 px-4 border-bottom-0">
                    <h3 class="h6 fw-bold mb-0">Cara Mendapatkan Koordinat</h3>
                </div>
                <div class="card-body px-4 pb-4">
                    <ol class="ps-3 mb-4" style="line-height: 2">
                        <li>Buka <a href="https://maps.google.com" target="_blank" rel="noopener noreferrer">Google Maps</a>.</li>
                        <li>Cari dan navigasi ke lokasi kampus Anda.</li>
                        <li>Klik kanan tepat di titik gedung/kampus.</li>
                        <li>Pilih <strong>"What's here?"</strong> (atau "Apa yang ada di sini?").</li>
                        <li>Koordinat akan muncul di bagian bawah peta dalam format <code>latitude, longitude</code>.</li>
                    </ol>

                    @if ($pengaturan && $pengaturan->sudahDikonfigurasi())
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small fw-semibold mb-2 text-secondary">Konfigurasi saat ini:</div>
                            <table class="table table-sm table-borderless mb-0 small">
                                <tr>
                                    <td class="text-secondary ps-0" style="width: 120px">Latitude</td>
                                    <td class="fw-semibold">{{ $pengaturan->lat_kantor }}</td>
                                </tr>
                                <tr>
                                    <td class="text-secondary ps-0">Longitude</td>
                                    <td class="fw-semibold">{{ $pengaturan->lng_kantor }}</td>
                                </tr>
                                <tr>
                                    <td class="text-secondary ps-0">Radius</td>
                                    <td class="fw-semibold">{{ number_format($pengaturan->radius_maks, 0, ',', '.') }} meter</td>
                                </tr>
                                <tr>
                                    <td class="text-secondary ps-0">QR Presensi</td>
                                    <td class="fw-semibold">{{ $pengaturan->wajib_qr ? 'Wajib' : 'Opsional' }}</td>
                                </tr>
                            </table>
                            <a
                                href="https://www.google.com/maps?q={{ $pengaturan->lat_kantor }},{{ $pengaturan->lng_kantor }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-sm btn-outline-primary mt-2"
                            >
                                Lihat di Google Maps
                            </a>
                        </div>
                    @else
                        <p class="text-secondary small">Koordinat belum dikonfigurasi.</p>
                    @endif

                    <div class="alert alert-light border mt-3 mb-0 small">
                        <strong>Catatan keamanan:</strong> Validasi radius dilakukan di
                        <em>backend (server-side)</em> menggunakan formula Haversine.
                        Mahasiswa tidak dapat memanipulasi hasil validasi dari browser.
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection

