# Strategi Styling Frontend (Tailwind CSS v4)

Dokumen ini menggantikan catatan lama mengenai `styled-components` dan Vue 3. Ikuti [baseline UI](BASELINE-DESIGN.md) dan [DESIGN-TOKENS.md](DESIGN-TOKENS.md).

## Status aktual

- `styled-components` dan `tailwind.config.js` (Tailwind v3 / PostCSS) **tidak lagi digunakan** dan telah dihapus dari `package.json`.
- Styling aktif aplikasi menggunakan **Tailwind CSS v4** melalui plugin `@tailwindcss/vite` (`vite.config.ts`) dengan konfigurasi CSS-first di `resources/css/app.css` (`@import "tailwindcss";`, `@import "tw-animate-css";`, dan `@theme inline`).
- Varian komponen React disusun menggunakan `class-variance-authority` (`cva`) + `clsx` + `tailwind-merge` (`cn()`), dipadukan dengan CSS custom properties (`:root`, `.dark`, `.public-surface`).

## Aturan penggunaan

- Selalu gunakan utility class Tailwind v4 dan token semantik (`bg-canvas`, `bg-card`, `text-ink`, `text-ink-muted`, `border-hairline`, `bg-primary`, dll.).
- Jangan menambahkan CSS-in-JS (`styled-components`, Emotion) atau warna hex hardcoded baru di komponen TSX.
- Penambahan pustaka styling baru memerlukan otorisasi dan [evaluasi stack](../tech-stack/STACK-ADDITION-GUIDELINES.md).
