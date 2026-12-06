<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f6fb">
    <title>Login Dosen - E-Presensi Informatika</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 12% 12%, rgba(13, 148, 136, .12), transparent 28rem),
                #f3f6fb;
        }
        .login-shell { min-height: 100vh; }
        .login-card {
            max-width: 440px;
            border: 1px solid #e5eaf2;
            border-radius: 1rem;
            box-shadow: 0 1.25rem 3.5rem rgba(31, 45, 61, .09);
        }
        .brand-mark {
            display: grid;
            width: 3rem;
            height: 3rem;
            place-items: center;
            border-radius: .85rem;
            color: #fff;
            background: #0f766e;
            font-size: 1.15rem;
            font-weight: 700;
        }
    </style>
</head>

<body>
    <main class="container login-shell d-flex align-items-center justify-content-center py-5">
        <section class="login-card card w-100 p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="brand-mark" aria-hidden="true">DS</div>
                <div>
                    <div class="fw-bold text-dark">E-Presensi Informatika</div>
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

                <button type="submit" class="btn btn-lg w-100 fw-semibold text-white" style="background: #0f766e;">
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
