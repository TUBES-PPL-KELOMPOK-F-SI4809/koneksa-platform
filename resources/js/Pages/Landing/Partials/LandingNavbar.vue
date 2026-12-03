<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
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
    isAuthenticated: {
        type: Boolean,
        default: false,
    },
    userName: {
        type: String,
        default: '',
    },
});

const page = usePage();
const evaluatorEnabled = computed(() => Boolean(page.props.evaluator?.enabled));

const showAnnouncement = ref(true);
const mobileNavOpen = ref(false);
const ecosystemMenuOpen = ref(false);
const quickJumpOpen = ref(false);
const quickQuery = ref('');

const quickTargets = computed(() => [
    {
        label: 'Direktori UMKM Kota Bandung',
        description: 'Telusuri profil pelaku UMKM terkurasi & terverifikasi.',
        href: props.directoryUrl,
        isRoute: true,
        tag: 'Halaman',
    },
    {
        label: 'Program Pembinaan Pemerintah',
        description: 'Lihat daftar program pelatihan, kuota, dan pendaftaran aktif.',
        href: props.programsUrl,
        isRoute: true,
        tag: 'Halaman',
    },
    {
        label: 'Manfaat 3 Pilar Kolaborasi',
        description: 'Peran UMKM, Mitra Industri, dan Pemerintah Daerah.',
        href: '#manfaat',
        isRoute: false,
        tag: 'Bagian',
    },
    {
        label: 'Fitur Operasional & Kemitraan',
        description: 'Kasir stok, proposal bisnis, hingga agenda program.',
        href: '#fitur',
        isRoute: false,
        tag: 'Bagian',
    },
    {
        label: 'Peta Ekosistem Terpadu',
        description: 'Hubungan antar modul dalam satu ruang kerja KONEKSA.',
        href: '#integrasi',
        isRoute: false,
        tag: 'Bagian',
    },
    {
        label: 'Pertanyaan Umum (FAQ)',
        description: 'Jawaban cepat seputar pendaftaran, privasi data, dan alur.',
        href: '#faq',
        isRoute: false,
        tag: 'Bagian',
    },
]);

const filteredTargets = computed(() => {
    const q = quickQuery.value.trim().toLowerCase();
    if (!q) {
        return quickTargets.value;
    }

    return quickTargets.value.filter(
        (item) =>
            item.label.toLowerCase().includes(q) ||
            item.description.toLowerCase().includes(q),
    );
});

function navigateTarget(item) {
    quickJumpOpen.value = false;
    quickQuery.value = '';
    if (item.isRoute) {
        router.visit(item.href);
        return;
    }

    const el = document.querySelector(item.href);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth' });
    }
}

function handleKeydown(event) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        quickJumpOpen.value = !quickJumpOpen.value;
        ecosystemMenuOpen.value = false;
        return;
    }

    if (event.key === 'Escape') {
        mobileNavOpen.value = false;
        ecosystemMenuOpen.value = false;
        quickJumpOpen.value = false;
    }
}

onMounted(() => document.addEventListener('keydown', handleKeydown));
onUnmounted(() => document.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <!-- Top Announcement Strip -->
    <div
        v-if="showAnnouncement"
        class="border-b border-neutral-800 bg-ink-deep px-4 py-2.5 text-sm text-white"
    >
        <div class="mx-auto flex max-w-[1200px] items-center justify-between gap-3">
            <div class="flex flex-1 flex-wrap items-center justify-center gap-2.5 text-center">
                <span class="inline-flex items-center rounded-full bg-primary-600 px-2.5 py-0.5 text-xs font-semibold text-white">
                    Baru
                </span>
                <span class="text-neutral-200">
                    Direktori UMKM &amp; pendaftaran program pembinaan Kota Bandung aktif.
                </span>
                <Link
                    :href="programsUrl"
                    class="font-medium text-secondary-500 underline decoration-secondary-500/70 underline-offset-4 transition hover:text-secondary-200"
                >
                    Lihat program aktif &rarr;
                </Link>
            </div>

            <button
                type="button"
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-neutral-400 transition hover:bg-neutral-800 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                aria-label="Tutup pengumuman"
                @click="showAnnouncement = false"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Sticky Floating Pill Navbar (Taskly geometry: 1200px max, rounded-card, 72px/88px) -->
    <header
        class="z-40 px-4 pt-4 sm:px-6 lg:px-8"
        :class="[
            evaluatorEnabled ? 'relative md:sticky md:top-12' : 'sticky top-3',
            '-mb-20 md:-mb-24',
        ]"
    >
        <div class="relative mx-auto flex h-[72px] max-w-[1200px] items-center justify-between gap-4 rounded-card border border-hairline bg-white px-4 sm:px-6 md:h-[88px]">
            <Link
                href="/"
                class="inline-flex items-center rounded-xl transition-transform duration-200 hover:-rotate-6 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            >
                <KoneksaLogo />
            </Link>

            <!-- Center Desktop Nav (16px font-medium matching reference) -->
            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi Utama">
                <div
                    class="relative"
                    @mouseenter="ecosystemMenuOpen = true"
                    @mouseleave="ecosystemMenuOpen = false"
                >
                    <button
                        type="button"
                        :aria-expanded="ecosystemMenuOpen"
                        class="inline-flex items-center gap-1 rounded-xl px-3.5 py-2 text-base font-medium text-ink-secondary transition hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        @click="ecosystemMenuOpen = !ecosystemMenuOpen"
                    >
                        <span>Ekosistem</span>
                        <svg
                            class="h-4 w-4 transition-transform duration-150"
                            :class="{ 'rotate-180': ecosystemMenuOpen }"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- Mega-Popover Menu -->
                    <div
                        v-if="ecosystemMenuOpen"
                        class="absolute left-0 top-full z-50 mt-2 w-80 rounded-card border border-hairline bg-white p-2.5 shadow-paas"
                    >
                        <a
                            href="#manfaat"
                            class="flex items-start gap-3 rounded-xl p-3 transition hover:bg-canvas"
                            @click="ecosystemMenuOpen = false"
                        >
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-ink">Manfaat 3 Peran</p>
                                <p class="mt-0.5 text-xs text-ink-secondary">Alur kerja UMKM, Mitra Industri, dan Pemda.</p>
                            </div>
                        </a>
                        <a
                            href="#fitur"
                            class="flex items-start gap-3 rounded-xl p-3 transition hover:bg-canvas"
                            @click="ecosystemMenuOpen = false"
                        >
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-secondary-50 text-secondary-600">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-ink">Fitur &amp; Agenda Program</p>
                                <p class="mt-0.5 text-xs text-ink-secondary">Stok, proposal resmi, dan jadwal pembinaan.</p>
                            </div>
                        </a>
                        <a
                            href="#integrasi"
                            class="flex items-start gap-3 rounded-xl p-3 transition hover:bg-canvas"
                            @click="ecosystemMenuOpen = false"
                        >
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-success-light text-success-dark">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-ink">Peta Modul Terpadu</p>
                                <p class="mt-0.5 text-xs text-ink-secondary">Keterhubungan 12 kapabilitas platform.</p>
                            </div>
                        </a>
                    </div>
                </div>

                <a
                    href="#tentang"
                    class="inline-flex items-center rounded-xl px-3.5 py-2 text-base font-medium text-ink-secondary transition hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Tentang
                </a>

                <Link
                    :href="directoryUrl"
                    class="inline-flex items-center rounded-xl px-3.5 py-2 text-base font-medium text-primary-600 transition hover:bg-primary-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Direktori
                </Link>

                <Link
                    :href="programsUrl"
                    class="inline-flex items-center rounded-xl px-3.5 py-2 text-base font-medium text-ink-secondary transition hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Program
                </Link>

                <a
                    href="#faq"
                    class="inline-flex items-center rounded-xl px-3.5 py-2 text-base font-medium text-ink-secondary transition hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    FAQ
                </a>
            </nav>

            <!-- Right Utilities & CTAs -->
            <div class="hidden items-center gap-3 md:flex">
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-xl border border-hairline bg-canvas px-3.5 text-sm font-medium text-ink-secondary transition hover:border-neutral-300 hover:bg-white hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    aria-label="Buka pencarian cepat (Ctrl+K)"
                    @click="quickJumpOpen = true"
                >
                    <svg class="h-4 w-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.1 5.1a7.5 7.5 0 0011.55 11.55z" />
                    </svg>
                    <kbd class="font-landing-note hidden rounded border border-hairline bg-white px-1.5 py-0.5 text-[11px] text-ink-muted xl:inline-block">
                        Ctrl K
                    </kbd>
                </button>

                <template v-if="isAuthenticated">
                    <Link
                        :href="route('dashboard')"
                        class="inline-flex items-center rounded-xl bg-ink px-6 py-3 text-base font-bold leading-tight text-white transition hover:bg-ink-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Dashboard ({{ userName }})
                    </Link>
                </template>
                <template v-else>
                    <Link
                        v-if="canLogin"
                        :href="route('login')"
                        class="inline-flex items-center rounded-xl px-3.5 py-2 text-base font-medium text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Masuk
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="inline-flex items-center rounded-xl bg-ink px-6 py-3 text-base font-bold leading-tight text-white transition hover:bg-ink-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Daftar Gratis
                    </Link>
                </template>
            </div>

            <!-- Mobile Action Buttons -->
            <div class="flex items-center gap-2 md:hidden">
                <button
                    type="button"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-hairline bg-canvas text-ink-secondary transition hover:bg-white hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    aria-label="Cari halaman atau fitur"
                    @click="quickJumpOpen = true"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.1 5.1a7.5 7.5 0 0011.55 11.55z" />
                    </svg>
                </button>

                <button
                    type="button"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-hairline bg-white text-ink-secondary transition hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    :aria-expanded="mobileNavOpen"
                    aria-label="Buka menu navigasi"
                    @click="mobileNavOpen = !mobileNavOpen"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path v-if="!mobileNavOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        <path v-else stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Teleported Modals above EvaluatorHeaderBar (z-60) -->
    <Teleport to="body">
        <div
            v-if="mobileNavOpen"
            class="landing-root fixed inset-0 z-[60] flex flex-col bg-white md:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Menu Navigasi Mobile"
        >
            <div class="flex h-[72px] items-center justify-between border-b border-hairline px-4">
                <KoneksaLogo />
                <button
                    type="button"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-hairline text-ink-secondary hover:bg-canvas hover:text-ink"
                    aria-label="Tutup menu navigasi"
                    @click="mobileNavOpen = false"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex flex-1 flex-col gap-1.5 overflow-y-auto p-4 text-base font-medium" aria-label="Navigasi Mobile">
                <a href="#tentang" class="rounded-xl px-4 py-3 text-ink hover:bg-canvas" @click="mobileNavOpen = false">
                    Tentang KONEKSA
                </a>
                <a href="#manfaat" class="rounded-xl px-4 py-3 text-ink hover:bg-canvas" @click="mobileNavOpen = false">
                    Manfaat 3 Peran
                </a>
                <a href="#fitur" class="rounded-xl px-4 py-3 text-ink hover:bg-canvas" @click="mobileNavOpen = false">
                    Fitur Operasional &amp; Kemitraan
                </a>
                <Link :href="directoryUrl" class="rounded-xl px-4 py-3 font-semibold text-primary-600 hover:bg-primary-50" @click="mobileNavOpen = false">
                    Direktori UMKM
                </Link>
                <Link :href="programsUrl" class="rounded-xl px-4 py-3 font-semibold text-ink hover:bg-canvas" @click="mobileNavOpen = false">
                    Program Pemerintah
                </Link>
                <a href="#faq" class="rounded-xl px-4 py-3 text-ink hover:bg-canvas" @click="mobileNavOpen = false">
                    Pertanyaan Umum (FAQ)
                </a>
            </nav>

            <div class="border-t border-hairline bg-canvas p-4">
                <div class="flex flex-col gap-2.5">
                    <template v-if="isAuthenticated">
                        <Link :href="route('dashboard')" class="inline-flex h-12 items-center justify-center rounded-xl bg-ink px-4 text-base font-bold text-white">
                            Dashboard ({{ userName }})
                        </Link>
                    </template>
                    <template v-else>
                        <Link v-if="canLogin" :href="route('login')" class="inline-flex h-12 items-center justify-center rounded-xl border border-hairline bg-white px-4 text-base font-bold text-ink">
                            Masuk
                        </Link>
                        <Link v-if="canRegister" :href="route('register')" class="inline-flex h-12 items-center justify-center rounded-xl bg-ink px-4 text-base font-bold text-white">
                            Daftar Akun Baru
                        </Link>
                    </template>
                </div>
            </div>
        </div>

        <div
            v-if="quickJumpOpen"
            class="landing-root fixed inset-0 z-[60] flex items-start justify-center bg-ink-deep/45 px-4 pt-20 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-label="Pencarian Cepat KONEKSA"
            @click.self="quickJumpOpen = false"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-card border border-hairline bg-white shadow-paas">
                <div class="flex items-center gap-3 border-b border-hairline px-4 py-3.5">
                    <svg class="h-4 w-4 shrink-0 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.1 5.1a7.5 7.5 0 0011.55 11.55z" />
                    </svg>
                    <label for="landing-quick-search" class="sr-only">Cari halaman atau bagian</label>
                    <input
                        id="landing-quick-search"
                        v-model="quickQuery"
                        type="text"
                        autofocus
                        placeholder="Cari Direktori UMKM, Program, atau Fitur..."
                        class="w-full border-0 bg-transparent p-0 text-base text-ink placeholder:text-neutral-400 focus:ring-0"
                    />
                    <button
                        type="button"
                        class="font-landing-note rounded-md border border-hairline bg-canvas px-2 py-0.5 text-xs text-ink-muted hover:text-ink"
                        @click="quickJumpOpen = false"
                    >
                        Esc
                    </button>
                </div>

                <div class="max-h-72 overflow-y-auto p-2">
                    <button
                        v-for="item in filteredTargets"
                        :key="item.label"
                        type="button"
                        class="flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-left transition hover:bg-canvas"
                        @click="navigateTarget(item)"
                    >
                        <div>
                            <p class="text-sm font-semibold text-ink">{{ item.label }}</p>
                            <p class="mt-0.5 text-xs text-ink-secondary">{{ item.description }}</p>
                        </div>
                        <span class="shrink-0 rounded-full border border-hairline bg-white px-2.5 py-0.5 text-xs font-medium text-ink-muted">
                            {{ item.tag }}
                        </span>
                    </button>

                    <p v-if="filteredTargets.length === 0" class="px-3 py-6 text-center text-sm text-ink-muted">
                        Tidak ada tujuan yang cocok dengan pencarian Anda.
                    </p>
                </div>
            </div>
        </div>
    </Teleport>
</template>
