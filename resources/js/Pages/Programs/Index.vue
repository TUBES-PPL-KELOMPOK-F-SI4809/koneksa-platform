<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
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
    if (!iso) return '-';
    return new Date(iso).toLocaleDateString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function quotaProgress(program) {
    if (!program.quota || program.quota <= 0) return 0;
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
    <div class="public-surface min-h-screen bg-canvas font-sans text-ink antialiased">
        <Head title="Program & Event Pemerintah" />
        <EvaluatorHeaderBar />

        <header class="sticky top-0 z-40 border-b border-hairline bg-card/90 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <Link href="/" class="flex items-center gap-2">
                        <KoneksaLogo />
                    </Link>
                    <nav class="hidden items-center gap-4 text-xs font-medium text-ink-muted md:flex" aria-label="Navigasi Publik">
                        <Link href="/" class="transition hover:text-ink">Beranda</Link>
                        <span class="text-hairline">/</span>
                        <Link :href="route('businesses.index')" class="transition hover:text-ink">Direktori UMKM</Link>
                        <span class="text-hairline">/</span>
                        <span class="font-semibold text-ink">Program Pemerintah</span>
                    </nav>
                </div>

                <div class="flex items-center gap-2 text-xs sm:gap-3">
                    <ThemeToggle />
                    <Link v-if="userContext.can_apply_role" :href="route('program-applications.index')" class="hidden sm:block">
                        <SecondaryButton class="h-9 px-3.5 text-xs">Pendaftaran Saya</SecondaryButton>
                    </Link>
                    <template v-if="$page.props.auth?.user">
                        <Link :href="route('dashboard')">
                            <PrimaryButton class="h-9 px-3.5 text-xs">Ke Dashboard</PrimaryButton>
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="rounded-full px-3.5 py-2 font-semibold text-ink-muted transition hover:text-ink">
                            Masuk
                        </Link>
                        <Link :href="route('register')">
                            <PrimaryButton class="h-9 px-4 text-xs">Daftar Akun</PrimaryButton>
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <section class="border-b border-hairline bg-card py-10 sm:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-success/25 bg-lightsuccess px-3.5 py-1 text-xs font-semibold text-success-emphasis">
                            <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                            Program Pemberdayaan Daerah
                        </span>
                        <h1 class="mt-3 text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                            Kegiatan &amp; Program Pemerintah Daerah
                        </h1>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                            Temukan pelatihan, inkubasi, sertifikasi, dan temu bisnis yang diselenggarakan Pemerintah Daerah untuk UMKM dan Mitra Industri.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <div class="rounded-2xl border border-hairline bg-canvas px-4 py-2.5 text-xs">
                            <span class="block text-ink-muted">Program terpublikasi</span>
                            <span class="mt-0.5 block text-lg font-bold text-ink tabular-nums">{{ summary.total_published }}</span>
                        </div>
                        <div class="rounded-2xl border border-success/25 bg-lightsuccess px-4 py-2.5 text-xs">
                            <span class="block text-success-emphasis">Pendaftaran dibuka</span>
                            <span class="mt-0.5 block text-lg font-bold text-success-emphasis tabular-nums">{{ summary.open_now }}</span>
                        </div>
                    </div>
                </div>

                <form class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" role="search" @submit.prevent="applyFilters">
                    <label class="lg:col-span-4">
                        <span class="sr-only">Cari program</span>
                        <input
                            v-model="search"
                            type="search"
                            maxlength="150"
                            placeholder="Cari judul, kategori, atau lokasi…"
                            class="h-11 w-full rounded-full border border-hairline bg-canvas px-4 text-sm text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary"
                        />
                    </label>

                    <label class="lg:col-span-3">
                        <span class="sr-only">Filter kategori</span>
                        <select
                            v-model="category"
                            class="h-11 w-full rounded-full border border-hairline bg-canvas px-4 text-sm text-ink focus:border-primary focus:ring-primary"
                            @change="applyFilters"
                        >
                            <option value="all">Semua kategori</option>
                            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </label>

                    <label class="lg:col-span-2">
                        <span class="sr-only">Filter sasaran</span>
                        <select
                            v-model="target"
                            class="h-11 w-full rounded-full border border-hairline bg-canvas px-4 text-sm text-ink focus:border-primary focus:ring-primary"
                            @change="applyFilters"
                        >
                            <option value="all">Semua sasaran</option>
                            <option v-for="opt in targetOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                    </label>

                    <label class="lg:col-span-2">
                        <span class="sr-only">Filter status pendaftaran</span>
                        <select
                            v-model="availability"
                            class="h-11 w-full rounded-full border border-hairline bg-canvas px-4 text-sm text-ink focus:border-primary focus:ring-primary"
                            @change="applyFilters"
                        >
                            <option value="all">Semua status</option>
                            <option value="open">Pendaftaran dibuka</option>
                            <option value="closed">Pendaftaran ditutup</option>
                        </select>
                    </label>

                    <div class="flex gap-2 lg:col-span-1">
                        <PrimaryButton type="submit" class="h-11 w-full justify-center">Cari</PrimaryButton>
                    </div>
                </form>

                <div v-if="hasActiveFilters" class="mt-3">
                    <button
                        type="button"
                        class="text-xs font-semibold text-brand-ink underline hover:text-primary-emphasis"
                        @click="resetFilters"
                    >
                        Reset semua filter
                    </button>
                </div>
            </div>
        </section>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="userContext.can_apply_role && !userContext.has_profile"
                class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-warning/30 bg-lightwarning p-4 text-sm text-warning-emphasis"
            >
                <p>Lengkapi profil organisasi Anda terlebih dahulu agar dapat mendaftar pada program yang sesuai.</p>
                <Link v-if="userContext.profile_route" :href="route(userContext.profile_route)">
                    <SecondaryButton>Lengkapi Profil</SecondaryButton>
                </Link>
            </div>

            <div v-if="!programs.data.length" class="rounded-2xl border border-hairline bg-card p-12 text-center shadow-card">
                <h2 class="text-base font-semibold text-ink">
                    {{ summary.total_published ? 'Program tidak ditemukan' : 'Belum ada program yang dipublikasikan' }}
                </h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">
                    {{
                        summary.total_published
                            ? 'Ubah kata kunci pencarian atau pilih filter lainnya.'
                            : 'Pemerintah Daerah belum mempublikasikan program atau event baru saat ini.'
                    }}
                </p>
                <SecondaryButton v-if="hasActiveFilters" class="mt-5" @click="resetFilters">Reset filter</SecondaryButton>
            </div>

            <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="program in programs.data"
                    :key="program.id"
                    class="flex flex-col justify-between rounded-2xl border border-hairline bg-card p-5 shadow-card transition hover:border-primary/40"
                >
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <StatusBadge tone="primary">{{ program.category || 'Umum' }}</StatusBadge>
                            <StatusBadge :tone="programStatusBadge(program).tone" dot>
                                {{ programStatusBadge(program).label }}
                            </StatusBadge>
                        </div>

                        <h2 class="mt-3 text-base font-bold text-ink">
                            <Link :href="route('programs.show', program.id)" class="block rounded-lg hover:text-brand-ink">
                                {{ program.title }}
                            </Link>
                        </h2>

                        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink-muted">
                            {{ program.description }}
                        </p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <StatusBadge tone="secondary">Sasaran: {{ targetLabel(program.target_participant) }}</StatusBadge>
                            <StatusBadge v-if="program.my_application" :tone="applicationStatusBadge(program.my_application.status).tone" dot>
                                Terdaftar · {{ applicationStatusBadge(program.my_application.status).label }}
                            </StatusBadge>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-hairline pt-4">
                        <div class="space-y-1.5 text-xs text-ink-muted">
                            <p>
                                <span class="font-semibold text-ink">Pendaftaran:</span>
                                {{ formatDateShort(program.registration_opens_at) }} – {{ formatDateShort(program.registration_closes_at) }}
                            </p>
                            <p>
                                <span class="font-semibold text-ink">Lokasi:</span>
                                {{ program.location || 'Akan diinformasikan' }}
                            </p>
                        </div>

                        <div class="mt-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-ink-muted">Kuota terisi</span>
                                <span class="font-mono font-semibold text-ink tabular-nums">
                                    {{ program.accepted_count }} / {{ program.quota }} ({{ program.remaining_quota }} tersisa)
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-hairline">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-success to-primary"
                                    :style="{ width: `${quotaProgress(program)}%` }"
                                ></div>
                            </div>
                        </div>

                        <Link :href="route('programs.show', program.id)" class="mt-4 block">
                            <PrimaryButton type="button" class="w-full justify-center">
                                Lihat Detail &amp; Daftar
                            </PrimaryButton>
                        </Link>
                    </div>
                </article>
            </div>

            <nav
                v-if="programs.last_page > 1"
                aria-label="Navigasi halaman program"
                class="mt-8 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-hairline bg-card p-4 text-sm shadow-card"
            >
                <Link
                    v-if="programs.prev_page_url"
                    :href="programs.prev_page_url"
                    class="rounded-full px-4 py-2 font-medium text-brand-ink hover:bg-lightprimary"
                >
                    ← Sebelumnya
                </Link>
                <span v-else class="px-4 py-2 text-ink-muted">← Sebelumnya</span>

                <p class="text-ink-muted">Halaman {{ programs.current_page }} dari {{ programs.last_page }}</p>

                <Link
                    v-if="programs.next_page_url"
                    :href="programs.next_page_url"
                    class="rounded-full px-4 py-2 font-medium text-brand-ink hover:bg-lightprimary"
                >
                    Berikutnya →
                </Link>
                <span v-else class="px-4 py-2 text-ink-muted">Berikutnya →</span>
            </nav>
        </main>
    </div>
</template>
