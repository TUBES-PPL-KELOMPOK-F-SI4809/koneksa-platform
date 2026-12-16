# Panduan Struktur & Komponen UI Frontend — Koneksa Platform

Dokumen ini memetakan arsitektur frontend aktual (**React 19 + TypeScript + Inertia.js v2 + Tailwind CSS v4**) yang berada di `resources/js/`.
Setiap developer dan AI coding agent wajib menggunakan komponen, layout, dan pola modul berikut sebelum membuat komponen baru.

> **Catatan Arsip**: Berkas contoh lama di `docs/design-system/examples/` (berbasis Vue 3 & Tailwind v3) disimpan hanya sebagai arsip historis. Sumber acuan produksi saat ini adalah berkas React/TSX di `resources/js/` dan token di `resources/css/app.css`.

---

## 1. Peta Direktori Frontend (`resources/js/`)

| Direktori / Berkas | Tanggung Jawab |
| :--- | :--- |
| `resources/css/app.css` | Konfigurasi Tailwind v4 (`@import "tailwindcss";`, `@theme inline`), token light/dark mode, dan `.public-surface`. |
| `resources/views/app.blade.php` | Root Blade Inertia, pemuatan font (`Inter`, `JetBrains Mono`, `Bricolage Grotesque`, `Figtree`), dan `@viteReactRefresh` + `@vite`. |
| `resources/js/app.tsx` | Entry point `createInertiaApp` React + resolver `Pages/**/*.tsx` + provider global (Toaster, Tooltip). |
| `resources/js/components/ui/` | Primitif shadcn/Radix UI (`button`, `card`, `dialog`, `dropdown-menu`, `input`, `select`, `sheet`, `switch`, `tabs`, `table`, `badge`, `skeleton`, `date-picker`, `sonner`). |
| `resources/js/components/koneksa/` | Komponen reusable domain Koneksa (`PageHeader`, `StatCard`, `StatusBadge`, `StockBadge`, `EmptyState`, `Field`, `ConfirmDialog`, `Pagination`, `PageSkeleton`, `ThemeToggle`, `KoneksaLogo`). |
| `resources/js/layouts/` | `ShellLayout.tsx` (dashboard terautentikasi), `PublicLayout.tsx` (halaman publik), `AdaptiveLayout.tsx` (tetap di `AppShell` bila user sudah login). |
| `resources/js/lib/` | Helper bersama: `navigation.ts` (shim router/Link), `laravel.ts` (paginasi & helper aksi Inertia), `trpc/` (shim typed query/mutation ke route Laravel), konstanta domain (`constants`), formatter mata uang/tanggal Indonesia. |
| `resources/js/modules/` | Komponen fitur modular per domain: `auth`, `dashboard`, `landing`, `media`, `monitoring`, `notification`, `organization`, `partnership`, `proposal`, `shell`. |
| `resources/js/Pages/` | Entry halaman Inertia yang dipanggil controller Laravel (`Landing.tsx`, `Onboarding.tsx`, `Account.tsx`, `Auth/*`, `Public/*`, `App/*`, `Umkm/*`, `Mitra/*`, `Pemda/*`, `Admin/*`, `Programs/*`, `Sales/*`, `Inventory/*`, `Mediation/*`, `AuditLog/*`). |

---

## 2. Pola Implementasi yang Wajib Diikuti

1. **Gunakan Komponen Tersedia Terlebih Dahulu**:
   - Pakai `PageHeader`, `StatCard`, `StatusBadge`, `EmptyState`, `Field`, `ConfirmDialog`, `Pagination`, dan primitif `components/ui/*` agar konsisten di seluruh peran.
2. **Pemisahan Halaman vs Modul**:
   - Halaman di `resources/js/Pages/` berfungsi sebagai wrapper Inertia tipis yang menyambungkan layout dan props server ke komponen domain di `resources/js/modules/` (atau langsung menyusun halaman CRUD operasional Jira secara ringkas).
3. **Navigasi & Form Inertia**:
   - Gunakan `useForm` / `router` dari `@inertiajs/react` (atau helper `lib/trpc` / `lib/laravel` yang sudah tersedia) untuk seluruh mutasi agar CSRF, flash message, dan error bag Laravel bekerja otomatis.
4. **Verifikasi Wajib**:
   - Setiap perubahan TSX/UI wajib lolos `npx tsc --noEmit`, `npm run build`, dan pemeriksaan visual/interaksi di browser.
