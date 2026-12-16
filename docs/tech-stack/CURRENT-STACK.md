# Stack aktif dan status integrasi

Sumber versi aktual: `composer.lock` / `package-lock.json`; manifest (`composer.json`, `package.json`) menyatakan rentang versi.
Snapshot berikut diperiksa 16 Desember 2026 setelah refactor frontend ke React + TypeScript + Tailwind v4. Konfirmasi kembali terhadap lockfile sebelum memakai API baru.

## Aktif

| Komponen | Versi manifest / status |
|---|---|
| Laravel | `^13.17` (PHP `^8.3`) |
| Inertia Laravel & React adapter | `inertiajs/inertia-laravel ^2.0`, `@inertiajs/react ^2.3.29` |
| React & TypeScript | `react ^19.3.1`, `react-dom ^19.3.1`, `typescript ^5.9.3` |
| Vite | `^8.0.0` dengan `@vitejs/plugin-react ^6.3.1` & `laravel-vite-plugin ^3.1` |
| Tailwind CSS | `^4.3.5` (`@tailwindcss/vite ^4.3.5`, `tw-animate-css ^1.4.0`), konfigurasi CSS-first via `@theme inline` di `resources/css/app.css` |
| UI Primitives & Visual | `radix-ui ^1.8.1` (komponen shadcn di `resources/js/components/ui/`), `lucide-react ^1.83.0`, `class-variance-authority ^0.7.1`, `clsx ^2.1.1`, `tailwind-merge ^3.7.1`, `sonner ^2.0.8`, `recharts ^3.11.2`, `motion ^14.14.0`, `react-day-picker ^9.14.0` |
| Routing helper | `tightenco/ziggy ^2.0` |
| PHPUnit | `^12.5.12` (Unit dan Feature; Pest tidak terpasang) |
| Laravel Pint | `^1.27` |
| Breeze | Scaffold autentikasi/profil yang disesuaikan ke alur Koneksa React |
| Database | Target MySQL 8; `phpunit.xml` lokal memakai SQLite `:memory:`; CI backend memakai MySQL |

Composer proyek mensyaratkan PHP `^8.3`; CI saat ini memakai PHP 8.4.
Node harus memenuhi engines Vite 8 (`^20.19.0` atau `>=22.12.0`).
Gunakan `composer check-platform-reqs` dan versi runtime lokal untuk memastikan prasyarat.

## Catatan migrasi dari stack sebelumnya

- Vue 3 (`@inertiajs/vue3`, `.vue`), Tailwind v3 (`tailwind.config.js`, `postcss.config.js`), `gsap`, dan `styled-components` sudah dihapus dari pipeline aktif dan digantikan oleh React 19 + TypeScript + Tailwind v4 + Motion + Radix UI.
- Paket component test runner (`vitest` / `@testing-library/react`) belum terpasang di `package.json`; jangan mengklaim `npm test` tersedia.
- Playwright tersedia sebagai skill/wrapper `npx`, bukan dependensi langsung di `package.json`.

Perubahan dependensi baru tetap memerlukan otorisasi dan [evaluasi](STACK-ADDITION-GUIDELINES.md).

## Perintah yang tersedia

```bash
php artisan serve
npm run dev
npm run build
npx tsc --noEmit
php artisan test
vendor/bin/pint --dirty --format agent
bash .agents/skills/playwright/scripts/playwright_cli.sh --help
```

`npm run test` tidak tersedia saat ini. Suite Unit saja bukan pemeriksaan seluruh backend.
Lihat [testing](../guidelines/AGENT-UNIT-TESTING.md) sebelum memilih pemeriksaan.

## Skills dan MCP

Pemetaan skill kanonis ada di [AGENTS.md](../../AGENTS.md).
`.agents/skills` adalah sumber proyek; `.antigravity/skills` menampung salinan kompatibilitas skill framework.
Konfigurasi `.mcp.json` dan `.agents/mcp_config.json` menunjuk `php artisan boost:mcp`. Ketersediaan tool tetap harus diperiksa pada sesi agent.
