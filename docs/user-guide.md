# Panduan Pengguna

## Peran

- **Super Admin**: konfigurasi teknis, seluruh unit, pengguna, master, audit, dan pencabutan QR.
- **Admin Instansi**: branding, master data, pengguna, dan operasi LPJ sesuai izin.
- **Pembuat LPJ**: membuat draft, mengisi isi dan finansial, upload bukti, lalu mengajukan.
- **Verifikator**: mengambil LPJ yang ditugaskan, memeriksa, memverifikasi, atau meminta revisi.
- **Approver**: memberi keputusan akhir setelah verifikasi.
- **Auditor/Viewer**: baca, cari, unduh sesuai unit, dan melihat audit yang diizinkan.

## Menyiapkan instalasi

Admin mengisi Pengaturan Instansi, membuat unit dan tahun anggaran, menambahkan program/kegiatan, kategori/satuan, pejabat, dan menerbitkan template LPJ. Pengguna dibuat pada menu Pengguna & Akses lalu diberi role dan unit.

## Membuat dan mengajukan LPJ

1. Pilih **Buat LPJ**, unit, tahun, kegiatan, judul, periode, dan PIC.
2. Isi narasi wajib pada langkah Isi LPJ.
3. Tambahkan item anggaran. Subtotal tampil setelah disimpan dan dihitung server. Untuk banyak item, buka **Impor Excel/CSV**, unggah file dengan header `Kategori`, `Uraian`, `Volume`, `Harga Satuan` (opsional `Kode` dan `Satuan`), periksa preview, lalu commit hanya ketika semua baris valid.
4. Tambahkan transaksi, kaitkan ke item anggaran, isi bruto/pajak/potongan, lalu simpan. Netto dihitung server.
5. Pada halaman detail, unggah minimal satu bukti untuk transaksi yang mewajibkan bukti. Tambahkan foto dokumentasi dan lampiran beserta metadata.
6. Pada langkah Tinjau & Ajukan, selesaikan justifikasi jika realisasi melebihi anggaran, lalu konfirmasi pengajuan.

Draft dan status revisi dapat diedit. Status submitted sampai approved mengunci perubahan pembuat.

Pada **Profil & keamanan**, pengguna dapat mengunggah foto profil. File foto disimpan di private storage dan preview-nya tetap melewati policy server-side. Pengguna baru harus memverifikasi email; halaman verifikasi menyediakan pengiriman ulang tautan.

## Pemeriksaan dan keputusan

Verifikator membuka antrean Persetujuan, memilih LPJ yang ditugaskan, dan menekan Mulai verifikasi. Pilih Verifikasi jika lengkap. Untuk revisi, komentar dan minimal satu temuan wajib diisi. Setelah diperbaiki, Pembuat mengajukan ulang dan cycle baru dibuat.

Approver memeriksa tab Pemeriksaan, lalu memilih Setujui, Minta revisi, atau Tolak final. Pembuat tidak dapat menjadi verifier/approver atas LPJ sendiri dan approver tidak dapat menjadi verifier pada cycle yang sama.

## Dokumen, QR, dan arsip

Setelah disetujui, nomor resmi, checksum, QR, dan dua job ekspor dibuat. DRAFT diberi watermark dan tidak memiliki QR resmi. Buka tab Versi & Audit untuk status ekspor; unduhan hanya aktif setelah queue selesai. QR publik menampilkan metadata minimum dan tidak membuka nominal, transaksi, lampiran, atau PDF.

Pada daftar LPJ, gunakan filter pencarian lalu pilih **Ekspor hasil CSV** untuk mengunduh seluruh hasil yang terlihat oleh akun dan sesuai filter aktif. Ekspor ini membutuhkan izin ekspor dan tercatat di Audit Log.

Super Admin dapat mencabut token QR dari tab Versi & Audit dengan alasan wajib. Histori pencabutan tercatat di Audit Log.

LPJ approved dapat diarsipkan. LPJ rejected/final dapat diduplikasi sebagai draft baru; snapshot dan histori asal tetap utuh.

## Penyelesaian masalah

- **Tidak bisa submit**: buka pesan validasi; biasanya ada bagian wajib, transaksi tanpa bukti, tanggal di luar periode, atau justifikasi over-budget yang kosong.
- **Ekspor masih queued**: jalankan worker `php artisan queue:work`; cek `failed_jobs` bila berulang gagal.
- **File tidak bisa diunduh**: pastikan akun memiliki izin file dan unit yang benar; jangan membuka path storage langsung.
- **Konflik perubahan**: muat ulang versi terbaru. `lock_version` mencegah perubahan orang lain tertimpa diam-diam.
