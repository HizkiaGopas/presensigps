# Script setup pertama kali untuk Docker
# Jalankan: .\docker-setup.ps1

Write-Host "=== Setup Docker Presensi GPS ===" -ForegroundColor Cyan

# 1. Generate APP_KEY jika belum ada di .env
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    Write-Host "✓ .env dibuat dari .env.example" -ForegroundColor Green
}

# 2. Pastikan APP_KEY sudah di-set
$envContent = Get-Content .env -Raw
if ($envContent -match 'APP_KEY=\s*$' -or $envContent -match 'APP_KEY=""') {
    Write-Host "→ Generating APP_KEY..." -ForegroundColor Yellow
    php artisan key:generate --show | ForEach-Object {
        $key = $_
        (Get-Content .env -Raw) -replace 'APP_KEY=.*', "APP_KEY=$key" | Set-Content .env
    }
    Write-Host "✓ APP_KEY di-generate" -ForegroundColor Green
}

# 3. Build & jalankan Docker
Write-Host "→ Building Docker image..." -ForegroundColor Yellow
docker compose build --no-cache

Write-Host "→ Menjalankan containers..." -ForegroundColor Yellow
docker compose up -d

# 4. Tunggu DB siap
Write-Host "→ Menunggu database siap (30 detik)..." -ForegroundColor Yellow
Start-Sleep -Seconds 30

# 5. Jalankan migration + seeder
Write-Host "→ Menjalankan migration..." -ForegroundColor Yellow
docker compose exec app php artisan migrate --force

Write-Host "→ Menjalankan seeder admin..." -ForegroundColor Yellow
docker compose exec app php artisan db:seed --class=DatabaseSeeder --force

# 6. Set symlink storage
docker compose exec app php artisan storage:link

Write-Host ""
Write-Host "=== SELESAI ===" -ForegroundColor Green
Write-Host "Aplikasi berjalan di: http://localhost:8000" -ForegroundColor Cyan
Write-Host "Panel admin:          http://localhost:8000/panel/login" -ForegroundColor Cyan
Write-Host "Login admin:          admin@example.com (password sementara tampil pada output seeder)" -ForegroundColor Cyan
Write-Host ""
# Tampilkan IP lokal
Write-Host "=== IP Lokal (untuk akses dari HP) ===" -ForegroundColor Yellow
Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notmatch '^(127|169)' } | Select-Object InterfaceAlias, IPAddress | Format-Table -AutoSize
Write-Host "Buka dari HP: http://<IP-di-atas>:8000" -ForegroundColor Cyan

