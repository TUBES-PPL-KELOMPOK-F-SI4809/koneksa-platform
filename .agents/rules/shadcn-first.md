---
description: "Route React/shadcn component selection to the project frontend rules"
globs: ["resources/**/*.tsx","resources/**/*.ts","resources/**/*.css"]
always_on: false
---

Ikuti [.ai/rules/frontend.md](../../.ai/rules/frontend.md), [baseline UI](../../docs/design-system/BASELINE-DESIGN.md), dan **wajib lihat peta implementasi konkret** di [FRONTEND-UI-EXAMPLES.md](../../docs/design-system/FRONTEND-UI-EXAMPLES.md).
Gunakan arsitektur React 19 + TypeScript + Tailwind CSS v4 + Radix UI tersebut sebagai standar visual tunggal di semua device developer.
Terapkan prinsip minimal diff (skill `ponytail`), utamakan primitif yang sudah ada di `resources/js/components/ui/` serta komponen domain di `resources/js/components/koneksa/`, dan pastikan perubahan lolos `npx tsc --noEmit` serta `npm run build`.
