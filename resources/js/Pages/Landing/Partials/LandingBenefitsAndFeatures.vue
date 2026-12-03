<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    canRegister: {
        type: Boolean,
        default: true,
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

const ecosystemPillars = [
    'Kuliner Bandung',
    'Fesyen & Tekstil',
    'Kriya & Kerajinan',
    'Ritel Modern',
    'Distributor Regional',
    'Solusi Digital',
    'Pembinaan KUKM',
    'Sentra Produksi',
];

const weekLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

const monthCells = [
    { day: '1', cls: 'text-ink-muted' },
    { day: '2', cls: 'text-ink-muted' },
    { day: '3', cls: 'text-ink-secondary' },
    { day: '4', cls: 'bg-primary-100 text-primary-700 font-semibold' },
    { day: '5', cls: 'text-ink-secondary' },
    { day: '6', cls: 'text-ink-secondary' },
    { day: '7', cls: 'text-ink-muted' },
    { day: '8', cls: 'text-ink-muted' },
    { day: '9', cls: 'bg-secondary-100 text-secondary-700 font-semibold' },
    { day: '10', cls: 'text-ink-secondary' },
    { day: '11', cls: 'text-ink-secondary' },
    { day: '12', cls: 'bg-primary-600 text-white font-bold shadow-xs' },
    { day: '13', cls: 'text-ink-secondary' },
    { day: '14', cls: 'text-ink-muted' },
    { day: '15', cls: 'text-ink-muted' },
    { day: '16', cls: 'text-ink-secondary' },
    { day: '17', cls: 'bg-warning-light text-warning-dark font-semibold' },
    { day: '18', cls: 'text-ink-secondary' },
    { day: '19', cls: 'text-ink-secondary' },
    { day: '20', cls: 'bg-success-light text-success-dark font-semibold' },
    { day: '21', cls: 'text-ink-muted' },
];
</script>

<template>
    <div>
        <!-- Ecosystem Sector Marquee -->
        <section class="border-b border-hairline bg-white py-12" aria-label="Sektor Ekosistem Kota Bandung">
            <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
                <p class="text-center text-sm font-medium text-ink-secondary">
                    Dipakai lintas sektor ekonomi kreatif dan rantai pasok Kota Bandung
                </p>

                <div class="marquee-mask-x mt-6 overflow-hidden">
                    <div class="animate-koneksa-marquee flex w-max items-center">
                        <div
                            v-for="loop in 2"
                            :key="loop"
                            class="flex shrink-0 items-center divide-x divide-hairline"
                        >
                            <span
                                v-for="sector in ecosystemPillars"
                                :key="`${loop}-${sector}`"
                                class="font-landing-heading px-7 py-2 text-base font-semibold tracking-tight text-ink-muted transition hover:text-ink sm:text-lg"
                            >
                                {{ sector }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Benefits Section: 3 Taskly Cream-Style Cards mapped to Canvas -->
        <section id="manfaat" class="bg-white py-20 md:py-28">
            <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
                <div data-gsap="section-header" class="mx-auto max-w-2xl text-center">
                    <span class="relative z-10 -mb-2 inline-block translate-x-6 -rotate-6 whitespace-nowrap rounded-full bg-secondary-100 px-3 py-0.5 text-sm font-medium text-secondary-700">
                        Tiga Pilar Kolaborasi
                    </span>
                    <h2 class="text-[32px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink md:text-[44px] md:tracking-[-0.025em]">
                        Dibangun sesuai cara kerja ekosistem usaha
                    </h2>
                    <p class="mt-4 text-base leading-[1.7] text-ink-secondary">
                        Rencanakan lebih ringan, hubungkan komunikasi langsung di konteks usaha, dan pantau kemajuan secara menyeluruh.
                    </p>
                </div>

                <div data-gsap="stagger-group" class="mt-14 grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <!-- Card 1: Pelaku UMKM -->
                    <article data-gsap="stagger-card" class="flex flex-col justify-between rounded-card border border-hairline bg-canvas p-6 transition hover:border-primary-200 md:p-8">
                        <div>
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-100 text-primary-600">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>

                            <h3 class="mt-6 text-[20px] font-semibold leading-[1.25] tracking-normal text-ink">
                                Pelaku UMKM
                            </h3>
                            <p class="mt-2.5 text-base leading-[1.7] text-ink-secondary">
                                Kendalikan stok barang, catat penjualan kasir, dan tampilkan etalase usaha terverifikasi tanpa perantara.
                            </p>

                            <!-- Tilted Inner Mini Card -->
                            <div class="mt-7 rounded-panel border border-hairline bg-white p-5 transition duration-200 lg:-rotate-1 lg:hover:rotate-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-semibold text-ink">Kopi Arabika Preanger</span>
                                    <span class="rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700">
                                        Kuliner
                                    </span>
                                </div>
                                <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bg-neutral-100">
                                    <div class="h-full w-4/5 rounded-full bg-primary-600"></div>
                                </div>
                                <div class="mt-3 flex items-center justify-between text-xs text-ink-muted">
                                    <span>Kesiapan stok 85%</span>
                                    <span class="font-medium text-success-dark">Stok Aman</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-7 border-t border-hairline pt-4">
                            <Link
                                :href="canRegister ? route('register') : route('login')"
                                class="text-sm font-semibold text-primary-600 hover:text-primary-700"
                            >
                                Daftar sebagai UMKM &rarr;
                            </Link>
                        </div>
                    </article>

                    <!-- Card 2: Mitra Industri -->
                    <article data-gsap="stagger-card" class="flex flex-col justify-between rounded-card border border-hairline bg-canvas p-6 transition hover:border-secondary-200 md:p-8">
                        <div>
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-secondary-100 text-secondary-700">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>

                            <h3 class="mt-6 text-[20px] font-semibold leading-[1.25] tracking-normal text-ink">
                                Mitra Industri
                            </h3>
                            <p class="mt-2.5 text-base leading-[1.7] text-ink-secondary">
                                Kurasi pemasok lokal sesuai kebutuhan pasok, lalu kirim proposal kolaborasi terstandar langsung ke pemilik.
                            </p>

                            <!-- Inner Stat Panel -->
                            <div class="mt-7 rounded-panel border border-hairline bg-white p-5 transition duration-200 lg:rotate-1 lg:hover:rotate-0">
                                <div class="flex items-baseline justify-between">
                                    <span class="text-sm font-medium text-ink-secondary">Kesiapan Kemitraan</span>
                                    <span class="font-landing-heading text-2xl font-bold text-secondary-700 tabular-nums">92%</span>
                                </div>
                                <div class="mt-3.5 grid grid-cols-2 gap-2.5">
                                    <div class="rounded-xl bg-canvas p-3">
                                        <p class="text-sm font-bold text-ink">Terverifikasi</p>
                                        <p class="text-xs text-ink-muted">Legalitas NIB</p>
                                    </div>
                                    <div class="rounded-xl bg-secondary-50 p-3">
                                        <p class="text-sm font-bold text-secondary-700">Terstandar</p>
                                        <p class="text-xs text-secondary-700">Proposal resmi</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-7 border-t border-hairline pt-4">
                            <Link :href="directoryUrl" class="text-sm font-semibold text-secondary-700 hover:text-secondary-600">
                                Jelajahi peluang mitra &rarr;
                            </Link>
                        </div>
                    </article>

                    <!-- Card 3: Pemerintah Daerah -->
                    <article data-gsap="stagger-card" class="flex flex-col justify-between rounded-card border border-hairline bg-canvas p-6 transition hover:border-success/40 md:p-8">
                        <div>
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-success-light text-success-dark">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>

                            <h3 class="mt-6 text-[20px] font-semibold leading-[1.25] tracking-normal text-ink">
                                Pemerintah Daerah
                            </h3>
                            <p class="mt-2.5 text-base leading-[1.7] text-ink-secondary">
                                Verifikasi profil usaha, kelola seleksi kuota program pembinaan, dan pantau kemitraan lintas wilayah.
                            </p>

                            <!-- Stacked Tilted Pills -->
                            <div class="mt-7 space-y-2.5">
                                <div class="flex items-center justify-between rounded-panel border border-hairline bg-white px-4 py-3 lg:-rotate-1">
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-6 w-6 rounded-full bg-primary-100 text-center text-xs font-bold leading-6 text-primary-700">N</span>
                                        <span class="text-sm font-semibold text-ink">Verifikasi NIB</span>
                                    </div>
                                    <span class="rounded-full bg-success-light px-2.5 py-0.5 text-xs font-semibold text-success-dark">Aktif</span>
                                </div>
                                <div class="flex items-center justify-between rounded-panel border border-hairline bg-white px-4 py-3 lg:rotate-1">
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-6 w-6 rounded-full bg-secondary-100 text-center text-xs font-bold leading-6 text-secondary-700">V</span>
                                        <span class="text-sm font-semibold text-ink">Program &amp; VIP</span>
                                    </div>
                                    <span class="rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-semibold text-primary-700">Berkuota</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-7 border-t border-hairline pt-4">
                            <Link :href="programsUrl" class="text-sm font-semibold text-success-dark hover:underline">
                                Lihat program pembinaan &rarr;
                            </Link>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Features Asymmetric Bento Section -->
        <section id="fitur" class="border-y border-hairline bg-canvas/60 py-20 md:py-28">
            <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
                <div data-gsap="section-header" class="mx-auto max-w-2xl text-center">
                    <span class="relative z-10 -mb-2 inline-block translate-x-6 -rotate-6 whitespace-nowrap rounded-full bg-success-light px-3 py-0.5 text-sm font-medium text-success-dark">
                        Fitur Utama
                    </span>
                    <h2 class="text-[32px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink md:text-[44px] md:tracking-[-0.025em]">
                        Rencanakan, sepakati, dan pantau dalam satu papan
                    </h2>
                    <p class="mt-4 text-base leading-[1.7] text-ink-secondary">
                        Kendalikan operasional stok harian hingga timeline realisasi kesepakatan kemitraan secara transparan.
                    </p>
                </div>

                <!-- Row 1: 2-Col Bento -->
                <div data-gsap="stagger-group" class="mt-14 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Left Indigo Card -->
                    <article data-gsap="stagger-card" class="flex flex-col justify-between rounded-card bg-primary-600 p-6 text-white md:p-8">
                        <div>
                            <span class="inline-block rounded-full bg-white px-3 py-0.5 text-sm font-medium text-primary-700">
                                Progres tiap kemitraan
                            </span>
                            <h3 class="mt-5 text-[26px] font-semibold leading-[1.25] tracking-[-0.02em] text-white md:text-[32px]">
                                Kesepakatan &amp; catatan realisasi terpusat
                            </h3>
                            <p class="mt-3 text-base leading-[1.7] text-primary-100">
                                Proposal masuk, kesepakatan tertulis, hingga laporan progres berkala tercatat rapi dengan persetujuan dua pihak.
                            </p>
                        </div>

                        <div class="mt-8 rounded-panel bg-white p-5 text-ink">
                            <div class="flex items-center justify-between border-b border-hairline pb-3.5">
                                <div class="flex -space-x-2" aria-hidden="true">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-primary-600 text-xs font-bold text-white ring-2 ring-white">UK</span>
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-secondary-600 text-xs font-bold text-white ring-2 ring-white">MT</span>
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-success text-xs font-bold text-white ring-2 ring-white">PD</span>
                                </div>
                                <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700">
                                    Status: Berjalan
                                </span>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div class="rounded-xl bg-canvas p-3.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-semibold text-ink">Mitra Ritel Bandung</span>
                                        <span class="font-landing-note text-ink-muted">10:24</span>
                                    </div>
                                    <p class="mt-1 text-sm text-ink-secondary">Kesepakatan suplai 3 bulan disetujui bersama.</p>
                                </div>
                                <div class="rounded-xl bg-secondary-50 p-3.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-semibold text-secondary-700">Update UMKM</span>
                                        <span class="font-landing-note text-secondary-700">10:27</span>
                                    </div>
                                    <p class="mt-1 text-sm text-secondary-700">Batch produksi #1 telah dikirim tepat waktu.</p>
                                </div>
                            </div>
                        </div>
                    </article>

                    <!-- Right Warm Amber Card (Taskly sun equivalent in Koneksa palette) -->
                    <article data-gsap="stagger-card" class="flex flex-col justify-between rounded-card border border-warning/25 bg-warning-light p-6 text-ink md:p-8">
                        <div>
                            <span class="inline-block rounded-full bg-white px-3 py-0.5 text-sm font-medium text-ink">
                                Kesehatan operasional
                            </span>
                            <h3 class="mt-5 text-[26px] font-semibold leading-[1.25] tracking-[-0.02em] text-ink md:text-[32px]">
                                Kesiapan stok &amp; laporan instan
                            </h3>
                            <p class="mt-3 text-base leading-[1.7] text-ink-secondary">
                                Penjualan kasir otomatis mengurangi stok, memicu peringatan stok menipis lebih awal, dan siap diekspor CSV.
                            </p>
                        </div>

                        <div class="mt-8 rounded-panel border border-warning/20 bg-white p-5">
                            <div class="relative mx-auto flex w-52 flex-col items-center">
                                <svg class="h-28 w-52" viewBox="0 0 200 112" aria-hidden="true">
                                    <path
                                        d="M 20 98 A 80 80 0 0 1 180 98"
                                        fill="none"
                                        stroke="#E2E8F0"
                                        stroke-width="16"
                                        stroke-linecap="round"
                                    />
                                    <path
                                        d="M 20 98 A 80 80 0 0 1 154 36"
                                        fill="none"
                                        stroke="#4F46E5"
                                        stroke-width="16"
                                        stroke-linecap="round"
                                    />
                                    <path
                                        d="M 154 36 A 80 80 0 0 1 174 72"
                                        fill="none"
                                        stroke="#F59E0B"
                                        stroke-width="16"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <div class="-mt-12 text-center">
                                    <p class="font-landing-heading text-3xl font-bold leading-none text-ink tabular-nums">78%</p>
                                    <p class="mt-1 text-xs font-medium text-ink-muted">Produk terkendali</p>
                                </div>
                            </div>

                            <div class="mt-5 grid grid-cols-3 gap-2.5 text-center">
                                <div class="rounded-xl bg-canvas p-3">
                                    <p class="font-landing-heading text-lg font-bold text-ink">14</p>
                                    <p class="text-xs text-ink-muted">Stok Aman</p>
                                </div>
                                <div class="rounded-xl bg-primary-50 p-3">
                                    <p class="font-landing-heading text-lg font-bold text-primary-700">26</p>
                                    <p class="text-xs text-primary-700">Transaksi</p>
                                </div>
                                <div class="rounded-xl bg-warning-light p-3">
                                    <p class="font-landing-heading text-lg font-bold text-warning-dark">3</p>
                                    <p class="text-xs text-warning-dark">Restock</p>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Row 2: Full-Width Secondary Cyan Split Card -->
                <article data-gsap="reveal-block" class="mt-6 grid grid-cols-1 items-center gap-8 rounded-card border border-secondary-200 bg-secondary-100/75 p-6 md:p-10 lg:grid-cols-12">
                    <div class="lg:col-span-5">
                        <span class="inline-block rounded-full bg-white px-3 py-0.5 text-sm font-medium text-secondary-700">
                            Agenda &amp; Undangan VIP
                        </span>
                        <h3 class="mt-5 text-[26px] font-semibold leading-[1.25] tracking-[-0.02em] text-ink md:text-[32px]">
                            Jadwal pembinaan dalam satu kalender
                        </h3>
                        <p class="mt-3 text-base leading-[1.7] text-ink-secondary">
                            Daftar program pelatihan berkuota, respons undangan VIP Pemerintah Kota Bandung, dan pantau hasil seleksi tanpa ribet.
                        </p>

                        <div class="mt-7">
                            <Link
                                :href="programsUrl"
                                class="inline-flex items-center justify-center rounded-xl bg-ink px-6 py-3 text-base font-bold leading-tight text-white transition hover:bg-ink-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            >
                                Lihat katalog program &rarr;
                            </Link>
                        </div>
                    </div>

                    <div class="relative lg:col-span-7">
                        <div class="rounded-panel border border-hairline bg-white p-5 shadow-paas sm:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-hairline pb-3">
                                <p class="font-landing-heading text-sm font-bold text-ink">Kalender Program Pembinaan</p>
                                <span class="font-landing-note rounded bg-canvas px-2 py-0.5 text-xs font-medium uppercase tracking-wide text-secondary-700">
                                    SELEKSI BERBASIS KUOTA
                                </span>
                            </div>

                            <!-- 7-col Full Grid Header -->
                            <div class="mt-4 grid grid-cols-7 gap-1 text-center text-xs font-medium text-ink-muted">
                                <span v-for="w in weekLabels" :key="w" class="py-1">{{ w }}</span>
                            </div>

                            <!-- 3-Week Calendar Matrix -->
                            <div class="mt-1 grid grid-cols-7 gap-1.5 text-center text-sm">
                                <span
                                    v-for="cell in monthCells"
                                    :key="cell.day"
                                    class="flex h-9 items-center justify-center rounded-full tabular-nums"
                                    :class="cell.cls"
                                >
                                    {{ cell.day }}
                                </span>
                            </div>

                            <!-- Overlapping Event Detail Bar -->
                            <div class="mt-4 flex flex-col justify-between gap-3 rounded-xl border border-hairline bg-canvas p-4 sm:flex-row sm:items-center">
                                <div>
                                    <p class="text-xs font-semibold text-primary-600">
                                        Undangan VIP · Dinas KUKM Bandung
                                    </p>
                                    <p class="mt-0.5 text-sm font-bold text-ink">Kurasi UMKM Siap Ritel Modern</p>
                                    <p class="text-xs text-ink-secondary">Kamis · Kuota 30 Peserta Terbuka</p>
                                </div>
                                <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-success-light px-3 py-1 text-xs font-semibold text-success-dark">
                                    Terbuka
                                </span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </div>
</template>
