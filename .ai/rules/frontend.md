# Frontend - React 19 / TypeScript / Inertia v2

Ikuti [AGENTS.md](../../AGENTS.md), [baseline UI](../../docs/design-system/BASELINE-DESIGN.md), dan **wajib merujuk [peta implementasi UI](../../docs/design-system/FRONTEND-UI-EXAMPLES.md)**. Acuan desain bersama: kartu lembut dengan palet sky-blue/violet, permukaan publik hangat (`.public-surface`), mode gelap berbasis token CSS variable di `resources/css/app.css`, `ShellLayout.tsx` + `AppShell.tsx` sebagai shell, dan prinsip *progressive disclosure* yang ramah pengguna awam. Jika panduan berbeda dengan implementasi, perbarui panduan agar mengikuti implementasi.

- **Kepatuhan Alur Implementasi UI**:
  - Sebelum membuat halaman atau komponen baru, **buka berkas produksi terkait** (contoh: `layouts/ShellLayout.tsx`, `modules/shell/AppShell.tsx`, `components/koneksa/StatCard.tsx`, `components/koneksa/StatusBadge.tsx`, `Pages/Error.tsx`).
  - **Prinsip `ponytail` (Minimal Diff)**: Utamakan penggunaan ulang primitif di `resources/js/components/ui/` dan komponen domain di `resources/js/components/koneksa/` sebelum membuat komponen baru. Hindari styling berlebihan atau dependensi eksternal tanpa kebutuhan nyata.
- **Standar Kode React 19, TypeScript & Inertia v2**:
  - Gunakan functional components TypeScript (`.tsx`) dengan tipe props yang jelas.
  - Halaman Inertia berada di `resources/js/Pages/`, modul domain di `resources/js/modules/{domain}/`, layout di `resources/js/layouts/`, helper di `resources/js/lib/`.
  - Gunakan `useForm` / `router` / `Link` dari `@inertiajs/react` (atau helper `lib/trpc` & `lib/laravel` yang tersedia) untuk navigasi dan mutasi form. Jangan menduplikasi state atau error handling bawaan Inertia.
- **Pemilihan Komponen & Styling**:
  - Utamakan primitif Radix UI/shadcn yang sudah terpasang di `resources/js/components/ui/` dan komponen domain di `resources/js/components/koneksa/`.
  - Tailwind CSS v4 (`@tailwindcss/vite`, konfigurasi CSS-first `@theme inline` di `resources/css/app.css`) adalah styling pipeline aktif. Gunakan token semantik (`bg-canvas`, `bg-card`, `text-ink`, `border-hairline`, `bg-primary`, dll.) dan `cva` + `cn()` untuk varian.
  - Jangan memasang CSS-in-JS (`styled-components`, Emotion) atau warna hex hardcoded baru.
  - Periksa token desain di [DESIGN-TOKENS.md](../../docs/design-system/DESIGN-TOKENS.md) dan `resources/css/app.css`.
- **Aksesibilitas & User Experience**:
  - Jaga keyboard accessibility, focus state (`outline-ring/50`), kontras teks WCAG AA, label form (`Field`), error feedback inline + toast `sonner`, loading skeleton (`PageSkeleton`), empty state (`EmptyState`), dan `prefers-reduced-motion`.
  - Terapkan *progressive disclosure*: tampilkan 3-4 informasi terpenting di kartu/tabel, simpan detail lanjutan di modal/dialog atau `DropdownMenu`.
- **Dependensi & Verifikasi**:
  - Ikon memakai `lucide-react` dan grafik memakai `recharts`. Selalu verifikasi dependensi aktual di `package.json`.
  - Setiap perubahan TSX wajib lolos `npx tsc --noEmit` dan `npm run build`.
