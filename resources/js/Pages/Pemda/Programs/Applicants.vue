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
import DangerButton from '@/Components/DangerButton.vue';
import ProgramQuotaProgressWidget from '@/Components/ProgramQuotaProgressWidget.vue';
import InviteVipModal from './Partials/InviteVipModal.vue';
import UnifiedAttendanceTable from './Partials/UnifiedAttendanceTable.vue';

const props = defineProps({
    program: {
        type: Object,
        required: true,
    },
    applications: {
        type: Object,
        required: true,
    },
    attendanceRoster: {
        type: Array,
        default: () => [],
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
    activeView: {
        type: String,
        default: 'selection',
    },
    status: {
        type: String,
        default: null,
    },
});

const search = ref(props.filters.search ?? '');
const participantType = ref(props.filters.participant_type ?? 'all');
const entryType = ref(props.filters.entry_type ?? 'all');
const statusFilter = ref(props.filters.status ?? 'all');
const currentView = ref(props.activeView ?? 'selection');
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
    { title: '1. Periksa persyaratan & jenis peserta', description: 'Tinjau profil pendaftar (UMKM atau Mitra Industri), status verifikasi, dan catatan pendaftaran.' },
    { title: '2. Perhatikan batas kuota', description: 'Pastikan sisa kuota tersedia sebelum menyetujui peserta agar kapasitas kegiatan tidak terlampaui.' },
    { title: '3. Tetapkan keputusan seleksi', description: 'Klik Terima atau Tolak beserta catatan peninjauan; hasil langsung terlihat oleh pendaftar.' },
];

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        participantType.value !== 'all' ||
        entryType.value !== 'all' ||
        statusFilter.value !== 'all',
);

const isQuotaFull = computed(() => props.summary.remaining_quota <= 0);

const selectableIds = computed(() =>
    props.applications.data.filter((app) => app.status !== 'confirmed').map((app) => app.id),
);

const allSelectableSelected = computed(
    () => selectableIds.value.length > 0 && selectableIds.value.every((id) => selectedIds.value.includes(id)),
);

function toggleSelectAll(event) {
    selectedIds.value = event.target.checked ? [...selectableIds.value] : [];
}

function openBulkModal(targetStatus) {
    if (!selectedIds.value.length) return;
    bulkForm.clearErrors();
    bulkTarget.value = targetStatus;
    bulkForm.application_ids = [...selectedIds.value];
    bulkForm.status = targetStatus;
    bulkForm.review_note = '';
}

function closeBulkModal() {
    if (bulkForm.processing) return;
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
    if (props.program.target_participant === 'mitra') return 'Mitra Industri';
    if (props.program.target_participant === 'both') return 'UMKM & Mitra Industri';
    return 'UMKM';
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
    if (!iso) return '-';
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
            entry_type: entryType.value !== 'all' ? entryType.value : undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
            view: currentView.value !== 'selection' ? currentView.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    search.value = '';
    participantType.value = 'all';
    entryType.value = 'all';
    statusFilter.value = 'all';
    router.get(
        route('pemda.programs.applicants.index', props.program.id),
        { view: currentView.value !== 'selection' ? currentView.value : undefined },
        { preserveScroll: true, replace: true },
    );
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
    if (decisionForm.processing) return;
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
        entryType.value = value.entry_type ?? 'all';
        statusFilter.value = value.status ?? 'all';
    },
);

watch(
    () => props.activeView,
    (value) => {
        if (value) currentView.value = value;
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
            <template #header-actions>
                <Link :href="route('pemda.programs.index')">
                    <SecondaryButton>← Daftar Program</SecondaryButton>
                </Link>
                <PrimaryButton
                    type="button"
                    :disabled="program.status !== 'published' || isQuotaFull"
                    :title="
                        program.status !== 'published'
                            ? 'Publikasikan program terlebih dahulu untuk mengirim undangan VIP'
                            : isQuotaFull
                              ? 'Kuota program sudah penuh'
                              : 'Kirim undangan khusus VIP'
                    "
                    @click="showInviteModal = true"
                >
                    + Kirim Undangan VIP
                </PrimaryButton>
            </template>

            <div class="space-y-6">
                <div
                    v-if="status && feedbackVisible"
                    role="status"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
                >
                    <span>{{ status }}</span>
                    <button type="button" class="rounded-full px-3 py-1 text-xs font-semibold hover:bg-card/60" @click="feedbackVisible = false">
                        Tutup
                    </button>
                </div>

                <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                    <div class="grid gap-5 lg:grid-cols-12">
                        <div class="lg:col-span-7">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge tone="primary">{{ program.category || 'Umum' }}</StatusBadge>
                                <StatusBadge tone="secondary">Sasaran: {{ targetLabel }}</StatusBadge>
                                <StatusBadge :tone="isQuotaFull ? 'danger' : 'success'" dot>
                                    {{ isQuotaFull ? 'Kuota Penuh' : `Sisa ${summary.remaining_quota} Kursi` }}
                                </StatusBadge>
                            </div>
                            <h2 class="mt-3 text-sm font-bold text-ink">Persyaratan Kegiatan</h2>
                            <p class="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-muted">
                                {{ program.requirements || 'Tidak ada persyaratan khusus yang dicantumkan.' }}
                            </p>
                        </div>

                        <div class="lg:col-span-5">
                            <ProgramQuotaProgressWidget :summary="summary" :program="program" />
                        </div>
                    </div>
                </section>

                <section aria-label="Ringkasan peserta dan kuota program" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Total terdaftar"
                        :value="summary.registered ?? summary.total"
                        :badge="`${summary.application_registered ?? 0} Umum · ${summary.vip_invited ?? 0} VIP`"
                        :delta="`${summary.umkm_count} UMKM · ${summary.mitra_count} Mitra`"
                        tone="primary"
                    />
                    <StatCard
                        label="Diterima (seleksi)"
                        :value="summary.accepted_only ?? summary.accepted"
                        badge="Pendaftaran umum"
                        :delta="`${summary.pending} menunggu keputusan`"
                        tone="success"
                    />
                    <StatCard
                        label="Terkonfirmasi (VIP)"
                        :value="summary.confirmed ?? 0"
                        badge="Undangan VIP"
                        delta="Kehadiran terkonfirmasi peserta"
                        tone="secondary"
                    />
                    <StatCard
                        label="Sisa kuota"
                        :value="summary.remaining_quota"
                        :badge="`${summary.occupied_quota ?? summary.accepted} / ${summary.quota} Terisi`"
                        :delta="`${summary.rejected} ditolak`"
                        :tone="isQuotaFull ? 'danger' : 'warning'"
                    />
                </section>

                <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline bg-canvas/50 px-5 py-3">
                        <div class="inline-flex flex-wrap items-center gap-1 rounded-full bg-muted p-1" role="tablist" aria-label="Tampilan manajemen peserta">
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="currentView === 'selection'"
                                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition"
                                :class="currentView === 'selection' ? 'bg-card text-brand-ink shadow-xs' : 'text-ink-muted hover:text-ink'"
                                @click="currentView = 'selection'"
                            >
                                <span>Semua Peserta &amp; Seleksi</span>
                                <span class="rounded-full bg-lightprimary px-2 py-0.5 font-mono text-[11px] font-bold text-brand-ink tabular-nums">
                                    {{ summary.registered ?? summary.total }}
                                </span>
                            </button>

                            <button
                                type="button"
                                role="tab"
                                :aria-selected="currentView === 'attendance'"
                                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition"
                                :class="currentView === 'attendance' ? 'bg-card text-brand-ink shadow-xs' : 'text-ink-muted hover:text-ink'"
                                @click="currentView = 'attendance'"
                            >
                                <span>Daftar Hadir Gabungan</span>
                                <span class="rounded-full bg-lightsecondary px-2 py-0.5 font-mono text-[11px] font-bold text-secondary-ink tabular-nums">
                                    {{ attendanceRoster.length }}
                                </span>
                            </button>
                        </div>

                        <p class="text-xs text-ink-muted">
                            Kursi terisi:
                            <strong class="font-mono text-ink tabular-nums">{{ summary.occupied_quota ?? summary.accepted }} / {{ summary.quota }}</strong>
                        </p>
                    </div>

                    <UnifiedAttendanceTable
                        v-if="currentView === 'attendance'"
                        :roster="attendanceRoster"
                        :quota="summary.quota"
                        @inspect-all="currentView = 'selection'"
                    />

                    <template v-else>
                        <div class="flex flex-col gap-4 border-b border-hairline p-5">
                            <div>
                                <h2 class="text-base font-bold text-ink">Daftar Pendaftar &amp; Undangan Program</h2>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Kelola peserta dari pendaftaran umum maupun undangan VIP. Pilih Terima atau Tolak sesuai persyaratan dan sisa kuota.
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
                                        class="h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                                    />
                                </label>

                                <label>
                                    <span class="sr-only">Filter jalur peserta</span>
                                    <select
                                        v-model="entryType"
                                        class="h-10 rounded-full border border-hairline bg-canvas pl-4 pr-9 text-xs text-ink focus:border-primary focus:ring-primary"
                                        @change="applyFilters"
                                    >
                                        <option value="all">Semua jalur masuk</option>
                                        <option value="application">Pendaftaran Umum</option>
                                        <option value="vip_invitation">Undangan VIP</option>
                                    </select>
                                </label>

                                <label>
                                    <span class="sr-only">Filter jenis peserta</span>
                                    <select
                                        v-model="participantType"
                                        class="h-10 rounded-full border border-hairline bg-canvas pl-4 pr-9 text-xs text-ink focus:border-primary focus:ring-primary"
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
                                        class="h-10 rounded-full border border-hairline bg-canvas pl-4 pr-9 text-xs text-ink focus:border-primary focus:ring-primary"
                                        @change="applyFilters"
                                    >
                                        <option value="all">Semua status</option>
                                        <option value="pending">Menunggu Seleksi</option>
                                        <option value="attending">Siap Hadir (Diterima &amp; VIP)</option>
                                        <option value="accepted">Diterima (Seleksi)</option>
                                        <option value="confirmed">Terkonfirmasi Hadir (VIP)</option>
                                        <option value="rejected">Ditolak</option>
                                    </select>
                                </label>

                                <SecondaryButton type="submit">Terapkan</SecondaryButton>
                                <button
                                    v-if="hasActiveFilters"
                                    type="button"
                                    class="rounded-full px-3 py-2 text-xs font-semibold text-brand-ink hover:bg-lightprimary"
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
                            <p class="mx-auto mt-2 max-w-md text-xs text-ink-muted">
                                {{
                                    summary.total
                                        ? 'Coba ubah kata kunci pencarian atau filter status.'
                                        : 'UMKM atau Mitra Industri yang mendaftar pada program ini akan muncul di sini.'
                                }}
                            </p>
                            <SecondaryButton v-if="hasActiveFilters" class="mt-5" @click="resetFilters">Reset filter</SecondaryButton>
                        </div>

                        <div v-else class="divide-y divide-hairline px-5">
                            <div v-if="selectableIds.length > 0" class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
                                <label class="inline-flex cursor-pointer items-center gap-2 font-medium text-ink">
                                    <input
                                        type="checkbox"
                                        class="rounded border-hairline text-brand-ink focus:ring-primary"
                                        :checked="allSelectableSelected"
                                        @change="toggleSelectAll"
                                    />
                                    <span>Pilih semua ({{ selectableIds.length }})</span>
                                </label>

                                <div v-if="selectedIds.length > 0" class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-brand-ink">{{ selectedIds.length }} dipilih</span>
                                    <PrimaryButton type="button" class="h-8 px-3 text-xs" :disabled="isQuotaFull" @click="openBulkModal('accepted')">
                                        Terima Massal
                                    </PrimaryButton>
                                    <DangerButton type="button" class="h-8 px-3 text-xs" @click="openBulkModal('rejected')">
                                        Tolak Massal
                                    </DangerButton>
                                </div>
                            </div>

                            <article v-for="app in applications.data" :key="app.id" class="py-5">
                                <div class="grid items-center gap-4 lg:grid-cols-12">
                                    <div class="flex min-w-0 items-start gap-3 lg:col-span-4">
                                        <input
                                            v-if="app.status !== 'confirmed'"
                                            v-model="selectedIds"
                                            type="checkbox"
                                            :value="app.id"
                                            :aria-label="`Pilih ${app.organization_name}`"
                                            class="mt-1 rounded border-hairline text-brand-ink focus:ring-primary"
                                        />
                                        <div class="min-w-0">
                                            <h3 class="line-clamp-2 break-words text-sm font-bold text-ink">{{ app.organization_name }}</h3>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                <StatusBadge :tone="app.participant_type === 'umkm' ? 'primary' : 'secondary'">
                                                    {{ app.participant_type_label }}
                                                </StatusBadge>
                                                <StatusBadge v-if="app.is_verified" tone="success" dot>Terverifikasi Pemda</StatusBadge>
                                                <StatusBadge v-if="app.entry_type === 'vip_invitation'" tone="info">Undangan VIP</StatusBadge>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-xs text-ink-muted lg:col-span-3">
                                        <p class="font-medium text-ink">{{ app.sector_or_industry }}</p>
                                        <p class="mt-1">Mendaftar: {{ formatWib(app.created_at) }}</p>
                                    </div>

                                    <div class="lg:col-span-2">
                                        <StatusBadge :tone="statusBadge(app.status).tone" dot size="md">
                                            {{ statusBadge(app.status).label }}
                                        </StatusBadge>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 lg:col-span-3 lg:justify-end">
                                        <PrimaryButton
                                            v-if="app.status !== 'confirmed' && app.status !== 'accepted'"
                                            type="button"
                                            class="h-8 px-3 text-xs"
                                            :disabled="isQuotaFull"
                                            :title="isQuotaFull ? 'Kuota program sudah penuh' : 'Terima pendaftar'"
                                            @click="openDecisionModal(app, 'accepted')"
                                        >
                                            Terima
                                        </PrimaryButton>
                                        <DangerButton
                                            v-if="app.status !== 'confirmed' && app.status !== 'rejected'"
                                            type="button"
                                            class="h-8 px-3 text-xs"
                                            @click="openDecisionModal(app, 'rejected')"
                                        >
                                            Tolak
                                        </DangerButton>
                                        <SecondaryButton
                                            type="button"
                                            class="h-8 px-3 text-xs"
                                            :aria-expanded="expandedId === app.id"
                                            @click="toggleDetail(app.id)"
                                        >
                                            {{ expandedId === app.id ? 'Tutup ▴' : 'Rincian ▾' }}
                                        </SecondaryButton>
                                    </div>
                                </div>

                                <div v-if="expandedId === app.id" class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-sm text-ink-muted">
                                    <div class="grid gap-4 md:grid-cols-2">
                                        <div>
                                            <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Catatan pendaftar</h4>
                                            <p class="mt-1 whitespace-pre-wrap break-words">{{ app.application_note || 'Tidak ada catatan pendaftaran.' }}</p>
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
                                        <span v-if="app.reviewed_at" class="block text-ink-subtle">
                                            Diputuskan oleh {{ app.reviewer_name || 'Petugas Pemda' }} pada {{ formatWib(app.reviewed_at) }}
                                        </span>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <nav
                            v-if="applications.last_page > 1"
                            aria-label="Halaman daftar pendaftar"
                            class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline p-5 text-xs"
                        >
                            <Link
                                v-if="applications.prev_page_url"
                                :href="applications.prev_page_url"
                                class="rounded-full px-3 py-2 font-semibold text-brand-ink hover:bg-lightprimary"
                            >
                                ← Sebelumnya
                            </Link>
                            <span v-else class="px-3 py-2 text-ink-muted">← Sebelumnya</span>

                            <p class="text-ink-muted">Halaman {{ applications.current_page }} dari {{ applications.last_page }}</p>

                            <Link
                                v-if="applications.next_page_url"
                                :href="applications.next_page_url"
                                class="rounded-full px-3 py-2 font-semibold text-brand-ink hover:bg-lightprimary"
                            >
                                Berikutnya →
                            </Link>
                            <span v-else class="px-3 py-2 text-ink-muted">Berikutnya →</span>
                        </nav>
                    </template>
                </section>
            </div>
        </PemdaLayout>

        <Modal :show="!!decidingApplication" :closeable="!decisionForm.processing" max-width="md" aria-labelledby="decision-modal-title" @close="closeDecisionModal">
            <form class="p-6" @submit.prevent="submitDecision">
                <h2 id="decision-modal-title" class="text-xl font-bold text-ink">
                    {{ decisionTarget === 'accepted' ? 'Terima pendaftar?' : 'Tolak pendaftar?' }}
                </h2>
                <p class="mt-2 text-sm text-ink-muted">
                    <strong class="text-ink">{{ decidingApplication?.organization_name }}</strong>
                    ({{ decidingApplication?.participant_type_label }})
                    <span v-if="decisionTarget === 'accepted'">
                        akan diterima. Sisa kuota saat ini: <strong class="text-ink">{{ summary.remaining_quota }}</strong> kursi.
                    </span>
                    <span v-else>akan ditandai sebagai ditolak pada seleksi program ini.</span>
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
                        class="mt-1.5 block w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                        :disabled="decisionForm.processing"
                    />
                    <InputError :message="decisionForm.errors.review_note || decisionForm.errors.decision || decisionForm.errors.status" class="mt-1.5" />
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton type="button" :disabled="decisionForm.processing" @click="closeDecisionModal">Batal</SecondaryButton>
                    <PrimaryButton v-if="decisionTarget === 'accepted'" type="submit" :disabled="decisionForm.processing">
                        {{ decisionForm.processing ? 'Memproses…' : 'Ya, Terima Peserta' }}
                    </PrimaryButton>
                    <DangerButton v-else type="submit" :disabled="decisionForm.processing">
                        {{ decisionForm.processing ? 'Memproses…' : 'Ya, Tolak Peserta' }}
                    </DangerButton>
                </div>
            </form>
        </Modal>

        <Modal :show="!!bulkTarget" :closeable="!bulkForm.processing" max-width="md" aria-labelledby="bulk-decision-modal-title" @close="closeBulkModal">
            <form class="p-6" @submit.prevent="submitBulkDecision">
                <h2 id="bulk-decision-modal-title" class="text-xl font-bold text-ink">
                    {{ bulkTarget === 'accepted' ? `Terima ${selectedIds.length} pendaftar terpilih?` : `Tolak ${selectedIds.length} pendaftar terpilih?` }}
                </h2>
                <p class="mt-2 text-sm text-ink-muted">
                    Keputusan akan diterapkan secara atomik. Sisa kuota saat ini: <strong class="text-ink">{{ summary.remaining_quota }}</strong> kursi.
                </p>

                <div class="mt-4">
                    <InputLabel for="bulk_review_note" value="Catatan peninjauan massal (opsional)" />
                    <textarea
                        id="bulk_review_note"
                        v-model="bulkForm.review_note"
                        rows="3"
                        maxlength="2000"
                        class="mt-1.5 block w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                        :disabled="bulkForm.processing"
                    />
                    <InputError :message="bulkForm.errors.application_ids || bulkForm.errors.status || bulkForm.errors.review_note" class="mt-1.5" />
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton type="button" :disabled="bulkForm.processing" @click="closeBulkModal">Batal</SecondaryButton>
                    <PrimaryButton v-if="bulkTarget === 'accepted'" type="submit" :disabled="bulkForm.processing">
                        {{ bulkForm.processing ? 'Memproses…' : 'Ya, Terima Terpilih' }}
                    </PrimaryButton>
                    <DangerButton v-else type="submit" :disabled="bulkForm.processing">
                        {{ bulkForm.processing ? 'Memproses…' : 'Ya, Tolak Terpilih' }}
                    </DangerButton>
                </div>
            </form>
        </Modal>

        <Modal :show="showInviteModal" max-width="lg" aria-labelledby="invite-vip-title" @close="showInviteModal = false">
            <div class="p-6">
                <InviteVipModal
                    :program="program"
                    :candidates="inviteCandidates"
                    @cancel="showInviteModal = false"
                    @sent="showInviteModal = false"
                />
            </div>
        </Modal>
    </div>
</template>
