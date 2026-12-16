<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    stats: {
        type: Object,
        default: () => ({ businesses_count: 0, categories_count: 0 }),
    },
    canRegister: { type: Boolean, default: true },
});

const previewStage = ref('ongoing');
const stages = [
    { key: 'drafting', label: 'Kesepakatan', pct: 20, status: 'Penyusunan kesepakatan', note: 'Kedua pihak menyepakati target dan durasi kolaborasi.' },
    { key: 'ongoing', label: 'Berjalan', pct: 65, status: 'Berjalan', note: 'Pengiriman tahap kedua ke 40 gerai ritel Bandung Raya.' },
    { key: 'completed', label: 'Hasil Tercatat', pct: 100, status: 'Selesai', note: 'Target tercapai 100% dan dievaluasi Pemerintah Daerah.' },
];

const steps = [
    { tone: 'bg-pop-yellow', title: 'Cari', text: 'Temukan mitra dari kebutuhan atau jenis dukungannya.' },
    { tone: 'bg-pop-sky', title: 'Ajukan', text: 'Kirim proposal. Penerima memilih terima atau tolak.' },
    { tone: 'bg-pop-lilac', title: 'Sepakati', text: 'Kemitraan berjalan setelah kedua pihak setuju.' },
    { tone: 'bg-pop-lime', title: 'Catat', text: 'Tulis progres, lalu konfirmasi hasilnya bersama.' },
];
</script>

<template>
    <div>
        <!-- Hero -->
        <section class="mx-auto max-w-6xl px-4 pt-10 pb-14 sm:px-6 sm:pt-16 sm:pb-20">
            <div class="grid items-center gap-10 lg:grid-cols-[1.15fr_0.95fr]">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-hairline bg-card px-3.5 py-1.5 text-xs font-medium text-ink-muted shadow-xs">
                        <span class="size-2 rounded-full bg-success" aria-hidden="true" />
                        <span>{{ stats.businesses_count }} UMKM terpublikasi · {{ stats.categories_count }} kategori usaha</span>
                    </div>

                    <h1 class="font-landing-heading mt-5 text-4xl font-bold tracking-tight text-ink sm:text-5xl lg:text-[56px] lg:leading-[1.1]">
                        Kemitraan UMKM yang
                        <span class="font-landing-display font-normal text-brand-ink">tercatat</span>
                        sampai hasilnya.
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-ink-muted sm:text-lg">
                        Dari etalase produk, kasir &amp; stok harian, proposal kerja sama, hingga kesepakatan, progres, dan program pemberdayaan Pemerintah Daerah dalam satu platform terstruktur.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="inline-flex h-12 items-center gap-2 rounded-full bg-ink px-6 text-sm font-semibold text-canvas transition hover:bg-ink/85"
                        >
                            Daftar gratis sekarang
                            <span aria-hidden="true">→</span>
                        </Link>
                        <Link
                            :href="route('businesses.index')"
                            class="inline-flex h-12 items-center rounded-full border border-hairline bg-card px-6 text-sm font-semibold text-ink transition hover:border-ink"
                        >
                            Jelajahi Direktori UMKM
                        </Link>
                    </div>
                </div>

                <!-- Interactive Partnership Preview -->
                <div class="rounded-2xl border border-hairline bg-card p-5 shadow-raised sm:p-6">
                    <div class="flex items-center justify-between gap-2 border-b border-hairline pb-4">
                        <div>
                            <p class="font-landing-note text-[11px] uppercase text-ink-subtle">Simulasi alur kemitraan</p>
                            <h2 class="text-base font-bold text-ink">Keripik Tempe Bu Sari × Distribusi Nusantara</h2>
                        </div>
                        <span class="rounded-full bg-lightprimary px-2.5 py-1 text-xs font-semibold text-brand-ink">
                            {{ stages.find((s) => s.key === previewStage)?.status }}
                        </span>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <button
                            v-for="s in stages"
                            :key="s.key"
                            type="button"
                            class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="previewStage === s.key ? 'bg-primary text-primary-foreground' : 'bg-muted text-ink-muted hover:text-ink'"
                            @click="previewStage = s.key"
                        >
                            {{ s.label }}
                        </button>
                    </div>

                    <div class="mt-5 rounded-xl bg-canvas p-4">
                        <div class="mb-2 flex items-center justify-between text-xs">
                            <span class="font-medium text-ink-muted">Progres tercatat</span>
                            <span class="font-mono font-semibold text-ink tabular-nums">
                                {{ stages.find((s) => s.key === previewStage)?.pct }}%
                            </span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary transition-all duration-300"
                                :style="{ width: `${stages.find((s) => s.key === previewStage)?.pct}%` }"
                            />
                        </div>
                        <p class="mt-3 text-sm text-ink-muted">
                            {{ stages.find((s) => s.key === previewStage)?.note }}
                        </p>
                    </div>

                    <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="rounded-xl bg-lightprimary p-2.5">
                            <p class="font-semibold text-brand-ink">Kasir &amp; Stok</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">Real-time</p>
                        </div>
                        <div class="rounded-xl bg-lightsecondary p-2.5">
                            <p class="font-semibold text-secondary-ink">Mediasi</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">Difasilitasi Pemda</p>
                        </div>
                        <div class="rounded-xl bg-lightsuccess p-2.5">
                            <p class="font-semibold text-success-emphasis">Program</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">Kurasi &amp; VIP</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Cara kerja -->
        <section id="alur" class="mx-auto max-w-6xl scroll-mt-24 px-4 py-10 sm:px-6 sm:py-16">
            <div class="mb-8 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="font-landing-note text-xs uppercase text-ink-subtle">Alur kolaborasi</p>
                    <h2 class="font-landing-heading mt-1 text-3xl font-bold text-ink">
                        Empat langkah terstruktur
                    </h2>
                </div>
                <p class="max-w-md text-sm text-ink-muted">
                    Setiap kesepakatan dan catatan hasil tersimpan rapi untuk evaluasi bersama dan pemantauan daerah.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="(step, idx) in steps"
                    :key="step.title"
                    class="rounded-2xl border border-hairline bg-card p-5 shadow-card"
                >
                    <span
                        class="inline-flex size-10 items-center justify-center rounded-xl text-sm font-bold text-pop-ink"
                        :class="step.tone"
                    >
                        0{{ idx + 1 }}
                    </span>
                    <h3 class="font-landing-heading mt-4 text-lg font-bold text-ink">{{ step.title }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">{{ step.text }}</p>
                </div>
            </div>
        </section>
    </div>
</template>
