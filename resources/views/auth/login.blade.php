<!doctype html>
<html lang="id">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#1e3a8a">
    <title>Masuk Mahasiswa - E-Presensi GPS</title>
    <meta name="description" content="Aplikasi Presensi Berbasis GPS dan Foto Selfie">
    <link rel="icon" type="image/png" href="{{asset('assets/img/favicon.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" sizes="180x180" href="{{asset('assets/img/icon/192x192.png') }}">
    <link rel="stylesheet" href="{{asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{asset('assets/css/mobile-ux.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            corePlugins: {
                preflight: false
            }
        };
    </script>
    <link rel="manifest" href="{{asset('assets/manifest.json') }}">
</head>

<body class="bg-slate-100">

    <!-- loader -->
    <div id="loader">
        <div class="spinner-border text-primary" role="status"></div>
    </div>
    <!-- * loader -->

    <div class="w-full min-h-screen bg-slate-100 flex flex-col justify-center px-4 py-8">
        <main id="appCapsule" class="w-full max-w-md mx-auto">
            <div class="login-form w-100" style="max-width: 100%; margin: 0 auto;">
                <div class="text-center mb-4">
                    <img src="{{ asset('assets/img/sample/photo/vector4.png') }}" alt="Ilustrasi E-Presensi"
                         class="form-image mx-auto" style="max-width: 180px;">
                </div>

                <div class="text-center mb-4">
                    <h1 class="fw-bold mb-1" style="font-size: 24px; color: #0f172a;">E-Presensi Prodi Informatika</h1>
                    <p class="text-muted mb-0" style="font-size: 13px;">
                        Silakan masuk menggunakan NIM dan kata sandi Anda
                    </p>
                </div>

                <div class="ux-card p-4 shadow-sm">
                    @if (session('success'))
                        <div class="alert alert-success mb-3" role="alert" style="font-size: 13px; border-radius: 10px;">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger mb-3" role="alert" style="font-size: 13px; border-radius: 10px;">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="/proseslogin" method="POST">
                        @csrf
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label fw-semibold" for="nik" style="font-size: 12px; color: #334155;">NIM</label>
                                <input type="text" name="nik" class="form-control" id="nik"
                                       value="{{ old('nik') }}" placeholder="Masukkan NIM Anda" required autofocus>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label fw-semibold" for="password" style="font-size: 12px; color: #334155;">Kata Sandi</label>
                                <input type="password" name="password" class="form-control" id="password"
                                       placeholder="Masukkan kata sandi" required>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block ux-btn-touch w-100 mt-3" style="font-size: 15px;">
                            <ion-icon name="log-in-outline"></ion-icon> Masuk
                        </button>

                        <p class="text-center text-muted mt-3 mb-0" style="font-size: 12px;">
                            Lupa kata sandi? Hubungi admin prodi. &middot;
                            <a href="{{ route('dosen.login') }}" class="text-primary fw-semibold">Portal Dosen</a>
                        </p>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- ///////////// Js Files ////////////////////  -->
    <script src="{{ asset('assets/js/lib/jquery-3.4.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/lib/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/lib/bootstrap.min.js') }}"></script>
    <script type="module" src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.js"></script>
    <script src="{{ asset('assets/js/base.js') }}"></script>

</body>

</html>
