# v0.8 — Tailwind, tampilan responsif, dan deploy Railway

## Deploy ke Railway

1. Push proyek ke repository GitHub, lalu pilih **New Project → Deploy from GitHub repo** di Railway.
2. Tambahkan service **PostgreSQL** pada project Railway yang sama.
3. Isi variables pada service aplikasi:

   | Variable | Nilai |
   | --- | --- |
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | Hasil `php artisan key:generate --show` (jalankan lokal, salin hasilnya ke Railway) |
   | `APP_URL` | URL domain Railway setelah domain dibuat |
   | `LOG_CHANNEL` | `stderr` |
   | `DB_CONNECTION` | `pgsql` |
   | `DB_HOST` | `${{Postgres.PGHOST}}` |
   | `DB_PORT` | `${{Postgres.PGPORT}}` |
   | `DB_DATABASE` | `${{Postgres.PGDATABASE}}` |
   | `DB_USERNAME` | `${{Postgres.PGUSER}}` |
   | `DB_PASSWORD` | `${{Postgres.PGPASSWORD}}` |
   | `SESSION_DRIVER` | `database` |
   | `CACHE_STORE` | `database` |
   | `QUEUE_CONNECTION` | `database` |

   Ganti `Postgres` pada referensi variable jika nama service database Anda berbeda.
4. Buat domain publik di **Settings → Networking → Generate Domain**.
5. Deploy. `railway.json` menjalankan build asset Tailwind/Vite, `php artisan migrate --force`, lalu Laravel pada port yang disediakan Railway. Health check menggunakan `/up`.
6. Buka URL Railway dan pastikan halaman login tampil. Buat user sekolah melalui mekanisme admin aplikasi; jangan gunakan akun demo di production.

Gunakan PostgreSQL untuk data production. SQLite pada filesystem container Railway tidak persisten antar-deploy/restart. Simpan `APP_KEY` dan kredensial database hanya sebagai Railway Variables, bukan di repository.

## Jalankan lokal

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

Tes: `php artisan test`. Untuk pengembangan CSS/JS: `npm run dev`.
