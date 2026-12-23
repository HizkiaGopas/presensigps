<!doctype html>
<html lang="id">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#B91C1C">
    <title>Masuk - E-Presensi GPS</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/icon/192x192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/portal-theme.css') }}">
    <link rel="manifest" href="{{ asset('assets/manifest.json') }}">
</head>

<body class="pt-login-canvas">
    <main class="pt-login-card">
        <div class="pt-login-left">
            <img src="{{ asset('assets/img/logo_unhan.png') }}"
                 alt="Logo Universitas Pertahanan RI"
                 class="pt-login-logo"
                 onerror="this.style.display='none';">
        </div>

        <div class="pt-login-right">
            @if (session('success'))
                <div class="pt-login-alert pt-login-alert--success" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="pt-login-alert pt-login-alert--error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="/proseslogin" method="POST">
                @csrf
                <div style="margin-bottom: 1.1rem;">
                    <label class="pt-login-label" for="nik">NIM atau Email</label>
                    <input type="text"
                           name="nik"
                           id="nik"
                           class="pt-login-input"
                           value="{{ old('nik') ?? old('nim') ?? old('email') }}"
                           placeholder="NIM atau Email"
                           required
                           autofocus>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label class="pt-login-label" for="password">Password</label>
                    <input type="password"
                           name="password"
                           id="password"
                           class="pt-login-input"
                           placeholder="Password"
                           required>
                </div>

                <button type="submit" class="pt-login-btn">Masuk</button>
            </form>
        </div>
    </main>
</body>

</html>
