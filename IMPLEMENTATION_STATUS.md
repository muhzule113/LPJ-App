# Implementation Status

Terakhir diperbarui: 14 Agustus 2026

## Ringkasan checkpoint

| Checkpoint | Cakupan | Status | Validasi terakhir |
|---|---|---|---|
| 1 | Fondasi, dependency, autentikasi, RBAC, unit scope | Selesai | `composer install`, `npm install`, auth routes, policy feature test |
| 2 | Database, seed, master data, konfigurasi instansi | Selesai | `php artisan migrate:fresh --seed` berhasil pada SQLite dan MySQL 8.4.3; master/branding routes dan seed demo tersedia |
| 3 | Wizard LPJ, narasi, anggaran, transaksi, bukti | Selesai | `FinancialCalculatorTest`, `LpjWorkflowTest`, server-side DECIMAL/locking |
| 4 | Workflow, versi, PDF, Excel, QR, notifikasi, audit | Selesai | Feature smoke create → submit → verify → approve → export; snapshot/checksum/QR/export jobs |
| 5 | Dashboard, pencarian, laporan, UI responsif, aksesibilitas | Selesai | Blade cache, Tailwind build, responsive layout, skip link/focus/labels, visual QA desktop/tablet/mobile |
| 6 | Test, security review, visual QA, dokumentasi | Selesai | 6 test lulus (66 assertions), Pint/build/80 route/cache lulus, smoke UI dan security review selesai |

## Implementasi yang tersedia

- Enam role demo, permission pivot, assignment unit/subtree, policy server-side, separation of duties.
- Private file storage dengan MIME/signature check, ukuran 10 MB, SHA-256, status scan, audit download.
- Draft/revisi, status history, approval cycles/steps, optimistic locking, row lock, immutable version snapshot.
- PDF dan XLSX berbasis snapshot; queue status/idempotency; QR token acak dan halaman publik noindex tanpa data keuangan.
- White-label nama, kontak, warna, locale, timezone, currency, footer, logo/kop private.
- Master unit, tahun anggaran, program, kegiatan, kategori, satuan, pejabat, template versi.
- Impor anggaran XLSX/XLS/CSV dengan preview, validasi per baris, dan commit transaksional; filter pencarian berdasarkan program, PIC, periode, rentang nominal, status over-budget, sorting, serta ekspor hasil pencarian CSV sesuai cakupan unit.
- Dashboard status/keuangan dengan filter tahun/unit, antrean approval, laporan, pencarian LPJ, audit log, notifikasi in-app/email queued termasuk status ekspor, verifikasi email, dan foto profil private.

## Catatan validasi lingkungan

PHP lokal menyediakan `bcmath`, `fileinfo`, `gd`, `pdo_mysql`, dan `pdo_sqlite`. Validasi final dijalankan pada SQLite lokal serta MySQL 8.4.3 di database baru `lpj_validation_20260814`; tidak ada database eksternal yang diubah. Seeder final membuat 6 akun demo.

## Perintah final wajib

```bash
php artisan migrate:fresh --seed
php artisan test
vendor/bin/pint --test
npm run build
php artisan route:list
php artisan config:cache
php artisan view:cache
```

Smoke test UI berhasil: login Pembuat → buat LPJ → isi wizard → upload bukti → submit → login Verifikator → verify → login Approver → approve → jalankan queue → unduh PDF/XLSX. Download terlindungi policy dan menghasilkan event unduhan untuk PDF serta XLSX. Feature test juga mencakup preview/commit impor anggaran, ekspor hasil pencarian CSV, dan duplikasi LPJ agar relasi item tetap benar. Visual QA: desktop 1440×900, tablet 1024×900 (sidebar compact, dua kolom), dan mobile 375×812 (drawer, satu kolom); console error/warning kosong setelah perbaikan bundling Alpine/Livewire. Tidak ada blocker internal tersisa.

Catatan operasional: pada workspace yang sudah memiliki `bootstrap/cache/config.php` dari environment production, jalankan `php artisan config:clear` sebelum PHPUnit agar konfigurasi testing (`SESSION_DRIVER=array`) tidak tertahan oleh cache production. Repository bersih tidak memiliki cache tersebut; `config:cache` dan `view:cache` lulus sebagai langkah akhir.
