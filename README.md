# Ruang Ujian Sekolah

Aplikasi ujian sekolah berbasis Laravel 12, Blade, dan Tailwind CSS 4.

## Pengembangan lokal

Persyaratan: PHP 8.2+, Composer, Node.js 22.12+, dan npm.

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Konfigurasi lokal bawaan menggunakan SQLite (`database/database.sqlite`). Jalankan tes dengan `php artisan test`.

## Deploy ke Railway

Panduan deploy dan konfigurasi production ada di [README-v08.md](README-v08.md). Proyek menyertakan `railway.json` untuk build aset, migrasi, health check, dan start command.
