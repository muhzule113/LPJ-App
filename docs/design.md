# Design Specification — Sistem LPJ

## 1. Tujuan Desain

Dokumen ini menerjemahkan kebutuhan pada `prd.md` dan konsep visual referensi menjadi spesifikasi UI yang dapat langsung dipakai saat membangun Blade, Livewire, Alpine.js, dan Tailwind CSS.

Desain harus terasa modern, resmi, ringan, dan mudah dipindai. Referensi utama memakai sidebar gelap, area kerja terang, kartu membulat, informasi bertingkat, grafik sederhana, serta aksen biru–cyan. Gaya tersebut diadaptasi untuk konteks administrasi LPJ tanpa menyalin merek, teks, atau aset visual pada gambar.

## 2. Prinsip Pengalaman Pengguna

1. **Status selalu terlihat:** pengguna harus mengetahui posisi LPJ, pihak yang harus bertindak, dan langkah berikutnya.
2. **Keuangan mudah diperiksa:** anggaran, realisasi, selisih, dan bukti ditempatkan berdekatan.
3. **Progres tidak hilang:** form panjang memakai wizard, autosave, dan ringkasan kelengkapan.
4. **Kesalahan dapat diperbaiki:** validasi menjelaskan masalah dan menautkan pengguna ke field terkait.
5. **Aman namun tidak menakutkan:** tindakan berisiko memakai konfirmasi yang menjelaskan akibatnya.
6. **Konsisten:** komponen, istilah, warna status, dan pola tombol sama di seluruh modul.
7. **White-label terkontrol:** branding instansi mengubah identitas dan warna primer tanpa merusak kontras atau layout.

## 3. Arah Visual

### 3.1 Karakter

- Profesional dan administratif, tetapi tidak kaku.
- Dominasi permukaan putih dan abu sangat muda.
- Sidebar navy gelap sebagai jangkar navigasi.
- Biru–cyan sebagai aksen aksi dan informasi utama.
- Radius besar pada kartu, radius sedang pada input, badge berbentuk pill.
- Bayangan lembut; hierarki terutama dibangun melalui spacing, border, dan tipografi.

### 3.2 Hal yang Dipertahankan dari Referensi

- Sidebar gelap dengan logo di bagian atas dan profil pengguna di bawah.
- Breadcrumb serta action bar di atas konten.
- Hero/summary card bergradasi biru.
- Panel statistik putih di sisi kanan.
- Navigasi detail berbentuk tab.
- Kartu informasi dengan border tipis dan sudut membulat.
- Tooltip grafik dan badge informatif.

### 3.3 Adaptasi untuk LPJ

- Hero course diubah menjadi kartu ringkasan LPJ.
- Statistik partisipasi diubah menjadi anggaran, realisasi, selisih, dan progres kelengkapan.
- Daftar anggota diubah menjadi PIC, verifikator, approver, serta timeline tindakan.
- Drawer peserta diubah menjadi panel assignment atau panel pemeriksaan.

## 4. Design Tokens

Token berikut menjadi default. Admin boleh mengganti `brand-primary` dan `brand-secondary`; sistem harus menghitung varian hover/focus dan menolak kombinasi yang gagal kontras minimum.

### 4.1 Warna

| Token | Nilai default | Penggunaan |
|---|---|---|
| `brand-primary` | `#078BD2` | tombol utama, link, indikator aktif |
| `brand-primary-hover` | `#0677B4` | hover tombol/link utama |
| `brand-secondary` | `#0756C9` | ujung gradasi, aksen sekunder |
| `brand-cyan` | `#12B7E8` | awal gradasi dan highlight |
| `sidebar-bg` | `#121827` | sidebar desktop |
| `sidebar-surface` | `#20283A` | item aktif/hover sidebar |
| `sidebar-text` | `#D6DCE8` | teks sidebar |
| `sidebar-muted` | `#939CAE` | teks sekunder sidebar |
| `page-bg` | `#F5F7FA` | latar halaman |
| `surface` | `#FFFFFF` | kartu, modal, input |
| `surface-subtle` | `#F8FAFC` | baris/area sekunder |
| `border` | `#E3E8EF` | border default |
| `border-strong` | `#CBD3DE` | border aktif/struktur |
| `text-primary` | `#17202E` | heading dan nilai |
| `text-secondary` | `#556070` | body text |
| `text-muted` | `#7D8796` | helper dan metadata |
| `success` | `#16865A` | approved, valid |
| `success-bg` | `#E9F7F0` | badge success |
| `warning` | `#A76300` | over-budget, menunggu |
| `warning-bg` | `#FFF4D6` | badge warning |
| `danger` | `#C33636` | error, rejected, destructive |
| `danger-bg` | `#FDECEC` | badge danger |
| `info` | `#146BC2` | submitted, informational |
| `info-bg` | `#EAF4FF` | badge info |

Gradient hero: `linear-gradient(125deg, #12B7E8 0%, #078BD2 45%, #0756C9 100%)`.

### 4.2 Warna Status LPJ

| Status | Warna | Label UI |
|---|---|---|
| `draft` | netral | Draft |
| `submitted` | biru | Diajukan |
| `under_verification` | cyan | Sedang diverifikasi |
| `revision_required` | amber | Perlu revisi |
| `verified` | teal | Terverifikasi |
| `pending_approval` | ungu/biru tua | Menunggu persetujuan |
| `approved` | hijau | Disetujui |
| `rejected` | merah | Ditolak |
| `archived` | slate | Diarsipkan |

Badge selalu menyertakan teks dan, bila relevan, ikon; jangan mengandalkan warna saja.

### 4.3 Tipografi

Font default: `Inter`, fallback `ui-sans-serif, system-ui, sans-serif`.

| Gaya | Ukuran/line-height | Weight |
|---|---|---|
| Display | 32/40 px | 700 |
| H1 | 28/36 px | 700 |
| H2 | 22/30 px | 700 |
| H3 | 18/26 px | 600 |
| Body lg | 16/26 px | 400 |
| Body | 14/22 px | 400 |
| Body sm | 13/20 px | 400 |
| Label | 13/18 px | 600 |
| Caption | 12/18 px | 500 |
| Metric | 26/32 px | 700, tabular numbers |

Nilai uang, nomor, serta tabel memakai `font-variant-numeric: tabular-nums`.

### 4.4 Spacing, Radius, dan Shadow

- Basis spacing: 4 px.
- Skala utama: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64 px.
- Radius: input 10 px, tombol 10 px, kartu 16 px, kartu utama/modal 20 px, pill 9999 px.
- Border default: 1 px solid `border`.
- Shadow kartu: `0 8px 24px rgba(17, 24, 39, .06)`.
- Shadow modal: `0 24px 64px rgba(17, 24, 39, .18)`.
- Focus ring: 3 px `rgba(7, 139, 210, .25)` dengan outline solid yang tetap terlihat pada high contrast.

### 4.5 Ikon dan Ilustrasi

- Ikon outline konsisten, ukuran 18–20 px untuk navigasi dan 16 px di input.
- Ikon dekoratif wajib `aria-hidden`; ikon tanpa teks wajib memiliki accessible name.
- Gunakan ilustrasi hanya untuk empty state penting; tidak dipakai sebagai pengganti informasi.
- Logo instansi tampil utuh dengan `object-contain`; tidak dipotong menjadi lingkaran.

### 4.6 Motion

- Durasi microinteraction: 120–180 ms.
- Drawer/modal: 200–240 ms.
- Easing: `cubic-bezier(.2,.8,.2,1)`.
- Tidak ada animasi yang menghalangi input.
- Hormati `prefers-reduced-motion`; nonaktifkan transform besar dan gunakan perubahan opacity langsung.

## 5. Layout Global

### 5.1 Desktop Besar (>= 1280 px)

```text
┌──────── Sidebar 272 ────────┬──────────────── Main ──────────────────┐
│ Logo / Instansi             │ Breadcrumb                 Actions     │
│                             ├────────────────────────────────────────┤
│ Dashboard                   │ Page title + context                   │
│ LPJ                         │                                        │
│ Persetujuan                 │ 12-column content grid                 │
│ Laporan                     │                                        │
│ Master Data                 │                                        │
│ Pengguna                    │                                        │
│ Pengaturan                  │                                        │
│                             │                                        │
│ Profil pengguna             │                                        │
└─────────────────────────────┴────────────────────────────────────────┘
```

- Sidebar fixed 272 px, dapat diciutkan menjadi 80 px.
- Konten maksimum 1600 px dengan padding 32 px.
- Header konten minimum 72 px; breadcrumb di kiri dan actions di kanan.
- Grid 12 kolom, gap 24 px.

### 5.2 Desktop/Tablet (768–1279 px)

- Sidebar default 80 px pada landscape; tooltip muncul pada item ikon.
- Detail dua kolom berubah menjadi rasio 8:4 atau satu kolom sesuai lebar.
- Tabel mempertahankan kolom prioritas dan menyediakan horizontal scroll dengan header sticky.
- Drawer pemeriksaan maksimal 480 px.

### 5.3 Mobile (< 768 px)

- Sidebar menjadi navigation drawer.
- Top bar 56 px berisi menu, logo singkat, notifikasi, dan avatar.
- Padding halaman 16 px; gap komponen 16 px.
- Action utama menjadi sticky action bar di bawah bila aman.
- Tab dapat di-scroll horizontal.
- Tabel kompleks berubah menjadi card list; data keuangan tetap memakai pasangan label-nilai.
- Wizard memakai step title dan progres numerik, bukan seluruh stepper horizontal.

## 6. Navigasi

### 6.1 Struktur Sidebar

```text
Dashboard
LPJ
  - Semua LPJ
  - Draft Saya
  - Arsip
Persetujuan
  - Perlu Diverifikasi
  - Perlu Disetujui
Laporan
  - Statistik
  - Rekap Keuangan
Master Data
  - Unit Kerja
  - Tahun Anggaran
  - Program & Kegiatan
  - Kategori Biaya
  - Satuan
  - Pejabat
  - Template LPJ
Pengguna & Akses
Audit Log
Pengaturan
```

Item yang tidak diizinkan tidak ditampilkan, tetapi route tetap dilindungi policy. Item aktif memakai background `sidebar-surface`, ikon biru-cyan, teks putih, dan indikator 3 px di sisi kiri.

### 6.2 Top Bar

- Breadcrumb maksimal tiga tingkat; level tengah dapat diringkas pada mobile.
- Search global opsional pada desktop.
- Ikon notifikasi dengan unread badge.
- Menu profil: Profil, Ganti kata sandi, Keluar.
- Tombol aksi halaman berada di kanan dan mengikuti urutan: sekunder, utama, more menu.

## 7. Komponen Inti

### 7.1 Button

Varian: primary, secondary, outline, ghost, danger, dan icon-only. Tinggi standar 40 px; large 48 px; mobile action minimum 44 px. Loading state mempertahankan lebar tombol dan menonaktifkan klik ganda.

### 7.2 Form Field

Urutan vertikal: label, input, helper/error. Tanda wajib menggunakan teks `Wajib`, bukan hanya asterisk. Input tinggi 42 px. Error border merah, ikon, dan pesan spesifik. Nilai uang memiliki prefix `Rp`, pemformatan lokal saat blur, dan nilai mentah tervalidasi di server.

### 7.3 Card

- `BaseCard`: surface putih, border, radius 16.
- `MetricCard`: ikon, label, nilai, delta, dan link detail opsional.
- `HeroCard`: gradient, teks putih, status, metadata utama, dan progress.
- `ActionCard`: CTA dan ringkasan pekerjaan.
- `WarningCard`: background warning lembut dengan tindakan korektif.

### 7.4 Badge

Tinggi 24–28 px, radius pill, ikon opsional, label maksimal dua kata bila memungkinkan. Badge status tidak menjadi kontrol interaktif.

### 7.5 Table

- Header sticky, background putih, tinggi baris 52–60 px.
- Checkbox hanya muncul untuk operasi bulk yang benar-benar tersedia.
- Sorting menunjukkan arah dan accessible label.
- Kolom aksi menggunakan menu titik tiga; aksi utama tetap dapat terlihat langsung.
- Empty state berada di dalam tabel dan menjelaskan cara menambah data.
- Pagination menampilkan rentang data dan jumlah total.

### 7.6 Tabs

Tab detail LPJ: Ringkasan, Isi LPJ, Keuangan, Lampiran, Pemeriksaan, Versi & Audit. Tab aktif memakai pill biru muda atau underline biru sesuai kepadatan. Deep-link menggunakan query/hash agar dapat dibagikan secara internal.

### 7.7 Modal dan Drawer

- Modal untuk keputusan singkat, konfirmasi, dan form kecil.
- Drawer kanan untuk pemeriksaan kontekstual serta detail notifikasi.
- Halaman penuh untuk form panjang.
- Fokus dipindahkan ke modal/drawer, dikunci di dalam, lalu dikembalikan ke pemicu saat ditutup.

### 7.8 Upload Zone

- Mendukung drag-drop dan pemilihan file.
- Menampilkan tipe/ukuran yang diterima sebelum upload.
- Setiap item memiliki progres, hasil validasi, preview, ganti, dan hapus.
- Status scan: Memeriksa, Aman, Ditolak, Gagal diperiksa.
- Kesalahan satu file tidak membatalkan file lain.

### 7.9 Toast dan Inline Alert

- Toast untuk hasil aksi singkat; hilang otomatis kecuali error kritis.
- Inline alert untuk masalah yang masih membutuhkan tindakan.
- Keputusan status ditampilkan juga pada timeline dan tidak hanya melalui toast.

### 7.10 Chart

- Chart sederhana tanpa 3D.
- Tooltip menampilkan nilai lengkap dan periode.
- Legenda dapat difokuskan dengan keyboard.
- Sediakan ringkasan teks/tabel agar informasi tidak hanya tersedia secara visual.

## 8. Spesifikasi Halaman

### 8.1 Login

Desktop memakai split layout: panel branding biru–cyan 45% dan form putih 55%. Mobile hanya menampilkan form dengan logo. Field email, kata sandi, tampilkan/sembunyikan, ingat saya, lupa kata sandi, dan tombol Masuk. Error autentikasi tidak mengungkap apakah email terdaftar.

### 8.2 Dashboard

Header: sapaan, tahun anggaran, filter unit, dan tombol `Buat LPJ`.

Susunan desktop:

1. Empat metric cards: Total LPJ, Perlu Tindakan, Anggaran, Realisasi.
2. Grafik tren LPJ 8 kolom dan kartu status 4 kolom.
3. Tabel `Perlu tindakan saya` 8 kolom dan panel aktivitas terbaru 4 kolom.
4. Ringkasan over-budget dan durasi approval.

Semua nilai mengikuti filter tahun/unit yang sama dan menampilkan waktu pembaruan.

### 8.3 Daftar LPJ

Header berisi judul, deskripsi singkat, dan tombol `Buat LPJ`. Filter: search, tahun, unit, status, PIC, rentang tanggal, dan over-budget. Filter aktif muncul sebagai chips dan dapat dihapus individual.

Kolom desktop:

- Nomor/judul
- Unit
- PIC
- Periode
- Anggaran
- Realisasi
- Status
- Pembaruan terakhir
- Aksi

Mobile menggunakan card dengan judul, nomor, status, unit, total, PIC, dan action menu.

### 8.4 Wizard Pembuatan LPJ

Step:

1. Identitas
2. Kegiatan
3. Isi LPJ
4. Anggaran
5. Transaksi
6. Dokumentasi
7. Tinjau & Ajukan

Desktop memakai stepper vertikal 240 px di kiri, form 7 kolom, dan panel kelengkapan 3 kolom. Mobile memakai progress `Langkah 3 dari 7`.

Footer sticky: Kembali, status autosave, Simpan & lanjut. Keluar dari halaman ketika ada perubahan belum tersimpan memunculkan peringatan. Pengajuan hanya tersedia pada langkah terakhir.

### 8.5 Editor Anggaran

- Tabel editable dengan kategori, uraian, volume, satuan, harga satuan, subtotal, dan aksi.
- Total sticky di bawah.
- Tambah item inline atau melalui modal mobile.
- Import Excel memiliki tahap unggah, pemetaan/validasi, preview, lalu commit.
- Kesalahan impor ditampilkan per baris dan dapat diunduh.

### 8.6 Editor Transaksi

Layout desktop dua panel: daftar transaksi 7 kolom dan form/detail 5 kolom. Ringkasan atas menampilkan Anggaran, Realisasi, Selisih, dan Serapan.

Form memuat item anggaran, kategori, tanggal, nomor bukti, penerima, uraian, bruto, pajak, potongan, netto, catatan, dan bukti. Bila item over-budget, tampilkan banner amber beserta dampaknya terhadap total.

### 8.7 Halaman Detail LPJ

Mengikuti komposisi utama referensi:

- Breadcrumb dan action bar.
- Hero card biru 8 kolom berisi judul, nomor, unit, status, PIC, periode, dan progress.
- Statistics card 4 kolom berisi Anggaran, Realisasi, Selisih, Serapan, dan kelengkapan.
- Ringkasan naratif di bawah hero.
- Tab detail.
- Panel tindakan/timeline di sisi kanan pada layar besar.

Action berubah berdasarkan status dan izin: Edit, Ajukan, Mulai Verifikasi, Minta Revisi, Verifikasi, Setujui, Tolak, Ekspor, Arsipkan.

### 8.8 Tab Ringkasan

- Informasi kegiatan.
- Capaian utama dan evaluasi.
- Kartu tim: PIC, verifikator, approver.
- Checklist kelengkapan.
- Timeline status ringkas.

### 8.9 Tab Isi LPJ

Bagian naratif dalam accordion/kartu sesuai urutan template. Mode baca menampilkan rich text yang disanitasi. Temuan pemeriksaan tampil inline di bagian terkait dengan badge jumlah komentar.

### 8.10 Tab Keuangan

- Empat metric cards.
- Bar horizontal anggaran vs realisasi per kategori.
- Tabel item anggaran dan transaksi.
- Toggle `Tampilkan hanya selisih/over-budget`.
- Justifikasi over-budget tampil dalam warning card.
- Total selalu sticky pada tabel panjang.

### 8.11 Tab Lampiran

Subtab Dokumentasi, Bukti Transaksi, dan Lampiran Lain. Dokumentasi menggunakan grid gambar; file lain menggunakan list dengan ikon tipe, nama, ukuran, kategori, pengunggah, dan tanggal.

Preview dibuka dalam modal/drawer aman. Tombol unduh hanya tampil bila pengguna memiliki izin.

### 8.12 Tab Pemeriksaan

- Status cycle dan step saat ini.
- Checklist verifikasi.
- Daftar temuan dengan severity, referensi, penulis, status penyelesaian.
- Timeline keputusan.
- Panel sticky berisi aksi sesuai peran.

Permintaan revisi wajib mengisi komentar dan minimal satu temuan. Penolakan final menampilkan konfirmasi berlapis dengan konsekuensi yang jelas.

### 8.13 Tab Versi & Audit

Daftar versi, jenis snapshot, pembuat, waktu, checksum singkat, status ekspor, dan aksi preview. Perbandingan versi menyorot bagian berubah, transaksi tambah/hapus/ubah, serta perubahan total. Audit sensitif hanya tampil sesuai permission.

### 8.14 Halaman Persetujuan

Queue kerja menggunakan tabel dengan filter unit, umur pengajuan, nilai, dan status. Baris menampilkan SLA/umur secara netral lalu warning ketika melewati ambang. Bulk approval tidak tersedia; setiap keputusan harus melalui pemeriksaan individual.

### 8.15 Preview dan Ekspor

Preview memakai area dokumen rasio A4 dengan toolbar zoom, halaman, dan status versi. Panel kanan menjelaskan apakah dokumen Draft atau Final. Tombol ekspor menunjukkan queued/processing/completed/failed dan menyediakan retry bila diizinkan.

### 8.16 Arsip

Tampilan pencarian berfokus pada nomor, judul, tahun, unit, PIC, dan checksum. Hasil approved/archived tidak memiliki aksi edit. Filter dapat disimpan pada level pengguna bila fitur tersebut diaktifkan kemudian.

### 8.17 Master Data

Gunakan pola index table + drawer form. Record terpakai dinonaktifkan, bukan dihapus. Perubahan berisiko menampilkan jumlah data yang terdampak. Tahun anggaran aktif dan default memiliki indikator jelas.

### 8.18 Pengguna dan Hak Akses

- Daftar pengguna dengan status, peran, unit, login terakhir.
- Form pengguna dipisah menjadi Identitas, Penugasan Unit, Peran & Izin, dan Keamanan.
- Permission efektif dapat dilihat sebelum simpan.
- Menonaktifkan pengguna menjelaskan bahwa sesi aktif akan dicabut.

### 8.19 Pengaturan Branding Instansi

Desktop memakai form 7 kolom dan live preview 5 kolom. Bagian: Identitas, Kontak, Logo/Kop, Warna, Format Dokumen, Penomoran, Lokal/Waktu, dan Email.

Preview mencakup sidebar, header, tombol, badge, serta halaman pertama PDF. Sistem memperingatkan warna yang tidak memenuhi kontras dan menyediakan reset ke default.

### 8.20 Template LPJ

Builder dua panel: daftar bagian yang dapat diurutkan dan konfigurasi bagian aktif. Perubahan template dibuat sebagai versi baru; tombol publikasi menjelaskan bahwa perubahan hanya berlaku pada LPJ baru.

### 8.21 Audit Log

Tabel baca-saja dengan filter aktor, aksi, objek, tanggal, dan IP. Drawer detail menampilkan before/after yang sudah disanitasi. Tidak ada tombol edit atau hapus.

### 8.22 Notifikasi

Bell membuka drawer dengan tab Belum Dibaca/Semua. Item berisi ikon jenis, kalimat aksi, objek LPJ, waktu relatif, dan tautan konteks. Halaman penuh tersedia untuk histori. Email menggunakan konten ringkas dan tautan login, tanpa rincian keuangan sensitif.

### 8.23 Verifikasi QR Publik

Halaman publik sederhana tanpa sidebar:

- Logo dan nama instansi.
- Ikon serta label status valid, dicabut, tidak ditemukan, atau kedaluwarsa.
- Nomor LPJ, judul, versi, tanggal persetujuan, tanggal terbit, dan checksum.
- Penjelasan bahwa halaman tidak menampilkan rincian keuangan.
- Kontak instansi opsional.

Tidak ada tombol unduh PDF. Tambahkan `noindex, nofollow`, rate-limit response yang ramah, dan hindari pesan yang membocorkan data ketika token salah.

## 9. Pola Status dan Umpan Balik

### 9.1 Loading

- Skeleton untuk dashboard/card/tabel awal.
- Spinner hanya untuk aksi singkat.
- Progress determinate untuk upload dan ekspor bila tersedia.
- Tombol yang sedang memproses dinonaktifkan dan mempertahankan label konteks.

### 9.2 Empty State

Empty state berisi judul, alasan singkat, dan satu tindakan relevan. Contoh: `Belum ada LPJ` + `Buat LPJ pertama`. Jangan menampilkan ilustrasi besar pada tabel administratif padat.

### 9.3 Error

- Error field berada tepat di bawah field.
- Error form menyediakan summary di atas dan link ke field.
- Error sistem menampilkan request ID tanpa stack trace.
- Data input dipertahankan bila aman setelah kegagalan.

### 9.4 Offline/Koneksi Putus

Banner persistent menjelaskan bahwa perubahan belum dapat disimpan. Autosave mencoba ulang dengan backoff. Jangan menampilkan status `Tersimpan` sebelum server mengonfirmasi.

### 9.5 Konflik Edit

Jika `lock_version` berubah, tampilkan dialog: muat versi terbaru atau salin input pengguna. Jangan menimpa perubahan pengguna lain secara diam-diam.

## 10. Validasi Form

1. Validasi ringan saat blur; validasi penuh saat melanjutkan langkah atau submit.
2. Pesan menggunakan bahasa langsung: `Tanggal selesai harus setelah tanggal mulai`.
3. Field uang menerima digit dan separator lokal, tetapi dikirim sebagai nilai kanonik.
4. Tanggal ditampilkan `DD/MM/YYYY`, disimpan dalam format server.
5. Rich text membatasi heading, paragraf, list, emphasis, link aman, dan tabel sederhana.
6. Tombol submit tidak hanya dinonaktifkan; bila diklik, pengguna diarahkan ke masalah yang menghalangi.

## 11. Aksesibilitas

- Target WCAG 2.1 AA.
- Kontras teks normal minimal 4.5:1 dan teks besar 3:1.
- Target sentuh minimum 44×44 px pada mobile.
- Urutan fokus mengikuti urutan visual.
- Skip link menuju konten utama.
- Sidebar, tab, modal, menu, dan accordion memakai semantic roles serta keyboard pattern yang benar.
- Status autosave dan hasil aksi diumumkan melalui `aria-live` dengan tingkat yang sesuai.
- Grafik memiliki alternatif tabel/teks.
- Tooltip bukan satu-satunya tempat informasi penting.
- Error summary menerima fokus setelah submit gagal.

## 12. Responsivitas per Fitur

| Fitur | Desktop | Tablet | Mobile |
|---|---|---|---|
| Sidebar | 272/80 px | 80 px/drawer | Drawer |
| Dashboard cards | 4 kolom | 2 kolom | 1 kolom |
| Detail LPJ | 8:4 | 1 kolom | 1 kolom |
| Wizard | stepper kiri | stepper ringkas | progres numerik |
| Tabel LPJ | tabel penuh | scroll/kolom prioritas | card list |
| Editor transaksi | list + panel | stacked | halaman form |
| Approval panel | drawer kanan | drawer | bottom sheet/halaman |
| PDF preview | dokumen + panel | dokumen | metadata + buka preview |

## 13. Konten dan Istilah

Gunakan istilah konsisten:

- `LPJ`, bukan bergantian dengan `laporan` pada label status.
- `Pembuat LPJ`, `Verifikator`, dan `Approver` pada bantuan; jabatan resmi ditampilkan dari konfigurasi.
- `Realisasi`, bukan `pengeluaran aktual`.
- `Perlu revisi`, bukan `gagal`.
- `Ditolak` hanya untuk keputusan final.
- `Simpan sebagai draft`, `Ajukan LPJ`, `Minta revisi`, `Verifikasi`, `Setujui LPJ`, dan `Tolak LPJ` untuk tombol keputusan.

Format angka: `Rp12.500.000`, format tanggal `14 Agustus 2026`, dan waktu mengikuti zona waktu instansi.

## 14. Tailwind Component Mapping

Gunakan CSS variables untuk token white-label, lalu expose ke konfigurasi Tailwind:

```css
:root {
  --brand-primary: #078BD2;
  --brand-secondary: #0756C9;
  --sidebar-bg: #121827;
  --page-bg: #F5F7FA;
  --surface: #FFFFFF;
  --border: #E3E8EF;
  --text-primary: #17202E;
}
```

Blade components minimum:

```text
x-app-shell, x-sidebar, x-topbar, x-breadcrumbs
x-page-header, x-card, x-metric-card, x-hero-card
x-button, x-icon-button, x-badge, x-alert
x-form.input, x-form.select, x-form.money, x-form.date
x-form.rich-text, x-form.file-upload, x-form.error-summary
x-table, x-pagination, x-tabs, x-modal, x-drawer
x-empty-state, x-skeleton, x-toast, x-timeline
x-status-badge, x-budget-summary, x-approval-actions
```

Komponen menerima varian terbatas; hindari class string bebas dari database.

## 15. Acceptance Checklist Desain

- Semua halaman pada PRD memiliki spesifikasi layar.
- Semua status memiliki label, badge, dan tindakan yang konsisten.
- Semua tindakan bisnis kritis memiliki loading, sukses, error, dan konfirmasi.
- Anggaran, realisasi, selisih, dan over-budget terlihat tanpa perhitungan manual.
- Revisi dapat ditautkan ke konteks yang tepat.
- UI tidak menampilkan tindakan yang tidak diizinkan dan server tetap menolaknya.
- Desktop, tablet, dan mobile mendukung alur create-submit-review-approve-export.
- Keyboard, screen reader, kontras, focus management, dan reduced motion teruji.
- Branding instansi tidak merusak layout atau aksesibilitas.
- Halaman QR publik hanya memuat metadata yang diizinkan.
