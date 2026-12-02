<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    applications: {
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
    hasProfile: {
        type: Boolean,
        required: true,
    },
    organizationName: {
        type: String,
        required: true,
    },
    profileRoute: {
        type: String,
        required: true,
    },
    userRole: {
        type: String,
        required: true,
    },
    status: {
        type: String,
        default: null,
    },
});

const layoutComponent = computed(() => (props.userRole === 'mitra' ? MitraLayout : UmkmLayout));
const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? 'all');
const expandedId = ref(null);
const feedbackVisible = ref(true);

const guideSteps = [
    {
        title: '1. Jelajahi program terbuka',
        description: 'Buka katalog program pemerintah untuk melihat kegiatan yang sesuai sasaran usaha Anda.',
    },
    {
        title: '2. Ajukan pendaftaran',
        description: 'Pastikan profil usaha/organisasi lengkap dan penuhi persyaratan sebelum mengirim pendaftaran.',
    },
    {
        title: '3. Pantau hasil seleksi',
        description: 'Lihat pembaruan status Menunggu Review, Diterima, atau Ditolak beserta catatan dari Pemda.',
    },
];

function badgeFor(appStatus) {
    const map = {
        pending: { label: 'Menunggu Review', tone: 'warning' },
        accepted: { label: 'Diterima', tone: 'success' },
        confirmed: { label: 'Terkonfirmasi', tone: 'success' },
        rejected: { label: 'Ditolak', tone: 'danger' },
    };

    return map[appStatus] ?? { label: appStatus, tone: 'neutral' };
}

function formatWib(iso) {
    if (!iso) {
        return '-';
    }

    return `${new Date(iso).toLocaleString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })} WIB`;
}

function applyFilters() {
    router.get(
        route('program-applications.index'),
        {
            search: search.value || undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    search.value = '';
    statusFilter.value = 'all';
    router.get(route('program-applications.index'), {}, { preserveScroll: true, replace: true });
}

function toggleDetail(id) {
    expandedId.value = expandedId.value === id ? null : id;
}

watch(
    () => props.status,
    () => {
        feedbackVisible.value = true;
    },
);
</script>

<template>
    <div>
        <Head title="Riwayat Pendaftaran Program" />

        <component
            :is="layoutComponent"
            title="Riwayat Pendaftaran Program"
            :subtitle="`Pantau seluruh status pendaftaran kegiatan pemerintah untuk ${organizationName}.`"
            guide-title="Panduan pendaftaran program"
            guide-description="Tiga langkah mengikuti program pemberdayaan Pemerintah Daerah."
            :guide-steps="guideSteps"
        >
            <template #header-actions>
                <Link
                    :href="route('programs.index')"
                    class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Jelajahi Program Terbuka
                </Link>
            </template>

            <div
                v-if="status && feedbackVisible"
                role="status"
                class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-success/25 bg-success-light p-4 text-sm text-success-dark"
            >
                <p class="py-1 font-medium">{{ status }}</p>
                <button
                    type="button"
                    class="min-h-9 rounded-lg px-3 font-semibold hover:bg-white/70"
                    @click="feedbackVisible = false"
                >
                    Tutup
                </button>
            </div>

            <!-- 4 Bento KPI Cards -->
            <section aria-label="Ringkasan status pendaftaran" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total pendaftaran"
                    :value="String(summary.total)"
                    badge="Terdaftar"
                    delta="Semua kegiatan yang diikuti"
                    tone="primary"
                />
                <StatCard
                    label="Menunggu review"
                    :value="String(summary.pending)"
                    badge="Diproses"
                    delta="Sedang ditinjau oleh Pemda"
                    tone="warning"
                />
                <StatCard
                    label="Diterima / terkonfirmasi"
                    :value="String(summary.accepted)"
                    badge="Lolos"
                    delta="Memenuhi syarat &amp; kuota"
                    tone="success"
                />
                <StatCard
                    label="Ditolak"
                    :value="String(summary.rejected)"
                    badge="Selesai"
                    delta="Lihat catatan peninjau di rincian"
                    tone="danger"
                />
            </section>

            <!-- Daftar Pendaftaran -->
            <section class="overflow-hidden rounded-2xl border border-hairline bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline p-5">
                    <div>
                        <h2 class="text-base font-semibold text-ink">Daftar Pendaftaran Kegiatan</h2>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Buka Rincian untuk melihat catatan pendaftaran dan keputusan Pemda.
                        </p>
                    </div>

                    <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="applyFilters">
                        <label>
                            <span class="sr-only">Cari nama program</span>
                            <input
                                v-model="search"
                                type="search"
                                maxlength="150"
                                placeholder="Cari judul program…"
                                class="h-11 rounded-full border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                            />
                        </label>
                        <label>
                            <span class="sr-only">Filter status</span>
                            <select
                                v-model="statusFilter"
                                class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua status</option>
                                <option value="pending">Menunggu Review</option>
                                <option value="accepted">Diterima</option>
                                <option value="confirmed">Terkonfirmasi</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </label>
                        <SecondaryButton type="submit" class="min-h-11">Cari</SecondaryButton>
                    </form>
                </div>

                <div v-if="!hasProfile" class="p-10 text-center">
                    <h3 class="text-base font-semibold text-ink">Profil organisasi belum dilengkapi</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        Anda perlu melengkapi profil terlebih dahulu sebelum mendaftar pada program pemerintah.
                    </p>
                    <Link
                        :href="route(profileRoute)"
                        class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-500"
                    >
                        Lengkapi Profil
                    </Link>
                </div>

                <div v-else-if="!applications.data.length" class="p-10 text-center">
                    <h3 class="text-base font-semibold text-ink">
                        {{ summary.total ? 'Pendaftaran tidak ditemukan' : 'Belum ada pendaftaran program' }}
                    </h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        {{
                            summary.total
                                ? 'Coba kata kunci atau status filter lainnya.'
                                : 'Anda belum mendaftar pada program atau event pemerintah mana pun.'
                        }}
                    </p>
                    <div class="mt-5 flex justify-center gap-3">
                        <SecondaryButton v-if="search || statusFilter !== 'all'" class="min-h-11" @click="resetFilters">
                            Reset filter
                        </SecondaryButton>
                        <Link
                            :href="route('programs.index')"
                            class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-500"
                        >
                            Lihat Program Terbuka
                        </Link>
                    </div>
                </div>

                <div v-else class="divide-y divide-hairline px-5">
                    <article v-for="item in applications.data" :key="item.id" class="py-5">
                        <div class="grid items-center gap-4 lg:grid-cols-12">
                            <div class="min-w-0 lg:col-span-5">
                                <h3 class="text-sm font-semibold text-ink">
                                    <Link
                                        v-if="item.program"
                                        :href="route('programs.show', item.program.id)"
                                        class="hover:text-primary-700"
                                    >
                                        {{ item.program.title }}
                                    </Link>
                                </h3>
                                <div class="mt-1.5 flex flex-wrap gap-2">
                                    <StatusBadge tone="primary">{{ item.program?.category || 'Umum' }}</StatusBadge>
                                    <StatusBadge tone="secondary">
                                        {{ item.entry_type === 'vip_invitation' ? 'Undangan VIP' : 'Pendaftaran Umum' }}
                                    </StatusBadge>
                                </div>
                            </div>

                            <div class="text-xs text-ink-secondary lg:col-span-4">
                                <p>Diajukan: {{ formatWib(item.created_at) }}</p>
                                <p v-if="item.program" class="mt-1">
                                    Pelaksanaan: {{ formatWib(item.program.starts_at) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 lg:col-span-3 lg:justify-end">
                                <StatusBadge :tone="badgeFor(item.status).tone" dot size="md">
                                    {{ badgeFor(item.status).label }}
                                </StatusBadge>
                                <button
                                    type="button"
                                    class="inline-flex min-h-9 items-center rounded-xl border border-hairline bg-canvas px-3 text-xs font-medium text-ink-secondary hover:text-primary-700"
                                    :aria-expanded="expandedId === item.id"
                                    @click="toggleDetail(item.id)"
                                >
                                    {{ expandedId === item.id ? 'Tutup ▴' : 'Rincian ▾' }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="expandedId === item.id"
                            class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-sm text-ink-secondary"
                        >
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Catatan pendaftaran Anda</h4>
                                    <p class="mt-1 whitespace-pre-wrap break-words">
                                        {{ item.application_note || 'Tidak ada catatan pendaftaran.' }}
                                    </p>
                                </div>
                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Keputusan &amp; catatan Pemda</h4>
                                    <p class="mt-1 whitespace-pre-wrap break-words">
                                        {{ item.review_note || 'Belum ada catatan peninjauan.' }}
                                    </p>
                                    <p v-if="item.reviewed_at" class="mt-1 text-xs text-ink-muted">
                                        Ditinjau pada {{ formatWib(item.reviewed_at) }}
                                    </p>
                                </div>
                            </div>
                            <div v-if="item.program" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-hairline pt-3 text-xs">
                                <span>Lokasi: {{ item.program.location || 'Akan diinformasikan' }}</span>
                                <Link
                                    :href="route('programs.show', item.program.id)"
                                    class="font-semibold text-primary-700 underline"
                                >
                                    Buka Detail Program →
                                </Link>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Pagination -->
                <nav
                    v-if="applications.last_page > 1"
                    aria-label="Halaman riwayat pendaftaran"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline p-5 text-sm"
                >
                    <Link
                        v-if="applications.prev_page_url"
                        :href="applications.prev_page_url"
                        class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50"
                    >
                        ← Sebelumnya
                    </Link>
                    <span v-else class="px-3 py-2.5 text-ink-muted">← Sebelumnya</span>

                    <p class="text-ink-secondary">
                        Halaman {{ applications.current_page }} dari {{ applications.last_page }}
                    </p>

                    <Link
                        v-if="applications.next_page_url"
                        :href="applications.next_page_url"
                        class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50"
                    >
                        Berikutnya →
                    </Link>
                    <span v-else class="px-3 py-2.5 text-ink-muted">Berikutnya →</span>
                </nav>
            </section>
        </component>
    </div>
</template>
