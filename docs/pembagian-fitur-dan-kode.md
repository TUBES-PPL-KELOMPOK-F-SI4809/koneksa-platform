# Pembagian Fitur Tim dan Pemetaan Letak Kode - Koneksa Platform

Dokumen ini merupakan pemetaan resmi dan terverifikasi antara **pembagian tugas pada Jira live (`KSA`, proyek `PPL-KelompokF-SI4809`)** dan **letak berkas kode aktual** pada repositori Koneksa Platform (branch `dev`, commit `84286ef`, stack PHP 8.3+ / Laravel 13 + Inertia.js v2 + React 19 + TypeScript 5.9 + Tailwind CSS v4 + Vite 8).

- **Situs Jira**: https://ppl-kelompok-f-09.atlassian.net/jira/software/projects/KSA/boards/1/backlog
- **Tanggal Verifikasi Live Jira dan Kode**: 29 Desember 2026
- **Acuan Tambahan**: `docs/jira.md` (snapshot 16 Desember 2026), `docs/penyesuaian-jira.md`, `routes/web.php`, `routes/auth.php`, dan riwayat merge PR branch `dev` (s.d. PR #82).
- **Status Test Suite Aktual**: `php artisan test` lulus **332 passed**, **2 skipped** (uji concurrency khusus MySQL yang berjalan pada CI MySQL), total **334 test** (**2.532 assertions**).

---

## 1. Hasil Audit Kesesuaian terhadap Jira Live dan Kode Aktual

Hasil pemeriksaan silang antara draf awal, snapshot `docs/jira.md` (16 Desember 2026), Jira live (29 Desember 2026), dan berkas kode di branch `dev` menemukan enam penyesuaian penting yang seluruhnya sudah diperbaiki dalam dokumen ini:

1. **Tambahan Epic Ke-12 (`KSA-205`) beserta 7 Story dan 20 Subtask (`KSA-206` s.d. `KSA-232`)**:
   - Snapshot lama (`docs/jira.md`) berhenti di `KSA-204` (193 issue, 11 Epic, 45 Story, 4 Task, 133 Subtask, 219 SP).
   - Pada Jira live terdapat **221 issue** (**12 Epic**, **52 Story**, **4 Task**, **153 Subtask**) dengan total **249 SP**. Seluruh 7 anggota tim mendapat 1 Story remediasi kualitas kode SonarQube & Trivy Security di Sprint 4 (`KSA-206`, `KSA-211`, `KSA-214`, `KSA-217`, `KSA-221`, `KSA-225`, `KSA-229`, total +30 SP) yang seluruhnya berstatus `Done`.
2. **Status Penyelesaian Sprint dan Issue**:
   - Seluruh 4 sprint (`Sprint 1` s.d. `Sprint 4`) di Jira live berstatus `closed`.
   - Total **209 dari 221 issue** berstatus `Done`: **52/52 Story Done (100%)**, **4/4 Task QA Done (100%)**, **151/151 Subtask Sprint Done (100%)**, dan **249/249 SP Done (100%)**. Sisa 12 issue berstatus `To Do` adalah 10 parent Epic (kontainer backlog) serta 2 subtask contoh bawaan Jira berlabel `out-of-scope` (`KSA-4`, `KSA-5`).
3. **Koreksi Nomor FR pada `KSA-12`**:
   - Pada Jira live, judul `KSA-12` adalah **`FR-01.3: Otorisasi Role & Ownership pada Rute`** (bukan `FR-01.2`).
4. **Penghapusan Path Non-Eksis dan Penambahan Berkas Aktual**:
   - Path `resources/js/lib/constants.ts` pada draf lama tidak ada di repositori; diganti dengan daftar aktual 18 berkas di `resources/js/lib/`.
   - Berkas hasil refactor Gelombang 1 dan 2 serta fitur pendukung aktual kini dicatat lengkap, termasuk `app/Models/Concerns/HasPartnershipState.php`, `app/Models/Concerns/HasProposalParties.php`, `app/Policies/Concerns/AuthorizesPartnershipAccess.php`, `app/Support/OrgProfilePayload.php`, `app/Http/Requests/Program/ProgramDecisionRequest.php`, `app/Http/Controllers/Dev/EvaluatorController.php`, migrasi `2026_12_25_000000_backfill_business_and_partner_slugs.php`, subkomponen React (`ActiveSessionsCard.tsx`, `image-compress.ts`, `PemdaDashboardSections.tsx`, `PartnershipActionPanel.tsx`, `PartnershipSidebar.tsx`, `PartnershipStatusCard.tsx`, `OrgAvatar.tsx`, `PageSkeleton.tsx`), serta berkas test (`DatabaseSeederTest.php`, `Support/OrgTest.php`, `KoneksaFixtures.php`, `Unit/ExampleTest.php`).
5. **Pembaruan Alur VIP dan Seleksi (`KSA-124`, PR #82)**:
   - Perbaikan alur RSVP VIP agar tidak masuk seleksi reguler dan langsung masuk daftar hadir saat terkonfirmasi dicatat pada bagian Syifa Ummayah.
6. **Pembaruan Statistik Test dan Akun Demo Seeder**:
   - Jumlah test diperbarui dari 275 menjadi **332 passed + 2 skipped MySQL (334 total, 2.532 assertions)** dan 7 akun seed di `database/seeders/UserSeeder.php` dicantumkan lengkap.

---

## 2. Ringkasan Statistik Jira Live dan Pembagian Tim

### 2.1 Ringkasan per Anggota Tim

| No | Anggota Tim (Nama Jira) | Story / Task | Subtask | Epic | Total Issue | Story Points (Done/Total) | Fokus Modul Utama |
|---:|---|---:|---:|---:|---:|---:|---|
| 1 | **Nabil Fikry Khaidar** | 15 Story | 44 | 3 | 62 | 63 / 63 SP | Auth, RBAC, Akun, Superadmin, Audit Trail (`FR-01` s.d. `FR-03`, `FR-31` s.d. `FR-32`), Bug-Fix Audit & Refactor UI/UX React (`KSA-178` s.d. `KSA-204`), Code Quality Trivy/Auth/Shared UI (`KSA-206`) |
| 2 | **Muhammad Izaz Naufal** | 7 Story | 19 | 0 | 26 | 32 / 32 SP | Profil & Publikasi UMKM, Katalog & Arsip Produk, Restock & Peringatan Stok Rendah, Kebutuhan Kolaborasi (`FR-04` s.d. `FR-06`, `FR-23`), Code Quality Organisasi & Org Helper (`KSA-211`) |
| 3 | **Muhammad Amin Hazami (`amienhazami`)** | 6 Story | 16 | 0 | 22 | 28 / 28 SP | Kasir & Transaksi Penjualan Atomik, Dashboard Usaha UMKM, Rekap & Ekspor CSV Penjualan, Privasi Performa Publik (`FR-07` s.d. `FR-09`, `FR-22`), Code Quality Dashboard & Penjualan (`KSA-214`) |
| 4 | **Dewinda Salsabila Putri Haidir** | 6 Story | 18 | 0 | 24 | 26 / 26 SP | Landing Page Publik, Direktori & Profil Publik UMKM, Proposal Kolaborasi, Kesepakatan & Target Kerja Sama (`FR-10` s.d. `FR-12`, `FR-24`, `FR-33`), Code Quality Proposal & Model (`KSA-217`) |
| 5 | **Rayula Samina** | 6 Story | 18 | 0 | 24 | 30 / 30 SP | Profil Mitra Industri, Penawaran Solusi Digital & Minat UMKM, Status Kemitraan, Progres & Evaluasi Hasil Kemitraan (`FR-16` s.d. `FR-18`, `FR-25`, `FR-30`), Code Quality Kemitraan & Hasil (`KSA-225`) |
| 6 | **Syifa Ummayah** | 6 Story | 18 | 0 | 24 | 28 / 28 SP | Program & Event Pemda, Pendaftaran, Seleksi & Kuota, Undangan VIP & RSVP, Manajemen Terpadu Peserta (`FR-13` s.d. `FR-15`, `FR-26` s.d. `FR-27`), Code Quality Modul Program (`KSA-221`) |
| 7 | **Sepdaffa Daffa (Sepdaffa Raja Dwi Putra Basman)** | 6 Story | 18 | 0 | 24 | 26 / 26 SP | Fasilitasi & Mediasi Kemitraan, Monitoring Ekosistem Pemda, Rekap & Ekspor UMKM Daerah, Verifikasi UMKM, Monitoring Kemitraan (`FR-19` s.d. `FR-21`, `FR-28` s.d. `FR-29`), Code Quality Pemda & Mediasi (`KSA-229`) |
| - | **Bersama (`Unassigned`)** | 4 Task | 2* | 9 | 15 | 16 / 16 SP | QA E2E, Regression/Security QA, UAT Demo, Release Readiness (`KSA-170` s.d. `KSA-173`, seluruhnya `Done`), 9 Epic kontainer, dan 2 subtask contoh out-of-scope (`KSA-4`, `KSA-5`) |
| **Total** | **7 Anggota + QA Bersama** | **56 (52 Story, 4 Task)** | **153** | **12** | **221** | **249 / 249 SP** | **Seluruh 33 Fitur (FR-01 s.d. FR-33), Stabilisasi, Refactor React & Code Quality** |

*\*Catatan: 2 subtask Unassigned (`KSA-4` dan `KSA-5`) merupakan contoh bawaan Jira berlabel `out-of-scope`.*

### 2.2 Ringkasan per Sprint (Live Jira)

| Sprint | Status | Periode | Story / Task | Subtask | Story Points (Done/Total) |
|---|---|---|---:|---:|---:|
| KONEKSA Sprint 1: Fondasi & Akses | `closed` | 2026-11-16 s.d. 2026-11-22 | 10 | 31 | 44 / 44 SP |
| KONEKSA Sprint 2: Operasional & Matching | `closed` | 2026-11-23 s.d. 2026-11-29 | 11 | 31 | 51 / 51 SP |
| KONEKSA Sprint 3: Kemitraan & Program | `closed` | 2026-11-30 s.d. 2026-12-06 | 10 | 30 | 50 / 50 SP |
| KONEKSA Sprint 4: Monitoring, QA & Rilis | `closed` | 2026-12-07 s.d. 2026-12-13 | 25 | 59 | 104 / 104 SP |
| Backlog / Tanpa Sprint (12 Epic + 2 sample out-of-scope) | - | - | 0 | 2 | 0 / 0 SP |
| **Total** | - | - | **56** | **153** | **249 / 249 SP** |

### 2.3 Daftar 12 Epic Jira

| Key | Nama Epic | Status Jira | Assignee Epic | Cakupan Story | Total SP |
|---|---|---|---|---|---:|
| `KSA-9` | [EPIC] Authentication & User Profile | `To Do` | Unassigned | `KSA-10`, `KSA-11`, `KSA-12`, `KSA-13` | 14 SP |
| `KSA-14` | [EPIC] UMKM Profile & Business Needs | `To Do` | Unassigned | `KSA-15`, `KSA-16` | 10 SP |
| `KSA-17` | [EPIC] Product & Inventory Management | `To Do` | Unassigned | `KSA-19`, `KSA-20`, `KSA-21` | 15 SP |
| `KSA-22` | [EPIC] Sales, Dashboard & Reports | `To Do` | Unassigned | `KSA-23`, `KSA-24`, `KSA-25`, `KSA-26` | 20 SP |
| `KSA-61` | [EPIC] Partner Profile & UMKM Directory | `To Do` | Unassigned | `KSA-68`, `KSA-72`, `KSA-76`, `KSA-80`, `KSA-84`, `KSA-156`, `KSA-174` | 31 SP |
| `KSA-64` | [EPIC] Collaboration & Partnership | `To Do` | Unassigned | `KSA-88`, `KSA-92`, `KSA-96`, `KSA-100`, `KSA-104`, `KSA-108` | 30 SP |
| `KSA-65` | [EPIC] Government Programs & Events | `To Do` | Unassigned | `KSA-112`, `KSA-116`, `KSA-120`, `KSA-124`, `KSA-128` | 23 SP |
| `KSA-66` | [EPIC] Government Verification & Monitoring | `To Do` | Unassigned | `KSA-132`, `KSA-136`, `KSA-140`, `KSA-144` | 16 SP |
| `KSA-67` | [EPIC] Superadmin & Audit | `To Do` | Unassigned | `KSA-38`, `KSA-148`, `KSA-152` | 15 SP |
| `KSA-179` | [EPIC] Bug Fixing, Audit Compliance & Stabilization | `Done` | Nabil Fikry Khaidar | `KSA-180`, `KSA-184`, `KSA-188` | 11 SP |
| `KSA-192` | [EPIC] Refactor UI/UX & Frontend Modernization | `Done` | Nabil Fikry Khaidar | `KSA-193`, `KSA-197`, `KSA-201` | 18 SP |
| `KSA-205` | [EPIC] Code Quality Remediation (SonarQube & Trivy Security) | `To Do` | Nabil Fikry Khaidar | `KSA-206`, `KSA-211`, `KSA-214`, `KSA-217`, `KSA-221`, `KSA-225`, `KSA-229` | 30 SP |

*(Catatan: `KSA-178` [Story, 0 SP] dan 4 Task QA `KSA-170` s.d. `KSA-173` [16 SP] tidak memiliki parent Epic.)*

---

## 3. Detail Pembagian Fitur dan Letak File per Anggota Tim

### 3.1 Nabil Fikry Khaidar

**Ringkasan Jira**: 15 Story (63 SP, seluruhnya `Done`), 44 Subtask (`Done`), 3 Epic (`KSA-179` Done, `KSA-192` Done, `KSA-205` To Do).

#### A. Autentikasi, Otorisasi, Akun, Superadmin dan Audit Trail (Sprint 1)

1. **`KSA-10` [Story, 5 SP, Done, Sprint 1, Epic `KSA-9`] - FR-01.1: Registrasi UMKM dan Mitra Industri**
   - **Subtask (`Done`)**: `KSA-29` (skema tabel `users` & role), `KSA-30` (halaman & form registrasi), `KSA-31` (Form Request & hashing password), `KSA-160` (Feature test registrasi).
   - **URL Aktif**: `GET/POST /register`, `GET/POST /onboarding`, `GET /verifikasi-email`, `GET /verifikasi-email/{id}/{hash}`, `POST /email/verification-notification`.
   - **Backend**:
     - `app/Http/Controllers/Auth/RegisteredUserController.php`
     - `app/Http/Controllers/Auth/EmailVerificationPromptController.php`
     - `app/Http/Controllers/Auth/EmailVerificationNotificationController.php`
     - `app/Http/Controllers/Auth/VerifyEmailController.php`
     - `app/Http/Controllers/Koneksa/OnboardingController.php`
     - `app/Http/Requests/Auth/RegisterRequest.php`
     - `app/Models/User.php`
     - `routes/auth.php`, `routes/web.php`
     - `database/migrations/0001_01_01_000000_create_users_table.php`
     - `database/migrations/2026_11_03_033605_add_role_to_users_table.php`
     - `database/migrations/2026_11_06_071511_add_profile_and_status_fields_to_users_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Auth/Register.tsx`
     - `resources/js/modules/auth/RegisterForm.tsx`
     - `resources/js/Pages/Auth/VerifyEmail.tsx`
     - `resources/js/modules/auth/VerifyEmailView.tsx`
     - `resources/js/Pages/Onboarding.tsx`
     - `resources/js/layouts/AuthLayout.tsx`
   - **Test**: `tests/Feature/Auth/RegistrationTest.php`, `tests/Feature/Auth/EmailVerificationTest.php`, `tests/Feature/UserDataIntegrityTest.php`.

2. **`KSA-11` [Story, 3 SP, Done, Sprint 1, Epic `KSA-9`] - FR-01.2: Login, Logout dan Sesi Berbasis Role**
   - **Subtask (`Done`)**: `KSA-32` (autentikasi stateful session guard), `KSA-33` (antarmuka login & logout), `KSA-161` (Feature test login/logout & session expiry).
   - **URL Aktif**: `GET/POST /login`, `POST /logout`, `GET /dashboard` (redirect ke `/app` untuk UMKM/Mitra atau `/pemda` untuk Pemda/Admin), `GET/POST /lupa-password`, `GET/POST /reset-password`, `GET/POST /confirm-password`.
   - **Backend**:
     - `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
     - `app/Http/Controllers/Auth/ConfirmablePasswordController.php`
     - `app/Http/Controllers/Auth/PasswordResetLinkController.php`
     - `app/Http/Controllers/Auth/NewPasswordController.php`
     - `app/Http/Requests/Auth/LoginRequest.php`
     - `app/Models/User.php` (`revokeSessions()`, `current_session_id`)
     - `routes/auth.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Auth/Login.tsx`, `resources/js/modules/auth/LoginForm.tsx`
     - `resources/js/Pages/Auth/ForgotPassword.tsx`, `resources/js/modules/auth/ForgotPasswordForm.tsx`
     - `resources/js/Pages/Auth/ResetPassword.tsx`, `resources/js/modules/auth/ResetPasswordForm.tsx`
     - `resources/js/Pages/Auth/ConfirmPassword.tsx`
     - `resources/js/modules/auth/components/PasswordInput.tsx`
     - `resources/js/lib/auth/client.ts`
   - **Test**: `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/Auth/PasswordResetTest.php`, `tests/Feature/Auth/PasswordConfirmationTest.php`.

3. **`KSA-12` [Story, 3 SP, Done, Sprint 1, Epic `KSA-9`] - FR-01.3: Otorisasi Role & Ownership pada Rute**
   - **Subtask (`Done`)**: `KSA-34` (middleware `CheckRole`), `KSA-35` (penerapan middleware ke grup rute), `KSA-162` (Feature test RBAC & ownership lintas role).
   - **Backend**:
     - `app/Http/Middleware/CheckRole.php` (validasi role, `account_status`, dan `must_change_password`)
     - `app/Http/Middleware/EnsureOrganization.php` (alias `org` untuk area `/app/*`)
     - `app/Http/Controllers/Dev/EvaluatorController.php` (`POST /_evaluator/switch`, khusus mode evaluator non-produksi)
     - `bootstrap/app.php` (registrasi alias middleware `role` dan `org`)
     - `routes/web.php` (grup `role:umkm,mitra`, `role:umkm`, `role:mitra`, `role:pemda`, `role:pemda,admin`, `role:admin`)
     - `app/Policies/UserPolicy.php`, `app/Policies/BusinessPolicy.php`, `app/Policies/PartnerProfilePolicy.php`
   - **Test**: `tests/Feature/RbacAndOwnershipTest.php`, `tests/Feature/EvaluatorModeTest.php`.

4. **`KSA-13` [Story, 3 SP, Done, Sprint 1, Epic `KSA-9`] - FR-02: Kelola Profil Akun dan Ganti Password**
   - **Subtask (`Done`)**: `KSA-36` (UI pengaturan profil & ganti password), `KSA-37` (validasi `current_password` & hash update), `KSA-163` (Feature test profil & password lama).
   - **URL Aktif**: `GET /app/akun`, `GET /pemda/akun`, `PATCH /profile`, `DELETE /profile`, `PUT /password`, `DELETE /akun/sesi`, `DELETE /akun/sesi/{session}` (rute lama `GET /profile` dialihkan ke `/app/akun` atau `/pemda/akun`).
   - **Backend**:
     - `app/Http/Controllers/ProfileController.php`
     - `app/Http/Controllers/Koneksa/AccountController.php`
     - `app/Http/Controllers/Auth/PasswordController.php`
     - `app/Http/Requests/ProfileUpdateRequest.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Account.tsx`
     - `resources/js/modules/auth/AccountSettings.tsx`
     - `resources/js/modules/auth/components/ActiveSessionsCard.tsx` (ekstraksi PR #64)
   - **Test**: `tests/Feature/ProfileTest.php`, `tests/Feature/Auth/PasswordUpdateTest.php`.

5. **`KSA-38` [Story, 5 SP, Done, Sprint 1, Epic `KSA-67`] - FR-03: Manajemen Pengguna dan Akun Petugas Pemda**
   - **Subtask (`Done`)**: `KSA-39` (tabel daftar pengguna & filter status), `KSA-40` (form registrasi akun petugas Pemda khusus Admin), `KSA-164` (Feature test administrasi akun Pemda & audit).
   - **URL Aktif**: `GET /admin/users`, `POST /admin/users/pemda`, `PATCH /admin/users/{user}/status`, `DELETE /admin/users/{user}`, serta `POST /pemda/pelaku-usaha/{user}/status` (khusus Admin).
   - **Backend**:
     - `app/Http/Controllers/Admin/UserManagementController.php`
     - `app/Http/Controllers/Koneksa/PemdaController.php` (`setAccountStatus`)
     - `app/Http/Requests/Admin/StorePemdaUserRequest.php`
     - `app/Http/Requests/Admin/UpdateUserStatusRequest.php`
     - `app/Policies/UserPolicy.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Admin/Users/Index.tsx`
   - **Test**: `tests/Feature/Admin/UserManagementTest.php`, `tests/Feature/Koneksa/PublicAndMonitoringTest.php`.

6. **`KSA-148` [Story, 5 SP, Done, Sprint 1, Epic `KSA-67`] - FR-31: Modul Administrasi Superadmin & Tindakan Lintas Role**
   - **Subtask (`Done`)**: `KSA-149` (middleware proteksi superadmin & controller lintas modul), `KSA-150` (panel supervisi entitas sistem), `KSA-151` (Feature test otorisasi superadmin & actor ID).
   - **URL Aktif**: `GET /admin/supervision`, `PATCH /admin/businesses/{business}/publication`, `POST /admin/business-categories`.
   - **Backend**:
     - `app/Http/Controllers/Admin/SupervisionController.php`
     - `app/Policies/BusinessPolicy.php` (`supervise`)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Admin/Supervision/Index.tsx`
   - **Test**: `tests/Feature/Admin/SupervisionTest.php`.

7. **`KSA-152` [Story, 5 SP, Done, Sprint 1, Epic `KSA-67`] - FR-32: Pencatatan Log Aktivitas Penting & Penelusuran Audit Trail**
   - **Subtask (`Done`)**: `KSA-153` (migrasi `audit_logs` & service pencatat), `KSA-154` (halaman penelusuran log audit dengan filter), `KSA-155` (test pencatatan otomatis audit log BR-15).
   - **URL Aktif**: `GET /admin/audit-logs`.
   - **Backend**:
     - `app/Http/Controllers/AuditLogController.php`
     - `app/Services/AuditLogService.php`
     - `app/Models/AuditLog.php`
     - `database/migrations/2026_11_18_000001_create_audit_logs_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/AuditLog/Index.tsx`
   - **Test**: `tests/Feature/AuditLogTest.php`.

#### B. Bug-Fixing, Audit Compliance dan Refactor UI/UX ke React (Sprint 4)

8. **`KSA-178` [Story, Done, Sprint 4] - FIX: bug dan refactor UI/UX** (induk koordinasi branch `feat/KSA-178-bugfix-refactor-ui-react`).
9. **`KSA-180` [Story, 5 SP, Done, Sprint 4, Epic `KSA-179`] - BUG-FIX: Audit & Penyelarasan Implementasi terhadap PRD, ERD, dan Kebijakan Akses**
   - **Subtask (`Done`)**: `KSA-181` (audit RBAC, `CheckRole`, `MediationRequestPolicy`), `KSA-182` (alur proposal & keamanan `SafeCsv`), `KSA-183` (`DocsComplianceTest` & regression suite).
   - **Letak Kode**: `app/Support/SafeCsv.php`, `app/Http/Middleware/CheckRole.php`, `app/Policies/MediationRequestPolicy.php`, `app/Models/User.php`, `tests/Feature/DocsComplianceTest.php`.
10. **`KSA-184` [Story, 3 SP, Done, Sprint 4, Epic `KSA-179`] - BUG-FIX: Perbaikan Fungsionalitas Core, Validasi, Locale & Error Handling**
    - **Subtask (`Done`)**: `KSA-185` (flash toast global & format tanggal Indonesia), `KSA-186` (halaman error bermerek 403/404/419/500/503), `KSA-187` (validasi telepon usaha, riwayat stok, redirect dashboard/rekap).
    - **Letak Kode**: `config/app.php`, `lang/id/auth.php`, `lang/id/pagination.php`, `lang/id/passwords.php`, `lang/id/validation.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `bootstrap/app.php`, `resources/js/Pages/Error.tsx`, `tests/Feature/ErrorPageTest.php`, `tests/Feature/FlashMessageTest.php`.
11. **`KSA-188` [Story, 3 SP, Done, Sprint 4, Epic `KSA-179`] - BUG-FIX: Perbaikan Visual, Kontras Aksesibilitas & Overflow UI**
    - **Subtask (`Done`)**: `KSA-189` (kontras WCAG AA pada fill primer & kartu ringkasan), `KSA-190` (truncation/elipsis pada kartu & tabel), `KSA-191` (ikon sidebar & responsivitas aksi header AppShell di mobile).
    - **Letak Kode**: `resources/css/app.css`, `resources/js/modules/shell/AppShell.tsx`, `resources/js/components/koneksa/StatCard.tsx`, `resources/js/Pages/Umkm/Dashboard.tsx`, `resources/js/Pages/AuditLog/Index.tsx`, `resources/js/modules/dashboard/OrgDashboard.tsx`.
12. **`KSA-193` [Story, 5 SP, Done, Sprint 4, Epic `KSA-192`] - REFACTOR UI/UX: Standardisasi Design System, AppShell & Navigasi Publik/Role**
    - **Subtask (`Done`)**: `KSA-194` (standardisasi `components/ui/*` & `components/koneksa/*`), `KSA-195` (seragamkan `PublicHeader`), `KSA-196` (`AdaptiveLayout` agar user login tetap di `AppShell`).
    - **Letak Kode**: `resources/js/components/ui/*` (14 file), `resources/js/components/koneksa/*` (13 file), `resources/js/layouts/{AdaptiveLayout,AuthLayout,PublicLayout,ShellLayout}.tsx`, `resources/js/modules/shell/{AppShell,PublicHeader}.tsx`, `docs/design-system/*`.
13. **`KSA-197` [Story, 5 SP, Done, Sprint 4, Epic `KSA-192`] - REFACTOR UI/UX: Penyederhanaan Alur UX & Dashboard Peran**
    - **Subtask (`Done`)**: `KSA-198` (Dashboard Mitra), `KSA-199` (kartu kemitraan lipat & dropdown aksi program), `KSA-200` (alur terima proposal ke kesepakatan kemitraan).
    - **Letak Kode**: `resources/js/Pages/App/Dashboard.tsx`, `resources/js/modules/dashboard/OrgDashboard.tsx`, `resources/js/modules/partnership/PartnershipRow.tsx`, `resources/js/Pages/Pemda/Programs/Index.tsx`, `resources/js/modules/proposal/ProposalDetail.tsx`.
14. **`KSA-201` [Story, 8 SP, Done, Sprint 4, Epic `KSA-192`] - REFACTOR UI/UX: Migrasi & Refactor Modul Frontend ke React + TypeScript**
    - **Subtask (`Done`)**: `KSA-202` (modul `auth`, `landing`, `media`), `KSA-203` (modul `dashboard`, `organization`, `notification`), `KSA-204` (modul `proposal`, `partnership`, `monitoring`).
    - **Letak Kode**:
      - Konfigurasi & Fondasi: `package.json`, `tsconfig.json`, `vite.config.ts`, `resources/css/app.css`, `resources/views/app.blade.php`, `resources/js/app.tsx`, `resources/js/bootstrap.ts`.
      - Media & Notifikasi: `app/Http/Controllers/Koneksa/NotificationController.php`, `app/Http/Controllers/Koneksa/UploadController.php`, `app/Services/Koneksa/Notifier.php`, `app/Notifications/KoneksaNotification.php`, `resources/js/modules/notification/NotificationBell.tsx`, `resources/js/modules/media/ImageInput.tsx`, `resources/js/modules/media/lib/image-compress.ts`.
      - Library & Bridge Frontend: seluruh 18 file di `resources/js/lib/*`.
      - Migrasi & Dokumentasi Penyelarasan: `database/migrations/2026_12_15_231026_align_schema_with_reference_flows.php`, `database/migrations/2026_12_15_231027_create_notifications_table.php`, `database/migrations/2026_12_16_000000_backfill_cooperation_type_slugs.php`, `app/Http/Controllers/Koneksa/Concerns.php`, `docs/penyesuaian-jira.md`, `docs/tech-stack/CURRENT-STACK.md`.

#### C. Code Quality Remediation & Security (Sprint 4, Epic `KSA-205`)

15. **`KSA-206` [Story, 5 SP, Done, Sprint 4, Epic `KSA-205`] - CODE QUALITY: [Nabil] Perbaikan Keamanan Trivy, CheckRole & Shared UI/Routing** *(PR #78 + PR #64 Gelombang 1)*
    - **Subtask (`Done`)**: `KSA-207` (upgrade `laravel/framework` >= 13.44.1 & `ws` >= 8.23.0 tutup kerentanan Trivy), `KSA-208` (turunkan CC `CheckRole::handle` & hapus dead code Auth), `KSA-209` (hilangkan nested ternary `RegisterForm`, `HandleInertiaRequests`, `NotificationBell` & shared UI), `KSA-210` (rapikan duplicate literal `routes/web.php` & `lang/id/validation.php`).
    - **Letak Kode**: `composer.lock`, `package-lock.json`, `app/Http/Middleware/CheckRole.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `app/Models/User.php`, `app/Http/Controllers/Auth/NewPasswordController.php`, `routes/web.php`, `lang/id/validation.php`, `resources/js/modules/auth/RegisterForm.tsx`, `resources/js/modules/auth/AccountSettings.tsx`, `resources/js/modules/auth/components/ActiveSessionsCard.tsx`, `resources/js/modules/notification/NotificationBell.tsx`, `resources/js/components/koneksa/Field.tsx`, `resources/js/components/koneksa/PageSkeleton.tsx`, `resources/js/components/koneksa/Pagination.tsx`, `resources/js/components/ui/select.tsx`.

---

### 3.2 Muhammad Izaz Naufal

**Ringkasan Jira**: 7 Story (32 SP, seluruhnya `Done`), 19 Subtask (`Done`).

1. **`KSA-15` [Story, 5 SP, Done, Sprint 1, Epic `KSA-14`] - FR-04.1: Pengelolaan Identitas dan Profil UMKM**
   - **Subtask (`Done`)**: `KSA-43` (verifikasi skema tabel `businesses` sesuai ERD), `KSA-44` (formulir identitas usaha UMKM), `KSA-165` (Feature test kepemilikan & satu profil per akun).
2. **`KSA-16` [Story, 5 SP, Done, Sprint 2, Epic `KSA-14`] - FR-04.2: Kebutuhan Bisnis & Publikasi Profil UMKM**
   - **Subtask (`Done`)**: `KSA-41` (kolom `business_needs` & `is_published`), `KSA-42` (antarmuka kontrol publikasi dengan konfirmasi visual).
   - **URL Aktif (`KSA-15` & `KSA-16`)**: `GET /app/profil`, `POST /app/profil`, `POST /app/profil/publikasi` (rute lama `/business-profile` dialihkan ke `/app/profil`; penguncian identitas UMKM terverifikasi aktif di `OrgService`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/OrgController.php` (`profile`, `saveProfile`, `publish`)
     - `app/Services/Koneksa/OrgService.php` (`upsertProfile`, `setPublished`)
     - `app/Support/OrgProfilePayload.php` (ekstraksi PR #66)
     - `app/Http/Requests/Koneksa/OrgProfileRequest.php`
     - `app/Support/Org.php`
     - `app/Models/Business.php`, `app/Models/BusinessCategory.php`, `app/Models/Concerns/HasSlug.php`
     - `app/Policies/BusinessPolicy.php`
     - `database/migrations/2026_11_06_071516_create_business_categories_table.php`
     - `database/migrations/2026_11_06_071527_create_businesses_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/App/Profile.tsx`
     - `resources/js/modules/organization/ProfileView.tsx`
     - `resources/js/modules/organization/OrgProfileForm.tsx`
     - `resources/js/modules/organization/components/PublishCard.tsx`
   - **Test**: `tests/Feature/Koneksa/OrgProfileTest.php`, `tests/Feature/RbacAndOwnershipTest.php`, `tests/Feature/Support/OrgTest.php`.

3. **`KSA-19` [Story, 5 SP, Done, Sprint 1, Epic `KSA-17`] - FR-05: Katalog dan Arsip Produk UMKM**
   - **Subtask (`Done`)**: `KSA-45` (migrasi tabel `products`), `KSA-46` (UI daftar produk & form tambah/edit), `KSA-47` (Laravel Policy ownership produk), `KSA-166` (Feature test arsip produk & larangan transaksi produk nonaktif).
   - **URL Aktif**: `GET /app/produk`, `POST /app/produk`, `PUT /app/produk/{product}`, `POST /app/produk/{product}/arsip` (rute lama `/umkm/products` dialihkan ke `/app/produk`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/OrgController.php` (`products`, `storeProduct`, `updateProduct`, `archiveProduct`)
     - `app/Services/Koneksa/OrgService.php` (`saveProduct`, `setProductArchived`)
     - `app/Http/Requests/Koneksa/ProductRequest.php`
     - `app/Models/Product.php`, `app/Models/ProductVariant.php`
     - `app/Policies/ProductPolicy.php`, `app/Policies/ProductVariantPolicy.php`
     - `database/migrations/2026_11_06_071550_create_products_table.php`
     - `database/migrations/2026_11_06_071556_create_product_variants_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/App/Products.tsx`
     - `resources/js/modules/organization/ProductsView.tsx`
     - `resources/js/modules/organization/TradeDetails.tsx`
   - **Test**: `tests/Feature/Koneksa/ProductNeedTest.php`.

4. **`KSA-20` [Story, 5 SP, Done, Sprint 1, Epic `KSA-17`] - FR-06.1: Restock dan Pencatatan Persediaan Produk**
   - **Subtask (`Done`)**: `KSA-48` (form restock cepat pada daftar persediaan), `KSA-49` (endpoint penambahan kuantitas stok).
   - **URL Aktif**: `GET /umkm/inventory`, `POST /umkm/inventory/{variant}/restocks`.
   - **Backend**:
     - `app/Http/Controllers/Inventory/RestockController.php`
     - `app/Services/Inventory/RestockService.php` (locking atomik produk -> varian + ledger `stock_movements`)
     - `app/Http/Requests/Inventory/StoreRestockRequest.php`
     - `app/Models/StockMovement.php`, `app/Models/ProductVariant.php`
     - `database/migrations/2026_11_06_071612_create_stock_movements_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Inventory/Index.tsx`
     - `resources/js/components/koneksa/StockBadge.tsx`
   - **Test**: `tests/Feature/RestockTest.php`.

5. **`KSA-21` [Story, 5 SP, Done, Sprint 2, Epic `KSA-17`] - FR-06.2: Stok Otomatis dan Peringatan Stok Rendah**
   - **Subtask (`Done`)**: `KSA-59` (logika pengecekan threshold stok), `KSA-60` (komponen badge warning stok di katalog & dashboard), `KSA-167` (Feature test stok rendah, stok negatif, dan concurrency stok).
   - **URL Aktif**: `POST /umkm/inventory/sales`, `GET /umkm/dashboard`.
   - **Backend**:
     - `app/Http/Controllers/Inventory/StockSaleController.php`
     - `app/Http/Controllers/Inventory/StockDashboardController.php`
     - `app/Services/Inventory/SaleStockService.php` (pengurangan stok atomik dengan `lockForUpdate` & retry deadlock)
     - `app/Http/Requests/Inventory/StoreStockSaleRequest.php`
     - `app/Models/ProductVariant.php` (`scopeLowStock`, `availableForSale`, atribut `stock_status`)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Umkm/Dashboard.tsx`, `resources/js/Pages/Inventory/Index.tsx`, `resources/js/components/koneksa/StockBadge.tsx`
   - **Test**: `tests/Feature/LowStockTest.php`, `tests/Feature/StockSaleTest.php`, `tests/Feature/StockSaleConcurrencyTest.php`.

6. **`KSA-84` [Story, 5 SP, Done, Sprint 3, Epic `KSA-61`] - FR-23: Publikasi Kebutuhan Kolaborasi & Filter Peluang Kemitraan**
   - **Subtask (`Done`)**: `KSA-85` (migrasi `business_needs` & controller kebutuhan UMKM), `KSA-86` (antarmuka pencarian mitra dengan filter kebutuhan kolaborasi), `KSA-87` (test integrasi filtering kebutuhan kemitraan pada direktori).
   - **URL Aktif**: `GET /app/kebutuhan`, `POST /app/kebutuhan`, `PUT /app/kebutuhan/{need}`, `POST /app/kebutuhan/{need}/status`, `GET /app/cari`, `GET /app/cari/{slug}`, `GET /umkm` (filter `needType`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/OrgController.php` (`needs`, `storeNeed`, `updateNeed`, `needStatus`, `findUmkm`, `umkmDetail`)
     - `app/Services/Koneksa/OrgService.php` (`saveNeed`, `setNeedStatus`)
     - `app/Services/Koneksa/Directory.php` (`search`, `facets`)
     - `app/Http/Requests/Koneksa/NeedRequest.php`
     - `app/Models/BusinessNeed.php`, `app/Models/CooperationType.php` (`idForSlug`)
     - `database/migrations/2026_12_15_231026_align_schema_with_reference_flows.php`, `database/migrations/2026_12_16_000000_backfill_cooperation_type_slugs.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/App/Needs.tsx`, `resources/js/modules/organization/NeedsView.tsx`
     - `resources/js/Pages/App/FindUmkm.tsx`, `resources/js/Pages/App/UmkmDetail.tsx`
     - `resources/js/modules/organization/DirectoryView.tsx`, `resources/js/modules/organization/components/DirectoryFilters.tsx`
   - **Test**: `tests/Feature/Koneksa/ProductNeedTest.php`, `tests/Feature/Koneksa/PublicAndMonitoringTest.php`.

7. **`KSA-211` [Story, 2 SP, Done, Sprint 4, Epic `KSA-205`] - CODE QUALITY: [Izaz] Perbaikan Nested Ternary Modul Organisasi, BusinessPolicy & Org Helper** *(PR #74 + PR #66 Gelombang 1)*
   - **Subtask (`Done`)**: `KSA-212` (hilangkan nested ternary di `NeedsView.tsx` & `ProductsView.tsx`), `KSA-213` (perbaiki unused param `BusinessPolicy`, sederhanakan `Org::publicColumns`, rapikan `ProductVariantPolicy`).
   - **Letak Kode**: `app/Services/Koneksa/OrgService.php`, `app/Support/OrgProfilePayload.php`, `app/Support/Org.php`, `app/Policies/BusinessPolicy.php`, `app/Policies/ProductVariantPolicy.php`, `resources/js/modules/organization/NeedsView.tsx`, `resources/js/modules/organization/ProductsView.tsx`, `tests/Feature/Support/OrgTest.php`, `tests/Feature/RbacAndOwnershipTest.php`, `tests/Feature/RestockTest.php`, `tests/Feature/Koneksa/OrgProfileTest.php`.

---

### 3.3 Muhammad Amin Hazami (`amienhazami`)

**Ringkasan Jira**: 6 Story (28 SP, seluruhnya `Done`), 16 Subtask (`Done`).

1. **`KSA-23` [Story, 5 SP, Done, Sprint 2, Epic `KSA-22`] - FR-07.1: Pencatatan Penjualan Kasir UMKM**
   - **Subtask (`Done`)**: `KSA-50` (UI kasir interaktif dengan keranjang belanja), `KSA-51` (logika reactive state kalkulasi total belanja).
2. **`KSA-24` [Story, 5 SP, Done, Sprint 2, Epic `KSA-22`] - FR-07.2: Transaksi Penjualan Atomik & Riwayat**
   - **Subtask (`Done`)**: `KSA-52` (migrasi tabel `sales` & `sale_items`), `KSA-53` (`DB::transaction` dengan `lockForUpdate`), `KSA-54` (antarmuka riwayat & detail transaksi), `KSA-168` (Feature test transaksi atomik, rollback, overselling, dan riwayat).
   - **URL Aktif (`KSA-23` & `KSA-24`)**: `GET /umkm/sales/create`, `POST /umkm/sales`, `GET /umkm/sales`, `GET /umkm/sales/{sale}`.
   - **Backend**:
     - `app/Http/Controllers/Sale/SaleController.php`
     - `app/Services/Inventory/SaleStockService.php` (transaksi atomik + snapshot `sale_items` + pengurangan stok)
     - `app/Http/Requests/Inventory/StoreStockSaleRequest.php`
     - `app/Models/Sale.php`, `app/Models/SaleItem.php`
     - `database/migrations/2026_11_06_071602_create_sales_table.php`
     - `database/migrations/2026_11_06_071607_create_sale_items_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Sales/Create.tsx` (kasir + keranjang belanja)
     - `resources/js/Pages/Sales/Index.tsx` (riwayat transaksi)
     - `resources/js/Pages/Sales/Show.tsx` (detail struk transaksi)
   - **Test**: `tests/Feature/SaleManagementTest.php`, `tests/Feature/StockSaleTest.php`, `tests/Feature/StockSaleConcurrencyTest.php`.

3. **`KSA-25` [Story, 5 SP, Done, Sprint 2, Epic `KSA-22`] - FR-08: Dashboard Usaha dan Ringkasan Persediaan**
   - **Subtask (`Done`)**: `KSA-55` (query agregasi omzet & total transaksi), `KSA-56` (widget ringkasan statistik pada dashboard UMKM).
   - **URL Aktif**: `GET /umkm/dashboard` (menu "Ringkasan Usaha" di sidebar UMKM; beranda organisasi UMKM/Mitra di `GET /app`).
   - **Backend**:
     - `app/Http/Controllers/Inventory/StockDashboardController.php` (agregasi omzet, jumlah transaksi, tren 7 hari, dan daftar stok rendah milik pemilik)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Umkm/Dashboard.tsx`
     - `resources/js/Pages/App/Dashboard.tsx`, `resources/js/modules/dashboard/OrgDashboard.tsx`
   - **Test**: `tests/Feature/UmkmDashboardTest.php`, `tests/Feature/LowStockTest.php`.

4. **`KSA-26` [Story, 5 SP, Done, Sprint 2, Epic `KSA-22`] - FR-09: Rekap Penjualan Berdasarkan Periode & Ekspor CSV**
   - **Subtask (`Done`)**: `KSA-57` (form filter rentang tanggal pada halaman laporan), `KSA-58` (backend streaming respons CSV penjualan), `KSA-169` (Feature test filter laporan & ekspor CSV sesuai ownership).
   - **URL Aktif**: `GET /umkm/sales/report`, `GET /umkm/sales/report/export`.
   - **Backend**:
     - `app/Http/Controllers/Sale/SalesReportController.php` (filter rentang tanggal + streaming CSV UTF-8 BOM + sanitasi `SafeCsv`)
     - `app/Support/SafeCsv.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Sales/Report.tsx`
   - **Test**: `tests/Feature/SalesReportTest.php`.

5. **`KSA-80` [Story, 5 SP, Done, Sprint 3, Epic `KSA-61`] - FR-22: Kontrol Publikasi & Ringkasan Performa Bisnis UMKM**
   - **Subtask (`Done`)**: `KSA-81` (field kontrol privasi/visibilitas performa pada profil UMKM), `KSA-82` (widget performa bisnis publik dengan filter permission), `KSA-83` (test keamanan privasi data agar tidak bocor jika tidak diizinkan).
   - **URL Aktif**: Pengaturan toggle di `GET/POST /app/profil`; tampilan publik kondisional di `GET /umkm/{slug}`.
   - **Backend**:
     - `app/Support/Org.php` (`performanceConfig`)
     - `app/Services/Koneksa/OrgService.php` (`upsertProfile` menyimpan `public_performance_config`)
     - `app/Services/Koneksa/Directory.php` (`publicProfile` memfilter metrik performa sesuai izin UMKM)
     - `app/Http/Requests/Koneksa/OrgProfileRequest.php` (`performance.showStats`, `showSales`, `showProducts`)
     - `database/migrations/2026_11_25_000001_add_public_performance_config_to_businesses_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/modules/organization/OrgProfileForm.tsx` (switch privasi indikator performa)
     - `resources/js/modules/organization/UmkmProfileView.tsx` (tampilan kondisional indikator performa)
   - **Test**: `tests/Feature/Koneksa/OrgProfileTest.php`, `tests/Feature/Koneksa/PublicAndMonitoringTest.php`.

6. **`KSA-214` [Story, 3 SP, Done, Sprint 4, Epic `KSA-205`] - CODE QUALITY: [Amin] Pecah Kompleksitas OrgDashboard & Rapikan Controller/Service Penjualan** *(PR #65 Gelombang 1 + commit `10b3d38`)*
   - **Subtask (`Done`)**: `KSA-215` (pecah `OrgDashboard.tsx` dari CC 33 -> <= 15 & hilangkan 3 nested ternary), `KSA-216` (ekstrak helper `salesTrend` 7 hari di `StockDashboardController` & sederhanakan `SaleStockService::record` tanpa mengubah locking stok).
   - **Letak Kode**: `resources/js/modules/dashboard/OrgDashboard.tsx`, `app/Http/Controllers/Inventory/StockDashboardController.php`, `app/Services/Inventory/SaleStockService.php`, `app/Http/Controllers/Sale/SalesReportController.php`, `tests/Feature/SalesReportTest.php`, `tests/Feature/UmkmDashboardTest.php`.

---

### 3.4 Dewinda Salsabila Putri Haidir

**Ringkasan Jira**: 6 Story (26 SP, seluruhnya `Done`), 18 Subtask (`Done`).

1. **`KSA-174` [Story, 3 SP, Done, Sprint 2, Epic `KSA-61`] - FR-33: Landing Page Publik KONEKSA**
   - **Subtask (`Done`)**: `KSA-175` (struktur & UI landing page responsif), `KSA-176` (integrasi navigasi publik ke direktori, program, autentikasi), `KSA-177` (uji responsivitas, tautan, akses publik & privasi).
   - **URL Aktif**: `GET /`.
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PublicController.php` (`landing`)
     - `app/Services/Koneksa/Directory.php` (`publicStats`, `featuredUmkm`)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Landing.tsx`
     - `resources/js/modules/landing/LandingPage.tsx`
     - `resources/js/modules/landing/components/LandingMotion.tsx`
     - `resources/js/modules/landing/components/LandingStats.tsx`
     - `resources/js/modules/landing/components/PartnershipPreview.tsx`
     - `resources/js/modules/landing/components/Reveal.tsx`
     - `resources/js/modules/landing/components/use-count-up.ts`
     - `resources/js/modules/shell/PublicHeader.tsx`, `resources/js/layouts/PublicLayout.tsx`
   - **Test**: `tests/Feature/Koneksa/PublicAndMonitoringTest.php`, `tests/Feature/ExampleTest.php`.

2. **`KSA-156` [Story, 5 SP, Done, Sprint 2, Epic `KSA-61`] - FR-10: Direktori UMKM & Filter Pencarian Publik**
   - **Subtask (`Done`)**: `KSA-157` (endpoint direktori publik UMKM dengan filter nama & kategori), `KSA-158` (halaman direktori publik responsif), `KSA-159` (Feature test pencarian & proteksi profil non-publik).
   - **URL Aktif**: `GET /umkm` (rute lama `/businesses` dan `/direktori` diarahkan ke `/umkm`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PublicController.php` (`directory`)
     - `app/Services/Koneksa/Directory.php` (`search`, `facets`, `visibleBusinesses`)
     - `database/migrations/2026_12_25_000000_backfill_business_and_partner_slugs.php` (PR #68)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Public/Directory.tsx`
     - `resources/js/modules/organization/DirectoryView.tsx`
     - `resources/js/modules/organization/UmkmCard.tsx`
     - `resources/js/modules/organization/components/DirectoryFilters.tsx`
     - `resources/js/layouts/AdaptiveLayout.tsx`
   - **Test**: `tests/Feature/Koneksa/PublicAndMonitoringTest.php`.

3. **`KSA-68` [Story, 3 SP, Done, Sprint 2, Epic `KSA-61`] - FR-11: Detail Profil Publik & Status Verifikasi UMKM**
   - **Subtask (`Done`)**: `KSA-69` (endpoint detail profil publik UMKM & relasi data), `KSA-70` (antarmuka detail profil publik & badge status verifikasi), `KSA-71` (test izin akses profil publik & status verifikasi).
   - **URL Aktif**: `GET /umkm/{slug}` (rute lama `/businesses/{business}` dan `/direktori/{business}` diarahkan ke `/umkm/{slug}`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PublicController.php` (`profile`)
     - `app/Services/Koneksa/Directory.php` (`publicProfile` hanya profil terpublikasi & pemilik aktif, tanpa data privat)
     - `app/Support/Org.php` (`publicColumns`)
     - `database/migrations/2026_12_25_000000_backfill_business_and_partner_slugs.php` (PR #68)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Public/UmkmProfile.tsx`
     - `resources/js/modules/organization/UmkmProfileView.tsx`
   - **Test**: `tests/Feature/Koneksa/PublicAndMonitoringTest.php`.

4. **`KSA-88` [Story, 5 SP, Done, Sprint 2, Epic `KSA-64`] - FR-12: Pengajuan & Tanggapan Proposal Kolaborasi Bisnis**
   - **Subtask (`Done`)**: `KSA-89` (migrasi `collaboration_proposals` & endpoint pengajuan/respon), `KSA-90` (halaman inbox proposal masuk/keluar & review), `KSA-91` (Feature test submit, accept, reject proposal & otorisasi).
   - **URL Aktif**: `GET /app/proposal`, `POST /app/proposal`, `GET /app/proposal/{proposal}`, `POST /app/proposal/{proposal}/respons`, `POST /app/proposal/{proposal}/tarik` (rute lama `/proposals` dialihkan ke `/app/proposal`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/ProposalController.php`
     - `app/Services/Koneksa/ProposalFlow.php` (`send`, `respond`, `withdraw`, audit trail & notifikasi)
     - `app/Http/Requests/Koneksa/SendProposalRequest.php`
     - `app/Models/CollaborationProposal.php`
     - `app/Models/Concerns/HasPartnershipState.php`, `app/Models/Concerns/HasProposalParties.php` (ekstraksi PR #70)
     - `app/Policies/CollaborationProposalPolicy.php`
     - `database/migrations/2026_11_06_071625_create_collaboration_proposals_table.php`
     - `database/migrations/2026_12_15_231026_align_schema_with_reference_flows.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/App/Proposals.tsx`, `resources/js/Pages/App/ProposalDetail.tsx`
     - `resources/js/modules/proposal/ProposalsView.tsx` (refactor PR #60)
     - `resources/js/modules/proposal/ProposalDetail.tsx`
     - `resources/js/modules/proposal/ProposalCta.tsx`
     - `resources/js/modules/proposal/queries.ts`
     - `resources/js/modules/proposal/components/CounterpartProfile.tsx`
     - `resources/js/modules/proposal/components/ProposalActions.tsx`
     - `resources/js/modules/proposal/components/SendProposalDialog.tsx`
   - **Test**: `tests/Feature/Koneksa/ProposalPartnershipFlowTest.php`, `tests/Feature/DocsComplianceTest.php`.

5. **`KSA-96` [Story, 5 SP, Done, Sprint 3, Epic `KSA-64`] - FR-24: Pencatatan Kesepakatan & Detail Target Kerja Sama**
   - **Subtask (`Done`)**: `KSA-97` (migrasi tabel `collaborations` & Form Request validasi target kesepakatan), `KSA-98` (halaman detail kesepakatan, klausul, durasi, KPI), `KSA-99` (Feature test pencatatan kesepakatan hanya dari proposal diterima).
   - **URL Aktif**: `POST /app/kemitraan/{partnership}/kesepakatan`, `POST /app/kemitraan/{partnership}/kesepakatan/setujui`.
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PartnershipController.php` (`proposeAgreement`, `approveAgreement`)
     - `app/Services/Koneksa/PartnershipFlow.php` (kesepakatan berversi + persetujuan dua pihak)
     - `app/Http/Requests/Koneksa/AgreementRequest.php`
     - `app/Models/AgreementVersion.php`, `app/Models/PartnershipApproval.php`, `app/Models/Collaboration.php`
     - `app/Policies/CollaborationPolicy.php`
     - `database/migrations/2026_11_25_000001_create_collaborations_table.php`
     - `database/migrations/2026_12_15_231026_align_schema_with_reference_flows.php` (`agreement_versions`, `partnership_approvals`)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/App/PartnershipDetail.tsx`
     - `resources/js/modules/partnership/PartnershipDetail.tsx`
     - `resources/js/modules/partnership/components/forms.tsx`
     - `resources/js/modules/partnership/components/PartnershipTabs.tsx`
   - **Test**: `tests/Feature/Koneksa/ProposalPartnershipFlowTest.php`.

6. **`KSA-217` [Story, 5 SP, Done, Sprint 4, Epic `KSA-205`] - CODE QUALITY: [Dewinda] Refactor ProposalDetail, ProposalFlow & Pecah Large Class CollaborationProposal** *(PR #70 + PR #60 & PR #68 Gelombang 1)*
   - **Subtask (`Done`)**: `KSA-218` (turunkan CC `ProposalDetail.tsx` & `CounterpartProfile.tsx` + hilangkan nested ternary `MitraSearchView.tsx` & `Public/UmkmProfile.tsx`), `KSA-219` (turunkan CC & hilangkan nested ternary `ProposalFlow.php`), `KSA-220` (pecah Large Class `CollaborationProposal.php` dari 29 -> <= 20 method ke trait).
   - **Letak Kode**: `app/Models/CollaborationProposal.php`, `app/Models/Concerns/HasPartnershipState.php`, `app/Models/Concerns/HasProposalParties.php`, `app/Services/Koneksa/ProposalFlow.php`, `resources/js/Pages/Public/UmkmProfile.tsx`, `resources/js/modules/proposal/MitraSearchView.tsx`, `resources/js/modules/proposal/ProposalDetail.tsx`, `resources/js/modules/proposal/ProposalsView.tsx`, `resources/js/modules/proposal/components/CounterpartProfile.tsx`, `database/migrations/2026_12_25_000000_backfill_business_and_partner_slugs.php`.

---

### 3.5 Rayula Samina

**Ringkasan Jira**: 6 Story (30 SP, seluruhnya `Done`), 18 Subtask (`Done`).

1. **`KSA-72` [Story, 5 SP, Done, Sprint 2, Epic `KSA-61`] - FR-16: Profil Organisasi Mitra Industri & Penawaran Dukungan Bisnis**
   - **Subtask (`Done`)**: `KSA-73` (migrasi `partner_profiles` & endpoint CRUD profil mitra), `KSA-74` (halaman form profil mitra & preferensi dukungan), `KSA-75` (Feature test validasi form & otorisasi akun mitra).
   - **URL Aktif**: `GET /app/profil`, `POST /app/profil`, `POST /app/profil/publikasi`, `GET /app/mitra` (UMKM mencari Mitra terpublikasi; rute lama `/mitra/profile` diarahkan ke `/app/profil` dan `/mitra/dashboard` ke `/app`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/OrgController.php` (`profile`, `saveProfile`, `publish`, `findMitra`)
     - `app/Services/Koneksa/OrgService.php`
     - `app/Http/Requests/Koneksa/OrgProfileRequest.php` (`partnerKind`, `supportTypes`, `supportOffered`)
     - `app/Models/PartnerProfile.php`, `app/Models/CooperationType.php`
     - `app/Policies/PartnerProfilePolicy.php`
     - `database/migrations/2026_11_06_071521_create_cooperation_types_table.php`
     - `database/migrations/2026_11_06_071532_create_partner_profiles_table.php`
     - `database/migrations/2026_11_06_071544_create_partner_cooperation_types_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/App/Profile.tsx`, `resources/js/modules/organization/OrgProfileForm.tsx`
     - `resources/js/Pages/App/FindMitra.tsx`, `resources/js/modules/proposal/MitraSearchView.tsx`
     - `resources/js/Pages/App/Dashboard.tsx`, `resources/js/modules/dashboard/OrgDashboard.tsx`
   - **Test**: `tests/Feature/Koneksa/OrgProfileTest.php`, `tests/Feature/RbacAndOwnershipTest.php`.

2. **`KSA-76` [Story, 5 SP, Done, Sprint 3, Epic `KSA-61`] - FR-18: Publikasi Penawaran Solusi Digital & Pengajuan Minat Kolaborasi**
   - **Subtask (`Done`)**: `KSA-77` (migrasi `digital_offerings` & controller solusi digital mitra), `KSA-78` (halaman katalog penawaran solusi digital & modal minat UMKM), `KSA-79` (test validasi & otorisasi role).
   - **URL Aktif**:
     - Mitra: `GET /mitra/offerings`, `POST /mitra/offerings`, `PUT /mitra/offerings/{digitalOffering}`, `POST /mitra/offerings/{digitalOffering}/publish`, `POST /mitra/offerings/{digitalOffering}/archive`.
     - UMKM: `GET /umkm/offerings`, pengajuan minat melalui `POST /app/proposal` dengan `digitalOfferingId`.
   - **Backend**:
     - `app/Http/Controllers/Mitra/DigitalOfferingController.php`
     - `app/Http/Controllers/Umkm/DigitalOfferingCatalogController.php`
     - `app/Services/Koneksa/ProposalFlow.php` (validasi minat UMKM pada penawaran terbit & blokir Mitra)
     - `app/Http/Requests/DigitalOffering/SaveDigitalOfferingRequest.php`
     - `app/Http/Requests/Koneksa/SendProposalRequest.php`
     - `app/Models/DigitalOffering.php`, `app/Policies/DigitalOfferingPolicy.php`
     - `database/migrations/2026_11_06_071619_create_digital_offerings_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Mitra/Offerings/Index.tsx`
     - `resources/js/Pages/Umkm/Offerings/Index.tsx`
   - **Test**: `tests/Feature/DigitalOfferingTest.php`, `tests/Feature/Koneksa/ProposalPartnershipFlowTest.php`.

3. **`KSA-92` [Story, 5 SP, Done, Sprint 3, Epic `KSA-64`] - FR-17: Pengelolaan Status Kemitraan Berjalan & Selesai**
   - **Subtask (`Done`)**: `KSA-93` (controller transisi status kemitraan bilateral), `KSA-94` (antarmuka kartu status kemitraan & konfirmasi persetujuan), `KSA-95` (test state machine status bilateral).
   - **URL Aktif**: `GET /app/kemitraan`, `GET /app/kemitraan/{partnership}`, `POST /app/kemitraan/{partnership}/selesai`, `POST /app/kemitraan/{partnership}/selesai/setujui`, `POST /app/kemitraan/{partnership}/selesai/tolak`, `POST /app/kemitraan/{partnership}/batal` (rute lama `/partnerships` dialihkan ke `/app/kemitraan`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PartnershipController.php`
     - `app/Services/Koneksa/PartnershipFlow.php` (state machine bilateral: `drafting` -> `awaiting_approval` -> `ongoing` -> `completion_requested` -> `completed` / `cancelled`)
     - `app/Services/PartnershipStatusService.php`
     - `app/Models/CollaborationProposal.php`, `app/Models/PartnershipApproval.php`
     - `database/migrations/2026_12_01_000001_add_bilateral_status_fields_to_collaboration_proposals_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/App/Partnerships.tsx`, `resources/js/Pages/App/PartnershipDetail.tsx`
     - `resources/js/modules/partnership/PartnershipsView.tsx`
     - `resources/js/modules/partnership/PartnershipRow.tsx`
     - `resources/js/modules/partnership/PartnershipDetail.tsx`
     - `resources/js/modules/partnership/queries.ts`
     - `resources/js/modules/partnership/components/PartnershipActionPanel.tsx` (ekstraksi PR #62)
     - `resources/js/modules/partnership/components/PartnershipSidebar.tsx` (ekstraksi PR #62)
     - `resources/js/modules/partnership/components/PartnershipStatusCard.tsx` (ekstraksi PR #62)
     - `resources/js/modules/partnership/components/forms.tsx`
     - `resources/js/modules/partnership/components/parts.tsx`
     - `resources/js/modules/partnership/components/PartnershipTabs.tsx`
   - **Test**: `tests/Feature/Koneksa/ProposalPartnershipFlowTest.php`.

4. **`KSA-100` [Story, 5 SP, Done, Sprint 3, Epic `KSA-64`] - FR-25: Catatan Perkembangan Progres & Aktivitas Kemitraan**
   - **Subtask (`Done`)**: `KSA-101` (migrasi `collaboration_updates` & endpoint catatan perkembangan), `KSA-102` (komponen timeline progres kemitraan), `KSA-103` (Feature test update hanya oleh partisipan kemitraan aktif).
   - **URL Aktif**: `POST /app/kemitraan/{partnership}/progres` (tampil di timeline detail kemitraan).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PartnershipController.php` (`addProgress`)
     - `app/Services/Koneksa/PartnershipFlow.php` (`addProgress`)
     - `app/Http/Requests/Koneksa/ProgressRequest.php`
     - `app/Models/CollaborationUpdate.php`
     - `app/Policies/CollaborationUpdatePolicy.php`, `app/Policies/Concerns/AuthorizesPartnershipAccess.php` (ekstraksi PR #80)
     - `database/migrations/2026_12_01_000002_create_collaboration_updates_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/modules/partnership/PartnershipDetail.tsx`, `resources/js/modules/partnership/components/forms.tsx`, `resources/js/modules/partnership/components/PartnershipTabs.tsx`
   - **Test**: `tests/Feature/Koneksa/ProposalPartnershipFlowTest.php`.

5. **`KSA-108` [Story, 5 SP, Done, Sprint 4, Epic `KSA-64`] - FR-30: Pencatatan Hasil Kolaborasi & Rekap Evaluasi Kemitraan**
   - **Subtask (`Done`)**: `KSA-109` (migrasi `collaboration_results` & controller rekap pencapaian), `KSA-110` (form pelaporan hasil akhir & visualisasi ringkasan), `KSA-111` (test validasi pelaporan hasil kolaborasi).
   - **URL Aktif**:
     - Pencatatan hasil & capaian target (`FR-30.1`): `POST /app/kemitraan/{partnership}/selesai`.
     - Rekap evaluasi Pemda (`FR-30.2`): `GET /pemda/partnership-results`.
   - **Backend**:
     - `app/Http/Controllers/CollaborationResultController.php` (`recap`)
     - `app/Http/Controllers/Koneksa/PartnershipController.php` (`requestCompletion`, `approveCompletion`)
     - `app/Services/Koneksa/PartnershipFlow.php`
     - `app/Http/Requests/Koneksa/CompletionRequest.php` (`summary`, `realization`, `declaredValueIdr`, `achievementStatus`, `achievementPercentage`)
     - `app/Models/CollaborationResult.php`
     - `app/Policies/CollaborationResultPolicy.php`, `app/Policies/Concerns/AuthorizesPartnershipAccess.php`
     - `database/migrations/2026_12_09_065625_create_collaboration_results_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/modules/partnership/components/forms.tsx` (form penyelesaian & capaian target)
     - `resources/js/Pages/Pemda/Partnerships/Results.tsx` (rekap evaluasi Pemda)
   - **Test**: `tests/Feature/Koneksa/ProposalPartnershipFlowTest.php`.

6. **`KSA-225` [Story, 5 SP, Done, Sprint 4, Epic `KSA-205`] - CODE QUALITY: [Rayula] Refactor Results, PartnershipStatusService, Presenter & CollaborationResultController** *(PR #80 + PR #62 Gelombang 1)*
   - **Subtask (`Done`)**: `KSA-226` (turunkan CC `Pemda/Partnerships/Results.tsx` & `PartnershipStatusService.php`), `KSA-227` (hilangkan nested ternary di `PartnershipRow`, `PartnershipsView`, `PartnershipTabs`, `Presenter.php`), `KSA-228` (rapikan `CollaborationResultController` & kurangi duplikasi policy hasil/progres).
   - **Letak Kode**: `app/Http/Controllers/CollaborationResultController.php`, `app/Http/Controllers/Mitra/DigitalOfferingController.php`, `app/Http/Controllers/Umkm/DigitalOfferingCatalogController.php`, `app/Models/Business.php`, `app/Models/Concerns/HasProposalParties.php`, `app/Policies/CollaborationResultPolicy.php`, `app/Policies/CollaborationUpdatePolicy.php`, `app/Policies/Concerns/AuthorizesPartnershipAccess.php`, `app/Services/Koneksa/Presenter.php`, `app/Services/PartnershipStatusService.php`, `resources/js/Pages/Pemda/Partnerships/Results.tsx`, `resources/js/modules/partnership/PartnershipDetail.tsx`, `resources/js/modules/partnership/PartnershipRow.tsx`, `resources/js/modules/partnership/PartnershipsView.tsx`, `resources/js/modules/partnership/components/PartnershipTabs.tsx`, `resources/js/modules/partnership/components/PartnershipActionPanel.tsx`, `resources/js/modules/partnership/components/PartnershipSidebar.tsx`, `resources/js/modules/partnership/components/PartnershipStatusCard.tsx`.

---

### 3.6 Syifa Ummayah

**Ringkasan Jira**: 6 Story (28 SP, seluruhnya `Done`), 18 Subtask (`Done`).

1. **`KSA-112` [Story, 5 SP, Done, Sprint 3, Epic `KSA-65`] - FR-13: Pengelolaan & Publikasi Program/Event Pemberdayaan Pemda**
   - **Subtask (`Done`)**: `KSA-113` (migrasi `programs` & controller CRUD program Pemda), `KSA-114` (halaman manajemen program & kontrol buka/tutup pendaftaran), `KSA-115` (Feature test validasi kuota, jadwal & otorisasi role Pemda).
   - **URL Aktif**: `GET /pemda/programs`, `POST /pemda/programs`, `PUT /pemda/programs/{program}`, `PATCH /pemda/programs/{program}/status`, `DELETE /pemda/programs/{program}`, serta katalog publik `GET /programs`, `GET /programs/{program}`.
   - **Backend**:
     - `app/Http/Controllers/Program/ProgramController.php`
     - `app/Http/Controllers/Program/PublicProgramController.php`
     - `app/Http/Requests/Program/SaveProgramRequest.php`
     - `app/Http/Requests/Program/UpdateProgramStatusRequest.php`
     - `app/Models/Program.php`, `app/Policies/ProgramPolicy.php`
     - `database/migrations/2026_11_06_071630_create_programs_table.php`
     - `database/migrations/2026_11_27_173649_add_category_and_target_participant_to_programs_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Pemda/Programs/Index.tsx`
     - `resources/js/Pages/Pemda/Programs/Partials/ProgramForm.tsx`
     - `resources/js/Pages/Programs/Index.tsx`, `resources/js/Pages/Programs/Show.tsx` (refactor PR #61)
     - `resources/js/lib/programs.ts`
   - **Test**: `tests/Feature/ProgramManagementTest.php`.

2. **`KSA-116` [Story, 5 SP, Done, Sprint 3, Epic `KSA-65`] - FR-14: Pendaftaran Program oleh UMKM/Mitra & Monitoring Status**
   - **Subtask (`Done`)**: `KSA-117` (migrasi `program_applications` & endpoint pendaftaran program), `KSA-118` (katalog program terbuka & riwayat pendaftaran pengguna), `KSA-119` (Feature test pencegahan pendaftaran ganda BR-09 & kelayakan).
   - **URL Aktif**: `POST /programs/{program}/apply`, `GET /my-programs`.
   - **Backend**:
     - `app/Http/Controllers/Program/ProgramApplicationController.php`
     - `app/Http/Requests/Program/StoreProgramApplicationRequest.php`
     - `app/Models/ProgramApplication.php`, `app/Policies/ProgramApplicationPolicy.php`
     - `database/migrations/2026_11_06_071635_create_program_applications_table.php`
     - `database/migrations/2026_11_27_183611_add_partner_support_to_program_applications_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Programs/Show.tsx`, `resources/js/Pages/Programs/MyApplications.tsx`
   - **Test**: `tests/Feature/ProgramApplicationTest.php`.

3. **`KSA-120` [Story, 5 SP, Done, Sprint 3, Epic `KSA-65`] - FR-15: Seleksi Pendaftar Program & Kontrol Batas Kuota**
   - **Subtask (`Done`)**: `KSA-121` (service seleksi dengan locking kuota kapasitas BR-10), `KSA-122` (antarmuka daftar seleksi dengan filter status & aksi massal), `KSA-123` (Feature test pencegahan melebihi kuota).
   - **URL Aktif**: `GET /pemda/programs/{program}/applicants`, `PATCH /pemda/programs/{program}/applicants/{application}`, `PATCH /pemda/programs/{program}/applicants-bulk`.
   - **Backend**:
     - `app/Http/Controllers/Program/ProgramSelectionController.php` (`index`, `decide`, `bulkDecide`)
     - `app/Services/Program/ProgramSelectionService.php` (locking kuota kapasitas BR-10 & guard agar undangan VIP tidak diproses lewat seleksi reguler)
     - `app/Http/Requests/Program/ProgramDecisionRequest.php` (base request ekstraksi PR #81)
     - `app/Http/Requests/Program/DecideProgramApplicationRequest.php`
     - `app/Http/Requests/Program/BulkDecideProgramApplicationsRequest.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Pemda/Programs/Applicants.tsx`
   - **Test**: `tests/Feature/ProgramSelectionTest.php`.

4. **`KSA-124` [Story, 5 SP, Done, Sprint 3, Epic `KSA-65`] - FR-26: Pengiriman Undangan Khusus (VIP) & Respon Kehadiran** *(termasuk penyempurnaan alur RSVP & seleksi VIP di PR #82)*
   - **Subtask (`Done`)**: `KSA-125` (endpoint kirim & RSVP undangan VIP pada `program_applications` tipe undangan), `KSA-126` (modal undangan VIP di Pemda & banner undangan di dashboard peserta), `KSA-127` (Feature test alur RSVP VIP & batas kuota BR-11).
   - **URL Aktif**: `POST /pemda/programs/{program}/invitations`, `GET /my-invitations`, `PATCH /my-invitations/{application}/respond`.
   - **Backend**:
     - `app/Http/Controllers/Program/ProgramInvitationController.php`
     - `app/Services/Program/ProgramInvitationService.php`
     - `app/Http/Requests/Program/SendProgramInvitationRequest.php`
     - `app/Http/Requests/Program/RespondProgramInvitationRequest.php`
     - `app/Models/ProgramApplication.php` (predikat `is_vip`, `can_decide` dari PR #82)
     - `app/Http/Controllers/Koneksa/OrgController.php` (`pendingVipInvitationsCount` untuk banner VIP di `/app`)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Pemda/Programs/Partials/InviteVipDialog.tsx`
     - `resources/js/Pages/Programs/Invitations.tsx`
     - `resources/js/Pages/Pemda/Programs/Applicants.tsx` (status badge & guard seleksi VIP PR #82)
     - `resources/js/Pages/App/Dashboard.tsx` (banner undangan VIP)
   - **Test**: `tests/Feature/ProgramInvitationTest.php`, `tests/Feature/ProgramSelectionTest.php`, `tests/Feature/ProgramParticipantQuotaTest.php`.

5. **`KSA-128` [Story, 3 SP, Done, Sprint 4, Epic `KSA-65`] - FR-27: Manajemen Terpadu Peserta Kegiatan & Monitoring Kuota**
   - **Subtask (`Done`)**: `KSA-129` (query agregasi peserta terdaftar, diterima, terkonfirmasi vs kapasitas), `KSA-130` (progress bar kuota & daftar hadir gabungan), `KSA-131` (test konsistensi perhitungan peserta pada operasi paralel).
   - **URL Aktif**: `GET /pemda/programs/{program}/participants`.
   - **Backend**:
     - `app/Http/Controllers/Program/ProgramSelectionController.php` (`participants`)
     - `app/Services/Program/ProgramParticipantService.php` (agregasi pendaftar, diterima, terkonfirmasi VIP vs kapasitas + `status_label` VIP-aware PR #82)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Pemda/Programs/Applicants.tsx` (tab seleksi & daftar hadir gabungan + indikator kuota)
   - **Test**: `tests/Feature/ProgramParticipantQuotaTest.php`.

6. **`KSA-221` [Story, 5 SP, Done, Sprint 4, Epic `KSA-205`] - CODE QUALITY: [Syifa] Refactor ProgramInvitationService, Applicants, Form Requests & ProgramPolicy** *(PR #81 + PR #61 Gelombang 1)*
   - **Subtask (`Done`)**: `KSA-222` (turunkan CC `ProgramInvitationService` & `ProgramApplicationController`), `KSA-223` (pecah `Applicants.tsx` & hilangkan 5 nested ternary modul Program), `KSA-224` (kurangi duplicate literal `ProgramController`, ekstrak `ProgramDecisionRequest`, rapikan `ProgramPolicy`).
   - **Letak Kode**: `app/Http/Controllers/Program/ProgramApplicationController.php`, `app/Http/Controllers/Program/ProgramController.php`, `app/Http/Controllers/Program/PublicProgramController.php`, `app/Http/Requests/Program/ProgramDecisionRequest.php`, `app/Http/Requests/Program/BulkDecideProgramApplicationsRequest.php`, `app/Http/Requests/Program/DecideProgramApplicationRequest.php`, `app/Http/Requests/Program/RespondProgramInvitationRequest.php`, `app/Policies/ProgramPolicy.php`, `app/Services/Program/ProgramInvitationService.php`, `resources/js/Pages/Pemda/Programs/Applicants.tsx`, `resources/js/Pages/Pemda/Programs/Index.tsx`, `resources/js/Pages/Pemda/Programs/Partials/InviteVipDialog.tsx`, `resources/js/Pages/Programs/Invitations.tsx`, `resources/js/Pages/Programs/MyApplications.tsx`, `resources/js/Pages/Programs/Show.tsx`.

---

### 3.7 Sepdaffa Daffa (Sepdaffa Raja Dwi Putra Basman)

**Ringkasan Jira**: 6 Story (26 SP, seluruhnya `Done`), 18 Subtask (`Done`).

1. **`KSA-104` [Story, 5 SP, Done, Sprint 4, Epic `KSA-64`] - FR-28: Pengajuan & Tindak Lanjut Mediasi/Fasilitasi Kendala Kerja Sama**
   - **Subtask (`Done`)**: `KSA-105` (migrasi `mediation_requests` & endpoint aduan fasilitasi), `KSA-106` (form pengajuan mediasi UMKM/Mitra & dashboard penanganan Pemda), `KSA-107` (test alur mediasi administratif).
   - **URL Aktif**: `POST /proposals/{proposal}/mediation` (UMKM/Mitra), `GET /pemda/mediation`, `PATCH /pemda/mediation/{mediationRequest}` (Pemda).
   - **Backend**:
     - `app/Http/Controllers/Mediation/MediationController.php`
     - `app/Http/Requests/Mediation/StoreMediationRequest.php`
     - `app/Http/Requests/Mediation/UpdateMediationRequest.php`
     - `app/Models/MediationRequest.php`, `app/Policies/MediationRequestPolicy.php`
     - `database/migrations/2026_12_04_172540_create_mediation_requests_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/modules/partnership/components/MediationDialog.tsx` (tombol *"Minta mediasi Pemda"* di detail kemitraan)
     - `resources/js/Pages/Mediation/Index.tsx` (halaman tindak lanjut Pemda)
   - **Test**: `tests/Feature/MediationTest.php`.

2. **`KSA-132` [Story, 5 SP, Done, Sprint 4, Epic `KSA-66`] - FR-19: Dashboard Ringkasan Monitoring Ekosistem Pemda**
   - **Subtask (`Done`)**: `KSA-133` (service agregasi metrik ekosistem daerah), `KSA-134` (halaman dashboard eksekutif Pemda dengan kartu statistik & grafik), `KSA-135` (Feature test otorisasi & proteksi data privat bisnis).
   - **URL Aktif**: `GET /pemda`, `GET /pemda/pelaku-usaha`, `GET /pemda/pelaku-usaha/{user}`, `GET /pemda/direktori`, `GET /pemda/direktori/{slug}`, `GET /pemda/umkm/{business}` (redirect ke `/pemda/pelaku-usaha/{user_id}`; rute lama `/pemda/dashboard` dan `/admin/dashboard` dialihkan ke `/pemda`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PemdaController.php` (`dashboard`, `accounts`, `account`, `directory`, `directoryShow`)
     - `app/Services/Koneksa/Monitoring.php` (`summary`: total/publikasi/verifikasi UMKM & Mitra, funnel tahap akun, proposal, kemitraan, verifikasi `FR-19.1`, program & peserta `FR-19.2`, mediasi terbuka, serta kemitraan macet > 14 hari)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Pemda/Monitoring.tsx`
     - `resources/js/modules/monitoring/PemdaDashboard.tsx`
     - `resources/js/modules/monitoring/PemdaDashboardSections.tsx` (ekstraksi PR #79)
     - `resources/js/Pages/Pemda/Accounts.tsx`, `resources/js/modules/monitoring/AccountsList.tsx`
     - `resources/js/Pages/Pemda/AccountDetail.tsx`, `resources/js/modules/monitoring/AccountDetail.tsx` (refactor PR #67)
     - `resources/js/Pages/Pemda/Directory.tsx`, `resources/js/Pages/Pemda/UmkmDetail.tsx`
   - **Test**: `tests/Feature/Koneksa/PublicAndMonitoringTest.php`, `tests/Feature/DocsComplianceTest.php`.

3. **`KSA-136` [Story, 3 SP, Done, Sprint 4, Epic `KSA-66`] - FR-20: Rekapitulasi Data UMKM & Ekspor Laporan CSV Daerah**
   - **Subtask (`Done`)**: `KSA-137` (endpoint & service stream export CSV rekap UMKM daerah), `KSA-138` (tabel rekapitulasi UMKM dengan filter & tombol ekspor), `KSA-139` (test integritas CSV & tanpa bocor field privat).
   - **URL Aktif**: `GET /pemda/umkm-recap`, `GET /pemda/umkm-recap/export`.
   - **Backend**:
     - `app/Http/Controllers/Pemda/PemdaUmkmRecapController.php`
     - `app/Services/Pemda/PemdaUmkmRecapService.php`
     - `app/Support/SafeCsv.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Pemda/UmkmRecap/Index.tsx`
   - **Test**: `tests/Feature/PemdaUmkmRecapTest.php`.

4. **`KSA-140` [Story, 5 SP, Done, Sprint 4, Epic `KSA-66`] - FR-21: Pengajuan & Pemeriksaan Verifikasi Administratif UMKM**
   - **Subtask (`Done`)**: `KSA-141` (migrasi `verification_requests` & endpoint submit/review verifikasi), `KSA-142` (form pengajuan dokumen verifikasi UMKM & antarmuka telaah Pemda), `KSA-143` (Feature test perubahan status & riwayat keputusan BR-12).
   - **URL Aktif**:
     - UMKM: `GET /umkm/verification`, `POST /umkm/verification`.
     - Pemda: `GET /pemda/verifications`, `PATCH /pemda/verifications/{verificationRequest}`, serta verifikasi administratif langsung `POST /pemda/organisasi/{org}/verifikasi`.
   - **Backend**:
     - `app/Http/Controllers/Umkm/VerificationRequestController.php`
     - `app/Http/Controllers/Pemda/PemdaVerificationController.php`
     - `app/Http/Controllers/Koneksa/PemdaController.php` (`verify`)
     - `app/Services/VerificationService.php`
     - `app/Services/Koneksa/Monitoring.php` (`setVerified`)
     - `app/Http/Requests/Verification/StoreVerificationRequest.php`
     - `app/Http/Requests/Verification/DecideVerificationRequest.php`
     - `app/Models/VerificationRequest.php`
     - `database/migrations/2026_11_06_071646_create_verification_requests_table.php`
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Umkm/Verification/Index.tsx`
     - `resources/js/Pages/Pemda/Verifications/Index.tsx`
   - **Test**: `tests/Feature/VerificationWorkflowTest.php`, `tests/Feature/Koneksa/PublicAndMonitoringTest.php`.

5. **`KSA-144` [Story, 3 SP, Done, Sprint 4, Epic `KSA-66`] - FR-29: Monitoring Kemitraan Antar-Pihak oleh Pemerintah Daerah**
   - **Subtask (`Done`)**: `KSA-145` (endpoint query monitoring kemitraan daerah dengan filter status & jenis kerja sama), `KSA-146` (halaman pemantauan kemitraan daerah & ringkasan progres), `KSA-147` (Feature test pembatasan hak akses monitoring).
   - **URL Aktif**: `GET /pemda/kemitraan`, `GET /pemda/kemitraan/{partnership}`, `POST /pemda/kemitraan/{partnership}/pengingat` (read-only tanpa mutasi status bilateral; rute lama `/pemda/monitoring` dialihkan ke `/pemda/kemitraan`).
   - **Backend**:
     - `app/Http/Controllers/Koneksa/PemdaController.php` (`partnerships`, `partnership`, `remind`)
     - `app/Services/Koneksa/Monitoring.php` (`partnershipList`, `partnershipQuery`)
     - `app/Services/Koneksa/PartnershipFlow.php` (`remind`)
   - **Frontend (React/TSX)**:
     - `resources/js/Pages/Pemda/Partnerships.tsx`, `resources/js/modules/monitoring/MonitoringList.tsx`
     - `resources/js/Pages/Pemda/PartnershipDetail.tsx`, `resources/js/modules/partnership/PartnershipDetail.tsx` (mode `readOnly`)
   - **Test**: `tests/Feature/PemdaPartnershipMonitoringTest.php`, `tests/Feature/Koneksa/PublicAndMonitoringTest.php`.

6. **`KSA-229` [Story, 5 SP, Done, Sprint 4, Epic `KSA-205`] - CODE QUALITY: [Sepdaffa] Refactor PemdaDashboard, Verification, Monitoring & MediationRequestPolicy** *(PR #79 + PR #67 Gelombang 1)*
   - **Subtask (`Done`)**: `KSA-230` (pecah `PemdaDashboard.tsx` & `Umkm/Verification/Index.tsx` + hilangkan nested ternary di `AccountsList` & `MonitoringList`), `KSA-231` (kurangi CC & nested ternary di `Monitoring.php`), `KSA-232` (rapikan unused param `MediationRequestPolicy`, helper CSV `PemdaUmkmRecapController`, & `PemdaVerificationController`).
   - **Letak Kode**: `app/Http/Controllers/Pemda/PemdaUmkmRecapController.php`, `app/Http/Controllers/Pemda/PemdaVerificationController.php`, `app/Policies/MediationRequestPolicy.php`, `app/Services/Koneksa/Monitoring.php`, `resources/js/Pages/Umkm/Verification/Index.tsx`, `resources/js/modules/monitoring/AccountsList.tsx`, `resources/js/modules/monitoring/AccountDetail.tsx`, `resources/js/modules/monitoring/MonitoringList.tsx`, `resources/js/modules/monitoring/PemdaDashboard.tsx`, `resources/js/modules/monitoring/PemdaDashboardSections.tsx`.

---

## 4. Tugas Bersama QA, Rilis dan Item Out of Scope

### 4.1 Task QA & Rilis (`Unassigned`, Sprint 4 - Seluruhnya `Done`)

| Key Jira | SP | Status | Cakupan | Acuan dan Bukti di Repositori |
|---|---:|---|---|---|
| **`KSA-170`** | 5 SP | `Done` | QA: Pengujian end-to-end alur utama lintas role | Verifikasi rute lintas Publik, UMKM, Mitra, Pemda, Admin + `tests/Feature/Koneksa/{OrgProfileTest,ProductNeedTest,ProposalPartnershipFlowTest,PublicAndMonitoringTest}.php` |
| **`KSA-171`** | 5 SP | `Done` | QA: Regression, authorization, privacy dan integritas data | `php artisan test` (**332 passed, 2 skipped MySQL concurrency, 334 total, 2.532 assertions**), CI `.github/workflows/ci.yml`, `RbacAndOwnershipTest.php`, `DocsComplianceTest.php`, `UserDataIntegrityTest.php` |
| **`KSA-172`** | 3 SP | `Done` | UAT dan demonstrasi seluruh role KONEKSA | 7 akun seed di `database/seeders/UserSeeder.php` (password: `password`): `admin@koneksa.id` (Admin), `pemda@bandung.go.id` (Pemda), `ahmad@kopiaroma.id`, `siti@batikpriangan.com`, `dedi@bambumanglayang.id` (UMKM), `mitra@telkom.co.id`, `mitra@bankmandiri.co.id` (Mitra) |
| **`KSA-173`** | 3 SP | `Done` | Persiapan demo, dokumentasi dan release readiness | `docs/README.md`, `docs/penyesuaian-jira.md`, `docs/tech-stack/CURRENT-STACK.md`, `database/seeders/DatabaseSeeder.php`, `tests/Feature/DatabaseSeederTest.php` |

### 4.2 Item Out of Scope (Tanpa Sprint)

- **`KSA-4`** (`[OUT OF SCOPE] Jira sample: coding agent delegation`, Subtask, `To Do`) dan **`KSA-5`** (`[OUT OF SCOPE] Jira sample: IDE agent integration`, Subtask, `To Do`): tiket contoh bawaan template Jira, tidak masuk lingkup pengembangan Koneksa Platform.

---

## 5. Berkas Inti Bersama Lintas Anggota (Shared Infrastructure)

Berkas berikut menjadi penghubung seluruh fitur tim dan dipakai lintas modul:

- **Routing & Bootstrap**:
  - `routes/web.php`, `routes/auth.php`, `routes/console.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `config/app.php`
  - `app/Http/Controllers/Controller.php`, `app/Http/Controllers/Koneksa/Concerns.php`, `app/Http/Controllers/Dev/EvaluatorController.php`
- **Middleware, Support, Presenter & Notifikasi**:
  - `app/Http/Middleware/CheckRole.php`, `app/Http/Middleware/EnsureOrganization.php`, `app/Http/Middleware/HandleInertiaRequests.php`
  - `app/Support/Org.php`, `app/Support/OrgProfilePayload.php`, `app/Support/SafeCsv.php`
  - `app/Services/Koneksa/Presenter.php`, `app/Services/Koneksa/Notifier.php`, `app/Notifications/KoneksaNotification.php`
  - `app/Http/Controllers/Koneksa/NotificationController.php`, `app/Http/Controllers/Koneksa/UploadController.php`
- **Bahasa & Validasi Indonesia**:
  - `lang/id/auth.php`, `lang/id/pagination.php`, `lang/id/passwords.php`, `lang/id/validation.php`
- **Database Migrations Dasar & Penyelarasan (33 file di `database/migrations/`)**:
  - Sistem Laravel: `0001_01_01_000000_create_users_table.php`, `0001_01_01_000001_create_cache_table.php`, `0001_01_01_000002_create_jobs_table.php`
  - Penyelarasan Lintas Alur: `2026_12_15_231026_align_schema_with_reference_flows.php`, `2026_12_15_231027_create_notifications_table.php`, `2026_12_16_000000_backfill_cooperation_type_slugs.php`, `2026_12_25_000000_backfill_business_and_partner_slugs.php`
- **Database Seeders (12 file di `database/seeders/`)**:
  - `DatabaseSeeder.php`, `UserSeeder.php`, `BusinessCategorySeeder.php`, `CooperationTypeSeeder.php`, `BusinessSeeder.php`, `PartnerProfileSeeder.php`, `ProductSeeder.php`, `SaleSeeder.php`, `DigitalOfferingSeeder.php`, `CollaborationProposalSeeder.php`, `ProgramSeeder.php`, `VerificationRequestSeeder.php`
- **Frontend Foundation, Layout, Shell & Komponen UI**:
  - Entry & Styling: `resources/css/app.css`, `resources/views/app.blade.php`, `resources/js/app.tsx`, `resources/js/bootstrap.ts`
  - Layouts: `resources/js/layouts/AdaptiveLayout.tsx`, `AuthLayout.tsx`, `PublicLayout.tsx`, `ShellLayout.tsx`
  - Shell, Media & Notifikasi: `resources/js/modules/shell/AppShell.tsx`, `PublicHeader.tsx`, `resources/js/modules/media/ImageInput.tsx`, `resources/js/modules/media/lib/image-compress.ts`, `resources/js/modules/notification/NotificationBell.tsx`
  - Primitif UI (`resources/js/components/ui/`, 14 file): `button.tsx`, `card.tsx`, `date-picker.tsx`, `dialog.tsx`, `dropdown-menu.tsx`, `input.tsx`, `label.tsx`, `progress.tsx`, `select.tsx`, `sheet.tsx`, `skeleton.tsx`, `switch.tsx`, `table.tsx`, `tabs.tsx`
  - Komponen Domain (`resources/js/components/koneksa/`, 13 file): `charts.tsx`, `ConfirmDialog.tsx`, `EmptyState.tsx`, `Field.tsx`, `Logo.tsx`, `OrgAvatar.tsx`, `PageHeader.tsx`, `PageSkeleton.tsx`, `Pagination.tsx`, `StatCard.tsx`, `StatusBadge.tsx`, `StockBadge.tsx`, `ThemeToggle.tsx`
  - Helper & Library (`resources/js/lib/`, 18 file): `auth/client.ts`, `domain.ts`, `errors.ts`, `format.ts`, `hydration.ts`, `laravel.ts`, `me.tsx`, `navigation.ts`, `programs.ts`, `providers.tsx`, `public-fonts.ts`, `query-cache.ts`, `query.ts`, `trpc/client.ts`, `trpc/routes.ts`, `types-router.ts`, `types.ts`, `utils.ts`
- **Test Harness & CI Quality Gate**:
  - `tests/TestCase.php`, `tests/Concerns/KoneksaFixtures.php`, `tests/Feature/DatabaseSeederTest.php`, `tests/Unit/ExampleTest.php`
  - `.github/workflows/ci.yml` (Laravel Pint, Vite Build, TypeScript check, PHPUnit + MySQL)

---

## 6. Matriks Referensi Cepat Direktori Kode ke Penanggung Jawab

| Area / Direktori Kode | Penanggung Jawab Utama | Catatan Kolaborasi |
|---|---|---|
| `app/Http/Controllers/Auth/*`, `Admin/*`, `AuditLogController.php`, `ProfileController.php`, `Koneksa/{Account,Onboarding,Notification,Upload}Controller.php`, `app/Http/Middleware/*`, `app/Services/AuditLogService.php`, `resources/js/Pages/{Auth,Admin,AuditLog,Account,Onboarding,Error}*`, `resources/js/modules/{auth,shell,media,notification}/*`, `resources/js/components/*`, `resources/js/lib/*` | **Nabil Fikry Khaidar** | Fondasi, RBAC, Admin, Audit, Design System & Migrasi React |
| `app/Http/Controllers/Inventory/{Restock,StockSale}Controller.php`, `app/Services/Inventory/RestockService.php`, `app/Services/Koneksa/OrgService.php`, `app/Support/{Org,OrgProfilePayload}.php`, `app/Models/{Business,BusinessCategory,BusinessNeed,Product,ProductVariant,StockMovement}.php`, `resources/js/Pages/App/{Profile,Products,Needs,FindUmkm,UmkmDetail}.tsx`, `resources/js/Pages/Inventory/Index.tsx`, `resources/js/modules/organization/{ProfileView,OrgProfileForm,ProductsView,NeedsView,TradeDetails,components/PublishCard}.tsx` | **Muhammad Izaz Naufal** | Profil UMKM, Katalog Produk, Stok/Restock & Kebutuhan Kolaborasi |
| `app/Http/Controllers/Sale/*`, `app/Http/Controllers/Inventory/StockDashboardController.php`, `app/Services/Inventory/SaleStockService.php`, `app/Models/{Sale,SaleItem}.php`, `resources/js/Pages/Sales/*`, `resources/js/Pages/Umkm/Dashboard.tsx`, `resources/js/modules/dashboard/OrgDashboard.tsx` | **Muhammad Amin Hazami (`amienhazami`)** | Kasir, Penjualan Atomik, Dashboard Usaha, Laporan CSV & Privasi Performa (`FR-22`) |
| `app/Http/Controllers/Koneksa/{Public,Proposal}Controller.php`, `app/Services/Koneksa/{Directory,ProposalFlow}.php`, `app/Models/{CollaborationProposal,Collaboration,AgreementVersion}.php`, `app/Models/Concerns/{HasPartnershipState,HasProposalParties}.php`, `resources/js/Pages/{Landing,Public/*,App/Proposals,App/ProposalDetail}.tsx`, `resources/js/modules/landing/*`, `resources/js/modules/proposal/*` (kecuali `MitraSearchView` kolaborasi Mitra), `resources/js/modules/organization/{DirectoryView,UmkmCard,UmkmProfileView,components/DirectoryFilters}.tsx` | **Dewinda Salsabila Putri Haidir** | Landing, Direktori & Profil Publik UMKM, Proposal & Kesepakatan Kemitraan |
| `app/Http/Controllers/Mitra/*`, `app/Http/Controllers/Umkm/DigitalOfferingCatalogController.php`, `app/Http/Controllers/Koneksa/PartnershipController.php`, `app/Http/Controllers/CollaborationResultController.php`, `app/Services/{Koneksa/PartnershipFlow,Koneksa/Presenter,PartnershipStatusService}.php`, `app/Models/{PartnerProfile,CooperationType,DigitalOffering,CollaborationUpdate,CollaborationResult,PartnershipApproval}.php`, `app/Policies/Concerns/AuthorizesPartnershipAccess.php`, `resources/js/Pages/Mitra/Offerings/Index.tsx`, `resources/js/Pages/Umkm/Offerings/Index.tsx`, `resources/js/Pages/App/{FindMitra,Partnerships,PartnershipDetail}.tsx`, `resources/js/Pages/Pemda/Partnerships/Results.tsx`, `resources/js/modules/partnership/*` | **Rayula Samina** | Profil Mitra, Solusi Digital, Status/Progres/Hasil Kemitraan |
| `app/Http/Controllers/Program/*`, `app/Http/Requests/Program/*`, `app/Services/Program/*`, `app/Models/{Program,ProgramApplication}.php`, `app/Policies/{ProgramPolicy,ProgramApplicationPolicy}.php`, `resources/js/Pages/Programs/*`, `resources/js/Pages/Pemda/Programs/*`, `resources/js/lib/programs.ts` | **Syifa Ummayah** | Program/Event Pemda, Pendaftaran, Seleksi, Undangan VIP & Peserta/Kuota |
| `app/Http/Controllers/Mediation/*`, `app/Http/Controllers/Pemda/*`, `app/Http/Controllers/Umkm/VerificationRequestController.php`, `app/Http/Controllers/Koneksa/PemdaController.php`, `app/Services/{VerificationService,Koneksa/Monitoring,Pemda/PemdaUmkmRecapService}.php`, `app/Models/{MediationRequest,VerificationRequest}.php`, `app/Policies/MediationRequestPolicy.php`, `resources/js/Pages/{Mediation,Umkm/Verification,Pemda/{Monitoring,Accounts,AccountDetail,Directory,UmkmDetail,Partnerships,PartnershipDetail,UmkmRecap,Verifications}}*`, `resources/js/modules/monitoring/*`, `resources/js/modules/partnership/components/MediationDialog.tsx` | **Sepdaffa Daffa (Sepdaffa Raja Dwi Putra Basman)** | Mediasi, Dashboard Monitoring Pemda, Rekap CSV Daerah, Verifikasi UMKM & Monitoring Kemitraan |
