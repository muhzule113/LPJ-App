# Arsitektur dan Skema Sistem LPJ

## 1. Tujuan Dokumen

Dokumen ini menjadi acuan implementasi arsitektur, migration, model Eloquent, policy, service/action, job, serta integritas data untuk Sistem LPJ. Istilah status, peran, dan aturan bisnis mengikuti `prd.md`.

## 2. Stack dan Baseline Teknis

| Lapisan | Teknologi |
|---|---|
| Runtime | PHP 8.3+ |
| Framework | Laravel 13 |
| Database | MySQL 8, InnoDB, `utf8mb4` |
| UI server-driven | Blade + Livewire |
| Interaksi ringan | Alpine.js |
| Styling | Tailwind CSS |
| Build | Vite |
| Queue | Database untuk lokal; Redis direkomendasikan untuk produksi |
| Cache/session | Redis direkomendasikan; database/file untuk pengembangan |
| File | Disk private lokal atau object storage S3-compatible |
| PDF | HTML/CSS melalui headless Chromium |
| Excel | Writer XLSX yang kompatibel dengan Laravel |
| QR | QR SVG/PNG berisi URL token verifikasi |

Semua timestamp disimpan dalam UTC dan dikonversi ke zona waktu instansi saat ditampilkan. Nilai uang memakai `DECIMAL(18,2)`; tipe `FLOAT`/`DOUBLE` dilarang untuk data keuangan.

## 3. Prinsip Arsitektur

1. **Modular monolith:** satu aplikasi Laravel dengan batas domain yang jelas, bukan microservices.
2. **Thin Livewire components:** komponen mengelola state UI; aturan bisnis berada pada action/service domain.
3. **Server-authoritative:** seluruh permission, perhitungan, transisi status, dan validasi penting dijalankan ulang di server.
4. **Immutable approval:** keputusan dan snapshot versi tidak diedit; koreksi menghasilkan record baru.
5. **Private by default:** file transaksi dan lampiran tidak berada pada public disk.
6. **Auditable:** tindakan sensitif menghasilkan audit log di dalam transaksi yang sama bila memungkinkan.
7. **Idempotent jobs:** ekspor dan notifikasi aman dijalankan ulang.

## 4. Modul Aplikasi

```text
app/
├── Domain/
│   ├── Organization/   # identitas, unit, tahun, pejabat, penomoran
│   ├── Identity/       # pengguna, peran, permission, cakupan unit
│   ├── Lpj/            # LPJ, template, bagian, status, versi
│   ├── Finance/        # anggaran, transaksi, pajak, validasi total
│   ├── Workflow/       # verifikasi, temuan, keputusan, histori
│   ├── Documents/      # file private, PDF, Excel, QR, checksum
│   └── Audit/          # audit trail dan observabilitas
├── Livewire/
├── Policies/
├── Jobs/
├── Events/
└── Listeners/
```

Setiap domain dapat memiliki `Actions`, `Data`, `Enums`, `Models`, `Rules`, dan `Services`. Pengaksesan database lintas domain dilakukan melalui model/action yang terdokumentasi, bukan query acak di komponen UI.

## 5. Konvensi Database

- Primary key internal: `BIGINT UNSIGNED AUTO_INCREMENT`.
- Public identifier: `public_id CHAR(26)` ULID, unique.
- Foreign key: `<entity>_id BIGINT UNSIGNED`.
- Boolean: `BOOLEAN`/`TINYINT(1)`.
- Status: `VARCHAR(40)` yang dipetakan ke PHP backed enum.
- JSON hanya untuk snapshot, konfigurasi fleksibel, dan metadata; data yang dicari/filter tetap dinormalisasi.
- Kolom umum: `created_at`, `updated_at`; `deleted_at` hanya untuk entitas yang boleh dinonaktifkan/soft-delete.
- Nama tabel dan kolom menggunakan `snake_case` bahasa Inggris agar mengikuti ekosistem Laravel.
- Semua index dan foreign key diberi nama eksplisit bila mendekati batas panjang MySQL.

## 6. ERD

```mermaid
erDiagram
    organizations ||--|| organization_settings : has
    organizations ||--o{ units : owns
    organizations ||--o{ fiscal_years : owns
    organizations ||--o{ officials : appoints
    organizations ||--o{ lpj_templates : configures
    organizations ||--o{ document_number_sequences : configures

    units ||--o{ units : parent_of
    users ||--o{ user_unit_assignments : assigned
    units ||--o{ user_unit_assignments : scopes
    users ||--o{ model_has_roles : receives
    roles ||--o{ model_has_roles : assigned
    roles ||--o{ role_has_permissions : grants
    permissions ||--o{ role_has_permissions : included

    fiscal_years ||--o{ programs : contains
    programs ||--o{ activities : contains
    units ||--o{ activities : manages
    expense_categories ||--o{ lpj_budget_items : classifies
    measurement_units ||--o{ lpj_budget_items : measures

    lpj_templates ||--o{ lpj_template_sections : defines
    activities ||--o{ lpjs : reported_by
    units ||--o{ lpjs : owns
    users ||--o{ lpjs : creates
    lpjs ||--o{ lpj_sections : contains
    lpjs ||--o{ lpj_budget_items : budgets
    lpjs ||--o{ lpj_transactions : realizes
    lpj_budget_items ||--o{ lpj_transactions : matched_to

    lpj_transactions ||--o{ transaction_files : evidenced_by
    files ||--o{ transaction_files : referenced
    lpjs ||--o{ lpj_attachments : attaches
    files ||--o{ lpj_attachments : referenced
    lpjs ||--o{ lpj_documentations : documents
    files ||--o{ lpj_documentations : referenced

    lpjs ||--o{ approval_cycles : undergoes
    approval_cycles ||--o{ approval_steps : contains
    approval_steps ||--o{ review_findings : raises
    users ||--o{ approval_steps : decides
    lpjs ||--o{ lpj_status_histories : tracks

    lpjs ||--o{ lpj_versions : snapshots
    lpj_versions ||--o{ document_exports : renders
    lpj_versions ||--o| verification_tokens : verifies
    document_exports }o--|| files : stores
    users ||--o{ audit_logs : acts
```

## 7. Kamus Data

### 7.1 Organisasi dan Konfigurasi

#### `organizations`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `public_id` | CHAR(26) | unique, ULID |
| `name` | VARCHAR(180) | wajib |
| `short_name` | VARCHAR(50) | nullable |
| `legal_identifier` | VARCHAR(100) | nullable |
| `address` | TEXT | nullable |
| `phone` | VARCHAR(30) | nullable |
| `email` | VARCHAR(180) | nullable |
| `website` | VARCHAR(255) | nullable |
| `logo_file_id` | BIGINT UNSIGNED | nullable FK `files.id`, restrict |
| `letterhead_file_id` | BIGINT UNSIGNED | nullable FK `files.id`, restrict |
| `is_active` | BOOLEAN | default true |
| timestamps | TIMESTAMP | wajib |

Aturan aplikasi memastikan hanya satu organisasi aktif. Mengubah identitas tidak mengubah snapshot LPJ yang sudah diajukan.

#### `organization_settings`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `organization_id` | BIGINT UNSIGNED | unique FK, cascade |
| `locale` | VARCHAR(10) | default `id` |
| `timezone` | VARCHAR(64) | konfigurabel |
| `currency_code` | CHAR(3) | default `IDR` |
| `primary_color` | CHAR(7) | default `#078BD2` |
| `secondary_color` | CHAR(7) | default `#0756C9` |
| `document_footer` | TEXT | nullable |
| `mail_from_name` | VARCHAR(180) | nullable |
| `settings_json` | JSON | fitur non-queryable |
| timestamps | TIMESTAMP | wajib |

#### `units`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id`, `public_id` | BIGINT, CHAR(26) | PK, unique |
| `organization_id` | BIGINT UNSIGNED | FK, cascade |
| `parent_id` | BIGINT UNSIGNED | nullable self-FK, restrict |
| `code` | VARCHAR(30) | unique per organisasi |
| `name` | VARCHAR(150) | wajib |
| `description` | TEXT | nullable |
| `is_active` | BOOLEAN | default true |
| `sort_order` | SMALLINT UNSIGNED | default 0 |
| timestamps, `deleted_at` | TIMESTAMP | soft delete |

Index: `(organization_id, is_active)`, `(parent_id, sort_order)`. Unit yang telah dipakai hanya boleh dinonaktifkan/soft-delete.

#### `fiscal_years`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `organization_id` | BIGINT UNSIGNED | FK, cascade |
| `year` | SMALLINT UNSIGNED | unique per organisasi |
| `starts_on`, `ends_on` | DATE | wajib, start <= end |
| `status` | VARCHAR(20) | `planned`, `active`, `closed` |
| timestamps | TIMESTAMP | wajib |

Hanya satu tahun berstatus `active`; enforced melalui service transaction dan lock.

#### `programs`

`id`, `public_id`, `fiscal_year_id` FK, `code`, `name`, `description`, `is_active`, timestamps, `deleted_at`. Unique `(fiscal_year_id, code)`; index `(fiscal_year_id, is_active)`.

#### `activities`

`id`, `public_id`, `program_id` FK, `unit_id` FK, `code`, `name`, `description`, `planned_start_date`, `planned_end_date`, `budget_ceiling DECIMAL(18,2) nullable`, `is_active`, timestamps, `deleted_at`. Unique `(program_id, code)`; index `(unit_id, planned_start_date)`.

#### `expense_categories`

`id`, `code`, `name`, `description`, `requires_receipt BOOLEAN default true`, `is_active`, `sort_order`, timestamps, `deleted_at`. `code` unique.

#### `measurement_units`

`id`, `code`, `name`, `is_active`, timestamps. `code` unique. Contoh: orang, paket, hari, unit.

#### `officials`

`id`, `public_id`, `organization_id` FK, `unit_id` nullable FK, `user_id` nullable FK, `name`, `employee_number` nullable, `position`, `valid_from`, `valid_until` nullable, `is_active`, timestamps, `deleted_at`. Index `(organization_id, is_active, valid_from)`.

#### `document_number_sequences`

`id`, `organization_id` FK, `unit_id` nullable FK, `document_type`, `fiscal_year`, `prefix_pattern`, `last_number BIGINT UNSIGNED default 0`, timestamps. Unique `(organization_id, unit_id, document_type, fiscal_year)`. Pengambilan nomor memakai `SELECT ... FOR UPDATE` di dalam transaksi.

### 7.2 Identitas dan Otorisasi

#### `users`

Tabel autentikasi Laravel dengan tambahan `public_id`, `employee_number` nullable, `phone` nullable, `avatar_file_id` nullable FK, `is_active`, `last_login_at`, `last_login_ip`, `email_verified_at`, `remember_token`, timestamps, dan `deleted_at`. Email unique secara case-insensitive pada level aplikasi dan index database yang sesuai collation.

#### `user_unit_assignments`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `user_id` | BIGINT UNSIGNED | FK, cascade |
| `unit_id` | BIGINT UNSIGNED | FK, cascade |
| `scope` | VARCHAR(20) | `own`, `unit`, `subtree` |
| `is_primary` | BOOLEAN | default false |
| timestamps | TIMESTAMP | wajib |

Unique `(user_id, unit_id)`; maksimal satu penugasan primary per pengguna ditegakkan oleh service.

#### RBAC

Gunakan tabel `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, dan `role_has_permissions`. Permission minimum:

```text
settings.manage, users.manage, roles.manage, masters.manage,
lpj.view, lpj.create, lpj.update, lpj.submit,
lpj.verify, lpj.approve, lpj.archive,
exports.create, files.download_sensitive, audit.view
```

Policy menggabungkan permission, unit scope, status LPJ, kepemilikan, dan separation of duties.

### 7.3 Template dan LPJ

#### `lpj_templates`

`id`, `public_id`, `organization_id` FK, `name`, `description`, `version SMALLINT UNSIGNED`, `is_default`, `is_active`, timestamps. Unique `(organization_id, name, version)`.

#### `lpj_template_sections`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `lpj_template_id` | BIGINT UNSIGNED | FK, cascade |
| `key` | VARCHAR(80) | unique per template |
| `title` | VARCHAR(180) | wajib |
| `description` | TEXT | nullable |
| `field_type` | VARCHAR(30) | `rich_text`, `text`, `number`, `date`, `select`, `multiselect`, `file` |
| `options_json` | JSON | nullable |
| `validation_json` | JSON | aturan tambahan |
| `is_required` | BOOLEAN | default false |
| `sort_order` | SMALLINT UNSIGNED | wajib |
| timestamps | TIMESTAMP | wajib |

#### `lpjs`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `public_id` | CHAR(26) | unique |
| `organization_id` | BIGINT UNSIGNED | FK, restrict |
| `unit_id` | BIGINT UNSIGNED | FK, restrict |
| `fiscal_year_id` | BIGINT UNSIGNED | FK, restrict |
| `activity_id` | BIGINT UNSIGNED | nullable FK, restrict |
| `lpj_template_id` | BIGINT UNSIGNED | FK, restrict |
| `created_by` | BIGINT UNSIGNED | FK users, restrict |
| `responsible_user_id` | BIGINT UNSIGNED | FK users, restrict |
| `draft_number` | VARCHAR(50) | unique |
| `official_number` | VARCHAR(100) | nullable unique |
| `title` | VARCHAR(255) | wajib |
| `location` | VARCHAR(255) | nullable |
| `starts_at`, `ends_at` | DATETIME | wajib, UTC |
| `participant_count` | INT UNSIGNED | nullable |
| `status` | VARCHAR(40) | index, PHP enum |
| `revision_number` | SMALLINT UNSIGNED | default 0 |
| `lock_version` | INT UNSIGNED | default 1 |
| `over_budget_justification` | TEXT | nullable |
| `submitted_at`, `verified_at`, `approved_at`, `archived_at` | DATETIME | nullable |
| `approved_version_id` | BIGINT UNSIGNED | nullable FK `lpj_versions.id`, set null |
| timestamps, `deleted_at` | TIMESTAMP | soft delete hanya draft |

Index: `(unit_id, fiscal_year_id, status)`, `(created_by, status)`, `(official_number)`, FULLTEXT opsional pada `title` setelah pengukuran kebutuhan. Check aplikasi: `starts_at <= ends_at`.

#### `lpj_sections`

`id`, `lpj_id` FK cascade, `template_section_id` nullable FK set null, `section_key`, `title`, `field_type`, `content_json`, `is_required`, `sort_order`, `template_snapshot_json`, timestamps. Unique `(lpj_id, section_key)`. HTML rich text wajib disanitasi dengan allowlist sebelum disimpan dan dirender.

### 7.4 Anggaran dan Transaksi

#### `lpj_budget_items`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id`, `public_id` | BIGINT, CHAR(26) | PK, unique |
| `lpj_id` | BIGINT UNSIGNED | FK cascade |
| `expense_category_id` | BIGINT UNSIGNED | FK restrict |
| `measurement_unit_id` | BIGINT UNSIGNED | nullable FK restrict |
| `code` | VARCHAR(50) | nullable |
| `description` | VARCHAR(500) | wajib |
| `volume` | DECIMAL(14,2) | > 0 |
| `unit_price` | DECIMAL(18,2) | >= 0 |
| `budgeted_amount` | DECIMAL(18,2) | hasil server-side |
| `sort_order` | SMALLINT UNSIGNED | default 0 |
| timestamps, `deleted_at` | TIMESTAMP | soft delete saat editable |

Index `(lpj_id, expense_category_id, sort_order)`. `budgeted_amount` diverifikasi ulang saat submit dan snapshot.

#### `lpj_transactions`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id`, `public_id` | BIGINT, CHAR(26) | PK, unique |
| `lpj_id` | BIGINT UNSIGNED | FK cascade |
| `lpj_budget_item_id` | BIGINT UNSIGNED | nullable FK restrict |
| `expense_category_id` | BIGINT UNSIGNED | FK restrict |
| `transaction_date` | DATE | wajib |
| `receipt_number` | VARCHAR(100) | nullable |
| `payee_name` | VARCHAR(180) | wajib |
| `description` | VARCHAR(500) | wajib |
| `gross_amount` | DECIMAL(18,2) | > 0 |
| `tax_amount` | DECIMAL(18,2) | default 0, >= 0 |
| `other_deduction` | DECIMAL(18,2) | default 0, >= 0 |
| `net_amount` | DECIMAL(18,2) | hasil server-side, >= 0 |
| `notes` | TEXT | nullable |
| timestamps, `deleted_at` | TIMESTAMP | soft delete saat editable |

Index `(lpj_id, transaction_date)`, `(lpj_budget_item_id)`, `(expense_category_id)`. Check aplikasi: pajak + potongan <= bruto.

### 7.5 File, Bukti, dan Lampiran

#### `files`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id`, `public_id` | BIGINT, CHAR(26) | PK, unique |
| `disk` | VARCHAR(50) | wajib, private disk |
| `path` | VARCHAR(500) | unique |
| `original_name` | VARCHAR(255) | metadata, disanitasi |
| `mime_type` | VARCHAR(100) | hasil inspeksi server |
| `extension` | VARCHAR(20) | tervalidasi |
| `size_bytes` | BIGINT UNSIGNED | wajib |
| `sha256` | CHAR(64) | index |
| `uploaded_by` | BIGINT UNSIGNED | FK users, restrict |
| `scan_status` | VARCHAR(20) | `pending`, `clean`, `rejected`, `failed` |
| `scanned_at` | DATETIME | nullable |
| timestamps, `deleted_at` | TIMESTAMP | soft delete + delayed purge |

#### `transaction_files`

`id`, `lpj_transaction_id` FK cascade, `file_id` FK restrict, `file_role` (`receipt`, `invoice`, `tax`, `other`), `sort_order`, timestamps. Unique `(lpj_transaction_id, file_id)`.

#### `lpj_attachments`

`id`, `lpj_id` FK cascade, `file_id` FK restrict, `category`, `title`, `description`, `is_required`, `sort_order`, timestamps. Unique `(lpj_id, file_id)`.

#### `lpj_documentations`

`id`, `lpj_id` FK cascade, `file_id` FK restrict, `caption`, `taken_at` nullable, `location` nullable, `sort_order`, timestamps. Hanya file gambar yang lolos validasi.

Penghapusan record relasi tidak langsung menghapus objek storage. Job pembersihan menghapus file orphan setelah masa tunggu tujuh hari dan memastikan file tidak direferensikan.

### 7.6 Workflow dan Histori

#### `approval_cycles`

`id`, `lpj_id` FK cascade, `cycle_number SMALLINT UNSIGNED`, `started_by` FK users, `started_at`, `completed_at` nullable, `outcome` nullable (`revision`, `approved`, `rejected`), timestamps. Unique `(lpj_id, cycle_number)`.

#### `approval_steps`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `approval_cycle_id` | BIGINT UNSIGNED | FK cascade |
| `step_type` | VARCHAR(20) | `verification`, `approval` |
| `sequence` | SMALLINT UNSIGNED | 1 verifier, 2 approver |
| `assigned_to` | BIGINT UNSIGNED | nullable FK users, restrict |
| `acted_by` | BIGINT UNSIGNED | nullable FK users, restrict |
| `status` | VARCHAR(20) | `pending`, `in_progress`, `revision`, `verified`, `approved`, `rejected`, `cancelled` |
| `decision_note` | TEXT | nullable; wajib untuk revisi/tolak |
| `started_at`, `acted_at` | DATETIME | nullable |
| timestamps | TIMESTAMP | wajib |

Unique `(approval_cycle_id, sequence)`. Service menolak bila aktor adalah Pembuat atau sudah bertindak pada tahap konflik.

#### `review_findings`

`id`, `approval_step_id` FK cascade, `finding_type`, `reference_type` nullable, `reference_public_id` nullable, `message TEXT`, `severity` (`info`, `warning`, `error`), `is_resolved`, `resolved_by` nullable FK, `resolved_at` nullable, `resolution_note` nullable, timestamps. Referensi kontekstual tidak dipakai sebagai otorisasi; akses selalu diturunkan dari LPJ pada approval step.

#### `lpj_status_histories`

`id`, `lpj_id` FK cascade, `from_status` nullable, `to_status`, `actor_id` nullable FK set null, `approval_cycle_id` nullable FK set null, `reason` nullable, `metadata_json` nullable, `occurred_at`, timestamps. Append-only; update/delete dilarang melalui aplikasi.

### 7.7 Versioning, Ekspor, dan QR

#### `lpj_versions`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id`, `public_id` | BIGINT, CHAR(26) | PK, unique |
| `lpj_id` | BIGINT UNSIGNED | FK cascade |
| `version_number` | SMALLINT UNSIGNED | urut per LPJ |
| `version_type` | VARCHAR(20) | `submission`, `approved`, `correction` |
| `previous_version_id` | BIGINT UNSIGNED | nullable self-FK restrict |
| `snapshot_json` | JSON | seluruh data renderable |
| `checksum_sha256` | CHAR(64) | unique |
| `created_by` | BIGINT UNSIGNED | FK users, restrict |
| `created_at` | TIMESTAMP | immutable |

Unique `(lpj_id, version_number)`. Checksum dihitung dari canonical JSON dengan urutan key stabil dan format angka konsisten.

#### `document_exports`

`id`, `public_id`, `lpj_version_id` FK cascade, `format` (`pdf`, `xlsx`), `status` (`queued`, `processing`, `completed`, `failed`), `file_id` nullable FK restrict, `requested_by` FK users, `idempotency_key CHAR(64)` unique, `error_code` nullable, `error_message` nullable dan disanitasi, `started_at`, `completed_at`, `expires_at` nullable, timestamps. Index `(lpj_version_id, format, status)`.

#### `verification_tokens`

`id`, `lpj_version_id` unique FK cascade, `token_hash CHAR(64)` unique, `is_active`, `issued_at`, `revoked_at` nullable, `revoked_by` nullable FK users, `revocation_reason` nullable, `last_accessed_at` nullable, `access_count BIGINT default 0`, timestamps. Token mentah hanya dimasukkan ke QR dan tidak disimpan.

### 7.8 Notifikasi dan Audit

#### `notifications`

Gunakan struktur database notification Laravel: UUID `id`, `type`, `notifiable_type`, `notifiable_id`, `data JSON`, `read_at`, timestamps. Index `(notifiable_type, notifiable_id, read_at)`.

#### `audit_logs`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `request_id` | CHAR(36) | index |
| `actor_id` | BIGINT UNSIGNED | nullable FK users set null |
| `action` | VARCHAR(100) | index |
| `auditable_type` | VARCHAR(120) | nullable |
| `auditable_id` | BIGINT UNSIGNED | nullable |
| `before_json`, `after_json` | JSON | nullable, secret disaring |
| `ip_address` | VARCHAR(45) | nullable |
| `user_agent` | VARCHAR(500) | nullable |
| `occurred_at` | DATETIME | index |

Index `(auditable_type, auditable_id, occurred_at)`, `(actor_id, occurred_at)`. Append-only dan tidak terkena cascade delete objek bisnis.

## 8. Enum Aplikasi

```php
LpjStatus: draft, submitted, under_verification, revision_required,
           verified, pending_approval, approved, rejected, archived

ApprovalStepType: verification, approval
ApprovalStepStatus: pending, in_progress, revision, verified,
                    approved, rejected, cancelled

ExportFormat: pdf, xlsx
ExportStatus: queued, processing, completed, failed
FileScanStatus: pending, clean, rejected, failed
```

Enum disimpan sebagai string agar data tetap mudah dibaca dan deployment tidak membutuhkan perubahan native `ENUM` setiap kali nilai aplikasi berkembang.

## 9. Transaksi Bisnis Kritis

### 9.1 Submit LPJ

1. Lock row `lpjs` dan periksa `lock_version`.
2. Authorize `submit` melalui policy.
3. Jalankan validasi lengkap, hitung ulang seluruh nilai, dan pastikan file wajib bersih.
4. Pastikan justifikasi over-budget tersedia bila diperlukan.
5. Buat canonical snapshot dan `lpj_versions` bertipe `submission`.
6. Buat `approval_cycles` dan dua `approval_steps`.
7. Ubah status menjadi `submitted`, naikkan `lock_version`, simpan histori dan audit.
8. Commit; setelah commit, dispatch notifikasi.

### 9.2 Keputusan Verifikator

Lock LPJ, cycle, dan step aktif; cek aktor dan separation of duties. Keputusan revisi mengubah status menjadi `revision_required` dan membatalkan step setelahnya. Keputusan lolos mengubah status `verified`, menyelesaikan step verifikasi, mengaktifkan approval step, lalu menetapkan `pending_approval`.

### 9.3 Persetujuan Akhir

1. Lock LPJ, cycle, step, dan sequence nomor.
2. Cek status `pending_approval`, policy, unit scope, serta separation of duties.
3. Buat nomor resmi secara atomik.
4. Buat snapshot final baru bertipe `approved` dan checksum.
5. Set `approved_version_id`, status `approved`, `approved_at`, dan keputusan step.
6. Buat token QR dan audit log.
7. Commit; dispatch job PDF, XLSX, dan notifikasi setelah commit.

## 10. Route dan Antarmuka Aplikasi

### 10.1 Route Web Terautentikasi

```text
GET    /dashboard                         dashboard
GET    /lpj                               lpj.index
GET    /lpj/create                        lpj.create
GET    /lpj/{lpj:public_id}               lpj.show
GET    /lpj/{lpj:public_id}/edit          lpj.edit
POST   /lpj/{lpj:public_id}/submit        lpj.submit
POST   /lpj/{lpj:public_id}/verify/start  lpj.verify.start
POST   /lpj/{lpj:public_id}/verify        lpj.verify.decide
POST   /lpj/{lpj:public_id}/approve       lpj.approve.decide
POST   /lpj/{lpj:public_id}/archive       lpj.archive
POST   /lpj/{lpj:public_id}/exports       lpj.exports.store
GET    /exports/{export:public_id}         exports.download
GET    /files/{file:public_id}             files.download
GET    /settings/*                        settings.*
GET    /masters/*                         masters.*
GET    /users/*                           users.*
GET    /audit                             audit.index
```

Mutasi utama menggunakan controller/action eksplisit walaupun UI memakai Livewire, sehingga policy, rate limit, idempotency, dan audit tetap seragam.

### 10.2 Route Publik

```text
GET /verify/{token}  verification.show
```

Route dibatasi rate limit, memakai token high-entropy, tidak terindeks mesin pencari, dan tidak menerima ID internal.

## 11. Livewire Components Utama

```text
Dashboard/Overview
Lpj/IndexTable
Lpj/Wizard
Lpj/IdentityStep
Lpj/NarrativeStep
Lpj/BudgetEditor
Lpj/TransactionEditor
Lpj/DocumentationManager
Lpj/ReviewSubmit
Lpj/DetailTabs
Workflow/VerificationPanel
Workflow/ApprovalPanel
Documents/ExportPanel
Settings/OrganizationForm
Settings/TemplateBuilder
Masters/*Table
```

Komponen mengirim DTO ke action. Model tidak di-bind massal dari input tanpa allowlist.

## 12. Event, Listener, dan Job

### Events

- `LpjSubmitted`
- `LpjRevisionRequested`
- `LpjVerified`
- `LpjApproved`
- `LpjRejected`
- `DocumentExportCompleted`
- `DocumentExportFailed`

### Listeners

- Membuat database notification.
- Mengantre email.
- Memperbarui cache dashboard.
- Menulis integrasi observabilitas non-kritis.

### Jobs

- `GenerateLpjPdf`
- `GenerateLpjExcel`
- `SendQueuedNotification`
- `ScanUploadedFile`
- `PurgeOrphanedFiles`
- `PruneExpiredExports`
- `VerifyBackupHealth`

Job ekspor menerima `lpj_version_id`, bukan `lpj_id`, agar hasil tidak berubah bila LPJ memiliki versi baru.

## 13. Penyimpanan dan Keamanan File

1. Upload masuk ke area karantina private.
2. Server memvalidasi ukuran, MIME, signature, ekstensi, dan hash.
3. Scanner malware opsional tetapi antarmukanya wajib disiapkan; status `clean` diperlukan sebelum submit.
4. Path menggunakan ULID/random name, tidak memakai nama asli.
5. Unduhan melalui controller terotorisasi atau signed temporary URL berdurasi maksimum lima menit.
6. Header unduhan menggunakan `Content-Disposition`, `X-Content-Type-Options: nosniff`, dan CSP yang sesuai.
7. Gambar untuk PDF diproses ulang untuk menghapus metadata sensitif dan membatasi resolusi.

## 14. Migration dan Seeder

Urutan migration:

1. File dan organisasi.
2. Identitas/RBAC serta unit assignment.
3. Master tahun, program, kegiatan, kategori, satuan, pejabat, sequence.
4. Template dan LPJ.
5. Anggaran, transaksi, dokumentasi, lampiran.
6. Workflow dan histori.
7. Versioning, ekspor, token, notifikasi, audit.
8. Foreign key silang yang tidak dapat dibuat pada urutan awal.

Seeder minimum membuat organisasi placeholder, peran/permission, Super Admin dari environment variable, kategori biaya dasar, satuan dasar, dan template LPJ default. Seeder tidak boleh menyimpan kredensial produksi di kode.

## 15. Backup, Retensi, dan Pemulihan

- Backup database harian dan file sesuai RPO instansi; default RPO 24 jam.
- Retensi minimum 30 hari, disimpan terenkripsi di lokasi terpisah.
- Uji restore berkala ke lingkungan terisolasi.
- Dokumen approved, snapshot, keputusan, dan audit tidak dihapus melalui UI.
- Data draft yang dihapus dapat dipurge setelah retensi yang dikonfigurasi, default 90 hari.
- Ekspor dapat dibuat ulang dari snapshot; file ekspor sementara boleh kedaluwarsa tanpa kehilangan dokumen sumber.

## 16. Strategi Pengujian

### Unit

- Perhitungan subtotal, netto, total, selisih, dan persentase.
- Validasi over-budget dan justifikasi.
- State machine status.
- Canonical JSON dan checksum.
- Formatter nomor dokumen.

### Feature/Integration

- Policy untuk setiap peran dan unit scope.
- Separation of duties.
- Submit/revisi/verifikasi/approval/reject/archive.
- Concurrency nomor dokumen dan optimistic lock.
- Upload/unduh private dan penolakan MIME palsu.
- Ekspor selalu memakai snapshot.
- QR hanya menampilkan metadata minimum.
- Audit log tercipta untuk aksi wajib.

### Database

- Foreign key dan unique constraint.
- Cascade/restrict/set-null sesuai kamus data.
- Query daftar dan dashboard menggunakan indeks yang tepat.
- Migration dapat dijalankan dari database kosong dan rollback aman di lingkungan nonproduksi.

## 17. Checklist Integritas Implementasi

- Tidak ada nominal yang dihitung dari input client tanpa perhitungan ulang server.
- Tidak ada file sensitif pada public disk.
- Tidak ada keputusan tanpa aktor, waktu, dan status asal/tujuan.
- Tidak ada PDF final yang membaca data mutable langsung dari tabel LPJ.
- Tidak ada route mutasi tanpa policy dan CSRF protection.
- Tidak ada QR publik yang mengekspos ID internal, nominal, atau file.
- Tidak ada penghapusan histori, keputusan, snapshot approved, atau audit melalui aplikasi.
