# Rancangan ERD KONEKSA

Ruang lingkup: **FR-01-FR-33 (33 Kelompok Fitur / 66 Functional Requirements)** sesuai implementasi aktual di `origin/main` dan backlog Jira (`KSA`), menggunakan Laravel 13 dan MySQL 8 (Sail 8.4 / CI 8.0).

Dokumen ini adalah acuan rancangan data kanonis proyek KONEKSA yang telah disinkronkan dengan seluruh **30 berkas migrasi** di `database/migrations/` (**25 tabel domain** + 7 tabel infrastruktur Laravel = **32 tabel total**). Perubahan skema ke depan tetap memakai prinsip *minimum additive schema* (migrasi baru tanpa mengubah migrasi lama).

---

## 1. Keputusan Rancangan & Hasil Audit Arsitektur

### 1.1 Ketentuan Terkonfirmasi (Fakta Proposal & Kontrak Sistem)
- **Empat Role Pengguna Tetap**: Satu akun hanya memiliki satu peran (`role`) yang bersifat *immutable* setelah dibuat. Nilai kanonis di database mengikuti migrasi aktif dan seeder:
  - `'umkm'` — Pelaku UMKM (1 akun mengelola maksimal 1 profil usaha pada `businesses`).
  - `'mitra'` — Mitra Industri (1 akun mengelola maksimal 1 profil organisasi pada `partner_profiles`).
  - `'pemda'` — Petugas Pemerintah Daerah (akun dibuat oleh Superadmin, tidak memerlukan tabel profil terpisah).
  - `'admin'` — Superadmin / Admin Platform (pengelola teknis tertinggi untuk manajemen pengguna, provisioning akun Pemda, tindakan administratif lintas role, dan pengawasan audit trail).
- **Registrasi & Onboarding (`FR-01.1`, `KSA-10`)**:
  - Formulir registrasi publik (`/register`) **hanya** mengizinkan pilihan role `'umkm'` dan `'mitra'`. Pembuatan akun `'pemda'` atau `'admin'` lewat jalur publik dilarang keras.
  - Untuk menjaga isolasi modul antar-anggota tim, registrasi akun dapat langsung membuat entitas `users` terlebih dahulu (kardinalitas `0..1` ke `businesses`/`partner_profiles`), lalu pengguna menyelesaikan pengisian identitas awal usaha/organisasi pada alur onboarding profil (`FR-04.1` / `FR-16.1`), atau dibuat dalam satu transaksi apabila field wajib profil disertakan.
- **Autentikasi, Sesi Tunggal & Status Akun (`FR-01.2`, `FR-03`, `KSA-11`, `KSA-38`)**:
  - Status administratif akun disimpan pada `users.account_status` (`'enabled'` / `'disabled'`), terpisah dari verifikasi email (`email_verified_at`) dan verifikasi administratif usaha (`verification_requests`).
  - Satu sesi login aktif per akun ditegakkan melalui `users.current_session_id`. Login baru menggantikan sesi lama.
  - Nonaktivasi akun (`disabled`), penghapusan akun (*soft delete*), atau reset password wajib mencabut seluruh sesi pengguna di tabel `sessions` dan mengosongkan `current_session_id`.
  - Akun petugas `'pemda'` dibuat oleh `'admin'` dengan `must_change_password = true` dan wajib mengganti password sebelum mengakses fitur operasional.
- **Operasional UMKM (`FR-05`–`FR-09`)**:
  - Produk mendukung varian ukuran/warna (`product_variants`); perubahan stok wajib tercatat secara atomik bersama ledger `stock_movements` (`BR-02`).
  - Produk yang diarsipkan (`archived_at != null`) tidak dapat dipakai pada transaksi baru, tetapi riwayat transaksi tetap utuh (`BR-03`).
- **Direktori, Publikasi Performa & Kolaborasi (`FR-10`–`FR-12`, `FR-16`–`FR-18`, `FR-22`–`FR-25`, `FR-30`)**:
  - Informasi performa UMKM hanya ditampilkan pada profil publik sesuai pengaturan izin publikasi pemilik usaha (`BR-04`).
  - Proposal kolaborasi (`collaboration_proposals`) dapat diinisiasi oleh UMKM maupun Mitra Industri, dan hanya dapat direspons (`accepted`/`rejected`) oleh pihak penerima (`BR-05`).
  - Kemitraan berjalan (`ongoing`) dan selesai (`completed`) dilanjutkan dari proposal yang `accepted` (`BR-06`), mencakup pencatatan ringkasan kesepakatan (`FR-24`), pembaruan progres berkala (`FR-25`), serta laporan hasil kolaborasi (`FR-30`).
- **Program Pemerintah, Seleksi & Undangan VIP (`FR-13`–`FR-15`, `FR-26`–`FR-27`)**:
  - Program/event pemerintah dapat ditujukan kepada UMKM, Mitra Industri, atau keduanya melalui mekanisme pendaftaran umum maupun undangan khusus/VIP (`BR-08`).
  - Satu organisasi tidak boleh memiliki pendaftaran ganda pada kegiatan yang sama (`BR-09`), dan jumlah peserta diterima/terkonfirmasi (termasuk undangan VIP) tidak boleh melebihi kuota (`BR-10`, `BR-11`).
- **Verifikasi Administratif, Mediasi & Monitoring Pemda (`FR-19`–`FR-21`, `FR-28`–`FR-29`)**:
  - Verifikasi UMKM (`verification_requests`) merupakan pemeriksaan administratif oleh petugas `'pemda'` (`BR-12`).
  - Pihak yang terlibat dalam kemitraan dapat mengajukan permintaan fasilitasi/mediasi (`mediation_requests`) yang ditindaklanjuti oleh `'pemda'` (`BR-14`).
- **Superadmin & Audit Trail (`FR-31`–`FR-32`, `BR-15`, `NFR-08`)**:
  - Setiap tindakan administratif penting oleh Superadmin, perubahan status akun, pembuatan akun Pemda, keputusan verifikasi UMKM, keputusan seleksi peserta program, serta perubahan status kemitraan wajib dicatat secara *append-only* pada tabel **`audit_logs`** dengan identitas pelaksana (`actor_id`), waktu, modul, dan jenis aktivitas.

### 1.2 Pilihan Desain Best Practice (Reuse & Anti-Overengineering)
- **Tanpa Tabel RBAC Kompleks**: Tidak menggunakan tabel `roles`, `permissions`, atau `model_has_roles`. Empat role tetap (`umkm`, `mitra`, `pemda`, `admin`) ditegakkan melalui kolom `users.role`, middleware `CheckRole`, dan Laravel Policies/Gates.
- **Soft Delete pada `users`**: Penghapusan akun menggunakan *soft delete* (`deleted_at`) agar FK historis (`RESTRICT`) pada transaksi, pergerakan stok, proposal, verifikasi, dan audit log tidak rusak.
- **Strategi Migrasi Aditif (Seluruh 25 Tabel Domain Sudah Dimigrasikan di `database/migrations/`)**:
  - **Infrastruktur Laravel (7 tabel)**: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
  - **Baseline Domain (15 tabel)**: `users`, `business_categories`, `cooperation_types`, `businesses`, `partner_profiles`, `partner_cooperation_types`, `products`, `product_variants`, `sales`, `sale_items`, `stock_movements`, `digital_offerings`, `collaboration_proposals`, `programs`, `program_applications`, `verification_requests` (16 tabel termasuk `users`).
  - **Perluasan Aditif FR-22-FR-33 & Alur Referensi (9 tabel domain baru + kolom aditif)**:
    1. `audit_logs` (`FR-31`, `FR-32`).
    2. `collaborations` (tabel ringkasan kesepakatan awal; dipertahankan untuk kompatibilitas & sinkronisasi `PartnershipStatusService`).
    3. `collaboration_updates` (`FR-25`), `collaboration_results` (`FR-30`), dan `mediation_requests` (`FR-28`).
    4. `business_needs` (`FR-23` kebutuhan kerja sama terstruktur UMKM).
    5. `agreement_versions` dan `partnership_approvals` (`FR-24`, `FR-17.2` kesepakatan berversi & persetujuan dua pihak).
    6. `notifications` (notifikasi in-app lintas modul).
    7. Kolom aditif: `businesses` (`public_performance_config`, `slug`, `city`, `production_capacity`, `founded_year`, `verified_at`), `partner_profiles` (`slug`, `city`, `partner_kind`, `support_offered`, `published_at`, `verified_at`), `cooperation_types` (`slug`), `products` (`min_order_qty`, `wholesale_price`, `net_content`, `shelf_life`, `lead_time_days`), `programs` (`category`, `target_participant`), `program_applications` (`partner_profile_id`, `entry_type`, `invited_by`), `collaboration_proposals` (rincian tawaran, `business_need_id`, `responded_by`, `withdrawn_at`, `current_agreement_version`, `completion_round`, `cancelled_at`, `last_activity_at`, serta kolom transisi bilateral), dan `collaboration_results` (`declared_value`).

---

## 2. Konvensi Skema
- **Primary Key (PK)**: `BIGINT UNSIGNED` auto-increment; Foreign Key (FK) menggunakan tipe identik.
- **Timestamps**: Seluruh tabel domain menggunakan `created_at` dan `updated_at`, kecuali tabel ledger/log yang bersifat *immutable* (`stock_movements` dan `audit_logs`) yang hanya menggunakan `created_at`.
- **Nilai Uang & Waktu**: Uang menggunakan `DECIMAL(15,2)`. Waktu disimpan dalam UTC dan ditampilkan dalam zona waktu aplikasi (`Asia/Jakarta` / WIB).
- **Notasi Kardinalitas**: `||` = tepat satu; `o|` = nol atau satu; `o{` = nol atau banyak; `|{` = satu atau banyak. Tanda `*` pada penjelasan kolom menandakan kolom perluasan aditif untuk FR-22–FR-32.

---

## 3. Diagram Keseluruhan (ERD Kanonis Aktual - 25 Tabel Domain)

```mermaid
erDiagram
    USERS ||--o| BUSINESSES : owns
    USERS ||--o| PARTNER_PROFILES : owns
    USERS o|--o{ SESSIONS : authenticates
    USERS o|--o{ AUDIT_LOGS : performs
    USERS o|--o{ NOTIFICATIONS : receives
    BUSINESS_CATEGORIES ||--o{ BUSINESSES : classifies
    BUSINESSES ||--o{ BUSINESS_NEEDS : publishes
    COOPERATION_TYPES ||--o{ BUSINESS_NEEDS : classifies
    BUSINESSES ||--o{ PRODUCTS : owns
    PRODUCTS ||--|{ PRODUCT_VARIANTS : has
    PRODUCT_VARIANTS ||--o{ STOCK_MOVEMENTS : records
    BUSINESSES ||--o{ SALES : records
    SALES ||--|{ SALE_ITEMS : contains
    PRODUCT_VARIANTS ||--o{ SALE_ITEMS : references
    SALES o|--o{ STOCK_MOVEMENTS : causes
    USERS ||--o{ STOCK_MOVEMENTS : performs
    PARTNER_PROFILES ||--o{ PARTNER_COOPERATION_TYPES : selects
    COOPERATION_TYPES ||--o{ PARTNER_COOPERATION_TYPES : classifies
    PARTNER_PROFILES ||--o{ DIGITAL_OFFERINGS : publishes
    BUSINESSES ||--o{ COLLABORATION_PROPOSALS : participates
    PARTNER_PROFILES ||--o{ COLLABORATION_PROPOSALS : participates
    COOPERATION_TYPES ||--o{ COLLABORATION_PROPOSALS : classifies
    DIGITAL_OFFERINGS o|--o{ COLLABORATION_PROPOSALS : referenced_by
    BUSINESS_NEEDS o|--o{ COLLABORATION_PROPOSALS : referenced_by
    USERS ||--o{ COLLABORATION_PROPOSALS : initiates
    COLLABORATION_PROPOSALS ||--o| COLLABORATIONS : syncs_legacy
    COLLABORATION_PROPOSALS ||--o{ AGREEMENT_VERSIONS : versions
    USERS ||--o{ AGREEMENT_VERSIONS : authors
    COLLABORATION_PROPOSALS ||--o{ PARTNERSHIP_APPROVALS : approves
    USERS ||--o{ PARTNERSHIP_APPROVALS : signs
    COLLABORATION_PROPOSALS ||--o{ COLLABORATION_UPDATES : tracks
    USERS ||--o{ COLLABORATION_UPDATES : posts
    COLLABORATION_PROPOSALS ||--o| COLLABORATION_RESULTS : summarizes
    USERS o|--o{ COLLABORATION_RESULTS : records
    COLLABORATION_PROPOSALS ||--o{ MEDIATION_REQUESTS : escalates
    USERS ||--o{ MEDIATION_REQUESTS : requests
    USERS o|--o{ MEDIATION_REQUESTS : handles
    USERS ||--o{ PROGRAMS : creates
    PROGRAMS ||--o{ PROGRAM_APPLICATIONS : receives
    BUSINESSES o|--o{ PROGRAM_APPLICATIONS : submits
    PARTNER_PROFILES o|--o{ PROGRAM_APPLICATIONS : submits
    USERS o|--o{ PROGRAM_APPLICATIONS : reviews_or_invites
    BUSINESSES ||--o{ VERIFICATION_REQUESTS : submits
    USERS o|--o{ VERIFICATION_REQUESTS : reviews

    USERS {
        bigint id PK
        string name
        string email UK
        string role "umkm|mitra|pemda|admin"
        string account_status "enabled|disabled"
        string password
        string phone
        string avatar_path
        datetime email_verified_at
        boolean must_change_password
        string current_session_id
        datetime deleted_at
    }
    SESSIONS {
        string id PK
        bigint user_id FK
        string ip_address
        text user_agent
        longtext payload
        int last_activity
    }
    PASSWORD_RESET_TOKENS {
        string email PK
        string token
        datetime created_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        string actor_role
        string module
        string action
        string auditable_type
        bigint auditable_id
        string description
        json metadata
        string ip_address
        datetime created_at
    }
    BUSINESS_CATEGORIES {
        bigint id PK
        string name UK
    }
    BUSINESSES {
        bigint id PK
        bigint user_id FK,UK
        bigint business_category_id FK
        string name
        string slug UK
        text description
        text address
        string city
        string district
        string subdistrict
        string contact_phone
        string production_capacity
        smallint founded_year
        string logo_path
        text business_needs
        json public_performance_config
        datetime published_at
        datetime verified_at
    }
    BUSINESS_NEEDS {
        bigint id PK
        bigint business_id FK
        bigint cooperation_type_id FK
        string title
        text description
        string volume
        string region
        string budget
        date deadline
        string status "open|closed"
    }
    PARTNER_PROFILES {
        bigint id PK
        bigint user_id FK,UK
        string organization_name
        string slug UK
        string industry
        string partner_kind
        text description
        text support_offered
        text address
        string city
        string contact_phone
        string website_url
        string logo_path
        datetime published_at
        datetime verified_at
    }
    COOPERATION_TYPES {
        bigint id PK
        string name UK
        string slug UK
    }
    PARTNER_COOPERATION_TYPES {
        bigint partner_profile_id PK,FK
        bigint cooperation_type_id PK,FK
    }
    PRODUCTS {
        bigint id PK
        bigint business_id FK
        string name
        text description
        string image_path
        string unit
        int min_order_qty
        decimal wholesale_price
        string net_content
        string shelf_life
        smallint lead_time_days
        datetime archived_at
    }
    PRODUCT_VARIANTS {
        bigint id PK
        bigint product_id FK
        string variant_key
        string sku
        string size
        string color
        decimal selling_price
        int stock_quantity
        int low_stock_threshold
        datetime archived_at
    }
    SALES {
        bigint id PK
        bigint business_id FK
        string invoice_number UK
        datetime sold_at
        string status
        decimal total_amount
        text notes
        datetime cancelled_at
    }
    SALE_ITEMS {
        bigint id PK
        bigint sale_id FK
        bigint product_variant_id FK
        string product_name_snapshot
        string variant_label_snapshot
        string unit_snapshot
        int quantity
        decimal unit_price
    }
    STOCK_MOVEMENTS {
        bigint id PK
        bigint product_variant_id FK
        bigint sale_id FK
        bigint performed_by FK
        string type
        int quantity_delta
        text notes
        datetime created_at
    }
    DIGITAL_OFFERINGS {
        bigint id PK
        bigint partner_profile_id FK
        string title
        text description
        datetime published_at
        datetime archived_at
    }
    COLLABORATION_PROPOSALS {
        bigint id PK
        bigint business_id FK
        bigint partner_profile_id FK
        bigint initiated_by FK
        bigint cooperation_type_id FK
        bigint digital_offering_id FK
        bigint business_need_id FK
        string title
        text description
        string region
        string volume
        string pricing_terms
        smallint duration_months
        date target_start
        string attachment_path
        string status "pending|accepted|rejected|withdrawn|ongoing|completed|terminated"
        text response_note
        bigint responded_by FK
        datetime responded_at
        datetime withdrawn_at
        text agreement_summary
        text target_goals
        date period_start
        date period_end
        int current_agreement_version
        int completion_round
        text result_summary
        datetime started_at
        datetime completed_at
        datetime terminated_at
        datetime cancelled_at
        datetime last_activity_at
    }
    COLLABORATIONS {
        bigint id PK
        bigint collaboration_proposal_id FK,UK
        bigint cooperation_type_id FK
        bigint created_by FK
        text agreement_summary
        date period_start
        date period_end
        text target_kpi
        text target_goals
        string status "accepted|ongoing|completed|cancelled"
    }
    AGREEMENT_VERSIONS {
        bigint id PK
        bigint collaboration_proposal_id FK
        int version
        text summary
        text scope
        date start_date
        date end_date
        text targets
        string created_by_party "umkm|mitra"
        bigint created_by FK
        datetime created_at
    }
    PARTNERSHIP_APPROVALS {
        bigint id PK
        bigint collaboration_proposal_id FK
        string subject "agreement|completion"
        int version
        string party "umkm|mitra"
        bigint user_id FK
        datetime created_at
    }
    COLLABORATION_UPDATES {
        bigint id PK
        bigint collaboration_proposal_id FK
        bigint created_by FK
        string activity_title
        text progress_note
        int progress_percentage
        string attachment_path
        datetime created_at
    }
    COLLABORATION_RESULTS {
        bigint id PK
        bigint collaboration_proposal_id FK,UK
        bigint recorded_by FK
        bigint updated_by FK
        text result_summary
        text activity_realization
        bigint declared_value
        text target_achievement
        string achievement_status "achieved|partial|not_achieved"
        int achievement_percentage
        text evaluation_note
        datetime recorded_at
    }
    MEDIATION_REQUESTS {
        bigint id PK
        bigint collaboration_proposal_id FK
        bigint requested_by FK
        text issue_description
        string status "pending|in_progress|resolved|closed"
        bigint handled_by FK
        text follow_up_note
        datetime resolved_at
    }
    PROGRAMS {
        bigint id PK
        bigint created_by FK
        string title
        string category
        text description
        string target_participant "umkm|mitra|both"
        text requirements
        string location
        int quota
        datetime registration_opens_at
        datetime registration_closes_at
        datetime starts_at
        datetime ends_at
        string status "draft|published|closed"
    }
    PROGRAM_APPLICATIONS {
        bigint id PK
        bigint program_id FK
        bigint business_id FK
        bigint partner_profile_id FK
        string entry_type "application|vip_invitation"
        bigint invited_by FK
        text application_note
        string attachment_path
        string status "pending|accepted|rejected|confirmed"
        bigint reviewed_by FK
        text review_note
        datetime reviewed_at
    }
    VERIFICATION_REQUESTS {
        bigint id PK
        bigint business_id FK
        json submitted_data
        string attachment_path
        string status "pending|approved|rejected"
        bigint reviewed_by FK
        text review_note
        datetime reviewed_at
    }
    NOTIFICATIONS {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        datetime read_at
    }
```

---

## 4. Spesifikasi Detail Tabel Inti: Autentikasi, Superadmin & Audit (`FR-01`–`FR-03`, `FR-31`–`FR-32`)

### 4.1 `users` (Sudah Dimigrasikan)

| Kolom | Tipe | Ketentuan & Invariant |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK |
| `name` | `VARCHAR(255)` | Wajib |
| `email` | `VARCHAR(255)` | Wajib, unik (`UNIQUE`), dinormalisasi huruf kecil (`lowercase`) |
| `role` | `ENUM('umkm','mitra','pemda','admin')` | Default `'umkm'`; *immutable*. Publik hanya boleh daftar `'umkm'` atau `'mitra'` |
| `account_status` | `VARCHAR(20)` | `'enabled'` atau `'disabled'`; default `'enabled'` |
| `password` | `VARCHAR(255)` | Hash Bcrypt/Argon2; tidak pernah disimpan plaintext |
| `phone` | `VARCHAR(30)` | Nullable; disimpan sebagai string agar awalan `0`/`+62` terjaga |
| `avatar_path` | `VARCHAR(255)` | Nullable; path storage |
| `email_verified_at` | `TIMESTAMP` | Nullable sampai email terverifikasi |
| `must_change_password` | `BOOLEAN` | Default `false`; diset `true` saat Superadmin membuat akun `'pemda'` baru |
| `current_session_id` | `VARCHAR(255)` | Nullable; penanda ID sesi aktif tunggal (disembunyikan pada serialisasi model `#[Hidden]`) |
| `remember_token` | `VARCHAR(100)` | Nullable; bawaan infrastruktur Laravel |
| `created_at`, `updated_at` | `TIMESTAMP` | Timestamp standar Laravel |
| `deleted_at` | `TIMESTAMP` | Nullable; *soft delete* (`SoftDeletes`) |

**Aturan Akses & Keamanan Akun**:
1. Request ke fitur terautentikasi mensyaratkan `account_status === 'enabled'` dan `deleted_at === null`.
2. Jika `must_change_password === true`, pengguna hanya diizinkan mengakses halaman profil/ganti password dan logout sampai password diperbarui.
3. Superadmin (`role === 'admin'`) tidak boleh menonaktifkan atau menghapus akunnya sendiri melalui panel manajemen pengguna.

### 4.2 `sessions` dan `password_reset_tokens` (Sudah Dimigrasikan)
- Menggunakan skema driver sesi database bawaan Laravel (`INDEX(user_id)`, `INDEX(last_activity)`).
- Saat login berhasil: perbarui `current_session_id` dengan ID sesi yang baru diregenerasi dan bersihkan sesi lama milik `user_id` tersebut di tabel `sessions`.
- Saat logout, nonaktivasi akun oleh Superadmin, atau *soft delete* akun: hapus baris sesi terkait di `sessions` dan kosongkan `current_session_id = null`.

### 4.3 `audit_logs` (Migrasi Baru — `KSA-152` / `FR-31.2` / `FR-32.1` / `FR-32.2` / `BR-15`)

| Kolom | Tipe | Ketentuan & Invariant |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK |
| `actor_id` | `BIGINT UNSIGNED` | Nullable, FK ke `users(id)` (`nullOnDelete()`); identitas pengguna pelaksana aksi |
| `actor_role` | `VARCHAR(20)` | Nullable; snapshot nilai `role` pelaksana pada saat kejadian |
| `module` | `VARCHAR(50)` | Wajib; kelompok modul (`'auth'`, `'users'`, `'superadmin'`, `'verification'`, `'programs'`, `'collaborations'`) |
| `action` | `VARCHAR(80)` | Wajib; kode aksi terstruktur (mis. `'user.pemda_created'`, `'user.status_toggled'`, `'verification.decided'`, `'program_application.selected'`, `'collaboration.status_changed'`, `'superadmin.cross_role_action'`) |
| `auditable_type` | `VARCHAR(100)` | Nullable; nama model/tabel target (mis. `'users'`, `'verification_requests'`, `'collaboration_proposals'`) |
| `auditable_id` | `BIGINT UNSIGNED` | Nullable; ID record target yang dimodifikasi |
| `description` | `VARCHAR(255)` | Wajib; ringkasan aktivitas dalam bahasa manusiawi untuk ditampilkan pada tabel Audit Trail |
| `metadata` | `JSON` | Nullable; menyimpan konteks perubahan (`old`, `new`, `reason`, dsb.) tanpa pernah menyimpan plaintext password/token |
| `ip_address` | `VARCHAR(45)` | Nullable; alamat IP pelaksana |
| `created_at` | `TIMESTAMP` | Wajib (`useCurrent()`); *immutable* (tidak memiliki `updated_at` atau `deleted_at`) |

**Indeks `audit_logs`**:
- `INDEX(module, action, created_at)`
- `INDEX(actor_id, created_at)`
- `INDEX(auditable_type, auditable_id)`

---

## 5. Constraints dan Integritas Lintas Fitur

### 5.1 Profil UMKM, Publikasi Performa & Profil Mitra (`FR-04`, `FR-10`, `FR-11`, `FR-16`, `FR-22`, `FR-23`)
- `UNIQUE(businesses.user_id)` dan `UNIQUE(partner_profiles.user_id)`: satu akun UMKM maksimal memiliki satu `businesses`, satu akun Mitra maksimal memiliki satu `partner_profiles`.
- Validasi role pemilik ditegakkan pada Policy/Service: `businesses` hanya dimiliki `role = 'umkm'`, `partner_profiles` hanya dimiliki `role = 'mitra'`.
- `businesses.published_at` nullable (`null` = draft/privat). Direktori publik (`FR-10`) hanya menampilkan usaha dengan `published_at != null` yang pemiliknya `account_status = 'enabled'` dan `deleted_at IS NULL`.
- **Publikasi Performa (`FR-22`, `BR-04`)***: Kolom aditif `public_performance_config` (`JSON` nullable pada `businesses`) menyimpan preferensi UMKM mengenai indikator performa usaha (mis. rentang omzet/jumlah transaksi/produk aktif) yang diizinkan tampil pada halaman profil publik kepada Mitra Industri. Data transaksi individual tetap privat (`NFR-04`).

### 5.2 Produk, Stok & Transaksi Penjualan (`FR-05`–`FR-09`, `BR-02`, `BR-03`)
- `UNIQUE(product_id, variant_key)` pada `product_variants`. Semua produk memiliki minimal satu varian (`variant_key = 'default'` bila tanpa ukuran/warna).
- `selling_price >= 0`, `stock_quantity >= 0`, `low_stock_threshold >= 0`.
- `stock_movements`: `type` bernilai `'opening'`, `'restock'`, `'sale'`, `'sale_reversal'`, atau `'adjustment'`. `quantity_delta` bertanda (`+` masuk, `-` keluar, tidak boleh `0`). Saldo `product_variants.stock_quantity` wajib diperbarui secara atomik di dalam `DB::transaction` dengan `lockForUpdate()` bersama pembuatan baris `stock_movements`.
- `sales`: `status` bernilai `'recorded'` atau `'cancelled'`. `invoice_number` unik. `total_amount` dihitung ulang di sisi server dari `SUM(quantity * unit_price)` pada `sale_items`.

### 5.3 Proposal, Kesepakatan Berversi, Progres, Hasil & Mediasi Kemitraan (`FR-12`, `FR-17`, `FR-18`, `FR-24`, `FR-25`, `FR-28`-`FR-30`)
- Nilai kolom `collaboration_proposals.status` di database: `'pending'`, `'rejected'`, `'withdrawn'` (ditarik pengirim sebelum direspons), `'accepted'`, `'ongoing'`, `'completed'`, `'terminated'`.
- State machine kemitraan aktif (`PartnershipFlow`, diturunkan dari `status` + `current_agreement_version` + `partnership_approvals` + `completion_round`): `drafting` -> `awaiting_approval` -> `ongoing` -> `completion_requested` -> `completed` (atau `cancelled` sebelum berjalan).
- `initiated_by` wajib merupakan `user_id` pemilik `business_id` atau `partner_profile_id`. Hanya pihak penerima yang berhak memutuskan `'accepted'` / `'rejected'` (`BR-05`), sedangkan pengirim hanya dapat menarik proposal saat `'pending'`.
- **Kesepakatan Berversi & Persetujuan Dua Pihak (`FR-24`, `FR-17.2`)**: Setiap pengajuan/revisi kesepakatan membuat baris baru pada `agreement_versions` (`UNIQUE(collaboration_proposal_id, version)`). Persetujuan kedua pihak dicatat di `partnership_approvals` (`subject = 'agreement' | 'completion'`, `UNIQUE(collaboration_proposal_id, subject, version, party)`). Kemitraan otomatis menjadi `'ongoing'` setelah `umkm` dan `mitra` menyetujui versi kesepakatan yang sama. Tabel `collaborations` tetap dipertahankan sebagai tabel sinkronisasi legacy (`PartnershipStatusService`).
- **Progres Kemitraan (`FR-25` - `collaboration_updates`)**: Menyimpan riwayat aktivitas dan progres kemitraan secara kronologis (`collaboration_proposal_id`, `created_by`, `activity_title`, `progress_note`, `progress_percentage`, `attachment_path`). Dapat dibaca oleh kedua pihak yang bermitra serta `'pemda'` (`FR-25.2`, `FR-29`, `BR-13`).
- **Hasil Kolaborasi (`FR-30` - `collaboration_results`)**: Menyimpan satu laporan hasil per kemitraan (`result_summary`, `activity_realization`, `declared_value`, `target_achievement`, `achievement_status` `'achieved'|'partial'|'not_achieved'`, `achievement_percentage`, `evaluation_note`, `recorded_at`), direkap Pemda di `/pemda/partnership-results`.
- **Fasilitasi & Mediasi (`FR-28` - `mediation_requests`)**: Hanya pihak yang terlibat dalam kemitraan yang dapat mengajukan permintaan mediasi (`BR-14`). Petugas `'pemda'` meninjau, mencatat `follow_up_note`, dan memperbarui `status` (`'pending'`, `'in_progress'`, `'resolved'`, `'closed'`).

### 5.4 Program Pemerintah, Seleksi Peserta & Undangan VIP (`FR-13`–`FR-15`, `FR-26`–`FR-27`)
- `programs.status` bernilai `'draft'`, `'published'`, atau `'closed'`. `created_by` merujuk ke user `'pemda'`; seluruh petugas `'pemda'` dapat mengelola program.
- **Sasaran Peserta & Undangan VIP (`FR-13.1`, `FR-14.2`, `FR-26`, `FR-27`, `BR-08`–`BR-11`)***:
  - `programs.target_participant` (`'umkm'`, `'mitra'`, `'both'`; default `'umkm'`).
  - Pada `program_applications`, pendaftaran umum (`entry_type = 'application'`) maupun undangan khusus/VIP (`entry_type = 'vip_invitation'`) disimpan terpadu agar perhitungan kapasitas/kuota berada pada satu sumber kebenaran tunggal.
  - Satu organisasi tidak boleh terdaftar ganda pada program yang sama (`UNIQUE(program_id, business_id)` untuk UMKM dan `UNIQUE(program_id, partner_profile_id)` untuk Mitra).
  - Saat petugas `'pemda'` menerima peserta (`status = 'accepted'`) atau saat penerima undangan VIP mengonfirmasi kehadiran, baris `programs` wajib dikunci (`lockForUpdate()`) dalam transaksi untuk memastikan total peserta diterima/terkonfirmasi tidak melebihi `programs.quota` (`BR-10`, `BR-11`).

### 5.5 Verifikasi Administratif UMKM (`FR-21`, `BR-12`)
- `verification_requests.status` bernilai `'pending'`, `'approved'`, atau `'rejected'`.
- `submitted_data` (`JSON`) menyimpan snapshot identitas usaha saat pengajuan. Maksimal satu pengajuan `'pending'` per `business_id` pada satu waktu.
- Keputusan `'approved'`/`'rejected'` hanya dilakukan oleh petugas `'pemda'` (`reviewed_by`), wajib menyertakan `review_note` bila `'rejected'`, dan otomatis mencatat entri pada `audit_logs` (`BR-15`).

---

## 6. Pemetaan Lengkap 33 Fitur (FR-01-FR-33) ke Tabel Database

| Kelompok FR | Fitur Utama | Tabel Utama | Status Migrasi Aktual |
|---|---|---|---|
| **FR-01 - FR-03** | Autentikasi, Profil Akun, Sesi, Manajemen Pengguna & Pemda | `users`, `sessions`, `password_reset_tokens`, `audit_logs` | Sudah Dimigrasikan |
| **FR-04** | Profil UMKM, Identity Lock & Publikasi | `businesses`, `business_categories` | Sudah Dimigrasikan |
| **FR-05** | Katalog, Detail Dagang & Arsip Produk | `products`, `product_variants` | Sudah Dimigrasikan |
| **FR-06** | Manajemen Persediaan, Restock & Peringatan Stok Rendah | `product_variants`, `stock_movements` | Sudah Dimigrasikan |
| **FR-07** | Transaksi Penjualan Atomik & Riwayat | `sales`, `sale_items`, `stock_movements` | Sudah Dimigrasikan |
| **FR-08 - FR-09** | Dashboard UMKM & Laporan Penjualan CSV | Query agregasi `sales`, `sale_items`, `product_variants` | Sudah Dimigrasikan |
| **FR-10 - FR-11** | Direktori Publik UMKM, Filter & Profil Publik | `businesses`, `business_categories`, `business_needs`, `products`, `verification_requests` | Sudah Dimigrasikan |
| **FR-12** | Pengajuan, Penarikan & Keputusan Proposal Kolaborasi | `collaboration_proposals`, `cooperation_types`, `notifications`, `audit_logs` | Sudah Dimigrasikan |
| **FR-13 - FR-15** | Program Pemerintah, Pendaftaran & Seleksi Peserta | `programs`, `program_applications`, `audit_logs` | Sudah Dimigrasikan |
| **FR-16** | Profil Organisasi Mitra Industri & Jenis Dukungan | `partner_profiles`, `cooperation_types`, `partner_cooperation_types` | Sudah Dimigrasikan |
| **FR-17** | Pengelolaan Status Kemitraan Berpersetujuan Dua Pihak | `collaboration_proposals`, `partnership_approvals`, `collaborations`, `audit_logs` | Sudah Dimigrasikan |
| **FR-18** | Katalog Solusi Digital Mitra & Minat Kolaborasi | `digital_offerings`, `collaboration_proposals`, `notifications` | Sudah Dimigrasikan |
| **FR-19 - FR-20** | Monitoring Ekosistem Pemda & Ekspor Rekap CSV | `businesses`, `partner_profiles`, `verification_requests`, `programs`, `program_applications`, `collaboration_proposals`, `mediation_requests` | Sudah Dimigrasikan |
| **FR-21** | Verifikasi Administratif UMKM | `verification_requests`, `businesses`, `audit_logs` | Sudah Dimigrasikan |
| **FR-22** | Publikasi Performa Bisnis UMKM | `businesses` (`public_performance_config`), `sales`, `products` | Sudah Dimigrasikan |
| **FR-23** | Kebutuhan Kolaborasi Terstruktur & Filter Peluang | `business_needs`, `businesses`, `cooperation_types` | Sudah Dimigrasikan |
| **FR-24** | Kesepakatan Kemitraan Berversi & Persetujuan Dua Pihak | `agreement_versions`, `partnership_approvals`, `collaboration_proposals` | Sudah Dimigrasikan |
| **FR-25** | Catatan Perkembangan & Riwayat Progres Kemitraan | `collaboration_updates`, `collaboration_proposals` | Sudah Dimigrasikan |
| **FR-26 - FR-27** | Undangan Khusus (VIP) & Manajemen Terpadu Peserta | `programs`, `program_applications` (`entry_type`, `invited_by`, `partner_profile_id`) | Sudah Dimigrasikan |
| **FR-28** | Permintaan & Tindak Lanjut Mediasi Kemitraan | `mediation_requests`, `collaboration_proposals` | Sudah Dimigrasikan |
| **FR-29 - FR-30** | Monitoring Kemitraan Pemda & Evaluasi Hasil Kolaborasi | `collaboration_proposals`, `collaboration_updates`, `collaboration_results`, `notifications` | Sudah Dimigrasikan |
| **FR-31 - FR-32** | Administrasi Superadmin Lintas Role & Audit Trail | `audit_logs`, `users`, `businesses`, `business_categories` | Sudah Dimigrasikan |
| **FR-33** | Landing Page Publik & Navigasi Akses | Query ringkas `businesses`, `partner_profiles`, `programs`, `collaboration_proposals` | Sudah Dimigrasikan |

---

## 7. Daftar Migrasi Aktual di `database/migrations/` (30 Berkas - Jangan Diedit)

1. `0001_01_01_000000_create_users_table.php` (`users`, `password_reset_tokens`, `sessions`)
2. `0001_01_01_000001_create_cache_table.php` & `0001_01_01_000002_create_jobs_table.php`
3. `2026_11_03_033605_add_role_to_users_table.php` & `2026_11_06_071511_add_profile_and_status_fields_to_users_table.php`
4. `2026_11_06_071516_create_business_categories_table.php` & `2026_11_06_071521_create_cooperation_types_table.php`
5. `2026_11_06_071527_create_businesses_table.php`, `2026_11_06_071532_create_partner_profiles_table.php`, `2026_11_06_071544_create_partner_cooperation_types_table.php`
6. `2026_11_06_071550_create_products_table.php`, `2026_11_06_071556_create_product_variants_table.php`
7. `2026_11_06_071602_create_sales_table.php`, `2026_11_06_071607_create_sale_items_table.php`, `2026_11_06_071612_create_stock_movements_table.php`
8. `2026_11_06_071619_create_digital_offerings_table.php`, `2026_11_06_071625_create_collaboration_proposals_table.php`
9. `2026_11_06_071630_create_programs_table.php`, `2026_11_06_071635_create_program_applications_table.php`, `2026_11_06_071646_create_verification_requests_table.php`
10. `2026_11_18_000001_create_audit_logs_table.php` (`audit_logs`)
11. `2026_11_25_000001_add_public_performance_config_to_businesses_table.php`
12. `2026_11_25_000001_create_collaborations_table.php` (`collaborations`)
13. `2026_11_27_173649_add_category_and_target_participant_to_programs_table.php` & `2026_11_27_183611_add_partner_support_to_program_applications_table.php`
14. `2026_12_01_000001_add_bilateral_status_fields_to_collaboration_proposals_table.php` & `2026_12_01_000002_create_collaboration_updates_table.php` (`collaboration_updates`)
15. `2026_12_04_172540_create_mediation_requests_table.php` (`mediation_requests`)
16. `2026_12_09_065625_create_collaboration_results_table.php` (`collaboration_results`)
17. `2026_12_15_231026_align_schema_with_reference_flows.php` (`business_needs`, `agreement_versions`, `partnership_approvals`, serta kolom aditif `slug`, `city`, detail produk/proposal, `declared_value`)
18. `2026_12_15_231027_create_notifications_table.php` (`notifications`)
19. `2026_12_16_000000_backfill_cooperation_type_slugs.php` & `2026_12_25_000000_backfill_business_and_partner_slugs.php`

---

## 8. Acuan Implementasi Resmi
- [Laravel 13 Authentication & Session](https://laravel.com/docs/13.x/authentication): Session guard, regenerasi ID sesi, dan invalidasi sesi.
- [Laravel 13 Authorization (Gates & Policies)](https://laravel.com/docs/13.x/authorization): Otorisasi berbasis role dan kepemilikan model.
- [Laravel 13 Database Transactions & Pessimistic Locking](https://laravel.com/docs/13.x/queries#pessimistic-locking): `DB::transaction` dan `lockForUpdate()` untuk mutasi stok dan kuota program.
