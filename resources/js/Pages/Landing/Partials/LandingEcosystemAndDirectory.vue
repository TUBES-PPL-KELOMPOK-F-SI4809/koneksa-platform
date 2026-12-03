<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            businesses_count: 0,
            categories_count: 0,
        }),
    },
    featuredBusinesses: {
        type: Array,
        default: () => [],
    },
    directoryUrl: {
        type: String,
        required: true,
    },
    getBusinessDetailUrl: {
        type: Function,
        required: true,
    },
});

const moduleTilesLeft = [
    {
        key: 'kasir',
        label: 'Kasir Penjualan',
        note: 'Pencatatan transaksi harian otomatis mengurangi stok SKU.',
        tone: 'bg-primary-50 text-primary-600',
        path: 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z',
    },
    {
        key: 'stok',
        label: 'Peringatan Stok',
        note: 'Deteksi dini stok menipis dan riwayat restock usaha.',
        tone: 'bg-warning-light text-warning-dark',
        path: 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
    },
    {
        key: 'etalase',
        label: 'Etalase Publik',
        note: 'Kontrol informasi usaha yang tampil di direktori publik.',
        tone: 'bg-secondary-50 text-secondary-700',
        path: 'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z',
    },
    {
        key: 'proposal',
        label: 'Proposal Bisnis',
        note: 'Ajukan dan respons tawaran kerja sama secara terstandar.',
        tone: 'bg-primary-50 text-primary-600',
        path: 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
    },
    {
        key: 'kesepakatan',
        label: 'Kesepakatan',
        note: 'Dokumentasi ruang lingkup dan persetujuan antar pihak.',
        tone: 'bg-success-light text-success-dark',
        path: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    },
    {
        key: 'progres',
        label: 'Progres Kemitraan',
        note: 'Timeline pencapaian realisasi selama masa kolaborasi.',
        tone: 'bg-secondary-50 text-secondary-700',
        path: 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
    },
];

const moduleTilesRight = [
    {
        key: 'solusi',
        label: 'Solusi Digital',
        note: 'Katalog perangkat lunak dan layanan mitra untuk UMKM.',
        tone: 'bg-secondary-50 text-secondary-700',
        path: 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25',
    },
    {
        key: 'program',
        label: 'Program Pemda',
        note: 'Pelatihan, inkubasi, dan kurasi usaha berkuota.',
        tone: 'bg-primary-50 text-primary-600',
        path: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
    },
    {
        key: 'vip',
        label: 'Undangan VIP',
        note: 'Respons undangan prioritas program pembinaan daerah.',
        tone: 'bg-warning-light text-warning-dark',
        path: 'M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z',
    },
    {
        key: 'verifikasi',
        label: 'Verifikasi NIB',
        note: 'Pemeriksaan administratif profil UMKM oleh Pemda.',
        tone: 'bg-success-light text-success-dark',
        path: 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
    },
    {
        key: 'mediasi',
        label: 'Fasilitasi Mediasi',
        note: 'Saluran pendampingan bila ada kendala kemitraan.',
        tone: 'bg-secondary-50 text-secondary-700',
        path: 'M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155',
    },
    {
        key: 'audit',
        label: 'Audit Aktivitas',
        note: 'Jejak perubahan penting yang tercatat transparan.',
        tone: 'bg-primary-50 text-primary-600',
        path: 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    },
];

const selectedModule = ref(moduleTilesLeft[0]);

const showcaseTones = [
    'border-primary-100 bg-primary-50/70',
    'border-secondary-100 bg-secondary-50/70',
    'border-success/20 bg-success-light/70',
];

const totalPublishedLabel = computed(() => `${props.stats.businesses_count ?? 0}+`);
</script>

<template>
    <div>
        <!-- Hub-and-Spoke Ecosystem Section (Taskly staggered tiles + dashed wires + glowing hub) -->
        <section id="integrasi" class="bg-white py-20 md:py-28">
            <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
                <div data-gsap="section-header" class="mx-auto max-w-2xl text-center">
                    <span class="relative z-10 -mb-2 inline-block translate-x-6 -rotate-6 whitespace-nowrap rounded-full bg-secondary-100 px-3 py-0.5 text-sm font-medium text-secondary-700">
                        Ekosistem Terpadu
                    </span>
                    <h2 class="text-[32px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink md:text-[44px] md:tracking-[-0.025em]">
                        Seluruh modul bisnis saling terhubung
                    </h2>
                    <p class="mt-4 text-base leading-[1.7] text-ink-secondary">
                        Dari kasir harian UMKM, proposal Mitra Industri, hingga seleksi pembinaan Pemda terintegrasi dalam satu alur.
                    </p>
                    <div class="mt-7">
                        <Link
                            :href="directoryUrl"
                            class="inline-flex items-center rounded-xl border border-hairline bg-canvas px-6 py-3 text-base font-bold leading-tight text-ink transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        >
                            Jelajahi Direktori UMKM
                        </Link>
                    </div>
                </div>

                <!-- Staggered 12-Tile Hub & Spoke Diagram -->
                <div data-gsap="hub-diagram" class="mt-14 flex flex-col items-center justify-center gap-8 lg:flex-row lg:gap-0">
                    <!-- Left 6 staggered tiles -->
                    <div class="grid grid-cols-3 gap-3.5 sm:grid-cols-6 lg:grid-cols-2 lg:gap-4">
                        <button
                            v-for="(tile, index) in moduleTilesLeft"
                            :key="tile.key"
                            type="button"
                            data-gsap="hub-tile"
                            :title="tile.label"
                            :aria-label="tile.label"
                            class="group flex h-16 w-16 items-center justify-center rounded-2xl border bg-white transition duration-150 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            :class="[
                                selectedModule.key === tile.key
                                    ? 'border-primary-600 shadow-paas ring-2 ring-primary-200'
                                    : 'border-hairline hover:border-neutral-300',
                                index % 2 === 1 ? 'lg:ml-6' : '',
                            ]"
                            @click="selectedModule = tile"
                            @mouseenter="selectedModule = tile"
                        >
                            <span
                                class="flex h-11 w-11 items-center justify-center rounded-xl transition"
                                :class="tile.tone"
                            >
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="tile.path" />
                                </svg>
                            </span>
                        </button>
                    </div>

                    <!-- Dashed Wires Left -->
                    <div class="hidden w-20 items-center lg:flex" aria-hidden="true">
                        <div class="h-px w-full border-t-2 border-dashed border-neutral-300"></div>
                    </div>

                    <!-- Center Glowing KONEKSA Hub -->
                    <div class="relative flex flex-col items-center">
                        <div
                            data-gsap="hub-center"
                            class="flex h-24 w-24 items-center justify-center rounded-3xl bg-primary-600 text-white shadow-paas ring-8 ring-primary-50"
                        >
                            <KoneksaLogo :inverted="true" :show-wordmark="false" />
                        </div>
                    </div>

                    <!-- Dashed Wires Right -->
                    <div class="hidden w-20 items-center lg:flex" aria-hidden="true">
                        <div class="h-px w-full border-t-2 border-dashed border-neutral-300"></div>
                    </div>

                    <!-- Right 6 staggered tiles -->
                    <div class="grid grid-cols-3 gap-3.5 sm:grid-cols-6 lg:grid-cols-2 lg:gap-4">
                        <button
                            v-for="(tile, index) in moduleTilesRight"
                            :key="tile.key"
                            type="button"
                            data-gsap="hub-tile"
                            :title="tile.label"
                            :aria-label="tile.label"
                            class="group flex h-16 w-16 items-center justify-center rounded-2xl border bg-white transition duration-150 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            :class="[
                                selectedModule.key === tile.key
                                    ? 'border-secondary-600 shadow-paas ring-2 ring-secondary-200'
                                    : 'border-hairline hover:border-neutral-300',
                                index % 2 === 0 ? 'lg:mr-6' : '',
                            ]"
                            @click="selectedModule = tile"
                            @mouseenter="selectedModule = tile"
                        >
                            <span
                                class="flex h-11 w-11 items-center justify-center rounded-xl transition"
                                :class="tile.tone"
                            >
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="tile.path" />
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Interactive Module Description Pill -->
                <div class="mx-auto mt-10 max-w-xl rounded-panel border border-hairline bg-canvas px-6 py-4 text-center">
                    <p class="font-landing-heading text-base font-semibold text-ink">{{ selectedModule.label }}</p>
                    <p class="mt-0.5 text-sm text-ink-secondary">{{ selectedModule.note }}</p>
                </div>
            </div>
        </section>

        <!-- Workspace Overview Split Section -->
        <section class="bg-white pb-20 md:pb-28">
            <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
                <div data-gsap="section-header" class="mx-auto mb-14 max-w-2xl text-center">
                    <span class="relative z-10 -mb-2 inline-block translate-x-6 -rotate-6 whitespace-nowrap rounded-full bg-warning-light px-3 py-0.5 text-sm font-medium text-warning-dark">
                        Ringkasan Ekosistem
                    </span>
                    <h2 class="text-[32px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink md:text-[44px] md:tracking-[-0.025em]">
                        Data publik terukur, privasi terjaga
                    </h2>
                    <p class="mt-4 text-base leading-[1.7] text-ink-secondary">
                        Segala informasi yang Anda butuhkan untuk menjalin kolaborasi dalam satu layar yang tenang.
                    </p>
                </div>

                <div data-gsap="reveal-block" class="overflow-hidden rounded-card border border-hairline bg-neutral-100 bg-grid-koneksa">
                    <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
                        <!-- Left Summary Column -->
                        <div class="p-6 sm:p-10 lg:col-span-5 lg:p-12">
                            <span class="inline-flex items-center gap-2 rounded-full border border-hairline bg-white px-3 py-1 text-xs font-medium text-ink">
                                <span class="h-2 w-2 rounded-full bg-success"></span>
                                Kontrol Privasi NFR-04
                            </span>

                            <h3 class="mt-5 text-[26px] font-semibold leading-[1.25] tracking-[-0.02em] text-ink md:text-[32px]">
                                Seluruh perkembangan dalam satu tempat
                            </h3>
                            <p class="mt-3 text-base leading-[1.7] text-ink-secondary">
                                Pemilik UMKM memegang kendali penuh atas etalase publik sambil menjaga laporan keuangan tetap privat.
                            </p>

                            <div class="mt-6 grid grid-cols-2 gap-3">
                                <div class="rounded-2xl border border-hairline bg-white p-4">
                                    <p class="text-sm font-semibold text-ink">Profil Terkurasi</p>
                                    <p class="mt-1 text-xs text-ink-secondary">Identitas &amp; lokasi kecamatan.</p>
                                </div>
                                <div class="rounded-2xl border border-hairline bg-white p-4">
                                    <p class="text-sm font-semibold text-ink">Kebutuhan Mitra</p>
                                    <p class="mt-1 text-xs text-ink-secondary">Terbuka saat siap bermitra.</p>
                                </div>
                            </div>

                            <!-- Dark Oversized KPI Banner -->
                            <div class="mt-6 rounded-2xl bg-ink p-6 text-white">
                                <div class="flex items-baseline gap-2.5">
                                    <p
                                        data-gsap="kpi-counter"
                                        :data-target="stats.businesses_count ?? 0"
                                        class="font-landing-heading text-5xl font-bold leading-none text-secondary-500 tabular-nums"
                                    >
                                        {{ totalPublishedLabel }}
                                    </p>
                                    <span class="text-sm font-semibold text-neutral-300">UMKM Terpublikasi</span>
                                </div>
                                <p class="mt-2.5 text-sm leading-relaxed text-neutral-400">
                                    Menjangkau <strong class="text-white tabular-nums">{{ stats.categories_count }}</strong> sektor usaha aktif di seluruh Kota Bandung.
                                </p>
                            </div>
                        </div>

                        <!-- Right Bleed UI Snapshot -->
                        <div class="px-4 pb-6 lg:col-span-7 lg:px-0 lg:pb-0 lg:pt-12">
                            <div class="rounded-panel border border-hairline bg-white p-6 shadow-paas lg:rounded-r-none lg:rounded-bl-none lg:border-r-0">
                                <div class="flex items-center justify-between border-b border-hairline pb-4">
                                    <p class="font-landing-heading text-base font-bold text-ink">Pratinjau Kesiapan Direktori Publik</p>
                                    <span class="font-landing-note rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700">
                                        PUBLIK AMAN
                                    </span>
                                </div>
                                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div class="rounded-2xl border border-hairline bg-canvas p-4">
                                        <p class="text-xs font-medium text-ink-secondary">Sektor Terdaftar</p>
                                        <p class="font-landing-heading mt-1 text-3xl font-bold text-ink tabular-nums">{{ stats.categories_count }}</p>
                                        <p class="mt-1 text-xs text-ink-muted">Kuliner, Fesyen, Kriya, Jasa</p>
                                    </div>
                                    <div class="rounded-2xl border border-hairline bg-canvas p-4">
                                        <p class="text-xs font-medium text-ink-secondary">Status Akun Publik</p>
                                        <p class="font-landing-heading mt-1 text-3xl font-bold text-primary-600 tabular-nums">{{ totalPublishedLabel }}</p>
                                        <p class="mt-1 text-xs text-ink-muted">Siap dilihat Mitra Industri</p>
                                    </div>
                                </div>
                                <div class="mt-4 rounded-2xl border border-hairline bg-canvas p-4">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-semibold text-ink">Data Privat Tetap Terkunci</span>
                                        <span class="font-landing-note text-xs font-medium text-success-dark">TERLINDUNGI</span>
                                    </div>
                                    <p class="mt-1.5 text-sm leading-relaxed text-ink-secondary">
                                        Nilai omzet, daftar transaksi kasir, dan draft usaha hanya dapat diakses pemilik akun terotorisasi.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Featured Published UMKM Directory Showcase -->
        <section id="direktori" class="border-t border-hairline bg-white py-20 md:py-28">
            <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
                <div data-gsap="section-header" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <span class="relative z-10 -mb-2 inline-block translate-x-4 -rotate-6 whitespace-nowrap rounded-full bg-secondary-100 px-3 py-0.5 text-sm font-medium text-secondary-700">
                            Pratinjau Direktori
                        </span>
                        <h2 class="text-[32px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink md:text-[44px] md:tracking-[-0.025em]">
                            UMKM yang bermitra bersama kami
                        </h2>
                        <p class="mt-3 text-base leading-[1.7] text-ink-secondary">
                            Cuplikan pelaku UMKM Kota Bandung yang telah mempublikasikan profil dan kebutuhan usahanya.
                        </p>
                    </div>

                    <Link
                        :href="directoryUrl"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-hairline bg-canvas px-5 py-3 text-sm font-bold text-primary-600 transition hover:bg-primary-50"
                    >
                        <span>Lihat seluruh direktori</span>
                        <span aria-hidden="true">&rarr;</span>
                    </Link>
                </div>

                <div
                    v-if="featuredBusinesses && featuredBusinesses.length > 0"
                    data-gsap="stagger-group"
                    class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
                >
                    <article
                        v-for="(business, idx) in featuredBusinesses"
                        :key="business.id"
                        data-gsap="stagger-card"
                        class="flex flex-col justify-between rounded-panel border p-6 transition hover:shadow-paas"
                        :class="showcaseTones[idx % showcaseTones.length]"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-landing-heading flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-lg font-bold text-primary-700">
                                    {{ business.name?.charAt(0)?.toUpperCase() ?? 'U' }}
                                </div>
                                <div class="flex flex-col items-end gap-1.5">
                                    <span class="rounded-full bg-white px-3 py-0.5 text-xs font-medium text-ink">
                                        {{ business.category_name }}
                                    </span>
                                    <span
                                        v-if="business.is_verified"
                                        class="inline-flex items-center gap-1 rounded-full bg-success-light px-3 py-0.5 text-xs font-semibold text-success-dark"
                                    >
                                        Terverifikasi
                                    </span>
                                </div>
                            </div>

                            <h3 class="mt-5 line-clamp-1 text-[20px] font-semibold leading-[1.25] text-ink">
                                {{ business.name }}
                            </h3>
                            <p class="mt-1 text-sm font-medium text-ink-muted">
                                {{ business.district ? `Kec. ${business.district}` : 'Kota Bandung' }}
                            </p>
                            <p class="mt-3 line-clamp-3 text-base leading-[1.7] text-ink-secondary">
                                {{ business.description || 'Pelaku UMKM binaan Kota Bandung yang siap menjalin kolaborasi.' }}
                            </p>
                        </div>

                        <div class="mt-6 flex items-center justify-between border-t border-black/10 pt-4">
                            <span class="text-xs font-medium text-ink-secondary">Siap Kolaborasi</span>
                            <Link
                                :href="getBusinessDetailUrl(business.id)"
                                class="text-sm font-semibold text-primary-700 hover:underline"
                            >
                                Detail profil &rarr;
                            </Link>
                        </div>
                    </article>
                </div>

                <div
                    v-else
                    class="mt-12 rounded-card border border-dashed border-hairline bg-canvas p-10 text-center text-base text-ink-secondary"
                >
                    Belum ada data UMKM terpublikasi. Pelaku UMKM dapat mempublikasikan profil usahanya melalui panel kendali.
                </div>
            </div>
        </section>
    </div>
</template>
