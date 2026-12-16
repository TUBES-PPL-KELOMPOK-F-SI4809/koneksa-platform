# Spesifikasi Design Tokens — Koneksa Platform

Dokumen ini merangkum token visual yang **sudah diimplementasikan**. Sumber kebenaran: `resources/css/app.css` (variabel CSS `:root` dan `.dark`) dan `tailwind.config.js` (pemetaan lewat helper `token('--nama')`). Periksa kedua berkas sebelum memakai atau menambah token, dan perbarui dokumen ini bila nilainya berubah.

Prinsip: komponen memakai **kelas Tailwind berbasis token** (`bg-card`, `text-ink`, `border-hairline`, `text-primary`), bukan hex mentah, agar mode gelap berjalan otomatis.

## 1. Token Warna (mode terang → mode gelap)

### 1.1 Permukaan & netral
| Variabel | Terang | Gelap | Kelas Tailwind |
| :--- | :--- | :--- | :--- |
| `--background` | `#f2f6fa` | `#111c2d` | `bg-canvas` |
| `--card` / `--popover` | `#ffffff` | `#1a2537` | `bg-card` |
| `--foreground` | `#2a3547` | `#e3e9f2` | `text-ink` |
| `--muted` | `#eff4fa` | `#223047` | `bg-muted` |
| `--muted-foreground` | `#5a6a85` | `#a4b2c8` | `text-ink-muted`, `text-ink-secondary` |
| `--subtle` | `#53647f` | `#94a4bf` | `text-ink-subtle` |
| `--border` | `#e0e6eb` | `#2a3851` | `border-hairline` |
| `--input` | `#dfe5ef` | `#33435f` | border input |
| `--ring` | `#00a1ff` | `#1aabff` | `ring-ring` |

### 1.2 Merek
| Peran | Terang | Gelap | Kelas |
| :--- | :--- | :--- | :--- |
| Primary (fill) | `#00a1ff` (emphasis `#0088db`, light `#e5f5ff`) | `#1aabff` | `bg-primary`, `bg-lightprimary`, `primary-600` = emphasis. Teks di atas fill memakai `text-primary-foreground` (putih, sesuai keputusan produk) |
| Secondary (fill) | `#8965e5` (light `#f1ebff`) | `#9d7ff0` | `bg-secondary`, `bg-lightsecondary` |
| Secondary (teks) | `#6a43d0` (`--secondary-ink`) | `#b8a3f7` | `text-secondary-ink` |
| Teks merek / tautan | `#006aab` (`--brand-ink`) | `#7ccfff` | `text-brand-ink` (jangan `text-primary`: kontras hanya ±2.5:1) |

### 1.3 Status semantik
Fill: Success `#00ceb6`, Warning `#ffb900`, Error `#ff6692`, Info `#46caeb` (teks di atas fill `success`/`error` memakai `text-pop-ink`). Varian `*-emphasis` untuk teks pada tema terang: success `#00796b`, warning `#805b00`, error `#b81f55`, info `#0a7390` (semua ≥4.5:1 di atas `light*`). Tiap status punya `--{status}-emphasis` (teks pada badge) dan `--light{status}` (latar badge). Kelas: `bg-lightsuccess text-success-emphasis`, `bg-lightwarning text-warning-emphasis`, `bg-lighterror text-error-emphasis`, `bg-lightinfo text-info-emphasis`. Gunakan `StatusBadge` agar konsisten.

### 1.4 Aksen halaman publik
`--pop-yellow #ffd66b`, `--pop-lilac #e7deff`, `--pop-lime #def6ac`, `--pop-sky #ceeeff`, `--pop-ink #1a1412` (teks di atas aksen). Permukaan hangat `.public-surface`: background `#faf7f2`, foreground `#1a1412`, border `#e8e1d7`.

### 1.5 Grafik & sidebar
`--chart-1..6`: `#00a1ff #8965e5 #00ceb6 #ffb900 #ff6692 #46caeb`. Token `--sidebar*` mengikuti kartu (`#fff`/`#1a2537`), item aktif `--sidebar-accent` = `lightprimary`.

## 2. Tipografi
* `font-sans`: Inter. `font-display`: Bricolage Grotesque (judul). `font-mono`: JetBrains Mono. Figtree khusus `.public-surface`.
* Ukuran memakai skala Tailwind bawaan (`text-xs` 12px untuk badge/header tabel, `text-sm` untuk menu dan tombol, `text-2xl` untuk angka KPI).

## 3. Radius, elevasi, dan ukuran
* `--radius: 0.75rem`; `rounded-lg` = radius, `rounded-md` = 0.8×, `rounded-xl` = 1.33×, `rounded-2xl` = 1.6×, `rounded-3xl` = 2.2×. `rounded-full` untuk pill/badge/avatar.
* Elevasi: `shadow-card` (`--shadow-card`), `shadow-raised` (`--shadow-raised`, popover/modal/toast), serta `shadow-xs`/`shadow-sm` bawaan.
* Gunakan hanya skala ukuran Tailwind v3 (`size-4`, `size-5`, `size-6`); `size-4.5` **tidak ada** dan membuat ikon SVG tampil raksasa.

## 4. Aturan kontras (WCAG AA 4.5:1)
* Teks berwarna memakai `text-brand-ink`, `text-secondary-ink`, dan `*-emphasis`; jangan memakai `text-primary` atau `text-secondary` sebagai teks; pada fill `bg-primary` pakai `text-primary-foreground` (putih), pada `bg-success`/`bg-error` pakai `text-pop-ink`.
* Aset build dipakai halaman, jadi jalankan `npm run build` sebelum memeriksa visual.
