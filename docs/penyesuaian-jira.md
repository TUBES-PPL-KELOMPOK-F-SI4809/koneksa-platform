# Penyesuaian Implementasi terhadap Jira (`KSA`) — Refactor UI/UX & Alur Referensi React

Dokumen ini merangkum seluruh perubahan kontrak rute, skema data, payload form, dan pemetaan fitur Jira (`KSA-9` s.d. `KSA-204`) setelah migrasi frontend dari Vue 3 + Tailwind v3 ke **React 19 + TypeScript + Inertia.js v2 + Tailwind CSS v4** serta penyelarasan alur kemitraan referensi.

Acuan snapshot Jira: [docs/jira.md](jira.md).

---

## 1. Perubahan Kontrak Utama yang Perlu Diperhatikan Tim & QA

### 1.1 Nilai Dropdown Jenis Kerja Sama Kini Memakai `slug`
- Sebelumnya form proposal, kebutuhan, dan filter memakai `cooperation_type_id` (ID numerik tabel `cooperation_types`).
- Sekarang dropdown/filter pada alur profil Mitra, kebutuhan usaha (`/app/kebutuhan`), proposal (`/app/proposal`), minat solusi digital (`/umkm/offerings`), dan monitoring Pemda (`/pemda/kemitraan`) mengirim **`slug`** stabil:
  - `distribusi` — Distribusi / Akses Pasar, Distribusi & Ekspor
  - `reseller` — Reseller
  - `private_label` — Private Label
  - `pendanaan` — Pendanaan / Permodalan & Pembiayaan Usaha
  - `pendampingan` — Pendampingan / Pelatihan, Workshop & Mentoring
  - `lainnya` — Lainnya / Digitalisasi & Adopsi Teknologi
- Di backend, migrasi aditif `2026_12_16_000000_backfill_cooperation_type_slugs` mengisi `cooperation_types.slug` untuk data lama, `CooperationTypeSeeder` menanam 8 baris jenis kerja sama, dan `CooperationType::idForSlug()` memastikan foreign key `cooperation_type_id` (NOT NULL) selalu terisi aman.

### 1.2 Rute Lama Dihapus dan Diganti Redirect ke Rute Baru
Handler lama untuk profil usaha, profil mitra, proposal, kemitraan, katalog produk, dan direktori publik telah dihapus (termasuk controller/request/service lama yang digantikan). Rute GET lama tetap diarahkan lewat redirect agar tautan lama tidak patah:

| Rute Lama (Dihapus / Redirect) | Rute Aktif Baru | Keterangan |
| :--- | :--- | :--- |
| `/proposals` (`proposals.index`) | `/app/proposal` (`app.proposals`) | Mutasi lama `POST /proposals` (`proposals.store`) dihapus; diganti `POST /app/proposal` (`app.proposals.store`). |
| `/mitra/profile` (`mitra.profile.edit`) | `/app/profil` (`app.profile`) | Disatukan dengan profil organisasi UMKM/Mitra (`POST /app/profil`). |
| `/business-profile` (`business-profile.edit`) | `/app/profil` (`app.profile`) | Identitas terkunci FR-04 dan visibilitas performa FR-22 dipindahkan ke `OrgService`. |
| `/partnerships` (`partnerships.index`) | `/app/kemitraan` (`app.partnerships`) | Kemitraan bilateral memakai alur kesepakatan berversi; monitoring Pemda di `/pemda/kemitraan`. |
| `/businesses`, `/direktori`, `/businesses/{id}`, `/direktori/{id}` | `/umkm`, `/umkm/{slug}` | Menggunakan slug unik organisasi (`businesses.slug`). |
| `/umkm/products` | `/app/produk` (`app.products`) | Katalog & arsip produk UMKM terintegrasi di `/app/produk`. |
| `/profile` | `/app/akun` atau `/pemda/akun` | Pengaturan akun (nama, password, sesi aktif) sesuai role. |
| `/mitra/dashboard` | `/app` (`app.dashboard`) | Dashboard Mitra memuat ringkasan proposal, kemitraan, solusi digital (KSA-198), dan banner VIP (KSA-126). |
| `/pemda/dashboard`, `/admin/dashboard` | `/pemda` (`monitoring.dashboard`) | Digabung ke halaman Monitoring Pemda (lihat §1.3). |
| `/pemda/monitoring` | `/pemda/kemitraan` (`monitoring.partnerships`) | Daftar monitoring kemitraan read-only oleh Pemda/Admin. |

### 1.3 Dashboard Pemda Lama Digabung ke Halaman Monitoring (`/pemda`)
- `PemdaDashboardController` dan `Pemda/Dashboard.vue` dihapus dan digabung ke `PemdaController@dashboard` (`GET /pemda`, halaman `Pemda/Monitoring.tsx`).
- Halaman Monitoring kini sekaligus memenuhi kebutuhan Jira **FR-19.1** dan **FR-19.2** (`KSA-132`):
  - Ringkasan organisasi UMKM & Mitra (terdaftar, terpublikasi, terverifikasi, sebaran kategori).
  - Funnel tahap akun (`registered` → `onboarded` → `published` → `verified`) dan pendaftar terbaru.
  - Ringkasan status & tren bulanan kemitraan, nilai deklarasi, serta deteksi kemitraan macet (*stalled* > 14 hari).
  - Status verifikasi administratif UMKM (`pending`, `approved`, `rejected` — FR-19.1).
  - Ringkasan program Pemda & jumlah pendaftar/peserta (FR-19.2) serta jumlah mediasi terbuka.

---

## 2. Pemetaan Fitur Jira yang Terintegrasi ke Alur Baru

| Tiket Jira / FR | Penyesuaian Implementasi |
| :--- | :--- |
| **FR-01, FR-02 (`KSA-10`–`KSA-13`)** | Auth direfaktor ke React (`Login`, `Register`, `ForgotPassword`, `ResetPassword`, `VerifyEmail`, `Account` di `/app/akun` & `/pemda/akun`). Registrasi UMKM/Mitra mengarah ke `/onboarding`; login mengarah ke `/app` (UMKM/Mitra) atau `/pemda` (Pemda/Admin); petugas Pemda yang `must_change_password` diarahkan ke `/pemda/akun`. |
| **FR-04 (`KSA-15`, `KSA-16`)** | Identity lock UMKM terverifikasi (nama, kategori, alamat) dipindahkan ke `OrgService` (`POST /app/profil`) dan ditampilkan di `OrgProfileForm.tsx`. Publikasi dikontrol lewat `POST /app/profil/publikasi`. |
| **FR-05–FR-09 (`KSA-19`–`KSA-26`)** | Katalog produk & detail dagang di `/app/produk`; modul kasir (`/umkm/sales`), laporan & ekspor CSV (`/umkm/sales/report`), inventori/restock (`/umkm/inventory`), dan ringkasan usaha (`/umkm/dashboard`) seluruhnya diporting ke React/TSX. |
| **FR-10, FR-11, FR-33 (`KSA-68`, `KSA-156`, `KSA-174`)** | Landing (`/`), direktori (`/umkm`), dan profil publik (`/umkm/{slug}`) berjalan di React dengan `AdaptiveLayout` (user login tetap di `AppShell`, KSA-196). Kolom privat (`contact_phone`, `address`, penjualan) tetap disembunyikan. |
| **FR-12, FR-17, FR-24, FR-25 (`KSA-88`–`KSA-103`)** | Proposal dua arah (`/app/proposal`) terhubung ke kemitraan berstatus `drafting` → `awaiting_approval` → `ongoing` → `completion_requested` → `completed` / `cancelled` di `/app/kemitraan`, dengan `agreement_versions` dan `partnership_approvals` dua pihak serta timeline progres. |
| **FR-13–FR-15, FR-26, FR-27 (`KSA-112`–`KSA-131`)** | Program publik (`/programs`), pendaftaran & undangan VIP (`/my-programs`, `/my-invitations`), serta manajemen program, seleksi, undangan VIP, dan daftar hadir Pemda (`/pemda/programs/*`) diporting ke React dengan aksi dalam `DropdownMenu` (KSA-199) dan banner undangan VIP di dashboard `/app` (KSA-126). |
| **FR-16, FR-18 (`KSA-72`, `KSA-76`)** | Profil Mitra menyatu di `/app/profil`. Pengelolaan penawaran digital tetap di `/mitra/offerings` dan katalog UMKM di `/umkm/offerings`; pengajuan minat UMKM (FR-18.2) dialihkan ke `POST /app/proposal` (`ProposalFlow`) agar mengirim notifikasi dan mencatat audit log, sekaligus memblokir Mitra mengirim minat ke penawaran digital. |
| **FR-20, FR-21 (`KSA-136`, `KSA-140`)** | Rekap UMKM + ekspor CSV aman (`/pemda/umkm-recap`) dan verifikasi administratif (`/umkm/verification`, `/pemda/verifications`) diporting ke React; Pemda juga dapat memverifikasi organisasi langsung dari detail pelaku usaha (`/pemda/organisasi/{org}/verifikasi`). |
| **FR-22 (`KSA-80`)** | Kontrol publikasi performa UMKM (`showStats`, `showSales`, `showProducts`) tersedia di form `/app/profil` dan dirender secara kondisional pada `/umkm/{slug}`. |
| **FR-23 (`KSA-84`)** | Kebutuhan kerja sama terstruktur disimpan pada tabel baru `business_needs` (`/app/kebutuhan`) dan menjadi filter pencarian UMKM pada `/umkm` serta `/app/cari`. |
| **FR-28 (`KSA-104`)** | Tombol *"Minta mediasi Pemda"* (FR-28.1) terintegrasi di detail kemitraan `/app/kemitraan/{partnership}` dan halaman tindak lanjut mediasi Pemda di `/pemda/mediation`. |
| **FR-29, FR-30 (`KSA-108`, `KSA-144`)** | Monitoring kemitraan read-only di `/pemda/kemitraan` (+ kirim pengingat tanpa mutasi status). Penyelesaian kemitraan (`/app/kemitraan/{partnership}/selesai`) mencatat nilai deklarasi, `achievementStatus`, dan `achievementPercentage` (FR-30.1), lalu direkap di `/pemda/partnership-results`. |
| **FR-31, FR-32 (`KSA-38`, `KSA-148`, `KSA-152`)** | Manajemen pengguna (`/admin/users`), supervisi sistem (`/admin/supervision`), dan audit log (`/admin/audit-logs`) diporting ke React dalam `AppShell` Admin. |
| **Epic `KSA-192` (`KSA-193`–`KSA-204`)** | Seluruh migrasi modul ke React + TypeScript (`resources/js/modules/*`, `components/ui/*`, `components/koneksa/*`), `PublicHeader` seragam, `AppShell` adaptif, ringkasan solusi digital di dashboard Mitra (`KSA-198`), serta pembaruan `docs/design-system/` telah selesai. |

---

## 3. Penyesuaian Skema & Test Suite

- **Migrasi Aditif Baru (tanpa mengubah migrasi lama)**:
  - `2026_12_15_231026_align_schema_with_reference_flows.php` (kolom baru pada `businesses`, `partner_profiles`, `cooperation_types`, `products`, `collaboration_proposals`, `collaboration_results`; tabel baru `business_needs`, `agreement_versions`, `partnership_approvals`).
  - `2026_12_15_231027_create_notifications_table.php` (tabel `notifications`).
  - `2026_12_16_000000_backfill_cooperation_type_slugs.php` (pengisian slug `cooperation_types`).
  - `2026_12_25_000000_backfill_business_and_partner_slugs.php` (backfill slug `businesses`/`partner_profiles` dan `verified_at` UMKM).
- **Seeder**: `BusinessSeeder` dan `PartnerProfileSeeder` diperbarui agar mengisi `slug`, `city`, `partner_kind`, dan `published_at` sehingga direktori publik dan pencarian Mitra langsung bekerja pada data seed.
- **Test Suite**:
  - 14 file test lama yang menguji route/controller terhapus dikonsolidasikan ke `tests/Feature/Koneksa/` (`OrgProfileTest`, `ProductNeedTest`, `ProposalPartnershipFlowTest`, `PublicAndMonitoringTest`).
  - `ProfileTest`, `DigitalOfferingTest`, `PemdaPartnershipMonitoringTest`, `RbacAndOwnershipTest`, `DocsComplianceTest`, serta test Auth/Dashboard/Program/Sales/Admin diselaraskan dengan rute baru.
  - Hasil verifikasi akhir: `php artisan test` lulus **267/267** test aktif (2 test concurrency MySQL dilewati pada lingkungan SQLite lokal), `npx tsc --noEmit` 0 error, `npm run build` sukses, dan 27 rute lintas 5 peran lulus pengecekan browser lokal tanpa error console/HTTP.
