# Frontend — Vue/Inertia

Ikuti [AGENTS.md](../../AGENTS.md), [baseline UI](../../docs/design-system/BASELINE-DESIGN.md), dan **wajib merujuk [peta implementasi UI](../../docs/design-system/FRONTEND-UI-EXAMPLES.md)**. Acuan desain bersama: kartu lembut dengan palet sky-blue/violet, mode gelap berbasis token CSS variable, `AppShell.vue` sebagai shell, dan prinsip *progressive disclosure* yang ramah pengguna awam. Jika panduan berbeda dengan implementasi, perbarui panduan agar mengikuti implementasi.

- **Kepatuhan Alur Implementasi UI**:
  - Sebelum membuat halaman atau komponen baru, **buka berkas produksi terkait** (contoh: `Layouts/AppShell.vue` untuk shell dan toast flash, `StatCard.vue` untuk KPI, `StatusBadge.vue` untuk status, `Pages/Error.vue` untuk halaman galat).
  - **Prinsip `ponytail` (Minimal Diff)**: Utamakan penggunaan ulang komponen yang sudah ada di `resources/js/Components/` sebelum membuat komponen baru. Hindari styling berlebihan atau dependensi eksternal tanpa kebutuhan nyata.
- **Standar Kode Vue 3 & Inertia v2**:
  - Vue 3 Composition API, `<script setup>`, satu root element untuk komponen Inertia.
  - Halaman di `resources/js/Pages/{Feature}/`, partial fitur di `Partials/`, komponen lintas fitur di `resources/js/Components/`.
  - Gunakan `Link` / named routes dan `useForm` dari `@inertiajs/vue3` untuk pola form proyek. Jangan menduplikasi state atau error handling bawaan Inertia.
- **Pemilihan Komponen & Styling**:
  - Utamakan komponen Vue yang tersedia. Untuk kebutuhan komponen baru, gunakan skill `shadcn-ui` lokal yang telah diadaptasi ke Vue 3. **Dilarang memasang komponen atau CLI React ke dalam aplikasi Vue**.
  - Tailwind v3 adalah styling pipeline aktif. Gunakan scoped CSS / CSS variables untuk kebutuhan styling khusus. `styled-components` belum terintegrasi ke Vue dan bukan standar implementasi.
  - Periksa token desain di `docs/design-system/DESIGN-TOKENS.md` dan pastikan mapping aktual di `tailwind.config.js` sebelum digunakan.
- **Aksesibilitas & User Experience**:
  - Jaga keyboard accessibility, focus state (`focus-visible:ring-ring`), kontras teks, label form, error feedback, loading skeleton, empty state, dan `prefers-reduced-motion`.
  - Terapkan *progressive disclosure*: tampilkan 3–4 informasi terpenting di kartu/tabel, simpan detail teknis lanjutan di modal atau expandable panel.
- **Dependensi & Paket Eksternal**:
  - Ikon: selalu verifikasi dependensi aktual di `package.json`. Jangan mengimpor library ikon yang belum terpasang tanpa otorisasi.
