<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    programs: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
    targetOptions: {
        type: Array,
        required: true,
    },
    userContext: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search ?? '');
const category = ref(props.filters.category ?? 'all');
const target = ref(props.filters.target ?? 'all');
const availability = ref(props.filters.availability ?? 'all');

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        category.value !== 'all' ||
        target.value !== 'all' ||
        availability.value !== 'all',
);

function targetLabel(value) {
    const match = props.targetOptions.find((item) => item.value === value);
    return match ? match.label : 'UMKM';
}

function programStatusBadge(program) {
    if (program.status === 'closed') {
        return { label: 'Pendaftaran Ditutup', tone: 'danger' };
    }
    if (program.is_registration_open) {
        return { label: 'Pendaftaran Dibuka', tone: 'success' };
    }

    return { label: 'Terjadwal', tone: 'info' };
}

function applicationStatusBadge(status) {
    const map = {
        pending: { label: 'Menunggu Review', tone: 'warning' },
        accepted: { label: 'Diterima', tone: 'success' },
        confirmed: { label: 'Terkonfirmasi', tone: 'success' },
        rejected: { label: 'Ditolak', tone: 'danger' },
    };

    return map[status] ?? { label: status, tone: 'neutral' };
}

function formatDateShort(iso) {
    if (!iso) {
        return '-';
    }

    return new Date(iso).toLocaleDateString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function quotaProgress(program) {
    if (!program.quota || program.quota <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((program.accepted_count / program.quota) * 100));
}

function applyFilters() {
    router.get(
        route('programs.index'),
        {
            search: search.value || undefined,
            category: category.value !== 'all' ? category.value : undefined,
            target: target.value !== 'all' ? target.value : undefined,
            availability: availability.value !== 'all' ? availability.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    search.value = '';
    category.value = 'all';
    target.value = 'all';
    availability.value = 'all';
    router.get(route('programs.index'), {}, { preserveScroll: true, replace: true });
}
</script>

<template>
    <div class="min-h-screen bg-canvas font-sans text-ink antialiased">
        <Head title="Program &amp; Event Pemerintah — KONEKSA" />
        <EvaluatorHeaderBar />

        <!-- Header Navigasi Publik -->
        <header class="sticky top-0 z-40 border-b border-hairline bg-white/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <Link
                        href="/"
                        class="flex items-center gap-2 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        <KoneksaLogo class="h-8 w-auto" />
                    </Link>
                    <nav class="hidden items-center gap-4 text-xs font-medium text-ink-secondary md:flex" aria-label="Navigasi Publik">
                        <Link href="/" class="transition hover:text-ink">Beranda</Link>
                        <span class="text-hairline">/</span>
                        <Link :href="route('businesses.index')" class="transition hover:text-ink">Direktori UMKM</Link>
                        <span class="text-hairline">/</span>
                        <span class="font-semibold text-ink">Program Pemerintah</span>
                    </nav>
                </div>

                <div class="flex items-center gap-2 text-xs sm:gap-3">
                    <Link
                        v-if="userContext.can_apply_role"
                        :href="route('program-applications.index')"
                        class="inline-flex h-9 items-center rounded-xl border border-hairline bg-white px-3.5 font-semibold text-primary-700 transition hover:bg-primary-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Pendaftaran Saya
                    </Link>
                    <template v-if="$page.props.auth?.user">
                        <Link
                            :href="route('dashboard')"
                            class="inline-flex h-9 items-center rounded-xl bg-canvas px-3.5 font-medium text-ink transition hover:bg-neutral-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        >
                            Ke Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex h-9 items-center rounded-xl px-3.5 font-medium text-ink-secondary transition hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        >
                            Masuk
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex h-9 items-center rounded-xl bg-primary-600 px-3.5 font-semibold text-white shadow-xs transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        >
                            Daftar Akun
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Hero & Filter -->
        <section class="border-b border-hairline bg-white py-10 sm:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-success/25 bg-success-light px-3 py-1 text-xs font-semibold text-success-dark">
                            <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                            Program Pemberdayaan Daerah
                        </span>
                        <h1 class="mt-3 text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                            Kegiatan &amp; Program Pemerintah Daerah
                        </h1>
                        <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
                            Temukan pelatihan, inkubasi, sertifikasi, dan temu bisnis yang diselenggarakan Pemerintah Daerah untuk UMKM dan Mitra Industri.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <div class="rounded-2xl border border-hairline bg-canvas px-4 py-2.5 text-xs">
                            <span class="block text-ink-muted">Program terpublikasi</span>
                            <span class="mt-0.5 block text-lg font-bold text-ink tabular-nums">{{ summary.total_published }}</span>
                        </div>
                        <div class="rounded-2xl border border-success/20 bg-success-light px-4 py-2.5 text-xs">
                            <span class="block text-success-dark">Pendaftaran dibuka</span>
                            <span class="mt-0.5 block text-lg font-bold text-success-dark tabular-nums">{{ summary.open_now }}</span>
                        </div>
                    </div>
                </div>

                <!-- Filter Bar -->
                <form class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" role="search" @submit.prevent="applyFilters">
                    <label class="lg:col-span-4">
                        <span class="sr-only">Cari program</span>
                        <input
                            v-model="search"
                            type="search"
                            maxlength="150"
                            placeholder="Cari judul, kategori, atau lokasi…"
                            class="h-11 w-full rounded-xl border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                        />
                    </label>

                    <label class="lg:col-span-3">
                        <span class="sr-only">Filter kategori</span>
                        <select
                            v-model="category"
                            class="h-11 w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                            @change="applyFilters"
                        >
                            <option value="all">Semua kategori</option>
                            <option v-for="cat in categories" :key="cat" :value="cat">
                                {{ cat }}
                            </option>
                        </select>
                    </label>

                    <label class="lg:col-span-2">
                        <span class="sr-only">Filter sasaran</span>
                        <select
                            v-model="target"
                            class="h-11 w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                            @change="applyFilters"
                        >
                            <option value="all">Semua sasaran</option>
                            <option v-for="opt in targetOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </label>

                    <label class="lg:col-span-2">
                        <span class="sr-only">Filter status pendaftaran</span>
                        <select
                            v-model="availability"
                            class="h-11 w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                            @change="applyFilters"
                        >
                            <option value="all">Semua status</option>
                            <option value="open">Pendaftaran dibuka</option>
                            <option value="closed">Pendaftaran ditutup</option>
                        </select>
                    </label>

                    <div class="flex gap-2 lg:col-span-1">
                        <PrimaryButton type="submit" class="h-11 w-full justify-center rounded-xl bg-primary-600 hover:bg-primary-500">
                            Cari
                        </PrimaryButton>
                    </div>
                </form>

                <div v-if="hasActiveFilters" class="mt-3">
                    <button
                        type="button"
                        class="text-xs font-semibold text-primary-700 underline hover:text-primary-800"
                        @click="resetFilters"
                    >
                        Reset semua filter
                    </button>
                </div>
            </div>
        </section>

        <!-- Main Content -->
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="userContext.can_apply_role && !userContext.has_profile"
                class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-warning/30 bg-warning-light p-4 text-sm text-warning-dark"
            >
                <p>
                    Lengkapi profil organisasi Anda terlebih dahulu agar dapat mendaftar pada program yang sesuai.
                </p>
                <Link
                    v-if="userContext.profile_route"
                    :href="route(userContext.profile_route)"
                    class="inline-flex min-h-9 items-center rounded-xl bg-white px-3.5 text-xs font-semibold text-ink shadow-xs hover:bg-canvas"
                >
                    Lengkapi Profil
                </Link>
            </div>

            <div
                v-if="!programs.data.length"
                class="rounded-2xl border border-hairline bg-white p-12 text-center shadow-xs"
            >
                <h2 class="text-base font-semibold text-ink">
                    {{ summary.total_published ? 'Program tidak ditemukan' : 'Belum ada program yang dipublikasikan' }}
                </h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                    {{
                        summary.total_published
                            ? 'Ubah kata kunci pencarian atau pilih filter lainnya.'
                            : 'Pemerintah Daerah belum mempublikasikan program atau event baru saat ini.'
                    }}
                </p>
                <SecondaryButton v-if="hasActiveFilters" class="mt-5 min-h-11" @click="resetFilters">
                    Reset filter
                </SecondaryButton>
            </div>

            <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="program in programs.data"
                    :key="program.id"
                    class="flex flex-col justify-between rounded-2xl border border-hairline bg-white p-5 shadow-xs transition hover:shadow-paas"
                >
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <StatusBadge tone="primary">
                                {{ program.category || 'Umum' }}
                            </StatusBadge>
                            <StatusBadge :tone="programStatusBadge(program).tone" dot>
                                {{ programStatusBadge(program).label }}
                            </StatusBadge>
                        </div>

                        <h2 class="mt-3 text-base font-semibold text-ink">
                            <Link
                                :href="route('programs.show', program.id)"
                                class="hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            >
                                {{ program.title }}
                            </Link>
                        </h2>

                        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink-secondary">
                            {{ program.description }}
                        </p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <StatusBadge tone="secondary">
                                Sasaran: {{ targetLabel(program.target_participant) }}
                            </StatusBadge>
                            <StatusBadge
                                v-if="program.my_application"
                                :tone="applicationStatusBadge(program.my_application.status).tone"
                                dot
                            >
                                Terdaftar · {{ applicationStatusBadge(program.my_application.status).label }}
                            </StatusBadge>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-hairline pt-4">
                        <div class="space-y-1.5 text-xs text-ink-secondary">
                            <p>
                                <span class="font-medium text-ink">Pendaftaran:</span>
                                {{ formatDateShort(program.registration_opens_at) }} – {{ formatDateShort(program.registration_closes_at) }}
                            </p>
                            <p>
                                <span class="font-medium text-ink">Lokasi:</span>
                                {{ program.location || 'Akan diinformasikan' }}
                            </p>
                        </div>

                        <div class="mt-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-ink-secondary">Kuota terisi</span>
                                <span class="font-mono font-semibold text-ink tabular-nums">
                                    {{ program.accepted_count }} / {{ program.quota }} ({{ program.remaining_quota }} tersisa)
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-hairline">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-success to-secondary-500"
                                    :style="{ width: `${quotaProgress(program)}%` }"
                                ></div>
                            </div>
                        </div>

                        <Link
                            :href="route('programs.show', program.id)"
                            class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        >
                            Lihat Detail &amp; Daftar
                        </Link>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <nav
                v-if="programs.last_page > 1"
                aria-label="Navigasi halaman program"
                class="mt-8 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-hairline bg-white p-4 text-sm"
            >
                <Link
                    v-if="programs.prev_page_url"
                    :href="programs.prev_page_url"
                    class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50"
                >
                    ← Sebelumnya
                </Link>
                <span v-else class="px-3 py-2.5 text-ink-muted">← Sebelumnya</span>

                <p class="text-ink-secondary">
                    Halaman {{ programs.current_page }} dari {{ programs.last_page }}
                </p>

                <Link
                    v-if="programs.next_page_url"
                    :href="programs.next_page_url"
                    class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50"
                >
                    Berikutnya →
                </Link>
                <span v-else class="px-3 py-2.5 text-ink-muted">Berikutnya →</span>
            </nav>
        </main>
    </div>
</template>
