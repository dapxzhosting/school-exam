# v0.8 — Tailwind, tampilan responsif, dan deploy Railway

## Deploy ke Railway

1. Push proyek ke repository GitHub, lalu pilih **New Project → Deploy from GitHub repo** di Railway.
2. Tambahkan service **MySQL** pada project Railway yang sama.
3. Isi variables pada service aplikasi:

   | Variable | Nilai |
   | --- | --- |
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | Hasil `php artisan key:generate --show` (jalankan lokal, salin hasilnya ke Railway) |
   | `APP_URL` | URL domain Railway setelah domain dibuat |
   | `LOG_CHANNEL` | `stderr` |
   | `DB_CONNECTION` | `mysql` |
   | `DB_HOST` | `${{MySQL-Ufiy.MYSQLHOST}}` |
   | `DB_PORT` | `${{MySQL-Ufiy.MYSQLPORT}}` |
   | `DB_DATABASE` | `${{MySQL-Ufiy.MYSQLDATABASE}}` |
   | `DB_USERNAME` | `${{MySQL-Ufiy.MYSQLUSER}}` |
   | `DB_PASSWORD` | `${{MySQL-Ufiy.MYSQLPASSWORD}}` |
   | `SESSION_DRIVER` | `database` |
   | `CACHE_STORE` | `database` |
   | `QUEUE_CONNECTION` | `database` |

   Pilih referensi melalui variable picker Railway, atau ganti `MySQL-Ufiy` dengan nama service MySQL Anda. Pastikan kelima referensi database dibuat pada service aplikasi, bukan hanya pada service MySQL. Konfigurasi aplikasi juga menerima variabel standar Railway `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, dan `MYSQLPASSWORD`.
4. Buat domain publik di **Settings → Networking → Generate Domain**.
5. Deploy. `railway.json` membangun asset Tailwind/Vite, menjalankan migrasi, lalu mengisi data demo otomatis sebelum aplikasi menerima request. Proses start menjalankan perintah yang sama sebagai fallback; seeder aman dijalankan ulang dan tidak mereset password akun demo yang sudah ada. Health check menggunakan `/up`.
6. Seeder membuat 432 siswa fiktif, satu akun guru, satu akun admin, kelas/jurusan, dan ujian contoh. Akun demo menggunakan password awal bersama `password`; ganti sebelum membagikan situs ke pengguna nyata.

Gunakan database MySQL Railway untuk data production. SQLite pada filesystem container Railway tidak persisten antar-deploy/restart. Simpan `APP_KEY` dan kredensial database hanya sebagai Railway Variables, bukan di repository.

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
