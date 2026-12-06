# One-command Docker bootstrap for SCMS FST (Laravel 13 + Svelte 5)
# Zero global PHP / Composer / Node / MySQL installation required on Windows host.
# Pass -Fresh only when you intentionally want to wipe and re-seed the database.

param(
    [switch]$Fresh
)

$ErrorActionPreference = "Stop"

Write-Host "==> Checking Docker daemon..." -ForegroundColor Cyan
docker info | Out-Null

if (-not (Test-Path ".\src\.env")) {
    Write-Host "==> Creating src/.env from src/.env.example..." -ForegroundColor Cyan
    Copy-Item ".\src\.env.example" ".\src\.env"
}

Write-Host "==> Building and starting Docker containers..." -ForegroundColor Cyan
docker compose up -d --build

Write-Host "==> Installing PHP dependencies (Laravel 13) inside container..." -ForegroundColor Cyan
docker compose exec app composer install --no-interaction --prefer-dist --optimize-autoloader

Write-Host "==> Generating APP_KEY (if empty), storage symlink, migrating & seeding MySQL 8.4..." -ForegroundColor Cyan
if (Select-String -Path ".\src\.env" -Pattern "^APP_KEY=\s*$" -Quiet) {
    docker compose exec app php artisan key:generate --force
}
docker compose exec app php artisan storage:link --force
if ($Fresh) {
    docker compose exec app php artisan migrate:fresh --seed --force
} else {
    docker compose exec app php artisan migrate --seed --force
}
docker compose exec app chmod -R 775 storage bootstrap/cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
docker compose exec app php artisan event:cache

Write-Host "==> Installing & building frontend assets (Vite + Svelte 5 + Tailwind CSS v4)..." -ForegroundColor Cyan
docker compose exec node npm install
docker compose exec node npm run build
if (Test-Path ".\src\public\hot") {
    Remove-Item ".\src\public\hot" -Force
}

Write-Host ""
Write-Host "SELESAI! Aplikasi SCMS FST berjalan di:" -ForegroundColor Green
Write-Host "  Web App    : http://localhost:8080" -ForegroundColor Green
Write-Host "  phpMyAdmin : http://127.0.0.1:8081  (user: scms_user / pass: scms_password)" -ForegroundColor Yellow
Write-Host "  Mailpit UI : http://localhost:8025" -ForegroundColor Yellow
Write-Host ""
Write-Host "Akun Demo:" -ForegroundColor Cyan
Write-Host "  Admin   : admin@fst.ac.id / password123"
Write-Host "  Peserta : peserta@fst.ac.id / password123"
