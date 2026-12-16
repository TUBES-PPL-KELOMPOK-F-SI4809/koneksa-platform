# Baseline Antarmuka Koneksa (React 19 + Tailwind CSS v4 + MaterialM / shadcn)

Acuan visual dan interaksi kanonis proyek Koneksa untuk developer dan AI coding agent (**React 19 / TypeScript / Inertia.js v2 / Tailwind CSS v4 / Radix UI**).
Ikuti [AGENTS.md](../../AGENTS.md) untuk workflow, [DESIGN-TOKENS.md](DESIGN-TOKENS.md) untuk nilai token aktual di `resources/css/app.css`, dan [FRONTEND-UI-EXAMPLES.md](FRONTEND-UI-EXAMPLES.md) untuk pemetaan struktur komponen & modul aktif.
Jaga implementasi tetap sederhana (*anti over-engineering*): gunakan komponen yang sudah ada di `resources/js/components/ui/` dan `resources/js/components/koneksa/` tanpa menambah dependensi baru.

## 1. Arah Visual & Sistem Permukaan

- **Dashboard Aplikasi (MaterialM-inspired Soft Canvas)**:
  - **Kanvas Aplikasi**: `#F2F6FA` (light) / `#111C2D` (dark) lewat token `bg-canvas`, memberi kontras bersih terhadap kartu `bg-card` (`#FFFFFF` / `#1A2537`).
  - **Kartu & Panel**: Permukaan `bg-card`, border halus `border-border` (`#E0E6EB` / `#2A3851`), elevasi lembut `--shadow-card`, dan radius `--radius` (`0.75rem` / `rounded-xl`–`rounded-2xl`).
  - **Palet Warna Semantik (Token-Only, Mendukung Dark Mode)**:
    - **Primary (Blue)**: `#00A1FF` (`--primary`), emphasis `#0088DB`, tint `--lightprimary` (`#E5F5FF`).
    - **Secondary (Violet)**: `#8965E5` (`--secondary`), tint `--lightsecondary` (`#F1EBFF`).
    - **Status Semantik**: Success (`#00CEB6`), Warning (`#FFB900`), Error/Destructive (`#FF6692`), Info (`#46CAEB`) beserta varian `--light*` dan `--*-emphasis`.
- **Permukaan Publik Hangat (`.public-surface`)**:
  - Landing page, header publik, dan footer publik menggunakan permukaan hangat `#FAF7F2` (light) / `#12100E` (dark) dengan tipografi display `Bricolage Grotesque` + body `Figtree`/`Inter` serta aksen pastel (`--pop-yellow`, `--pop-lilac`, `--pop-lime`, `--pop-sky`) yang menjaga kontras teks `--pop-ink` (`#1A1412`).
  - Dashboard terautentikasi tidak memakai `.public-surface`.

## 2. Tata Letak Shell & Komponen Utama

1. **Layout Adaptif (`resources/js/layouts/`)**:
   - `ShellLayout.tsx` + `modules/shell/AppShell.tsx`: Sidebar responsif (desktop persistent + mobile drawer Sheet), topbar dengan lonceng notifikasi (`NotificationBell`), switcher tema (`ThemeToggle`), badge navigasi dinamis (`navBadges`), dan bar mode evaluator (`EvaluatorBar`) saat aktif.
   - `PublicLayout.tsx`: Digunakan untuk pengunjung anonim di `/`, `/umkm`, `/umkm/{slug}`, dan `/programs` dengan `PublicHeader` yang seragam.
   - `AdaptiveLayout.tsx`: Menjaga pengguna yang sudah login tetap berada di dalam `AppShell` sesuai role ketika membuka direktori `/umkm` atau katalog `/programs` (KSA-196).
2. **Primitif UI (`resources/js/components/ui/`)**:
   - Komponen shadcn/Radix UI yang sudah terstandarisasi (`button`, `card`, `dialog`, `dropdown-menu`, `input`, `select`, `sheet`, `switch`, `tabs`, `badge`, `table`, `skeleton`, `date-picker`, `sonner`, dll.).
3. **Komponen Domain Koneksa (`resources/js/components/koneksa/`)**:
   - `PageHeader`, `StatCard`, `StatusBadge`, `StockBadge`, `EmptyState`, `Field`, `ConfirmDialog`, `Pagination`, `PageSkeleton`, `ThemeToggle`, `KoneksaLogo`.
4. **Visualisasi & Grafik**:
   - Grafik monitoring dan analitik menggunakan `recharts` dengan palet `--chart-1` s.d. `--chart-6`.

## 3. Prinsip UI/UX & Aksesibilitas untuk Pengguna Awam

1. **Progressive Disclosure**:
   - Daftar utama (kemitraan, program, produk) menampilkan informasi prioritas terlebih dahulu; aksi sekunder program dikelompokkan dalam `DropdownMenu` (KSA-199).
2. **Bahasa Manusiawi (Bahasa Indonesia)**:
   - Gunakan label operasional yang mudah dipahami UMKM/Mitra/Pemda (*"Pengajuan Proposal"*, *"Penyusunan Kesepakatan"*, *"Stok Hampir Habis"*), hindari kode FR teknis pada heading pengguna.
3. **Alur Aksi Jelas & Umpan Balik Instan**:
   - Umpan balik sukses/error melalui toast global (`sonner`) dan validasi inline pada `Field`.
   - Penerimaan proposal langsung memandu pihak terkait menuju halaman detail kemitraan untuk menyusun kesepakatan (KSA-200).
4. **Aksesibilitas & Responsivitas**:
   - Semua input memiliki `<label>` terhubung (`Field`), focus ring `outline-ring/50`, kontras minimum WCAG AA (`--brand-ink` untuk teks biru di atas latar terang), truncation/elipsis untuk judul panjang, aman di viewport mobile (`375px`), serta menghormati `prefers-reduced-motion`.
