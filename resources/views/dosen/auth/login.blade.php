<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2557">
    <title>Login Dosen - E-Presensi Informatika</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/portal-theme.css') }}">
    <style>
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 12% 12%, rgba(15, 37, 87, .12), transparent 28rem),
                #F4F6FA;
        }
        .login-shell { min-height: 100vh; }
        .login-card {
            max-width: 440px;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            box-shadow: 0 1.25rem 3.5rem rgba(15, 37, 87, .09);
        }
        .brand-mark {
            display: inline-flex;
            width: 3.25rem;
            height: 3.25rem;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: linear-gradient(135deg, #0F2557 0%, #1E3A8A 100%);
            padding: 6px;
            flex-shrink: 0;
        }
    </style>
</head>

<body>
    <main class="container login-shell d-flex align-items-center justify-content-center py-5">
        <section class="login-card card w-100 p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="brand-mark">
                    <img src="{{ asset('assets/img/logo_unhan.png') }}" alt="Logo UNHAN RI"
                         style="width: 100%; height: 100%; object-fit: contain;"
                         onerror="this.style.display='none';">
                </div>
                <div>
                    <div class="fw-bold" style="color: #0F2557;">E-Presensi GPS</div>
                    <div class="small text-secondary">Portal Pemantauan Dosen</div>
                </div>
            </div>

            <h1 class="h3 fw-bold mb-2">Masuk Portal Dosen</h1>
            <p class="text-secondary mb-4">Gunakan NIDN atau NIP serta password akun dosen Anda.</p>

            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif

            <form action="{{ route('dosen.login.proses') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="nidn_nip" class="form-label fw-semibold">NIDN / NIP</label>
                    <input
                        type="text"
                        name="nidn_nip"
                        id="nidn_nip"
                        class="form-control form-control-lg @error('nidn_nip') is-invalid @enderror"
                        value="{{ old('nidn_nip') }}"
                        placeholder="Masukkan NIDN / NIP"
                        autocomplete="username"
                        required
                        autofocus
                    >
                    @error('nidn_nip')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control form-control-lg @error('password') is-invalid @enderror"
                        autocomplete="current-password"
                        required
                    >
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                    <label class="form-check-label text-secondary" for="remember">Ingat saya di perangkat ini</label>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                    Masuk Portal Dosen
                </button>
            </form>

            <p class="small text-secondary text-center mt-4 mb-0">
                <a href="{{ url('/') }}" class="text-decoration-none">Login Mahasiswa</a> &middot;
                <a href="{{ route('admin.login') }}" class="text-decoration-none">Panel Admin</a>
            </p>
        </section>
    </main>
</body>

</html>
