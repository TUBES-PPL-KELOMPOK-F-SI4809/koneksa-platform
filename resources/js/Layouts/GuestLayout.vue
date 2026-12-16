<script setup>
import { Link } from '@inertiajs/vue3';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
</script>

<template>
    <div class="min-h-dvh bg-canvas text-ink">
        <EvaluatorHeaderBar />

        <div class="grid min-h-dvh lg:grid-cols-[1.08fr_1fr]">
            <aside class="relative hidden overflow-hidden bg-lightprimary lg:flex lg:flex-col lg:justify-between lg:p-12">
                <div class="relative z-10 flex items-center justify-between">
                    <Link href="/" aria-label="KONEKSA beranda">
                        <KoneksaLogo size="lg" />
                    </Link>
                    <ThemeToggle />
                </div>

                <div class="relative z-10 max-w-md">
                    <h2 class="text-4xl leading-tight font-bold text-ink">
                        Dari pertemuan bisnis menjadi
                        <span class="text-brand-ink">kemitraan yang tercatat</span>.
                    </h2>
                    <ul class="mt-8 flex flex-col gap-4">
                        <li
                            v-for="item in [
                                'Kelola produk, stok, dan kasir UMKM dalam satu alur kerja',
                                'Kesepakatan berversi, progres kronologis, dan catatan hasil',
                                'Program pemberdayaan dan pemantauan oleh Pemerintah Daerah',
                            ]"
                            :key="item"
                            class="flex items-center gap-3 text-sm font-medium text-ink-muted"
                        >
                            <svg class="size-5 shrink-0 text-brand-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                </div>

                <p class="relative z-10 text-xs font-medium text-ink-subtle">
                    KONEKSA Platform · Ekosistem Kemitraan UMKM &amp; Mitra Industri
                </p>

                <svg
                    aria-hidden="true"
                    viewBox="0 0 400 400"
                    class="absolute -right-24 -bottom-24 size-[460px] text-brand-ink opacity-15"
                >
                    <circle cx="200" cy="200" r="190" fill="none" stroke="currentColor" stroke-width="2" />
                    <circle cx="200" cy="200" r="130" fill="none" stroke="currentColor" stroke-width="2" />
                    <circle cx="200" cy="200" r="70" fill="currentColor" />
                </svg>
            </aside>

            <main class="flex flex-col items-center justify-center px-4 py-10 sm:px-8">
                <div class="mb-6 flex w-full max-w-md items-center justify-between lg:hidden">
                    <Link href="/" aria-label="KONEKSA beranda">
                        <KoneksaLogo />
                    </Link>
                    <ThemeToggle />
                </div>

                <div class="w-full max-w-md rounded-2xl border border-hairline bg-card p-6 shadow-card sm:p-8">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
