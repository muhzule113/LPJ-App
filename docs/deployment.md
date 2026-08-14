# Panduan Deployment

## Prasyarat

- PHP 8.3+ dengan extension `bcmath`, `fileinfo`, `gd`, `pdo_mysql`, dan `zip`.
- MySQL 8.0+ dengan database dan user aplikasi.
- Composer 2.x, Node.js 20+ dan npm.
- Web server yang mengarahkan document root ke folder `public/`.

## Database dan environment

Buat database dan user dengan hak minimum yang diperlukan, lalu isi `.env` dari `.env.example`:

```sql
CREATE DATABASE lpj CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lpj'@'localhost' IDENTIFIED BY 'ganti-password-kuat';
GRANT ALL PRIVILEGES ON lpj.* TO 'lpj'@'localhost';
FLUSH PRIVILEGES;
```

Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, kredensial MySQL, `MAIL_*`, `QUEUE_CONNECTION=database`, dan kebijakan backup. Jangan commit `.env` atau secret.

## Instalasi

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
npm ci
npm run build
php artisan config:cache
php artisan view:cache
```

Migration produksi memakai `migrate`, bukan `migrate:fresh`. Perintah `migrate:fresh --seed` hanya untuk instalasi baru/validasi yang datanya memang boleh dihapus.

## Worker dan web server

Jalankan worker sebagai service manager (Supervisor/systemd/Windows service):

```bash
php artisan queue:work --sleep=1 --tries=3 --timeout=120
```

Pantau `failed_jobs`, ukuran storage, error log, dan durasi job ekspor. Restart worker setelah deploy kode baru. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis proses web, tetapi document root tetap `public/`.

Tidak perlu dan tidak boleh membuat symbolic link untuk `storage/app/private`. Route `/files/{file}` dan `/exports/{export}` adalah satu-satunya jalur unduh dan selalu menjalankan policy.

## Email, backup, dan keamanan operasional

- Gunakan SMTP/transactional provider production dan queue; email hanya memuat ringkasan serta tautan login.
- Backup database dan private storage secara terenkripsi, harian, retensi minimum 30 hari, serta uji restore berkala.
- Batasi akses server, aktifkan HTTPS, rotasi `APP_KEY` hanya dengan prosedur migrasi secret yang direncanakan, dan jangan menyalin log audit berisi IP/user-agent ke kanal publik.
- Nonaktifkan akun demo dan ganti `DEMO_PASSWORD` setelah onboarding.

## Health dan smoke check

`/up` adalah endpoint health minimum Laravel. Setelah deploy, jalankan login sebagai Pembuat, buat draft, submit, verifikasi, approve, jalankan queue, lalu unduh PDF/XLSX dan scan QR. Verifikasi bahwa halaman QR tidak menampilkan nominal atau link file.
