# Kontrak Inertia dan REST

Aplikasi memakai **Laravel 13 + Inertia.js v2 + React 19 + TypeScript** sebagai *modern monolith*.
Jangan membuat REST API paralel untuk alur halaman internal tanpa kebutuhan.

## 1. Halaman, Form Inertia & Otorisasi Server-Side

- **GET Halaman**: Mengembalikan `Inertia::render(...)` dengan props yang relevan dan sudah difilter sesuai hak akses role/kepemilikan (`NFR-04`). Jangan mengirim atribut sensitif seperti `password`, `remember_token`, `current_session_id`, atau data keuangan privat UMKM kepada pihak yang tidak berhak.
- **Data-Layer Alur Referensi (`queries` / `queryInputs`)**: Controller di `app/Http/Controllers/Koneksa/` mengirim payload terstruktur melalui props `queries` dan `queryInputs` (diserap shim `resources/js/lib/trpc/`), sedangkan modul operasional Jira mengirim props langsung Inertia. Identitas organisasi gabungan lintas tabel (`businesses` dan `partner_profiles`) memakai prefiks `u{id}` (UMKM) dan `m{id}` (Mitra) melalui `App\Support\Org`.
- **Mutasi Form (POST/PUT/PATCH/DELETE)**: Mengembalikan redirect (`back()` atau named route) beserta flash message (`status`, `success`, `error`, atau `result`).
- **Validasi**: Menggunakan Form Request dan error bag Laravel/Inertia melalui redirect. Nilai dropdown jenis kerja sama memakai **slug** (`distribusi`, `reseller`, `private_label`, `pendanaan`, `pendampingan`, `lainnya`).
- **RBAC & Ownership (`BR-01`, `NFR-01`)**:
  - Proteksi tingkat rute memakai middleware `auth`, status akun aktif (`account_status = 'enabled'`), `role:<daftar_role>` (`umkm`, `mitra`, `pemda`, `admin`), dan `org` (`EnsureOrganization`) untuk area `/app/*`.
  - Proteksi tingkat resource/data memakai Laravel Policy/Gate dan pemeriksaan kepemilikan di controller/service server; jangan hanya menyembunyikan tombol di React.
- **Audit Trail (`BR-15`, `NFR-08`, `FR-31.2`, `FR-32.1`)**:
  - Setiap mutasi yang mengubah status akun, membuat akun petugas Pemda, menetapkan keputusan verifikasi UMKM, menyeleksi peserta program, mengirim/merespons proposal, mengubah status kemitraan, atau menjalankan tindakan administratif lintas role oleh Superadmin wajib mencatat entri ke `audit_logs` beserta `actor_id` pelaksana.

## 2. Peta Prefix Rute Utama

| Prefix / Rute | Role / Akses | Cakupan |
|---|---|---|
| `/`, `/umkm`, `/umkm/{slug}`, `/programs`, `/programs/{program}` | Publik (tetap memakai `AppShell` jika login) | Landing, direktori UMKM, profil publik UMKM, katalog program Pemda |
| `/onboarding`, `/app/akun`, `/pemda/akun`, `/notifikasi`, `/uploads` | Terautentikasi (`auth`) | Onboarding organisasi, pengaturan akun & sesi, notifikasi, unggah gambar |
| `/app/*` | `umkm`, `mitra` (+ `org`) | Dashboard peran, profil & publikasi, produk, kebutuhan, cari mitra/UMKM, proposal, kemitraan berversi |
| `/umkm/*` | `umkm` | Ringkasan usaha, kasir & laporan penjualan, inventori/restock, katalog solusi digital, verifikasi UMKM |
| `/mitra/*` | `mitra` | Pengelolaan penawaran solusi digital (`offerings`) |
| `/pemda/*` | `pemda` (dan `admin` untuk area monitoring) | Monitoring ekosistem (`/pemda`), pelaku usaha, kemitraan read-only, verifikasi, rekap UMKM, hasil kemitraan, mediasi, program & peserta |
| `/admin/*` | `admin` | Manajemen pengguna & akun Pemda, supervisi lintas modul, audit log |

Rute GET lama yang tumpang tindih (`/business-profile`, `/mitra/profile`, `/proposals`, `/partnerships`, `/businesses`, `/direktori`, `/umkm/products`, `/mitra/dashboard`, `/pemda/dashboard`, `/pemda/monitoring`, `/admin/dashboard`) dipertahankan sebagai redirect ke rute baru.

## 3. REST / JSON Eksplisit (Jika Diperlukan)

Aturan berikut berlaku untuk endpoint JSON eksplisit yang dipakai internal (seperti `POST /uploads`, `GET /notifikasi`, `POST /umkm/inventory/sales`) atau integrasi eksternal:
- Prefix `/api/v1` bila dibuka sebagai API eksternal, dengan resource plural mengikuti ERD kanonis.
- Validasi JSON memakai HTTP `422` dengan `message` dan `errors` standar Laravel.
- Gunakan HTTP `401` (belum login), `403` (akses ditolak), `404` (tidak ditemukan / disembunyikan), `409` (konflik state seperti duplikat proposal pending), `201` (dibuat), `204` (dihapus tanpa body).

Periksa daftar rute aktual melalui `php artisan route:list`. Untuk detail skema data dan penyesuaian Jira, baca [ERD kanonis](RANCANGAN_ERD_KONEKSA.md), [DATABASE-SCHEMA.md](DATABASE-SCHEMA.md), dan [penyesuaian-jira.md](../penyesuaian-jira.md).
