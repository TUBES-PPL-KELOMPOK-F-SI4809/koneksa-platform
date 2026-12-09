<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    partnerships: {
        type: Object,
        required: true,
    },
    counts: {
        type: Object,
        required: true,
    },
    cooperation_summary: {
        type: Array,
        default: () => [],
    },
    cooperation_types: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            achievement_status: 'all',
            partnership_status: 'all',
            cooperation_type_id: '',
            search: '',
        }),
    },
});

const achievementStatus = ref(props.filters.achievement_status ?? 'all');
const partnershipStatus = ref(props.filters.partnership_status ?? 'all');
const cooperationTypeId = ref(props.filters.cooperation_type_id ?? '');
const search = ref(props.filters.search ?? '');
const searchInput = ref(null);
const expandedId = ref(null);

const hasActiveFilters = computed(() =>
    Boolean(
        search.value.trim() ||
            achievementStatus.value !== 'all' ||
            partnershipStatus.value !== 'all' ||
            cooperationTypeId.value !== '',
    ),
);

const guideSteps = [
    {
        title: '1. Pantau capaian agregat',
        description: 'Lihat jumlah kemitraan resmi, hasil yang sudah tercatat, dan persentase pencapaian target pada kartu KPI.',
    },
    {
        title: '2. Saring sesuai fokus evaluasi',
        description: 'Gunakan filter capaian target, status kemitraan, jenis kerja sama, atau kata kunci UMKM/Mitra.',
    },
    {
        title: '3. Buka rincian secara hanya-baca',
        description: 'Klik Rincian ▾ atau Detail Hasil untuk membaca realisasi kegiatan dan kendala tanpa mengakses data finansial privat (BR-13).',
    },
];

function applyFilters() {
    router.get(
        route('pemda.partnership-results.index'),
        {
            achievement_status: achievementStatus.value !== 'all' ? achievementStatus.value : undefined,
            partnership_status: partnershipStatus.value !== 'all' ? partnershipStatus.value : undefined,
            cooperation_type_id: cooperationTypeId.value || undefined,
            search: search.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    achievementStatus.value = 'all';
    partnershipStatus.value = 'all';
    cooperationTypeId.value = '';
    search.value = '';
    expandedId.value = null;
    applyFilters();
}

function toggleDetail(id) {
    expandedId.value = expandedId.value === id ? null : id;
}

function handleShortcut(event) {
    if (
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target?.matches('input, textarea, select, [contenteditable="true"]') &&
        searchInput.value?.offsetParent
    ) {
        event.preventDefault();
        searchInput.value.focus();
    }
}

onMounted(() => document.addEventListener('keydown', handleShortcut));
onUnmounted(() => document.removeEventListener('keydown', handleShortcut));
</script>

<template>
    <div>
        <Head title="Rekap Hasil Kemitraan — Evaluasi Pemda" />

        <PemdaLayout
            title="Rekap Hasil Kemitraan"
            subtitle="Evaluasi pemberdayaan UMKM berdasarkan realisasi kegiatan dan pencapaian target kolaborasi lintas kemitraan."
            guide-title="Panduan evaluasi hasil"
            guide-description="Tiga langkah meninjau rekap hasil kolaborasi untuk evaluasi pembinaan UMKM."
            :guide-steps="guideSteps"
        >
            <template #search>
                <form class="relative w-full max-w-md" @submit.prevent="applyFilters">
                    <label class="sr-only" for="pemda-results-search">Cari rekap kemitraan</label>
                    <input
                        id="pemda-results-search"
                        ref="searchInput"
                        v-model="search"
                        type="search"
                        placeholder="Cari judul, UMKM, kecamatan, atau Mitra (/)…"
                        class="h-11 w-full rounded-full border-hairline bg-canvas pl-4 pr-20 text-sm focus:border-primary-500 focus:ring-primary-500"
                    />
                    <button
                        type="submit"
                        class="absolute right-1.5 top-1.5 inline-flex h-8 items-center rounded-full bg-primary-600 px-3 text-xs font-semibold text-white transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Cari
                    </button>
                </form>
            </template>

            <template #header-actions>
                <Link
                    :href="route('partnerships.index')"
                    class="inline-flex min-h-11 items-center rounded-xl border border-hairline bg-white px-4 text-xs font-semibold text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Status &amp; Progres Kemitraan
                </Link>
            </template>

            <div class="space-y-6">
                <div
                    role="status"
                    class="rounded-2xl border border-primary-200 bg-primary-50 px-4 py-3 text-xs font-medium text-primary-900"
                >
                    Kewenangan Monitoring Pemda (FR-30.2 / BR-13): Rekap ini hanya menampilkan kemitraan resmi dan laporan hasil non-keuangan secara hanya-baca sebagai bahan evaluasi pemberdayaan UMKM.
                </div>

                <!-- 4 KPI Bento StatCards -->
                <section aria-label="Ringkasan evaluasi hasil kemitraan" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Kemitraan Resmi"
                        :value="String(counts.total_official_partnerships)"
                        badge="Resmi"
                        tone="primary"
                        :delta="`${counts.ongoing_partnerships} sedang berjalan`"
                    />
                    <StatCard
                        label="Hasil Sudah Tercatat"
                        :value="String(counts.recorded_results)"
                        badge="Laporan"
                        tone="secondary"
                        :delta="`Dari ${counts.total_official_partnerships} kemitraan resmi`"
                    />
                    <StatCard
                        label="Target Tercapai"
                        :value="String(counts.achieved_results)"
                        badge="Optimal"
                        tone="success"
                        :delta="`${counts.partial_results} sebagian · ${counts.not_achieved_results} belum`"
                    />
                    <StatCard
                        label="Kemitraan Selesai"
                        :value="String(counts.completed_partnerships)"
                        badge="Selesai"
                        tone="info"
                        delta="Disetujui kedua pihak"
                    />
                </section>

                <!-- Sebaran Evaluasi Menurut Jenis Kerja Sama -->
                <section
                    v-if="cooperation_summary.length"
                    aria-label="Sebaran hasil menurut jenis kerja sama"
                    class="rounded-2xl border border-hairline bg-white p-5 shadow-xs"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-ink">
                                Rekap Menurut Jenis Kerja Sama
                            </h2>
                            <p class="text-xs text-ink-secondary">
                                Perbandingan jumlah kemitraan resmi, laporan hasil masuk, dan capaian target penuh.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="row in cooperation_summary"
                            :key="row.name"
                            class="rounded-xl border border-hairline bg-canvas/60 p-3.5 text-xs"
                        >
                            <p class="font-semibold text-ink">
                                {{ row.name }}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-ink-secondary tabular-nums">
                                <span>Kemitraan: <strong class="text-ink">{{ row.total_partnerships }}</strong></span>
                                <span>Tercatat: <strong class="text-ink">{{ row.recorded_results }}</strong></span>
                                <span>Tercapai: <strong class="text-success-dark">{{ row.achieved_results }}</strong></span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Filter Rekap -->
                <section class="rounded-2xl border border-hairline bg-white p-4 shadow-xs">
                    <div class="grid gap-3 md:grid-cols-4">
                        <div>
                            <label for="filter-achievement" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                                Pencapaian Target
                            </label>
                            <select
                                id="filter-achievement"
                                v-model="achievementStatus"
                                class="mt-1 h-10 w-full rounded-xl border-hairline text-xs focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua Capaian</option>
                                <option value="recorded">Sudah Ada Hasil</option>
                                <option value="achieved">Target Tercapai</option>
                                <option value="partial">Tercapai Sebagian</option>
                                <option value="not_achieved">Belum Tercapai</option>
                                <option value="unrecorded">Belum Dicatat</option>
                            </select>
                        </div>

                        <div>
                            <label for="filter-partnership-status" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                                Status Kemitraan
                            </label>
                            <select
                                id="filter-partnership-status"
                                v-model="partnershipStatus"
                                class="mt-1 h-10 w-full rounded-xl border-hairline text-xs focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua Status Resmi</option>
                                <option value="ongoing">Sedang Berjalan</option>
                                <option value="completed">Selesai</option>
                                <option value="accepted">Diterima (Siap Mulai)</option>
                                <option value="terminated">Dihentikan</option>
                            </select>
                        </div>

                        <div>
                            <label for="filter-cooperation-type" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                                Jenis Kerja Sama
                            </label>
                            <select
                                id="filter-cooperation-type"
                                v-model="cooperationTypeId"
                                class="mt-1 h-10 w-full rounded-xl border-hairline text-xs focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="">Semua Jenis</option>
                                <option
                                    v-for="type in cooperation_types"
                                    :key="type.id"
                                    :value="String(type.id)"
                                >
                                    {{ type.name }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-end gap-2">
                            <SecondaryButton
                                v-if="hasActiveFilters"
                                type="button"
                                class="h-10 w-full justify-center text-xs"
                                @click="resetFilters"
                            >
                                Reset Filter
                            </SecondaryButton>
                            <span v-else class="flex h-10 items-center text-xs text-ink-muted">
                                Menampilkan {{ partnerships.total }} kemitraan
                            </span>
                        </div>
                    </div>
                </section>

                <!-- Empty State -->
                <section
                    v-if="!partnerships.data || partnerships.data.length === 0"
                    class="rounded-2xl border border-dashed border-hairline bg-white p-10 text-center shadow-xs"
                >
                    <p class="text-sm font-semibold text-ink">
                        Belum ada data hasil kemitraan yang sesuai dengan filter.
                    </p>
                    <p class="mt-1 text-xs text-ink-secondary">
                        Coba ubah filter capaian atau status kemitraan, atau tunggu pihak bermitra mencatat hasil kolaborasi.
                    </p>
                    <SecondaryButton
                        v-if="hasActiveFilters"
                        type="button"
                        class="mt-4 text-xs"
                        @click="resetFilters"
                    >
                        Tampilkan Semua
                    </SecondaryButton>
                </section>

                <!-- Daftar Rekap Hasil Kemitraan (Progressive Disclosure) -->
                <section v-else aria-label="Daftar rekap hasil kemitraan" class="space-y-4">
                    <article
                        v-for="item in partnerships.data"
                        :key="item.id"
                        class="rounded-2xl border border-hairline bg-white p-5 shadow-xs transition hover:shadow-paas"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <StatusBadge :tone="item.status_tone" dot size="sm">
                                        {{ item.status_label }}
                                    </StatusBadge>
                                    <StatusBadge
                                        v-if="item.result"
                                        :tone="item.result.achievement_tone"
                                        dot
                                        size="sm"
                                    >
                                        {{ item.result.achievement_label }}
                                        <template v-if="item.result.achievement_percentage !== null">
                                            ({{ item.result.achievement_percentage }}%)
                                        </template>
                                    </StatusBadge>
                                    <StatusBadge v-else tone="neutral" size="sm">
                                        Hasil Belum Dicatat
                                    </StatusBadge>
                                    <span
                                        v-if="item.cooperation_type"
                                        class="rounded-full bg-primary-50 px-2.5 py-0.5 text-[11px] font-semibold text-primary-700"
                                    >
                                        {{ item.cooperation_type.name }}
                                    </span>
                                </div>

                                <h3 class="text-base font-bold text-ink">
                                    {{ item.title }}
                                </h3>

                                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-secondary">
                                    <span>
                                        UMKM: <strong class="text-ink">{{ item.business?.name || '-' }}</strong>
                                        <span v-if="item.business?.district"> · {{ item.business.district }}</span>
                                    </span>
                                    <span>
                                        Mitra: <strong class="text-ink">{{ item.partner?.organization_name || '-' }}</strong>
                                    </span>
                                    <span v-if="item.period_start || item.period_end">
                                        Periode: {{ item.period_start || '-' }} s.d. {{ item.period_end || '-' }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                <button
                                    type="button"
                                    class="inline-flex min-h-9 items-center rounded-xl border border-hairline bg-canvas px-3 text-xs font-semibold text-ink transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    :aria-expanded="expandedId === item.id"
                                    @click="toggleDetail(item.id)"
                                >
                                    {{ expandedId === item.id ? 'Tutup ▴' : 'Rincian ▾' }}
                                </button>
                                <Link
                                    :href="route('partnerships.result.show', item.id)"
                                    class="inline-flex min-h-9 items-center rounded-xl border border-primary-200 bg-primary-50 px-3 text-xs font-semibold text-primary-700 transition hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                >
                                    Detail Hasil
                                </Link>
                            </div>
                        </div>

                        <p v-if="item.result" class="mt-3 line-clamp-2 text-xs leading-relaxed text-ink-secondary">
                            <strong class="text-ink">Ringkasan Hasil:</strong> {{ item.result.result_summary }}
                        </p>

                        <!-- Panel Rincian Lipat -->
                        <div
                            v-if="expandedId === item.id"
                            class="mt-4 space-y-3 border-t border-hairline pt-4 text-xs"
                        >
                            <div v-if="item.target_goals" class="rounded-xl border border-hairline bg-canvas/70 p-3">
                                <p class="font-semibold text-ink">Target Kerja Sama Awal</p>
                                <p class="mt-1 whitespace-pre-line text-ink-secondary">{{ item.target_goals }}</p>
                            </div>

                            <div v-if="item.result" class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-xl border border-hairline bg-canvas/50 p-3">
                                    <p class="font-semibold text-ink">Realisasi Kegiatan</p>
                                    <p class="mt-1 whitespace-pre-line text-ink-secondary">
                                        {{ item.result.activity_realization }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-hairline bg-canvas/50 p-3">
                                    <p class="font-semibold text-ink">Pencapaian Target</p>
                                    <p class="mt-1 whitespace-pre-line text-ink-secondary">
                                        {{ item.result.target_achievement }}
                                    </p>
                                </div>
                                <div v-if="item.result.evaluation_note" class="rounded-xl border border-hairline bg-canvas/50 p-3 sm:col-span-2">
                                    <p class="font-semibold text-ink">Catatan Evaluasi</p>
                                    <p class="mt-1 whitespace-pre-line text-ink-secondary">
                                        {{ item.result.evaluation_note }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-ink-muted">
                                <span v-if="item.result">
                                    Dicatat oleh {{ item.result.recorder?.name }} ({{ item.result.recorder?.role_label }})
                                    <template v-if="item.result.recorded_at_formatted">
                                        · {{ item.result.recorded_at_formatted }}
                                    </template>
                                </span>
                                <span v-else>Belum ada laporan hasil kolaborasi yang dicatat.</span>

                                <Link
                                    :href="route('partnerships.updates.index', item.id)"
                                    class="font-semibold text-primary-700 hover:underline"
                                >
                                    Lihat Linimasa Progres ({{ item.updates_count }}) →
                                </Link>
                            </div>
                        </div>
                    </article>

                    <!-- Pagination -->
                    <nav
                        v-if="partnerships.links && partnerships.links.length > 3"
                        aria-label="Navigasi halaman rekap hasil kemitraan"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-hairline bg-white px-5 py-4 text-xs shadow-xs"
                    >
                        <p class="text-ink-muted">
                            Menampilkan {{ partnerships.from }}–{{ partnerships.to }} dari {{ partnerships.total }} kemitraan
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <template v-for="(link, idx) in partnerships.links" :key="idx">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border px-3 font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    :class="
                                        link.active
                                            ? 'border-primary-600 bg-primary-600 text-white'
                                            : 'border-hairline bg-white text-ink-secondary hover:bg-canvas'
                                    "
                                >
                                    <span v-html="link.label"></span>
                                </Link>
                                <span
                                    v-else
                                    class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border border-hairline bg-canvas px-3 text-ink-muted"
                                    v-html="link.label"
                                ></span>
                            </template>
                        </div>
                    </nav>
                </section>
            </div>
        </PemdaLayout>
    </div>
</template>
