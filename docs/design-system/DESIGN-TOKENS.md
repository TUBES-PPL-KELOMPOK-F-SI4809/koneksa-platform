# Spesifikasi Design Tokens — Koneksa Platform (Tailwind CSS v4)

Dokumen ini menyelaraskan spesifikasi token warna, tipografi, radius, dan elevasi dengan sumber kebenaran tunggal di `resources/css/app.css` (`@import "tailwindcss";` + `@theme inline`).
Semua warna wajib menggunakan token CSS/Tailwind (bukan hex hardcoded) agar mode terang (`:root`) dan mode gelap (`.dark`) tetap konsisten.

---

## 1. Token Warna Dashboard (`:root` & `.dark`)

### 1.1 Permukaan, Teks & Garis
| Token Tailwind / CSS | Light (`:root`) | Dark (`.dark`) | Penggunaan |
| :--- | :--- | :--- | :--- |
| `bg-canvas` / `--background` | `#f2f6fa` | `#111c2d` | Kanvas latar dashboard |
| `bg-card` / `--card` | `#ffffff` | `#1a2537` | Kartu utama, panel, tabel, modal |
| `bg-muted` / `--muted` | `#eff4fa` | `#223047` | Permukaan sekunder, hover lembut |
| `text-ink` / `--foreground` | `#2a3547` | `#e3e9f2` | Heading, angka KPI, teks utama |
| `text-ink-muted` / `--muted-foreground` | `#5a6a85` | `#a4b2c8` | Label sekunder, deskripsi |
| `text-ink-subtle` / `--subtle` | `#7c8fac` | `#8394b0` | Metadata, placeholder, timestamp |
| `border-hairline` / `--border` | `#e0e6eb` | `#2a3851` | Garis pemisah kartu, tabel, divider |
| `border-input` / `--input` | `#dfe5ef` | `#33435f` | Border kontrol input |

### 1.2 Brand & Status Semantik
| Peran | Light Base | Light Tint (`light*`) | Dark Base | Penggunaan |
| :--- | :--- | :--- | :--- | :--- |
| `primary` | `#00a1ff` (`emphasis: #0088db`) | `#e5f5ff` | `#1aabff` | Aksi primer, item aktif, ring fokus |
| `secondary` | `#8965e5` | `#f1ebff` | `#9d7ff0` | Aksen sekunder, kategori/mitra |
| `success` | `#00ceb6` (`emphasis: #00a796`) | `#e3fbf8` | `#1fd8c2` | Terverifikasi, selesai, stok aman |
| `warning` | `#ffb900` (`emphasis: #c98f00`) | `#fff6df` | `#ffc533` | Menunggu, stok menipis, perlu perhatian |
| `error` / `destructive` | `#ff6692` (`emphasis: #e5487a`) | `#ffecf2` | `#ff7aa1` | Ditolak, batal, hapus, stok habis |
| `info` | `#46caeb` (`emphasis: #1aa3c6`) | `#e5f8fd` | `#5fd3f0` | Informasi sistem, filter aktif |

### 1.3 Sidebar & Chart Tokens
- **Sidebar**: `--sidebar` (`#ffffff` / `#1a2537`), `--sidebar-foreground`, `--sidebar-primary` (`#00a1ff`), `--sidebar-accent` (`#e5f5ff` / `rgb(0 161 255 / 0.16)`), `--sidebar-border`, `--sidebar-ring`.
- **Chart (`recharts`)**: `--chart-1` (`#00a1ff`), `--chart-2` (`#8965e5`), `--chart-3` (`#00ceb6`), `--chart-4` (`#ffb900`), `--chart-5` (`#ff6692`), `--chart-6` (`#46caeb`).

### 1.4 Permukaan Publik (`.public-surface`)
Digunakan khusus pada landing page, header publik, dan footer publik:
- Light: `--background: #faf7f2`, `--foreground: #1a1412`, `--card: #ffffff`, `--muted: #f3eee7`, `--border: #e8e1d7`.
- Dark: `--background: #12100e`, `--foreground: #f6f1ea`, `--card: #1d1a17`, `--muted: #2a2521`, `--border: #3b342f`.
- Aksen publik: `--brand-ink` (`#006aab` / `#7ccfff`, lolos kontras AA), `--pop-yellow`, `--pop-lilac`, `--pop-lime`, `--pop-sky`, dan teks gelap `--pop-ink` (`#1a1412`).

---

## 2. Token Tipografi

Font dimuat melalui Bunny Fonts di `resources/views/app.blade.php` dan dipetakan di `@theme inline`:
- `font-sans`: `Inter`, `-apple-system`, `BlinkMacSystemFont`, `"Segoe UI"`, `Roboto`, `sans-serif`
- `font-display`: `Bricolage Grotesque`, `Inter`, `sans-serif` (heading halaman publik)
- `font-mono`: `JetBrains Mono`, `ui-monospace`, `SFMono-Regular`, `monospace` (kode invoice, angka tabular, log)
- Permukaan `.public-surface` memakai `Figtree`, `Inter`, `sans-serif` untuk body teks publik.

---

## 3. Token Radius & Elevasi

- **Base radius**: `--radius: 0.75rem` (`12px`), dengan turunan `--radius-sm`, `--radius-md`, `--radius-lg`, `--radius-xl`, `--radius-2xl`, `--radius-3xl`.
- **Elevasi**:
  - `--shadow-card`: `0 1px 4px 0 rgb(133 146 173 / 0.2)` (light) / `0 0 0 1px rgb(255 255 255 / 0.03)` (dark)
  - `--shadow-raised`: `0 12px 30px -2px rgb(58 75 116 / 0.14)` (light) / `0 12px 30px -2px rgb(0 0 0 / 0.45)` (dark)
- **Animasi**: `--animate-highlight` (sorotan stabilo landing page) dan `prefers-reduced-motion: reduce` yang meminimalkan durasi animasi/transisi untuk aksesibilitas.
