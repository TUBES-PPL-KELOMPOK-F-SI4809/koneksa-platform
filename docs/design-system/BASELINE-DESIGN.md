# Baseline Antarmuka Koneksa

Acuan visual dan interaksi proyek Koneksa untuk developer dan AI coding agent (Vue 3 / Inertia / Tailwind v3).
Dokumen ini mengikuti **implementasi yang berjalan**; bila ada perbedaan, kode di `resources/css/app.css`, `tailwind.config.js`, dan `resources/js/` adalah sumber kebenaran, lalu dokumen ini diperbarui.
Ikuti [AGENTS.md](../../AGENTS.md) untuk workflow, [DESIGN-TOKENS.md](DESIGN-TOKENS.md) untuk nilai token, dan [FRONTEND-UI-EXAMPLES.md](FRONTEND-UI-EXAMPLES.md) untuk peta komponen produksi.
Jaga implementasi tetap sederhana: pakai komponen Vue dan token Tailwind yang ada tanpa menambah dependensi baru.

## 1. Arah Visual

- **Kartu lembut di atas kanvas terang/gelap**: kanvas `bg-canvas` (`--background`), kartu `bg-card` dengan `border border-hairline`, `shadow-card`, dan radius dari variabel `--radius` (`rounded-xl`/`rounded-2xl`).
- **Warna merek**: Primary sky-blue `#00a1ff`, Secondary violet `#8965e5`. Status semantik: success teal `#00ceb6`, warning amber `#ffb900`, error rose `#ff6692`, info `#46caeb`. Setiap warna punya varian `light*` untuk latar badge.
- **Mode gelap**: tersedia lewat kelas `dark` pada `<html>` (`ThemeToggle.vue`). Semua warna harus dipakai melalui token (`bg-card`, `text-ink`, `border-hairline`, dst.) agar otomatis mengikuti tema; jangan menulis hex langsung di komponen.
- **Halaman publik** (landing, direktori, program, header/footer publik) memakai kelas `.public-surface` (kanvas krem hangat) dengan teks merek `text-brand-ink` dan aksen pastel `pop-yellow`, `pop-lilac`, `pop-lime`, `pop-sky` (teks di atasnya memakai `pop-ink`). Dashboard tidak memakai kelas ini.
- **Tipografi**: `Inter` (sans), `Bricolage Grotesque` (`font-display`, judul), `JetBrains Mono` (`font-mono`), `Figtree` hanya untuk permukaan publik.

## 2. Tata Letak Shell & Komponen Utama

1. **`Layouts/AppShell.vue`** adalah shell tunggal. `UmkmLayout`, `MitraLayout`, `PemdaLayout`, dan `AuthenticatedLayout` hanya mengirim grup menu, judul, dan panduan ke `AppShell`.
   - Desktop (`lg+`): sidebar kartu melayang (bisa diciutkan lewat tombol "Kecilkan menu"), header ringkas berisi judul ruang kerja, label role, `ThemeToggle`, dan menu profil.
   - Slot `header-actions` tampil di header pada `sm+`; di mobile dipindah ke baris di bawah header agar tidak meluap. Isinya hanya boleh tombol/tautan (slot dirender dua kali).
   - Mobile: tombol menu membuka drawer, dan navigasi bawah tetap (`pb-safe`) menampilkan item bertanda `mobile: true`.
   - Item menu aktif memakai latar `bg-lightprimary`/`text-primary`; ikon memakai ukuran `size-5`. Tailwind v3 tidak punya `size-4.5`, jadi hanya pakai skala bawaan.
2. **Umpan balik (toast global)**: flash `success` dan `error` dari server dibagikan oleh `HandleInertiaRequests` sebagai `flash.success` / `flash.error`. `AppShell` menampilkannya sebagai toast kanan atas (`role="status"` untuk sukses, `role="alert"` untuk galat), hilang otomatis setelah 7 detik, dan bisa ditutup. Halaman tidak perlu membuat banner flash sendiri; cukup `->with('success', '...')` di controller. Hindari menampilkan pesan yang sama dua kali.
3. **Halaman galat**: `Pages/Error.vue` dirender oleh `bootstrap/app.php` untuk 403, 404, 419, 500, dan 503 (500/503 hanya di luar `local`/`testing`). Memuat logo, `ThemeToggle`, kode status, penjelasan, serta tombol "Kembali" dan "Ke Dashboard/Beranda". Permintaan JSON tetap memakai respons bawaan.
4. **Komponen bersama** (`resources/js/Components/`): `StatCard`, `StatusBadge` (tone `primary|secondary|success|warning|danger|info|neutral`, ukuran `sm|md`, `dot`), `PageHeader`, `EmptyState`, `Modal`, `PrimaryButton`/`SecondaryButton`/`DangerButton`, `TextInput`, `InputLabel`, `InputError`, `ThemeToggle`, `KoneksaLogo`. Gunakan ulang sebelum membuat komponen baru.
5. **Evaluator** (`EvaluatorHeaderBar.vue`): bilah pengganti role untuk demo, hanya aktif di luar production (`EVALUATOR=true`). Jangan diandalkan di fitur produk.

## 3. Prinsip UI/UX & Interaction Design untuk Pengguna Awam

1. **Progressive disclosure**: tampilkan 3–4 informasi terpenting pada kartu/baris; detail teknis (NIB/SKU lengkap, riwayat, opsi lanjutan) di balik tombol "Rincian ▾" atau modal.
2. **Bahasa manusiawi**: istilah sehari-hari ("Catat Kasir", "Stok Hampir Habis"), bukan kode PRD di judul utama. Seluruh teks antarmuka, pesan validasi, dan waktu relatif berbahasa Indonesia (`APP_LOCALE=id`, terjemahan di `lang/id/`). Gunakan `translatedFormat()` untuk tanggal dari server, bukan `format()` dengan nama bulan.
3. **Satu aksi utama yang jelas** per tugas, disertai umpan balik instan (toast global atau pesan validasi di bawah field).
4. **Aksesibilitas & responsivitas**: setiap input punya `<label>`, `focus-visible` ring memakai `ring-ring`/`ring-primary`, kontras minimum 4.5:1 (gunakan `brand-ink` untuk teks biru di permukaan terang), aman di 375px tanpa overflow horizontal, dan menghormati `prefers-reduced-motion` (sudah ditangani di `app.css`).
