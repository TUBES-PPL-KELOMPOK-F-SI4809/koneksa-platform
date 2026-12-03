<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import Modal from '@/Components/Modal.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InviteVipModal from './Partials/InviteVipModal.vue';

const props = defineProps({
    program: {
        type: Object,
        required: true,
    },
    applications: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    inviteCandidates: {
        type: Object,
        default: () => ({ umkm: [], mitra: [] }),
    },
    filters: {
        type: Object,
        required: true,
    },
    status: {
        type: String,
        default: null,
    },
});

const search = ref(props.filters.search ?? '');
const participantType = ref(props.filters.participant_type ?? 'all');
const statusFilter = ref(props.filters.status ?? 'all');
const expandedId = ref(null);
const feedbackVisible = ref(true);

const decidingApplication = ref(null);
const decisionTarget = ref('accepted');
const noteInput = ref(null);
const showInviteModal = ref(false);
const selectedIds = ref([]);
const bulkTarget = ref(null);

const decisionForm = useForm({
    status: 'accepted',
    review_note: '',
});

const bulkForm = useForm({
    application_ids: [],
    status: 'accepted',
    review_note: '',
});

const guideSteps = [
    {
        title: '1. Periksa persyaratan & jenis peserta',
        description: 'Tinjau profil pendaftar (UMKM atau Mitra Industri), status verifikasi, dan catatan pendaftaran.',
    },
    {
        title: '2. Perhatikan batas kuota',
        description: 'Pastikan sisa kuota tersedia sebelum menyetujui peserta agar kapasitas kegiatan tidak terlampaui.',
    },
    {
        title: '3. Tetapkan keputusan seleksi',
        description: 'Klik Terima atau Tolak beserta catatan peninjauan; hasil langsung terlihat oleh pendaftar.',
    },
];

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        participantType.value !== 'all' ||
        statusFilter.value !== 'all',
);

const isQuotaFull = computed(() => props.summary.remaining_quota <= 0);

const selectableIds = computed(() =>
    props.applications.data
        .filter((app) => app.status !== 'confirmed')
        .map((app) => app.id),
);

const allSelectableSelected = computed(
    () => selectableIds.value.length > 0 && selectableIds.value.every((id) => selectedIds.value.includes(id)),
);

function toggleSelectAll(event) {
    selectedIds.value = event.target.checked ? [...selectableIds.value] : [];
}

function openBulkModal(targetStatus) {
    if (!selectedIds.value.length) {
        return;
    }
    bulkForm.clearErrors();
    bulkTarget.value = targetStatus;
    bulkForm.application_ids = [...selectedIds.value];
    bulkForm.status = targetStatus;
    bulkForm.review_note = '';
}

function closeBulkModal() {
    if (bulkForm.processing) {
        return;
    }
    bulkTarget.value = null;
}

function submitBulkDecision() {
    bulkForm.patch(route('pemda.programs.applicants.bulk', props.program.id), {
        preserveScroll: true,
        onSuccess: () => {
            bulkTarget.value = null;
            selectedIds.value = [];
            bulkForm.reset();
        },
    });
}

const targetLabel = computed(() => {
    if (props.program.target_participant === 'mitra') {
        return 'Mitra Industri';
    }
    if (props.program.target_participant === 'both') {
        return 'UMKM & Mitra Industri';
    }

    return 'UMKM';
});

const quotaPercent = computed(() => {
    if (!props.summary.quota || props.summary.quota <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((props.summary.accepted / props.summary.quota) * 100));
});

function statusBadge(appStatus) {
    const map = {
        pending: { label: 'Menunggu Seleksi', tone: 'warning' },
        accepted: { label: 'Diterima', tone: 'success' },
        confirmed: { label: 'Terkonfirmasi Hadir', tone: 'success' },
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
        route('pemda.programs.applicants.index', props.program.id),
        {
            search: search.value || undefined,
            participant_type: participantType.value !== 'all' ? participantType.value : undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    search.value = '';
    participantType.value = 'all';
    statusFilter.value = 'all';
    router.get(route('pemda.programs.applicants.index', props.program.id), {}, { preserveScroll: true, replace: true });
}

function toggleDetail(id) {
    expandedId.value = expandedId.value === id ? null : id;
}

async function openDecisionModal(application, targetStatus) {
    decisionForm.clearErrors();
    decidingApplication.value = application;
    decisionTarget.value = targetStatus;
    decisionForm.status = targetStatus;
    decisionForm.review_note = application.review_note ?? '';
    await nextTick();
    noteInput.value?.focus();
}

function closeDecisionModal() {
    if (decisionForm.processing) {
        return;
    }
    decidingApplication.value = null;
}

function submitDecision() {
    decisionForm.patch(
        route('pemda.programs.applicants.decide', [props.program.id, decidingApplication.value.id]),
        {
            preserveScroll: true,
            onSuccess: () => {
                decidingApplication.value = null;
                decisionForm.reset();
            },
        },
    );
}

watch(
    () => props.status,
    () => {
        feedbackVisible.value = true;
    },
);

watch(
    () => props.filters,
    (value) => {
        search.value = value.search ?? '';
        participantType.value = value.participant_type ?? 'all';
        statusFilter.value = value.status ?? 'all';
    },
);
</script>

<template>
    <div>
        <Head :title="`Seleksi Pendaftar — ${program.title}`" />

        <PemdaLayout
            :title="`Seleksi Pendaftar: ${program.title}`"
            subtitle="Tinjau pendaftar UMKM maupun Mitra Industri berdasarkan persyaratan dan kuota kapasitas kegiatan."
            guide-title="Panduan seleksi pendaftar"
            guide-description="Tiga langkah untuk menyeleksi peserta kegiatan tanpa melampaui kuota."
            :guide-steps="guideSteps"
        >
            <template #search>
                <span class="text-sm text-ink-secondary">Seleksi pendaftar program</span>
            </template>

            <template #header-actions>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('pemda.programs.index')"
                        class="inline-flex min-h-11 items-center rounded-xl border border-hairline bg-white px-4 text-sm font-semibold text-ink shadow-xs transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        ← Kembali ke Daftar Program
                    </Link>
                    <PrimaryButton
                        type="button"
                        class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500 disabled:opacity-50"
                        :disabled="program.status !== 'published' || isQuotaFull"
                        :title="program.status !== 'published' ? 'Publikasikan program terlebih dahulu untuk mengirim undangan VIP' : (isQuotaFull ? 'Kuota program sudah penuh' : 'Kirim undangan khusus VIP')"
                        @click="showInviteModal = true"
                    >
                        + Kirim Undangan VIP
                    </PrimaryButton>
                </div>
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

            <!-- Program Context & Requirements Bento Card -->
            <section class="mb-6 rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                <div class="grid gap-5 lg:grid-cols-12">
                    <div class="lg:col-span-8">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge tone="primary">{{ program.category || 'Umum' }}</StatusBadge>
                            <StatusBadge tone="secondary">Sasaran: {{ targetLabel }}</StatusBadge>
                            <StatusBadge :tone="isQuotaFull ? 'danger' : 'success'" dot>
                                {{ isQuotaFull ? 'Kuota Penuh' : `Sisa ${summary.remaining_quota} Kursi` }}
                            </StatusBadge>
                        </div>
                        <h2 class="mt-3 text-sm font-semibold text-ink">Persyaratan Kegiatan</h2>
                        <p class="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-secondary">
                            {{ program.requirements || 'Tidak ada persyaratan khusus yang dicantumkan.' }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-hairline bg-canvas p-4 lg:col-span-4">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-ink">Keterisian Kuota</span>
                            <span class="font-mono font-semibold text-ink tabular-nums">
                                {{ summary.accepted }} / {{ summary.quota }}
                            </span>
                        </div>
                        <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-white ring-1 ring-inset ring-hairline">
                            <div
                                class="h-full rounded-full transition-all"
                                :class="isQuotaFull ? 'bg-danger' : 'bg-gradient-to-r from-success to-secondary-500'"
                                :style="{ width: `${quotaPercent}%` }"
                            ></div>
                        </div>
                        <p class="mt-2 text-xs text-ink-secondary">
                            Tersisa <strong class="text-ink">{{ summary.remaining_quota }}</strong> dari {{ summary.quota }} kursi.
                        </p>
                        <p class="mt-1 text-xs text-ink-muted">
                            Pelaksanaan: {{ formatWib(program.starts_at) }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Row 1: 4 Bento KPI Cards -->
            <section aria-label="Ringkasan pendaftar program" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total pendaftar"
                    :value="String(summary.total)"
                    :badge="`${summary.umkm_count} UMKM · ${summary.mitra_count} Mitra`"
                    delta="Seluruh pengajuan &amp; undangan"
                    tone="primary"
                />
                <StatCard
                    label="Menunggu seleksi"
                    :value="String(summary.pending)"
                    badge="Perlu keputusan"
                    delta="Belum diterima atau ditolak"
                    tone="warning"
                />
                <StatCard
                    label="Diterima / terkonfirmasi"
                    :value="String(summary.accepted)"
                    :badge="`Maks ${summary.quota}`"
                    delta="Mengisi kuota kegiatan"
                    tone="success"
                />
                <StatCard
                    label="Sisa kuota"
                    :value="String(summary.remaining_quota)"
                    :badge="isQuotaFull ? 'Penuh' : 'Tersedia'"
                    :delta="`${summary.rejected} pendaftar ditolak`"
                    :tone="isQuotaFull ? 'danger' : 'secondary'"
                />
            </section>

            <!-- Applicant Table / List with Progressive Disclosure -->
            <section class="overflow-hidden rounded-2xl border border-hairline bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-hairline p-5">
                    <div>
                        <h2 class="text-base font-semibold text-ink">Daftar Pendaftar Program</h2>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Pilih Terima atau Tolak untuk melakukan seleksi. Klik Rincian untuk melihat catatan pendaftar dan kontak.
                        </p>
                    </div>

                    <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="applyFilters">
                        <label class="min-w-0 flex-1 sm:max-w-xs">
                            <span class="sr-only">Cari nama organisasi atau kontak</span>
                            <input
                                v-model="search"
                                type="search"
                                maxlength="150"
                                placeholder="Cari nama usaha, mitra, atau catatan…"
                                class="h-11 w-full rounded-full border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                            />
                        </label>

                        <label>
                            <span class="sr-only">Filter jenis peserta</span>
                            <select
                                v-model="participantType"
                                class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua jenis peserta</option>
                                <option value="umkm">UMKM</option>
                                <option value="mitra">Mitra Industri</option>
                            </select>
                        </label>

                        <label>
                            <span class="sr-only">Filter status seleksi</span>
                            <select
                                v-model="statusFilter"
                                class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua status</option>
                                <option value="pending">Menunggu Seleksi</option>
                                <option value="accepted">Diterima</option>
                                <option value="confirmed">Terkonfirmasi Hadir</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </label>

                        <SecondaryButton type="submit" class="min-h-11">Terapkan</SecondaryButton>
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="min-h-11 rounded-xl px-3 text-sm font-medium text-ink-secondary hover:bg-canvas"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <div v-if="!applications.data.length" class="p-10 text-center">
                    <h3 class="text-base font-semibold text-ink">
                        {{ summary.total ? 'Pendaftar tidak ditemukan' : 'Belum ada pendaftar pada program ini' }}
                    </h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        {{
                            summary.total
                                ? 'Coba ubah kata kunci pencarian atau filter status.'
                                : 'UMKM atau Mitra Industri yang mendaftar pada program ini akan muncul di sini.'
                        }}
                    </p>
                    <SecondaryButton v-if="hasActiveFilters" class="mt-5 min-h-11" @click="resetFilters">
                        Reset filter
                    </SecondaryButton>
                </div>

                <div v-else class="divide-y divide-hairline px-5">
                    <div
                        v-if="selectableIds.length > 0"
                        class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs"
                    >
                        <label class="inline-flex cursor-pointer items-center gap-2 font-medium text-ink">
                            <input
                                type="checkbox"
                                class="rounded border-hairline text-primary-600 focus:ring-primary-500"
                                :checked="allSelectableSelected"
                                @change="toggleSelectAll"
                            />
                            <span>Pilih semua ({{ selectableIds.length }})</span>
                        </label>

                        <div v-if="selectedIds.length > 0" class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-primary-700">{{ selectedIds.length }} dipilih</span>
                            <button
                                type="button"
                                class="inline-flex min-h-8 items-center rounded-lg bg-primary-600 px-3 font-semibold text-white hover:bg-primary-500 disabled:opacity-50"
                                :disabled="isQuotaFull"
                                @click="openBulkModal('accepted')"
                            >
                                Terima Massal
                            </button>
                            <button
                                type="button"
                                class="inline-flex min-h-8 items-center rounded-lg border border-danger/30 bg-white px-3 font-semibold text-danger-dark hover:bg-danger-light"
                                @click="openBulkModal('rejected')"
                            >
                                Tolak Massal
                            </button>
                        </div>
                    </div>

                    <article v-for="app in applications.data" :key="app.id" class="py-5">
                        <div class="grid items-center gap-4 lg:grid-cols-12">
                            <!-- Col 1: Checkbox, Organization & Participant Type -->
                            <div class="flex min-w-0 items-start gap-3 lg:col-span-4">
                                <input
                                    v-if="app.status !== 'confirmed'"
                                    v-model="selectedIds"
                                    type="checkbox"
                                    :value="app.id"
                                    :aria-label="`Pilih ${app.organization_name}`"
                                    class="mt-1 rounded border-hairline text-primary-600 focus:ring-primary-500"
                                />
                                <div class="min-w-0">
                                <h3 class="break-words text-sm font-semibold text-ink">
                                    {{ app.organization_name }}
                                </h3>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                    <StatusBadge :tone="app.participant_type === 'umkm' ? 'primary' : 'secondary'">
                                        {{ app.participant_type_label }}
                                    </StatusBadge>
                                    <StatusBadge v-if="app.is_verified" tone="success" dot>
                                        Terverifikasi Pemda
                                    </StatusBadge>
                                    <StatusBadge v-if="app.entry_type === 'vip_invitation'" tone="info">
                                        Undangan VIP
                                    </StatusBadge>
                                </div>
                                </div>
                            </div>

                            <!-- Col 2: Sector & Submission Date -->
                            <div class="text-xs text-ink-secondary lg:col-span-3">
                                <p class="font-medium text-ink">{{ app.sector_or_industry }}</p>
                                <p class="mt-1">Mendaftar: {{ formatWib(app.created_at) }}</p>
                            </div>

                            <!-- Col 3: Status -->
                            <div class="lg:col-span-2">
                                <StatusBadge :tone="statusBadge(app.status).tone" dot size="md">
                                    {{ statusBadge(app.status).label }}
                                </StatusBadge>
                            </div>

                            <!-- Col 4: Selection Actions + Rincian -->
                            <div class="flex flex-wrap items-center gap-2 lg:col-span-3 lg:justify-end">
                                <button
                                    v-if="app.status !== 'confirmed' && app.status !== 'accepted'"
                                    type="button"
                                    class="inline-flex min-h-9 items-center rounded-xl bg-primary-600 px-3 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50"
                                    :disabled="isQuotaFull"
                                    :title="isQuotaFull ? 'Kuota program sudah penuh' : 'Terima pendaftar'"
                                    @click="openDecisionModal(app, 'accepted')"
                                >
                                    Terima
                                </button>
                                <button
                                    v-if="app.status !== 'confirmed' && app.status !== 'rejected'"
                                    type="button"
                                    class="inline-flex min-h-9 items-center rounded-xl border border-danger/30 bg-white px-3 text-xs font-semibold text-danger-dark transition hover:bg-danger-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    @click="openDecisionModal(app, 'rejected')"
                                >
                                    Tolak
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex min-h-9 items-center rounded-xl border border-hairline bg-canvas px-3 text-xs font-medium text-ink-secondary hover:text-primary-700"
                                    :aria-expanded="expandedId === app.id"
                                    @click="toggleDetail(app.id)"
                                >
                                    {{ expandedId === app.id ? 'Tutup ▴' : 'Rincian ▾' }}
                                </button>
                            </div>
                        </div>

                        <!-- Progressive Disclosure Details -->
                        <div
                            v-if="expandedId === app.id"
                            class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-sm text-ink-secondary"
                        >
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Catatan pendaftar</h4>
                                    <p class="mt-1 whitespace-pre-wrap break-words">
                                        {{ app.application_note || 'Tidak ada catatan pendaftaran.' }}
                                    </p>
                                </div>
                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Informasi kontak &amp; wilayah</h4>
                                    <p class="mt-1">Penanggung jawab: <strong class="text-ink">{{ app.contact_name || '-' }}</strong></p>
                                    <p class="mt-0.5">Email: {{ app.contact_email || '-' }} · Telp: {{ app.contact_phone || '-' }}</p>
                                    <p v-if="app.location_or_website" class="mt-0.5">
                                        {{ app.participant_type === 'umkm' ? 'Wilayah' : 'Situs Web' }}: {{ app.location_or_website }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="app.reviewed_at || app.review_note" class="mt-4 border-t border-hairline pt-3 text-xs">
                                <span class="font-semibold text-ink">Catatan seleksi:</span>
                                {{ app.review_note || 'Tidak ada catatan.' }}
                                <span v-if="app.reviewed_at" class="block text-ink-muted">
                                    Diputuskan oleh {{ app.reviewer_name || 'Petugas Pemda' }} pada {{ formatWib(app.reviewed_at) }}
                                </span>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Pagination -->
                <nav
                    v-if="applications.last_page > 1"
                    aria-label="Halaman daftar pendaftar"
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
        </PemdaLayout>

        <!-- Decision Modal -->
        <Modal
            :show="!!decidingApplication"
            :closeable="!decisionForm.processing"
            max-width="md"
            aria-labelledby="decision-modal-title"
            @close="closeDecisionModal"
        >
            <form class="p-6" @submit.prevent="submitDecision">
                <h2 id="decision-modal-title" class="text-xl font-bold text-ink">
                    {{ decisionTarget === 'accepted' ? 'Terima pendaftar?' : 'Tolak pendaftar?' }}
                </h2>
                <p class="mt-2 text-sm text-ink-secondary">
                    <strong>{{ decidingApplication?.organization_name }}</strong>
                    ({{ decidingApplication?.participant_type_label }})
                    <span v-if="decisionTarget === 'accepted'">
                        akan diterima. Sisa kuota saat ini: <strong>{{ summary.remaining_quota }}</strong> kursi.
                    </span>
                    <span v-else>
                        akan ditandai sebagai ditolak pada seleksi program ini.
                    </span>
                </p>

                <div class="mt-4">
                    <InputLabel for="review_note" value="Catatan peninjauan (opsional)" />
                    <textarea
                        id="review_note"
                        ref="noteInput"
                        v-model="decisionForm.review_note"
                        rows="3"
                        maxlength="2000"
                        :placeholder="
                            decisionTarget === 'accepted'
                                ? 'Contoh: Profil dan persyaratan sesuai kriteria program.'
                                : 'Contoh: Belum memenuhi persyaratan domisili atau kuota terbatas.'
                        "
                        class="mt-1.5 block w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                        :disabled="decisionForm.processing"
                    />
                    <InputError
                        :message="decisionForm.errors.review_note || decisionForm.errors.decision || decisionForm.errors.status"
                        class="mt-1.5"
                    />
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-11" :disabled="decisionForm.processing" @click="closeDecisionModal">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton
                        v-if="decisionTarget === 'accepted'"
                        type="submit"
                        class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500 disabled:opacity-50"
                        :disabled="decisionForm.processing"
                    >
                        {{ decisionForm.processing ? 'Memproses…' : 'Ya, Terima Peserta' }}
                    </PrimaryButton>
                    <button
                        v-else
                        type="submit"
                        class="min-h-11 rounded-xl bg-danger px-4 text-sm font-semibold text-white hover:bg-danger-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                        :disabled="decisionForm.processing"
                    >
                        {{ decisionForm.processing ? 'Memproses…' : 'Ya, Tolak Peserta' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Bulk Decision Modal (KSA-122) -->
        <Modal
            :show="!!bulkTarget"
            :closeable="!bulkForm.processing"
            max-width="md"
            aria-labelledby="bulk-decision-modal-title"
            @close="closeBulkModal"
        >
            <form class="p-6" @submit.prevent="submitBulkDecision">
                <h2 id="bulk-decision-modal-title" class="text-xl font-bold text-ink">
                    {{ bulkTarget === 'accepted' ? `Terima ${selectedIds.length} pendaftar terpilih?` : `Tolak ${selectedIds.length} pendaftar terpilih?` }}
                </h2>
                <p class="mt-2 text-sm text-ink-secondary">
                    Keputusan akan diterapkan secara atomik. Sisa kuota saat ini: <strong>{{ summary.remaining_quota }}</strong> kursi.
                </p>

                <div class="mt-4">
                    <InputLabel for="bulk_review_note" value="Catatan peninjauan massal (opsional)" />
                    <textarea
                        id="bulk_review_note"
                        v-model="bulkForm.review_note"
                        rows="3"
                        maxlength="2000"
                        class="mt-1.5 block w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                        :disabled="bulkForm.processing"
                    />
                    <InputError
                        :message="bulkForm.errors.application_ids || bulkForm.errors.status || bulkForm.errors.review_note"
                        class="mt-1.5"
                    />
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-11" :disabled="bulkForm.processing" @click="closeBulkModal">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton
                        v-if="bulkTarget === 'accepted'"
                        type="submit"
                        class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500 disabled:opacity-50"
                        :disabled="bulkForm.processing"
                    >
                        {{ bulkForm.processing ? 'Memproses…' : 'Ya, Terima Terpilih' }}
                    </PrimaryButton>
                    <button
                        v-else
                        type="submit"
                        class="min-h-11 rounded-xl bg-danger px-4 text-sm font-semibold text-white hover:bg-danger-dark disabled:opacity-50"
                        :disabled="bulkForm.processing"
                    >
                        {{ bulkForm.processing ? 'Memproses…' : 'Ya, Tolak Terpilih' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Invite VIP Modal -->
        <Modal
            :show="showInviteModal"
            max-width="lg"
            aria-labelledby="invite-vip-title"
            @close="showInviteModal = false"
        >
            <div class="p-6">
                <InviteVipModal
                    v-if="showInviteModal"
                    :program="program"
                    :candidates="inviteCandidates"
                    @cancel="showInviteModal = false"
                    @sent="showInviteModal = false"
                />
            </div>
        </Modal>
    </div>
</template>
