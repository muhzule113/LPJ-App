# Product Requirements Document (PRD)

## Sistem Pembuatan dan Persetujuan LPJ Kegiatan

| Atribut | Nilai |
|---|---|
| Versi dokumen | 1.0 |
| Status | Siap implementasi |
| Bahasa produk | Bahasa Indonesia |
| Platform | Web responsif |
| Backend | Laravel 13, PHP 8.3+ |
| Database | MySQL 8 |
| Frontend | Blade, Livewire, Alpine.js, Tailwind CSS |
| Model penggunaan | Satu instansi per instalasi, white-label |

## 1. Ringkasan Produk

Sistem LPJ adalah aplikasi web untuk menyusun, memeriksa, menyetujui, menerbitkan, dan mengarsipkan Laporan Pertanggungjawaban kegiatan. Sistem menggantikan proses yang tersebar di spreadsheet, dokumen pengolah kata, pesan pribadi, serta berkas fisik dengan alur terstruktur dan dapat diaudit.

Aplikasi dibangun sebagai produk white-label. Setiap instalasi digunakan oleh satu instansi, tetapi identitas instansi, logo, kop surat, warna utama, struktur unit, format nomor dokumen, pejabat penandatangan, dan zona waktu dapat dikonfigurasi tanpa perubahan kode.

## 2. Latar Belakang dan Masalah

Proses LPJ manual umumnya menghadapi masalah berikut:

1. Format laporan tidak konsisten antarunit atau kegiatan.
2. Data anggaran, realisasi, dan bukti transaksi mudah tidak sinkron.
3. Proses koreksi melalui pesan atau dokumen terpisah tidak memiliki jejak yang utuh.
4. Status pemeriksaan dan persetujuan sulit dipantau.
5. Dokumen final sulit diverifikasi keasliannya.
6. Arsip sulit dicari berdasarkan unit, kegiatan, tahun anggaran, atau status.
7. Penggantian nama instansi, kop, pejabat, atau format laporan memerlukan penyuntingan manual.

## 3. Tujuan Produk

1. Menstandarkan isi minimum LPJ tanpa menghilangkan fleksibilitas bagian naratif.
2. Menjaga konsistensi antara anggaran, realisasi, transaksi, bukti, dan dokumen final.
3. Menyediakan alur verifikasi dan persetujuan tiga tahap yang transparan.
4. Menyimpan histori revisi, keputusan, dan perubahan penting untuk kebutuhan audit.
5. Menghasilkan PDF siap cetak dan Excel siap olah dari satu sumber data.
6. Memudahkan pencarian serta pengarsipan LPJ lintas unit dan tahun anggaran.
7. Memungkinkan validasi dokumen final melalui QR tanpa membuka data keuangan kepada publik.

## 4. Sasaran Pengguna

### 4.1 Super Admin

Pengelola teknis instalasi. Mengelola konfigurasi sistem, seluruh pengguna, peran, integrasi email, penyimpanan, pencadangan, dan pemulihan.

### 4.2 Admin Instansi

Pengelola operasional instansi. Mengelola identitas instansi, unit kerja, tahun anggaran, program, kategori biaya, pejabat, template bagian LPJ, dan pola penomoran.

### 4.3 Pembuat/PIC LPJ

Pelaksana kegiatan yang membuat LPJ, mengisi narasi, memasukkan anggaran dan transaksi, mengunggah bukti, memperbaiki revisi, serta mengajukan laporan.

### 4.4 Verifikator

Petugas pemeriksa administratif dan keuangan. Memeriksa kelengkapan, konsistensi angka, bukti transaksi, serta meminta revisi atau meneruskan laporan.

### 4.5 Approver/Pimpinan

Pejabat pemberi keputusan akhir. Menyetujui, meminta revisi, atau menolak LPJ yang telah diverifikasi.

### 4.6 Auditor/Viewer

Pengguna baca-saja yang dapat mencari, melihat, dan mengunduh LPJ sesuai cakupan unit yang diberikan, termasuk histori dan audit trail yang diizinkan.

## 5. Indikator Keberhasilan

| Indikator | Target awal |
|---|---:|
| LPJ diajukan tanpa kekurangan field wajib | >= 95% |
| Perbedaan total realisasi dengan transaksi | 0 |
| Waktu menemukan LPJ melalui pencarian | <= 30 detik |
| Keputusan yang memiliki aktor dan timestamp | 100% |
| PDF/Excel yang sesuai snapshot persetujuan | 100% |
| Halaman utama pada koneksi kantor normal | p95 <= 3 detik |
| Job ekspor standar selesai | p95 <= 60 detik |

## 6. Ruang Lingkup Versi Pertama

### 6.1 Termasuk

- Autentikasi, reset kata sandi, profil, dan manajemen sesi.
- Role-based access control dan pembatasan data berdasarkan unit kerja.
- Dashboard statistik dan pekerjaan yang memerlukan tindakan.
- Master data instansi, unit kerja, tahun anggaran, program, kegiatan, kategori biaya, pejabat, dan template LPJ.
- Pembuatan LPJ dengan identitas, narasi, anggaran, transaksi, dokumentasi, dan lampiran.
- Validasi kelengkapan dan konsistensi keuangan.
- Verifikasi, permintaan revisi, persetujuan, penolakan, dan arsip.
- Histori status, komentar, keputusan, serta snapshot versi.
- Notifikasi dalam aplikasi dan email melalui queue.
- Ekspor PDF dan Excel.
- QR verifikasi publik dengan metadata minimum.
- Audit log untuk tindakan sensitif.
- Pengaturan white-label.

### 6.2 Tidak Termasuk

- Multi-tenant SaaS dalam satu instalasi.
- Tanda tangan elektronik tersertifikasi PSrE.
- Penempelan otomatis gambar tanda tangan atau stempel pada PDF.
- Integrasi WhatsApp, bank, sistem akuntansi, atau sistem pemerintahan eksternal.
- OCR kuitansi dan ekstraksi transaksi otomatis.
- Aplikasi mobile native.
- Penyuntingan template PDF dengan drag-and-drop.
- Akses publik ke rincian keuangan atau file PDF final.

## 7. Model Organisasi dan Akses Data

1. Satu instalasi hanya memiliki satu profil instansi aktif.
2. Instansi memiliki banyak unit kerja dengan struktur induk-anak opsional.
3. Pengguna dapat ditugaskan ke satu atau beberapa unit.
4. Pembuat, verifikator, approver, dan auditor hanya mengakses unit yang ditugaskan, kecuali diberi cakupan seluruh instansi.
5. Super Admin dan Admin Instansi dapat mengakses seluruh unit sesuai izin masing-masing.
6. Setiap akses sensitif tetap diperiksa melalui policy di server; penyembunyian tombol di UI bukan mekanisme keamanan.

## 8. Matriks Hak Akses Utama

| Kemampuan | Super Admin | Admin Instansi | Pembuat | Verifikator | Approver | Auditor |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| Kelola konfigurasi teknis | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Kelola identitas/master data | Ya | Ya | Baca | Baca | Baca | Baca |
| Kelola pengguna dan penugasan | Ya | Ya | Tidak | Tidak | Tidak | Tidak |
| Membuat LPJ | Ya | Opsional | Ya | Tidak | Tidak | Tidak |
| Mengubah draft milik sendiri/unit | Ya | Ya | Ya | Tidak | Tidak | Tidak |
| Mengajukan LPJ | Ya | Ya | Ya | Tidak | Tidak | Tidak |
| Memverifikasi LPJ | Ya | Sesuai izin | Tidak | Ya | Tidak | Tidak |
| Memberi keputusan akhir | Ya | Sesuai izin | Tidak | Tidak | Ya | Tidak |
| Melihat audit log | Ya | Ya | Terbatas | Terbatas | Terbatas | Baca |
| Mengarsipkan dokumen | Ya | Ya | Tidak | Tidak | Tidak | Tidak |

Pengguna boleh memiliki lebih dari satu peran. Separation of duties diterapkan: pengguna tidak boleh memverifikasi atau menyetujui LPJ yang dibuatnya sendiri. Approver juga tidak boleh menjadi verifikator pada siklus persetujuan yang sama.

## 9. Struktur Isi LPJ

### 9.1 Bagian Inti Wajib

1. Identitas LPJ: nomor, judul, unit, tahun anggaran, program, dan penanggung jawab.
2. Informasi kegiatan: nama, tujuan, lokasi, tanggal, peserta, dan ringkasan pelaksanaan.
3. Dasar kegiatan atau referensi surat/dokumen.
4. Anggaran dan realisasi.
5. Daftar transaksi serta bukti pengeluaran.
6. Hasil/capaian dan evaluasi.
7. Kesimpulan dan tindak lanjut.
8. Dokumentasi kegiatan.
9. Lampiran pendukung.
10. Pengesahan.

### 9.2 Bagian Fleksibel

Admin Instansi dapat menambahkan template bagian naratif berupa teks panjang, rich text terbatas, tanggal, angka, pilihan tunggal, pilihan jamak, atau unggahan. Template memiliki nama, petunjuk, urutan, status wajib, dan status aktif. Perubahan template hanya berlaku pada LPJ baru; LPJ yang telah dibuat mempertahankan snapshot template-nya.

## 10. Status dan Alur Kerja

| Status | Makna | Dapat diedit oleh Pembuat |
|---|---|:---:|
| `draft` | Sedang disusun dan belum diajukan | Ya |
| `submitted` | Berhasil diajukan dan menunggu verifikator | Tidak |
| `under_verification` | Sedang diperiksa verifikator | Tidak |
| `revision_required` | Perbaikan diminta | Ya |
| `verified` | Lolos verifikasi | Tidak |
| `pending_approval` | Menunggu keputusan approver | Tidak |
| `approved` | Disetujui dan dikunci | Tidak |
| `rejected` | Ditolak secara final | Tidak |
| `archived` | Dokumen final telah diarsipkan | Tidak |

### 10.1 Transisi yang Diizinkan

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> submitted: Ajukan
    revision_required --> submitted: Ajukan ulang
    submitted --> under_verification: Mulai periksa
    under_verification --> revision_required: Minta revisi
    under_verification --> verified: Verifikasi
    verified --> pending_approval: Teruskan
    pending_approval --> revision_required: Minta revisi
    pending_approval --> approved: Setujui
    pending_approval --> rejected: Tolak final
    approved --> archived: Arsipkan
```

### 10.2 Aturan Revisi

1. Permintaan revisi wajib memiliki komentar dan minimal satu temuan.
2. Temuan dapat ditautkan ke bagian, item anggaran, transaksi, atau lampiran tertentu.
3. Saat diajukan ulang, seluruh tahap verifikasi pada siklus baru harus diulangi.
4. Histori sebelumnya tidak dapat diubah atau dihapus.
5. LPJ `approved` bersifat immutable. Koreksi dibuat sebagai versi baru dari LPJ yang sama, diberi nomor revisi, dan menjalani alur lengkap.
6. LPJ `rejected` tidak dapat dibuka kembali; pengguna dapat menduplikasinya menjadi draft baru dengan referensi ke dokumen asal.

## 11. Aturan Bisnis Keuangan

1. Seluruh nilai disimpan dalam presisi dua desimal dan ditampilkan sebagai Rupiah secara default.
2. Anggaran terdiri dari kategori, uraian, volume, satuan, harga satuan, dan subtotal.
3. Subtotal anggaran dihitung server-side: `volume × harga_satuan`.
4. Transaksi memiliki tanggal, nomor bukti, penerima/vendor, uraian, kategori, bruto, pajak/potongan, dan netto.
5. Netto dihitung server-side: `bruto - pajak - potongan_lain`.
6. Total realisasi suatu item berasal dari transaksi yang ditautkan ke item tersebut.
7. Total realisasi LPJ harus sama dengan penjumlahan transaksi aktif.
8. Realisasi boleh melebihi anggaran. Sistem menampilkan peringatan dan mewajibkan justifikasi sebelum pengajuan.
9. Transaksi bernilai nol/negatif, tanggal di luar rentang yang diperbolehkan, atau bukti ganda berdasarkan hash harus ditandai atau ditolak sesuai aturan validasi.
10. Minimal satu bukti wajib untuk setiap transaksi, kecuali kategori tersebut secara eksplisit dikonfigurasi tidak membutuhkan bukti.
11. Pembulatan hanya dilakukan untuk tampilan; perhitungan memakai nilai database.

## 12. Kebutuhan Fungsional

### FR-01 Autentikasi dan Profil

- Login dengan email dan kata sandi.
- Reset kata sandi melalui email.
- Verifikasi email untuk akun baru.
- Admin dapat menonaktifkan akun dan mencabut seluruh sesi.
- Pengguna dapat memperbarui nama, nomor kontak, foto, dan kata sandi.

### FR-02 Dashboard

- Kartu jumlah LPJ per status dan tahun anggaran.
- Grafik LPJ diajukan/disetujui per bulan.
- Ringkasan total anggaran, realisasi, dan selisih.
- Daftar LPJ terbaru dan pekerjaan yang menunggu tindakan pengguna.
- Filter tahun anggaran dan unit kerja.

### FR-03 Master Data

- CRUD unit kerja, tahun anggaran, program, kategori biaya, satuan, pejabat, dan template bagian.
- Master yang telah dipakai tidak dihapus permanen; dinonaktifkan untuk penggunaan baru.
- Perubahan nama master tidak mengubah snapshot dokumen yang telah disetujui.

### FR-04 Pembuatan LPJ

- Wizard bertahap: Identitas, Kegiatan, Narasi, Anggaran, Transaksi, Dokumentasi, dan Tinjau.
- Simpan otomatis dengan debounce dan indikator status penyimpanan.
- Nomor draft internal dibuat otomatis; nomor dokumen resmi diberikan saat persetujuan sesuai pola yang dikonfigurasi.
- Pengguna dapat menduplikasi LPJ sebagai draft baru.

### FR-05 Anggaran dan Realisasi

- Tambah, ubah, hapus, urutkan, dan kelompokkan item anggaran.
- Impor anggaran dari template Excel yang disediakan sistem.
- Tampilkan subtotal per kategori dan total keseluruhan.
- Bandingkan anggaran, realisasi, selisih nominal, dan persentase serapan.
- Tampilkan indikator over-budget dan field justifikasi.

### FR-06 Transaksi dan Bukti

- CRUD transaksi selama LPJ dapat diedit.
- Unggah PDF, JPG, PNG, atau WebP; maksimum 10 MB per file.
- Pratinjau gambar/PDF, unduh, dan ganti file.
- File disimpan secara private menggunakan nama acak; nama asli disimpan sebagai metadata.
- Sistem menyimpan ukuran, MIME type, SHA-256, pengunggah, dan waktu unggah.

### FR-07 Dokumentasi dan Lampiran

- Dokumentasi foto memiliki caption, tanggal, lokasi opsional, dan urutan.
- Lampiran memiliki kategori, judul, deskripsi, dan file.
- Lampiran wajib dapat ditentukan oleh template LPJ.

### FR-08 Verifikasi dan Approval

- Verifikator mengambil/menandai LPJ yang sedang diperiksa.
- Checklist verifikasi administratif dan keuangan.
- Komentar umum dan temuan kontekstual.
- Keputusan menggunakan konfirmasi ulang dan pencatatan timestamp.
- Approver melihat ringkasan perubahan sejak versi yang terakhir diperiksa.
- Sistem mencegah self-verification dan self-approval.

### FR-09 Notifikasi

- Notifikasi dalam aplikasi dan email untuk pengajuan, assignment, permintaan revisi, pengajuan ulang, verifikasi, persetujuan, penolakan, dan ekspor selesai/gagal.
- Email dikirim melalui queue dengan retry dan pencatatan kegagalan.
- Pengguna dapat menandai notifikasi dibaca; notifikasi keputusan tidak dapat dihapus dari audit trail.

### FR-10 Pencarian dan Arsip

- Cari berdasarkan nomor, judul, unit, program, PIC, status, dan tahun.
- Filter rentang tanggal, nilai anggaran/realisasi, serta status over-budget.
- Sorting dan pagination server-side.
- Ekspor hasil pencarian sesuai izin.

### FR-11 Ekspor PDF

PDF final memuat:

1. Sampul dan identitas instansi.
2. Kop surat serta nomor LPJ.
3. Identitas dan uraian kegiatan.
4. Bagian naratif sesuai urutan template.
5. Anggaran vs realisasi.
6. Daftar transaksi.
7. Dokumentasi dan daftar lampiran.
8. Blok pengesahan berisi nama, jabatan, dan timestamp keputusan.
9. QR verifikasi, checksum, nomor versi, dan tanggal penerbitan.

Ekspor untuk status selain `approved` diberi watermark **DRAFT** dan tidak memiliki QR verifikasi resmi.

### FR-12 Ekspor Excel

Workbook final memiliki sheet:

- `Ringkasan`
- `Anggaran vs Realisasi`
- `Transaksi`
- `Daftar Lampiran`

Nilai uang disimpan sebagai numeric cell, bukan teks. Metadata versi dan checksum dicantumkan di sheet Ringkasan.

### FR-13 QR Verifikasi Publik

- URL menggunakan token acak, bukan ID database.
- Halaman publik menampilkan nama instansi, nomor LPJ, judul, versi, status, tanggal persetujuan, tanggal terbit, dan checksum.
- Halaman tidak menampilkan transaksi, nominal, lampiran, identitas sensitif, atau tautan PDF.
- Token dapat dicabut oleh Super Admin dengan alasan yang tercatat.

### FR-14 Branding dan Penomoran

- Pengaturan nama instansi, singkatan, alamat, kontak, logo, kop, warna utama, zona waktu, locale, dan mata uang.
- Preview kop dan tema sebelum disimpan.
- Pola nomor mendukung token unit, jenis dokumen, nomor urut, bulan Romawi, dan tahun.
- Nomor resmi harus unik dan dibuat di dalam transaksi database untuk mencegah duplikasi.

### FR-15 Audit Log

Audit wajib untuk login penting, perubahan hak akses, perubahan konfigurasi, pengajuan, perubahan status, keputusan, ekspor, pencabutan QR, dan akses/unduh file sensitif. Log menyimpan aktor, aksi, objek, nilai sebelum/sesudah yang disanitasi, IP, user agent, dan timestamp.

## 13. Kebutuhan Nonfungsional

### 13.1 Keamanan

- CSRF protection, output escaping, validasi server-side, rate limiting, dan session regeneration.
- Kata sandi di-hash dengan algoritma bawaan Laravel yang aman.
- File diperiksa berdasarkan MIME aktual, ekstensi, ukuran, dan signature.
- File private hanya diakses melalui route terotorisasi atau temporary URL berumur pendek.
- Secret dan kredensial tidak disimpan di repository.
- Audit log tidak boleh memuat kata sandi, token, atau isi file.
- Backup dienkripsi dan diuji pemulihannya.

### 13.2 Performa dan Kapasitas Awal

- Target 500 pengguna aktif terdaftar dan 100 sesi bersamaan per instalasi.
- Pagination wajib untuk daftar yang berpotensi besar.
- Ekspor dan email berjalan melalui queue.
- Dashboard memakai agregasi terindeks dan cache singkat.

### 13.3 Reliabilitas

- Operasi status, penomoran, dan snapshot memakai transaksi database.
- Job ekspor bersifat idempotent dan dapat diulang.
- Kegagalan email tidak membatalkan keputusan bisnis yang telah tersimpan.
- Target backup database harian dan retensi minimum 30 hari; file mengikuti kebijakan instansi.

### 13.4 Aksesibilitas dan Responsivitas

- Target WCAG 2.1 AA.
- Seluruh fungsi inti dapat dijalankan dengan keyboard.
- Fokus terlihat, label form eksplisit, error terhubung ke field, dan status tidak bergantung pada warna saja.
- Mendukung desktop, tablet, dan mobile tanpa kehilangan fungsi utama.

### 13.5 Observabilitas

- Structured logging dengan correlation/request ID.
- Monitoring queue gagal, storage, error aplikasi, dan durasi ekspor.
- Health endpoint hanya mengekspos status minimum kepada pihak yang berwenang.

## 14. User Stories dan Acceptance Criteria Utama

### US-01 Membuat LPJ

Sebagai Pembuat, saya ingin menyusun LPJ bertahap agar tidak melewatkan bagian wajib.

**Diterima bila:** draft tersimpan, progres terlihat, validasi menunjukkan bagian belum lengkap, dan data tetap tersedia setelah login ulang.

### US-02 Mengajukan LPJ

Sebagai Pembuat, saya ingin mengajukan LPJ lengkap agar dapat diperiksa.

**Diterima bila:** sistem memvalidasi seluruh bagian, total keuangan, bukti, dan justifikasi; membuat snapshot; mengubah status; mencatat histori; dan memberi notifikasi kepada verifikator.

### US-03 Meminta Revisi

Sebagai Verifikator, saya ingin menandai masalah pada bagian tertentu agar Pembuat mengetahui perbaikan yang diperlukan.

**Diterima bila:** komentar wajib tercatat, status menjadi `revision_required`, field terkait ditandai, dan Pembuat menerima notifikasi.

### US-04 Menyetujui LPJ

Sebagai Approver, saya ingin menyetujui LPJ terverifikasi agar dokumen final dapat diterbitkan.

**Diterima bila:** separation of duties lolos, nomor resmi dibuat unik, snapshot final dikunci, job PDF/Excel dijalankan, QR aktif, dan keputusan tercatat.

### US-05 Memverifikasi Dokumen

Sebagai pihak penerima dokumen, saya ingin memindai QR agar dapat memastikan status dokumen.

**Diterima bila:** metadata minimum dan checksum tampil, data keuangan tidak tampil, serta token tidak valid atau dicabut menghasilkan pesan aman.

## 15. Pelaporan dan Analitik

- Jumlah LPJ berdasarkan status, unit, dan periode.
- Nilai anggaran, realisasi, selisih, dan persentase serapan.
- Rata-rata durasi dari pengajuan hingga persetujuan.
- Jumlah siklus revisi per unit atau jenis kegiatan.
- LPJ overdue berdasarkan batas waktu administratif opsional.
- Seluruh grafik dapat difilter berdasarkan tahun anggaran dan unit.

## 16. Migrasi dan Onboarding

1. Admin melengkapi identitas instansi dan branding.
2. Admin membuat unit, tahun anggaran, program, kategori biaya, dan pejabat.
3. Admin mengimpor atau membuat pengguna serta menetapkan peran/unit.
4. Admin mengaktifkan template LPJ awal.
5. Data lama dapat diimpor sebagai arsip melalui template Excel terpisah; impor historis tidak termasuk alur approval aktif.

## 17. Risiko dan Mitigasi

| Risiko | Mitigasi |
|---|---|
| Bukti transaksi sensitif bocor | Storage private, policy, temporary URL, audit unduhan |
| Nomor dokumen ganda | Unique constraint dan row lock saat mengambil sequence |
| Angka PDF berbeda dari aplikasi | PDF/Excel selalu dibuat dari snapshot versi |
| Konflik perubahan bersamaan | Optimistic locking/version counter dan pesan konflik |
| Pengguna menyetujui laporan sendiri | Separation of duties pada policy dan service layer |
| Template berubah merusak laporan lama | Snapshot template per LPJ |
| Email gagal | Queue retry, failed-job monitoring, notifikasi in-app tetap tersimpan |

## 18. Definition of Done Produk

Versi pertama dianggap siap bila seluruh kebutuhan prioritas tinggi diterapkan, permission test lulus, perhitungan keuangan teruji, ekspor sesuai snapshot, QR tidak membocorkan data sensitif, audit log lengkap, backup dapat dipulihkan, dan alur utama lolos pengujian desktop serta mobile.
