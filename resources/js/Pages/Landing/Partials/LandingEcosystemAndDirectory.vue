<script setup>
import { Link } from '@inertiajs/vue3';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({
    featuredBusinesses: {
        type: Array,
        default: () => [],
    },
    canRegister: { type: Boolean, default: true },
    canLogin: { type: Boolean, default: true },
});

const roles = [
    {
        tone: 'bg-pop-yellow',
        title: 'UMKM',
        text: 'Kelola produk, stok, kasir penjualan, publikasikan kebutuhan, dan jalin kemitraan.',
        tags: ['Kasir & Stok', 'Etalase Publik', 'Proposal & Hasil'],
        href: 'register',
        cta: 'Daftar sebagai UMKM',
    },
    {
        tone: 'bg-pop-sky',
        title: 'Mitra Industri',
        text: 'Temukan UMKM sesuai kebutuhan pasokan, tawarkan solusi digital, dan pantau kesepakatan.',
        tags: ['Direktori UMKM', 'Solusi Digital', 'Kemitraan Resmi'],
        href: 'register',
        cta: 'Daftar sebagai Mitra',
    },
    {
        tone: 'bg-pop-lime',
        title: 'Pemerintah Daerah',
        text: 'Selenggarakan program pemberdayaan, fasilitasi mediasi, dan evaluasi hasil kemitraan.',
        tags: ['Program & Kuota', 'Mediasi Kemitraan', 'Rekap Evaluasi'],
        href: 'login',
        cta: 'Masuk sebagai Pemda',
    },
];

function initials(name) {
    return (name || 'U')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase();
}
</script>

<template>
    <div>
        <!-- Untuk siapa -->
        <section id="peran" class="mx-auto max-w-6xl scroll-mt-24 px-4 py-10 sm:px-6 sm:py-16">
            <div class="mb-8">
                <p class="font-landing-note text-xs uppercase text-ink-subtle">Tiga peran terhubung</p>
                <h2 class="font-landing-heading mt-1 text-3xl font-bold text-ink">
                    Dirancang untuk ekosistem daerah
                </h2>
            </div>

            <div class="grid gap-5 lg:grid-cols-3">
                <article
                    v-for="role in roles"
                    :key="role.title"
                    class="flex flex-col justify-between rounded-2xl border border-hairline bg-card p-6 shadow-card"
                >
                    <div>
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold text-pop-ink" :class="role.tone">
                            {{ role.title }}
                        </span>
                        <p class="mt-4 text-sm leading-relaxed text-ink-muted">{{ role.text }}</p>
                        <div class="mt-4 flex flex-wrap gap-1.5">
                            <span
                                v-for="tag in role.tags"
                                :key="tag"
                                class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-ink-muted"
                            >
                                {{ tag }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-hairline">
                        <Link
                            :href="route(role.href)"
                            class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-ink hover:underline"
                        >
                            {{ role.cta }} <span aria-hidden="true">→</span>
                        </Link>
                    </div>
                </article>
            </div>
        </section>

        <!-- Direktori UMKM Unggulan -->
        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-16">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="font-landing-note text-xs uppercase text-ink-subtle">Direktori terbuka</p>
                    <h2 class="font-landing-heading mt-1 text-3xl font-bold text-ink">
                        UMKM siap berkolaborasi
                    </h2>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('programs.index')"
                        class="inline-flex h-10 items-center rounded-full border border-hairline bg-card px-4 text-sm font-medium text-ink transition hover:border-ink"
                    >
                        Lihat Program Pemda
                    </Link>
                    <Link
                        :href="route('businesses.index')"
                        class="inline-flex h-10 items-center rounded-full bg-ink px-5 text-sm font-medium text-canvas transition hover:bg-ink/85"
                    >
                        Semua UMKM →
                    </Link>
                </div>
            </div>

            <div v-if="featuredBusinesses.length" class="grid gap-5 md:grid-cols-3">
                <article
                    v-for="b in featuredBusinesses"
                    :key="b.id"
                    class="group relative flex flex-col overflow-hidden rounded-2xl border border-hairline bg-card shadow-card transition hover:-translate-y-1 hover:shadow-raised"
                >
                    <div class="relative aspect-[16/9] overflow-hidden bg-muted">
                        <img
                            v-if="b.logo_path"
                            :src="b.logo_path"
                            :alt="b.name"
                            class="size-full object-cover transition-transform duration-500 group-hover:scale-105"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center bg-gradient-to-br from-lightprimary to-lightinfo text-4xl font-bold text-brand-ink/40"
                        >
                            {{ initials(b.name) }}
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-bold text-ink">
                                    <Link :href="route('public.businesses.show', b.id)" class="after:absolute after:inset-0">
                                        {{ b.name }}
                                    </Link>
                                </h3>
                                <p class="text-xs text-ink-muted">{{ b.district || 'Daerah' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-ink-muted">
                                {{ b.category_name }}
                            </span>
                        </div>

                        <p class="mt-3 line-clamp-2 text-sm text-ink-muted">
                            {{ b.description || 'Pelaku UMKM lokal terdaftar di KONEKSA.' }}
                        </p>

                        <div class="mt-auto flex flex-wrap items-center gap-2 pt-4">
                            <StatusBadge v-if="b.is_verified" tone="success" size="sm">Terverifikasi</StatusBadge>
                            <span v-if="b.business_needs" class="rounded-full bg-lightprimary px-2.5 py-0.5 text-xs font-semibold text-brand-ink">
                                Terbuka kolaborasi
                            </span>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="rounded-2xl border border-dashed border-hairline bg-card p-10 text-center">
                <p class="text-sm text-ink-muted">Belum ada UMKM terpublikasi di direktori saat ini.</p>
                <Link :href="route('businesses.index')" class="mt-3 inline-flex text-sm font-semibold text-brand-ink hover:underline">
                    Buka halaman direktori →
                </Link>
            </div>
        </section>
    </div>
</template>
