# Keputusan Implementasi

Dokumen ini menjelaskan keputusan teknis yang menjaga implementasi tetap selaras dengan sumber kebenaran proyek.

## Aturan dan arsitektur

- Aturan bisnis mengikuti `docs/prd.md`; bentuk data dan invariants mengikuti `docs/schema.md`; detail tampilan mengikuti `docs/design.md`. Jika terjadi konflik, urutan tersebut digunakan.
- Instalasi bersifat single-organization. `OrganizationContext` mengambil satu organisasi aktif, sedangkan seluruh master dan LPJ mengacu pada organisasi/unit yang sesuai.
- Identitas yang tampil pada URL memakai ULID `public_id`, sedangkan foreign key internal tetap integer untuk relasi dan indeks yang efisien.
- Role dan permission disimpan pada pivot polymorphic. Policy server-side tetap menjadi sumber keputusan; kontrol tampilan hanya affordance.

## Keuangan dan konsistensi

- Kolom uang memakai `DECIMAL(18,2)` sesuai schema. `FinancialCalculator` menggunakan BCMath; input lokal seperti `1.250.000,50` dinormalisasi tanpa floating-point.
- Subtotal anggaran dan netto transaksi selalu dihitung ulang server-side. Submit memakai database transaction, `lockForUpdate`, dan menolak nilai negatif, tanggal di luar kegiatan, bukti wajib yang hilang, serta over-budget tanpa justifikasi.
- `lock_version` dinaikkan pada perubahan draft. Setiap operasi penting membandingkan versi yang diharapkan agar perubahan bersamaan tidak ditimpa diam-diam.
- Impor anggaran membaca XLSX/XLS/CSV ke preview server-side, memetakan kategori/satuan aktif, menyimpan nilai finansial sebagai string, lalu mengunci LPJ dan menghitung ulang subtotal saat commit dalam transaction.

## Workflow, snapshot, dan audit

- Transisi workflow dipusatkan di `LpjWorkflowService`. Approval cycle dan steps dibuat per pengajuan/revisi; histori status tidak dihapus.
- Snapshot `LpjVersion` berisi data laporan, master yang dipakai, finansial, metadata approval, dan checksum SHA-256 canonical JSON. Model menolak update/delete snapshot setelah dibuat.
- Nomor resmi dibuat di dalam transaction memakai row lock pada sequence. QR menyimpan hash token acak; halaman publik hanya merender metadata minimum dan tidak menyediakan file atau nominal.
- `AuditLogger` menyimpan request ID, aktor, before/after tersanitasi, IP, user-agent, dan timestamp. Password, token, dan isi file selalu diredaksi.
- Approval menerapkan separation of duties pada policy dan service: pembuat tidak dapat memverifikasi/menyetujui; approver tidak boleh menjadi verifier pada cycle yang sama.

## File, queue, dan ekspor

- Semua upload masuk disk `local` private dengan nama ULID, MIME/signature validation, batas 10 MB, SHA-256, dan status scan. Akses melewati policy dan controller download; path tidak pernah dipublikasikan.
- PDF dan XLSX dibuat dari snapshot, bukan relasi live. Job bersifat idempotent, memiliki retry/timeout, dan status `queued → processing → completed/failed`.
- Job ekspor mengirim notifikasi database/email queued saat selesai atau gagal setelah percobaan terakhir; audit tetap menjadi catatan utama status job.
- Ekspor hasil pencarian menggunakan query akses unit yang sama dengan daftar LPJ, menghitung total dengan BCMath, menghasilkan CSV UTF-8, dan mencatat filter/count di audit tanpa menyalin berkas sensitif.
- Notifikasi database/email mengimplementasikan `ShouldQueue`. Dalam test queue dibuat synchronous agar assertion deterministik; production memakai `queue:work`.

## White-label dan master

- Nama, singkatan, alamat, kontak, warna, locale, timezone, mata uang, logo, kop, dan footer berada pada organization/settings. File branding tetap private; logo dapat disertakan sebagai data URI ketika PDF dibuat.
- Master template diterbitkan sebagai versi baru. LPJ yang sudah ada menyimpan `template_snapshot_json`, sehingga perubahan master tidak mengubah dokumen lama.
- Record yang sudah dipakai tidak memiliki operasi hard-delete dari UI. Kolom `is_active`/soft delete disediakan untuk penghentian penggunaan baru.

## Batasan yang disengaja

- Tanda tangan tersertifikasi, integrasi eksternal, OCR, dan aplikasi native berada di luar scope PRD.
- Upload antivirus asynchronous provider belum dipasang karena memerlukan layanan eksternal; validasi MIME/signature, hash, private storage, dan status scan tetap berjalan secara lokal. Integrasi scanner dapat ditempatkan pada `FileStorageService` tanpa mengubah policy.
