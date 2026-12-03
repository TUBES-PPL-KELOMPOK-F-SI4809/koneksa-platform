<script setup>
import { computed, ref, watch, nextTick } from 'vue';
import { Link } from '@inertiajs/vue3';
import gsap from 'gsap';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    isAuthenticated: {
        type: Boolean,
        default: false,
    },
    stats: {
        type: Object,
        default: () => ({
            businesses_count: 0,
            categories_count: 0,
        }),
    },
    directoryUrl: {
        type: String,
        required: true,
    },
    programsUrl: {
        type: String,
        required: true,
    },
});

const activeRolePreview = ref('umkm');

const roleTabs = [
    { key: 'umkm', label: 'Panel UMKM' },
    { key: 'mitra', label: 'Mitra Industri' },
    { key: 'pemda', label: 'Pemda' },
];

const previewData = computed(() => {
    const map = {
        umkm: {
            greeting: 'Selamat datang kembali, Pelaku UMKM',
            subtext: 'Senin · Pantau stok produk, kasir harian, dan proposal kemitraan.',
            gaugePercent: 84,
            gaugeStrokeDash: '195 251',
            gaugeLabel: 'Kesiapan stok',
            focusTitle: 'Katalog Kopi & Kemasan Ritel',
            focusMeta: '14 SKU aktif · 2 perlu restock',
            focusProgress: 76,
            badgeText: 'Stok Terpantau',
            threadTitle: 'Tawaran Kolaborasi Masuk',
            messages: [
                { sender: 'Mitra Ritel Bandung', text: 'Tertarik pasokan rutin 150 pax per minggu.', tone: 'bg-primary-50 text-primary-900' },
                { sender: 'Anda (UMKM)', text: 'Kapasitas produksi siap mulai pekan depan.', tone: 'bg-secondary-50 text-secondary-700' },
            ],
        },
        mitra: {
            greeting: 'Selamat datang kembali, Mitra Industri',
            subtext: 'Kurasi UMKM terverifikasi & pantau progres kesepakatan.',
            gaugePercent: 91,
            gaugeStrokeDash: '215 251',
            gaugeLabel: 'Kecocokan pasok',
            focusTitle: 'Pencarian Supplier Kuliner & Kriya',
            focusMeta: `${props.stats.businesses_count || 12}+ profil publik siap bermitra`,
            focusProgress: 82,
            badgeText: 'Direktori Kurasi',
            threadTitle: 'Status Proposal Kemitraan',
            messages: [
                { sender: 'Sentra Kriya Dago', text: 'Draft kesepakatan distribusi telah disetujui.', tone: 'bg-secondary-50 text-secondary-700' },
                { sender: 'Tim Pengadaan', text: 'Jadwal pengiriman batch pertama tercatat.', tone: 'bg-primary-50 text-primary-900' },
            ],
        },
        pemda: {
            greeting: 'Selamat datang kembali, Petugas Pemda',
            subtext: 'Kelola kuota program pelatihan, undangan VIP, & verifikasi NIB.',
            gaugePercent: 78,
            gaugeStrokeDash: '180 251',
            gaugeLabel: 'Kuota terpenuhi',
            focusTitle: 'Program Akselerasi Ekspor Bandung',
            focusMeta: 'Verifikasi NIB & seleksi peserta terpadu',
            focusProgress: 72,
            badgeText: 'Pembinaan Aktif',
            threadTitle: 'Antrean Verifikasi Administratif',
            messages: [
                { sender: 'Petugas Kurasi', text: '8 berkas NIB pelaku usaha telah ditinjau.', tone: 'bg-success-light text-success-dark' },
                { sender: 'Undangan VIP', text: 'Undangan prioritas terkirim ke UMKM terpilih.', tone: 'bg-primary-50 text-primary-900' },
            ],
        },
    };

    return map[activeRolePreview.value] || map.umkm;
});

const workspaceBodyRef = ref(null);

watch(activeRolePreview, async () => {
    await nextTick();
    if (!workspaceBodyRef.value || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    gsap.fromTo(
        workspaceBodyRef.value,
        { opacity: 0.55, y: 8 },
        { opacity: 1, y: 0, duration: 0.3, ease: 'power2.out', clearProps: 'transform,opacity' },
    );
});

const monthlyBars = [
    { label: 'Jan', height: '42%' },
    { label: 'Feb', height: '60%' },
    { label: 'Mar', height: '52%' },
    { label: 'Apr', height: '74%' },
    { label: 'Mei', height: '94%', peak: true },
    { label: 'Jun', height: '66%' },
    { label: 'Jul', height: '78%' },
    { label: 'Agu', height: '84%' },
];
</script>

<template>
    <section
        id="tentang"
        class="relative overflow-hidden border-b border-hairline bg-gradient-to-b from-primary-50/75 via-canvas/45 to-white pb-20 pt-36 md:pb-28 md:pt-44"
    >
        <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
            <!-- Centered Editorial Hero Stack (Exact Taskly typography scale) -->
            <div class="mx-auto max-w-4xl text-center">
                <div
                    data-gsap="hero-badge"
                    class="inline-flex items-center gap-2.5 rounded-full border border-hairline bg-white py-1.5 pl-2 pr-4"
                >
                    <div class="flex -space-x-2" aria-hidden="true">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-primary-600 text-[11px] font-bold text-white ring-2 ring-white">
                            U
                        </span>
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-secondary-600 text-[11px] font-bold text-white ring-2 ring-white">
                            M
                        </span>
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-success text-[11px] font-bold text-white ring-2 ring-white">
                            P
                        </span>
                    </div>
                    <span class="text-sm font-medium text-ink-secondary">
                        <strong class="font-semibold text-ink tabular-nums">{{ stats.businesses_count }}+ UMKM</strong>
                        terpublikasi ·
                        <strong class="font-semibold text-ink tabular-nums">{{ stats.categories_count }}</strong>
                        sektor Kota Bandung
                    </span>
                </div>

                <!-- Hero H1: 40px -> 60px Bricolage Grotesque + Instrument Serif capsule em -->
                <h1
                    data-gsap="hero-title"
                    class="mt-7 text-[40px] font-semibold leading-[1.1] tracking-[-0.02em] text-ink md:text-[60px] md:tracking-[-0.03em]"
                >
                    Cara terpadu satukan
                    <em class="font-landing-display mx-1 inline-block rounded-full border-2 border-ink bg-white px-4 pb-1 not-italic text-primary-600">
                        kolaborasi
                    </em>
                    UMKM &amp; mitra industri
                </h1>

                <p
                    data-gsap="hero-subtitle"
                    class="mx-auto mt-6 max-w-2xl text-lg leading-[1.7] text-ink-secondary md:text-xl"
                >
                    Kelola stok, catat transaksi harian, dan jalin kemitraan strategis bersama industri serta Pemerintah Kota Bandung dalam satu ruang kerja yang rapi.
                </p>

                <!-- Hero CTAs: exact Taskly btn-md (px-8 py-4 rounded-xl text-base font-bold) -->
                <div data-gsap="hero-ctas" class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <Link
                        v-if="canRegister && !isAuthenticated"
                        :href="route('register')"
                        data-testid="hero-register-cta"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary-600 px-8 py-4 text-base font-bold leading-tight text-white transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Mulai gratis sekarang
                    </Link>

                    <Link
                        v-else-if="isAuthenticated"
                        :href="route('dashboard')"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary-600 px-8 py-4 text-base font-bold leading-tight text-white transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Buka Dashboard Saya
                    </Link>

                    <Link
                        :href="directoryUrl"
                        data-testid="hero-directory-cta"
                        class="inline-flex items-center justify-center rounded-xl border border-hairline bg-white px-8 py-4 text-base font-bold leading-tight text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Lihat direktori UMKM
                    </Link>
                </div>
            </div>

            <!-- Hero Embedded Workspace Preview (max-w-[980px], rounded-panel, DM Mono dashed notes) -->
            <div data-gsap="hero-mockup" class="relative mx-auto mt-16 max-w-[980px] md:mt-24">
                <!-- Top-Left & Top-Right DM Mono Annotations -->
                <div data-gsap="hero-callout" class="pointer-events-none absolute -top-11 left-4 hidden items-end gap-2 lg:flex" aria-hidden="true">
                    <span class="font-landing-note rounded-md border border-hairline bg-white px-2.5 py-1 text-xs font-medium uppercase leading-snug tracking-wide text-ink-secondary">
                        PANTAU STOK &amp; PENJUALAN
                    </span>
                    <svg class="h-6 w-8 translate-y-2 text-neutral-400" viewBox="0 0 32 24" fill="none">
                        <path d="M2 4C14 4 24 10 28 21" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 3" stroke-linecap="round" />
                        <circle cx="28" cy="21" r="2.5" fill="currentColor" />
                    </svg>
                </div>

                <div data-gsap="hero-callout" class="pointer-events-none absolute -top-11 right-4 hidden items-end gap-2 lg:flex" aria-hidden="true">
                    <svg class="h-6 w-8 translate-y-2 text-neutral-400" viewBox="0 0 32 24" fill="none">
                        <path d="M30 4C18 4 8 10 4 21" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 3" stroke-linecap="round" />
                        <circle cx="4" cy="21" r="2.5" fill="currentColor" />
                    </svg>
                    <span class="font-landing-note rounded-md border border-hairline bg-white px-2.5 py-1 text-xs font-medium uppercase leading-snug tracking-wide text-ink-secondary">
                        PROPOSAL &amp; PROGRAM TERARAH
                    </span>
                </div>

                <!-- Floating Edge Pill Left Bottom -->
                <div
                    data-gsap="hero-float-left"
                    class="absolute -bottom-5 left-8 z-10 hidden items-center gap-2.5 rounded-full border border-hairline bg-white px-4 py-2 shadow-paas lg:flex"
                    aria-hidden="true"
                >
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-success-light text-xs font-bold text-success-dark">
                        ✓
                    </span>
                    <div class="text-left leading-tight">
                        <p class="text-xs font-semibold text-ink">Profil Terkurasi</p>
                        <p class="text-[11px] text-ink-muted">Verifikasi NIB Pemda</p>
                    </div>
                </div>

                <!-- Floating Edge Pill Right Bottom -->
                <div
                    data-gsap="hero-float-right"
                    class="absolute -bottom-5 right-8 z-10 hidden items-center gap-2.5 rounded-full border border-hairline bg-white px-4 py-2 shadow-paas lg:flex"
                    aria-hidden="true"
                >
                    <span class="h-2.5 w-2.5 rounded-full bg-secondary-500"></span>
                    <div class="text-left leading-tight">
                        <p class="text-xs font-semibold text-ink">Kesepakatan Berjalan</p>
                        <p class="text-[11px] text-ink-muted">Timeline progres aktif</p>
                    </div>
                </div>

                <!-- Embedded Workspace Panel -->
                <div class="rounded-panel border border-hairline bg-white p-4 shadow-paas sm:p-6">
                    <!-- Mini App Topbar -->
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-primary-600 text-xs font-bold text-white">
                                K
                            </span>
                            <span class="font-landing-heading text-sm font-bold text-ink">Koneksa Workspace</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1 rounded-xl bg-canvas p-1" role="tablist" aria-label="Pratinjau ruang kerja per peran">
                            <button
                                v-for="tab in roleTabs"
                                :key="tab.key"
                                type="button"
                                role="tab"
                                :aria-selected="activeRolePreview === tab.key"
                                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                :class="
                                    activeRolePreview === tab.key
                                        ? 'bg-primary-600 text-white'
                                        : 'text-ink-secondary hover:text-ink'
                                "
                                @click="activeRolePreview = tab.key"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <Link
                            :href="programsUrl"
                            class="hidden rounded-xl border border-hairline bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-secondary transition hover:text-ink sm:inline-flex"
                        >
                            Lihat Program Aktif
                        </Link>
                    </div>

                    <!-- Subheader -->
                    <div ref="workspaceBodyRef">
                        <div class="mt-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <p class="font-landing-heading text-base font-bold text-ink sm:text-lg">{{ previewData.greeting }}</p>
                            <p class="text-sm text-ink-secondary">{{ previewData.subtext }}</p>
                        </div>
                        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-3.5 py-1 text-xs font-semibold text-primary-700">
                            <span class="h-2 w-2 rounded-full bg-primary-600"></span>
                            {{ previewData.badgeText }}
                        </span>
                    </div>

                    <!-- Bento Inside Workspace -->
                    <div class="mt-5 grid grid-cols-1 gap-4 rounded-card border border-hairline bg-canvas p-4 sm:p-5 lg:grid-cols-12">
                        <!-- Left Gauge + Focus Card -->
                        <div class="flex flex-col gap-4 lg:col-span-4">
                            <div class="rounded-panel border border-hairline bg-white p-5">
                                <p class="text-sm font-semibold text-ink">{{ previewData.gaugeLabel }}</p>

                                <div class="relative mx-auto mt-3 flex w-44 flex-col items-center">
                                    <svg class="h-24 w-44" viewBox="0 0 180 100" aria-hidden="true">
                                        <path
                                            d="M 18 88 A 72 72 0 0 1 162 88"
                                            fill="none"
                                            stroke="#E2E8F0"
                                            stroke-width="14"
                                            stroke-linecap="round"
                                        />
                                        <path
                                            d="M 18 88 A 72 72 0 0 1 142 36"
                                            fill="none"
                                            stroke="#4F46E5"
                                            stroke-width="14"
                                            stroke-linecap="round"
                                        />
                                        <path
                                            d="M 142 36 A 72 72 0 0 1 159 74"
                                            fill="none"
                                            stroke="#06B6D4"
                                            stroke-width="14"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                    <div class="-mt-11 text-center">
                                        <p class="font-landing-heading text-3xl font-bold leading-none text-ink tabular-nums">
                                            {{ previewData.gaugePercent }}%
                                        </p>
                                        <p class="mt-1 text-xs text-ink-muted">Kesiapan operasional</p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-panel border border-hairline bg-white p-5">
                                <p class="text-xs font-semibold uppercase tracking-wide text-primary-600">
                                    Fokus Prioritas
                                </p>
                                <p class="mt-1 text-sm font-bold text-ink">{{ previewData.focusTitle }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted">{{ previewData.focusMeta }}</p>
                                <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-neutral-100">
                                    <div
                                        class="h-full rounded-full bg-gradient-to-r from-primary-600 to-secondary-500 transition-all duration-300"
                                        :style="{ width: `${previewData.focusProgress}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Thread + Capsule Activity Chart -->
                        <div class="flex flex-col gap-4 lg:col-span-8">
                            <div class="rounded-panel border border-hairline bg-white p-5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-ink">{{ previewData.threadTitle }}</p>
                                    <span class="rounded-full bg-canvas px-3 py-0.5 text-xs font-medium text-ink-secondary">
                                        Terverifikasi Sistem
                                    </span>
                                </div>
                                <div class="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div
                                        v-for="msg in previewData.messages"
                                        :key="msg.sender"
                                        class="rounded-xl p-3.5"
                                        :class="msg.tone"
                                    >
                                        <p class="text-xs font-bold">{{ msg.sender }}</p>
                                        <p class="mt-1 text-xs leading-relaxed opacity-90">{{ msg.text }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-panel border border-hairline bg-white p-5">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-ink">Pertumbuhan Ekosistem Publik</p>
                                        <p class="text-xs text-ink-muted">Aktivitas kolaborasi &amp; transaksi lintas sektor Bandung</p>
                                    </div>
                                    <span class="rounded-full bg-ink px-3 py-1 text-xs font-semibold text-white tabular-nums">
                                        {{ stats.businesses_count }}+ UMKM
                                    </span>
                                </div>

                                <div class="mt-5 flex h-28 items-end justify-between gap-2.5 px-1">
                                    <div
                                        v-for="bar in monthlyBars"
                                        :key="bar.label"
                                        class="flex flex-1 flex-col items-center gap-2"
                                    >
                                        <div class="flex h-20 w-full items-end justify-center">
                                            <div
                                                data-gsap="hero-bar"
                                                class="w-full max-w-[36px] rounded-full transition-all duration-300"
                                                :class="
                                                    bar.peak
                                                        ? 'bg-gradient-to-t from-primary-600 to-secondary-500'
                                                        : 'bg-primary-100 hover:bg-primary-200'
                                                "
                                                :style="{ height: bar.height }"
                                            ></div>
                                        </div>
                                        <span class="text-xs font-medium text-ink-muted">{{ bar.label }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
