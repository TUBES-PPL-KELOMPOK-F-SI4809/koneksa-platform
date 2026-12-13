# Peta Implementasi UI Frontend — Koneksa Platform

Dokumen ini memetakan berkas **produksi** yang menjadi acuan implementasi UI. Direktori `examples/` lama (berisi blueprint Indigo/Cyan dan `EvaluationPanelLayout`) sudah dihapus karena tidak lagi sesuai desain yang berjalan; rujuk berkas aktual di bawah.

> **Wajib bagi AI agent dan developer**:
> 1. Sebelum membuat halaman/komponen di `resources/js/`, buka berkas produksi terkait dan [BASELINE-DESIGN.md](BASELINE-DESIGN.md) serta [DESIGN-TOKENS.md](DESIGN-TOKENS.md).
> 2. Gunakan kembali komponen di `resources/js/Components/` dan token Tailwind; jangan menulis hex langsung dan jangan menambah dependensi.
> 3. Mindset pragmatis dan minimal diff (`ponytail`).

## Peta berkas

| Kebutuhan | Berkas acuan |
| :--- | :--- |
| Token warna, radius, bayangan, mode gelap, `.public-surface` | `resources/css/app.css`, `tailwind.config.js` |
| Root HTML Inertia | `resources/views/app.blade.php` |
| Shell dashboard (sidebar, header, drawer mobile, navigasi bawah, toast flash) | `resources/js/Layouts/AppShell.vue` |
| Navbar halaman publik (landing, direktori, program) | `resources/js/Components/PublicNavbar.vue` |
| Halaman yang dipakai tamu dan pengguna login (direktori UMKM, program): shell role bila login, navbar publik bila tamu | `resources/js/Layouts/PublicAwareLayout.vue` |
| Layout per role (hanya grup menu + panduan) | `UmkmLayout.vue`, `MitraLayout.vue`, `PemdaLayout.vue`, `AuthenticatedLayout.vue` |
| Layout autentikasi/tamu | `resources/js/Layouts/GuestLayout.vue`, `Pages/Auth/*` |
| Landing & halaman publik | `resources/js/Pages/Landing/`, `Pages/Welcome.vue`, `Pages/Programs/`, `Pages/Businesses/` |
| Kartu KPI, badge status, header halaman, state kosong | `StatCard.vue`, `StatusBadge.vue`, `PageHeader.vue`, `EmptyState.vue` |
| Tombol, input, modal | `PrimaryButton.vue`, `SecondaryButton.vue`, `DangerButton.vue`, `TextInput.vue`, `InputLabel.vue`, `InputError.vue`, `Modal.vue` |
| Tema gelap/terang | `ThemeToggle.vue` |
| Halaman galat 403/404/419/500/503 | `resources/js/Pages/Error.vue`, handler di `bootstrap/app.php` |
| Panel demo per role (evaluator) | `EvaluatorHeaderBar.vue` |

Pola umum halaman role: `Layout` role → `PageHeader` → grid `StatCard` → kartu daftar dengan `StatusBadge` dan tombol "Rincian ▾".
