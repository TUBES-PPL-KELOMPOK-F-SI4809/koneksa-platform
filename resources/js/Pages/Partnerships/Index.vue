<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import CollaborationProgressTimeline from '@/Components/CollaborationProgressTimeline.vue';

const props = defineProps({
    partnerships: {
        type: Object,
        required: true,
    },
    counts: {
        type: Object,
        required: true,
    },
    cooperation_types: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ status: 'all', search: '', cooperation_type_id: '', period_from: '', period_to: '' }),
    },
    user_role: {
        type: String,
        required: true,
    },
    status: {
        type: String,
        default: '',
    },
});

const statusFilter = ref(props.filters.status ?? 'all');
const search = ref(props.filters.search ?? '');
const cooperationTypeFilter = ref(props.filters.cooperation_type_id ?? '');
const periodFrom = ref(props.filters.period_from ?? '');
const periodTo = ref(props.filters.period_to ?? '');
const searchInput = ref(null);
const feedbackVisible = ref(true);
const showAdvancedFilters = ref(
    Boolean(props.filters.cooperation_type_id || props.filters.period_from || props.filters.period_to),
);
const expanded = ref(
    new Set(props.partnerships.data.filter((p) => p.bilateral?.awaiting_my_confirmation).map((p) => p.id)),
);
const isOpen = (id) => expanded.value.has(id);
function toggleOpen(id) {
    const next = new Set(expanded.value);
    next.has(id) ? next.delete(id) : next.add(id);
    expanded.value = next;
}

const activeLayout = computed(() => {
    if (props.user_role === 'umkm') return UmkmLayout;
    if (props.user_role === 'mitra') return MitraLayout;
    if (props.user_role === 'pemda') return PemdaLayout;
    return AuthenticatedLayout;
});

const guideSteps = [
    {
        title: '1. Tinjau riwayat & kesepakatan',
        description: 'Periksa proposal yang diterima, ringkasan kesepakatan, dan status kemitraan saat ini.',
    },
    {
        title: '2. Ajukan perubahan status',
        description: 'Ajukan status menjadi Berjalan, Selesai, atau Dihentikan bila diperlukan.',
    },
    {
        title: '3. Konfirmasi bilateral',
        description: 'Status kemitraan resmi berubah hanya setelah disetujui oleh UMKM dan Mitra Industri.',
    },
];

const transitionModal = ref(null);
const transitionForm = useForm({
    target_status: '',
    note: '',
});

const respondModal = ref(null);
const respondForm = useForm({
    decision: 'approve',
    note: '',
});

const hasActiveFilters = computed(() =>
    Boolean(
        search.value.trim() ||
        statusFilter.value !== 'all' ||
        cooperationTypeFilter.value ||
        periodFrom.value ||
        periodTo.value,
    ),
);

function applyFilters() {
    router.get(
        route('partnerships.index'),
        {
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
            search: search.value.trim() || undefined,
            cooperation_type_id: cooperationTypeFilter.value || undefined,
            period_from: periodFrom.value || undefined,
            period_to: periodTo.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    statusFilter.value = 'all';
    search.value = '';
    cooperationTypeFilter.value = '';
    periodFrom.value = '';
    periodTo.value = '';
    applyFilters();
}

async function openTransitionModal(item, action) {
    transitionForm.clearErrors();
    transitionForm.target_status = action.value;
    transitionForm.note = '';
    transitionModal.value = { item, action };

    await nextTick();
    document.getElementById('transition-note')?.focus();
}

function closeTransitionModal() {
    if (transitionForm.processing) return;
    transitionModal.value = null;
}

function submitTransition() {
    if (!transitionModal.value) return;
    transitionForm.post(route('partnerships.transition', transitionModal.value.item.id), {
        preserveScroll: true,
        onSuccess: () => {
            transitionModal.value = null;
            transitionForm.reset();
        },
    });
}

async function openRespondModal(item, decision) {
    respondForm.clearErrors();
    respondForm.decision = decision;
    respondForm.note = '';
    respondModal.value = { item, decision };

    await nextTick();
    document.getElementById('respond-note')?.focus();
}

function closeRespondModal() {
    if (respondForm.processing) return;
    respondModal.value = null;
}

function submitRespond() {
    if (!respondModal.value) return;
    respondForm.post(route('partnerships.transition.respond', respondModal.value.item.id), {
        preserveScroll: true,
        onSuccess: () => {
            respondModal.value = null;
            respondForm.reset();
        },
    });
}

function cancelOwnTransition(item) {
    respondForm.decision = 'cancel';
    respondForm.note = '';
    respondForm.post(route('partnerships.transition.respond', item.id), {
        preserveScroll: true,
    });
}

function handleShortcut(event) {
    if (
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target?.matches('input, textarea, select, [contenteditable="true"]') &&
        !transitionModal.value &&
        !respondModal.value
    ) {
        event.preventDefault();
        searchInput.value?.focus();
    }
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
        statusFilter.value = value?.status ?? 'all';
        search.value = value?.search ?? '';
    },
);

onMounted(() => document.addEventListener('keydown', handleShortcut));
onUnmounted(() => document.removeEventListener('keydown', handleShortcut));
</script>

<template>
    <div>
        <Head title="Riwayat & Status Kemitraan" />

        <component
            :is="activeLayout"
            title="Status Kemitraan"
            subtitle="Pantau ringkasan kesepakatan dan kelola perubahan status kemitraan secara bilateral."
            guide-title="Panduan status kemitraan"
            guide-description="Tiga langkah pengelolaan kemitraan bilateral antara UMKM dan Mitra Industri."
            :guide-steps="guideSteps"
        >
            <template #header-actions>
                <Link v-if="user_role === 'pemda'" :href="route('pemda.partnership-results.index')">
                    <SecondaryButton>Rekap Hasil Kemitraan</SecondaryButton>
                </Link>
                <Link v-else :href="route('proposals.index')">
                    <SecondaryButton>Ke Inbox Proposal</SecondaryButton>
                </Link>
            </template>

            <div class="space-y-6">
                <div
                    v-if="status && feedbackVisible"
                    role="status"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-success/30 bg-lightsuccess px-4 py-3 text-xs font-semibold text-success-emphasis"
                >
                    <span>{{ status }}</span>
                    <button
                        type="button"
                        class="rounded-full px-2.5 py-1 hover:bg-card/60"
                        @click="feedbackVisible = false"
                    >
                        Tutup
                    </button>
                </div>

                <div
                    v-if="counts.awaiting_my_confirmation > 0"
                    role="status"
                    class="rounded-2xl border border-secondary/30 bg-lightsecondary px-4 py-3 text-sm text-ink"
                >
                    <span class="font-semibold text-secondary-ink">
                        Ada {{ counts.awaiting_my_confirmation }} permintaan perubahan status kemitraan
                    </span>
                    yang menunggu konfirmasi persetujuan dari Anda.
                </div>

                <section aria-label="Ringkasan kemitraan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Total riwayat proposal"
                        :value="counts.total"
                        badge="Semua"
                        delta="Proposal & kemitraan Anda"
                        tone="secondary"
                    />
                    <StatCard
                        label="Siap dimulai"
                        :value="counts.accepted"
                        badge="Diterima"
                        delta="Menunggu konfirmasi berjalan"
                        tone="info"
                    />
                    <StatCard
                        label="Sedang berjalan"
                        :value="counts.ongoing"
                        badge="Aktif"
                        delta="Kemitraan berlangsung"
                        tone="primary"
                    />
                    <StatCard
                        label="Selesai"
                        :value="counts.completed"
                        :badge="counts.terminated ? `${counts.terminated} dihentikan` : 'Tuntas'"
                        delta="Disetujui kedua pihak"
                        tone="success"
                    />
                </section>

                <section aria-label="Filter riwayat kemitraan" class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                    <form class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" role="search" @submit.prevent="applyFilters">
                        <div class="flex flex-1 flex-wrap items-center gap-3">
                            <label class="w-full sm:w-80">
                                <span class="sr-only">Cari kemitraan</span>
                                <input
                                    ref="searchInput"
                                    v-model="search"
                                    type="search"
                                    maxlength="150"
                                    placeholder="Cari judul, UMKM, atau mitra… (/)"
                                    class="h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary"
                                />
                            </label>
                            <label>
                                <span class="sr-only">Filter status kemitraan</span>
                                <select
                                    v-model="statusFilter"
                                    class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs font-medium text-ink focus:border-primary focus:ring-primary"
                                    @change="applyFilters"
                                >
                                    <option value="all">Semua status</option>
                                    <option value="accepted">Diterima (Siap Dimulai)</option>
                                    <option value="ongoing">Sedang Berjalan</option>
                                    <option value="completed">Selesai</option>
                                    <option value="terminated">Dihentikan</option>
                                    <option value="pending">Menunggu Respon Proposal</option>
                                    <option value="rejected">Ditolak</option>
                                </select>
                            </label>
                            <button
                                type="button"
                                class="inline-flex h-10 items-center gap-1.5 rounded-full border border-hairline bg-canvas px-4 text-xs font-medium text-ink-muted hover:text-ink"
                                :aria-expanded="showAdvancedFilters"
                                @click="showAdvancedFilters = !showAdvancedFilters"
                            >
                                Filter lanjutan {{ showAdvancedFilters ? '▴' : '▾' }}
                            </button>
                            <template v-if="showAdvancedFilters">
                            <label v-if="cooperation_types.length">
                                <span class="sr-only">Filter jenis kerja sama</span>
                                <select
                                    v-model="cooperationTypeFilter"
                                    class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs font-medium text-ink focus:border-primary focus:ring-primary"
                                    @change="applyFilters"
                                >
                                    <option value="">Semua jenis kerja sama</option>
                                    <option v-for="ct in cooperation_types" :key="ct.id" :value="String(ct.id)">
                                        {{ ct.name }}
                                    </option>
                                </select>
                            </label>
                            <label class="flex items-center gap-1.5 text-xs text-ink-muted">
                                <span class="sr-only">Periode mulai</span>
                                <input
                                    v-model="periodFrom"
                                    type="date"
                                    title="Periode mulai"
                                    class="h-10 rounded-full border border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                                />
                            </label>
                            <label class="flex items-center gap-1.5 text-xs text-ink-muted">
                                <span class="sr-only">Periode akhir</span>
                                <input
                                    v-model="periodTo"
                                    type="date"
                                    title="Periode akhir"
                                    class="h-10 rounded-full border border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                                />
                            </label>
                            </template>
                        </div>

                        <div class="flex items-center gap-2">
                            <SecondaryButton type="submit">Terapkan</SecondaryButton>
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="rounded-full px-3 py-2 text-xs font-semibold text-brand-ink hover:bg-lightprimary"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </section>

                <section aria-label="Daftar kartu status kemitraan" class="space-y-4">
                    <div
                        v-if="!partnerships.data.length"
                        class="rounded-2xl border border-hairline bg-card p-10 text-center shadow-card"
                    >
                        <h2 class="text-base font-semibold text-ink">Belum ada data kemitraan</h2>
                        <p class="mx-auto mt-2 max-w-md text-xs text-ink-muted">
                            {{
                                hasActiveFilters
                                    ? 'Tidak ada riwayat proposal atau kemitraan yang cocok dengan filter saat ini.'
                                    : 'Ajukan atau terima proposal kolaborasi terlebih dahulu agar status kemitraan dapat dikelola bersama.'
                            }}
                        </p>
                        <div class="mt-5 flex justify-center gap-2">
                            <SecondaryButton v-if="hasActiveFilters" type="button" @click="resetFilters">
                                Reset Filter
                            </SecondaryButton>
                            <Link v-else :href="route('proposals.index')">
                                <PrimaryButton type="button">Buka Proposal Kolaborasi</PrimaryButton>
                            </Link>
                        </div>
                    </div>

                    <article
                        v-for="item in partnerships.data"
                        :key="item.id"
                        class="rounded-2xl border bg-card p-5 shadow-card transition"
                        :class="item.bilateral.awaiting_my_confirmation ? 'border-secondary ring-1 ring-secondary/30' : 'border-hairline'"
                    >
                        <div class="flex flex-col gap-3 border-b border-hairline pb-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <StatusBadge :tone="item.status_tone" dot size="sm">
                                        {{ item.status_label }}
                                    </StatusBadge>
                                    <span
                                        v-if="item.cooperation_type"
                                        class="rounded-full bg-lightprimary px-2.5 py-0.5 text-[11px] font-semibold text-brand-ink"
                                    >
                                        {{ item.cooperation_type.name }}
                                    </span>
                                </div>

                                <h2 class="line-clamp-2 break-words text-base font-bold text-ink sm:text-lg">{{ item.title }}</h2>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-muted">
                                    <span>UMKM: <strong class="text-ink">{{ item.business?.name || '-' }}</strong></span>
                                    <span>Mitra: <strong class="text-ink">{{ item.partner?.organization_name || '-' }}</strong></span>
                                    <span>Diajukan {{ item.created_at_human }}</span>
                                    <span v-if="item.started_at_human">· Mulai {{ item.started_at_human }}</span>
                                    <span v-if="item.completed_at_human" class="font-medium text-success-emphasis">
                                        · Selesai {{ item.completed_at_human }}
                                    </span>
                                    <span v-if="item.terminated_at_human" class="font-medium text-error-emphasis">
                                        · Dihentikan {{ item.terminated_at_human }}
                                    </span>
                                </div>
                            </div>

                            <div
                                v-if="item.bilateral.has_pending_transition"
                                class="shrink-0 rounded-full border border-warning/30 bg-lightwarning px-3.5 py-1.5 text-xs font-semibold text-warning-emphasis"
                            >
                                Menunggu persetujuan → {{ item.bilateral.pending_transition_label }}
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <div
                                v-if="['accepted', 'ongoing', 'completed', 'terminated'].includes(item.status)"
                                class="flex min-w-[160px] flex-1 items-center gap-2"
                                :title="`Progres terakhir ${item.latest_progress ?? 0}%`"
                            >
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-hairline">
                                    <div class="h-full rounded-full bg-primary" :style="{ width: `${item.latest_progress ?? 0}%` }" />
                                </div>
                                <span class="font-mono text-xs font-semibold text-ink-muted">{{ item.latest_progress ?? 0 }}%</span>
                            </div>
                            <p v-else class="flex-1 text-xs text-ink-muted">Belum ada progres kerja sama.</p>
                            <button
                                v-if="item.bilateral.awaiting_my_confirmation && !isOpen(item.id)"
                                type="button"
                                class="inline-flex h-8 items-center rounded-full border border-secondary/40 bg-lightsecondary px-3 text-xs font-semibold text-secondary-ink hover:opacity-90"
                                @click="toggleOpen(item.id)"
                            >
                                Tinjau permintaan
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 items-center gap-1 rounded-full border border-hairline bg-canvas px-3 text-xs font-semibold text-ink-muted hover:text-ink"
                                :aria-expanded="isOpen(item.id)"
                                @click="toggleOpen(item.id)"
                            >
                                {{ isOpen(item.id) ? 'Sembunyikan rincian ▴' : 'Rincian ▾' }}
                            </button>
                        </div>

                        <div v-if="isOpen(item.id)" class="mt-4 grid gap-4 lg:grid-cols-12">
                            <div class="space-y-3 lg:col-span-7">
                                <div class="rounded-xl border border-hairline bg-canvas p-4 text-xs">
                                    <h3 class="font-semibold uppercase tracking-wider text-ink-muted">
                                        Ringkasan Kesepakatan &amp; Riwayat
                                    </h3>
                                    <p class="mt-2 whitespace-pre-line leading-relaxed text-ink-secondary">
                                        {{ item.agreement_summary || item.description }}
                                    </p>
                                    <div
                                        v-if="item.target_goals || item.period_start || item.period_end"
                                        class="mt-3 grid gap-2 border-t border-hairline pt-2.5 sm:grid-cols-2"
                                    >
                                        <div v-if="item.target_goals">
                                            <span class="font-semibold text-ink">Target Kolaborasi:</span>
                                            <p class="text-ink-muted">{{ item.target_goals }}</p>
                                        </div>
                                        <div v-if="item.period_start || item.period_end">
                                            <span class="font-semibold text-ink">Periode:</span>
                                            <p class="text-ink-muted">
                                                {{ item.period_start || '-' }} s.d. {{ item.period_end || '-' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div v-if="item.response_note" class="mt-3 border-t border-hairline pt-2.5">
                                        <span class="font-semibold text-ink">Catatan Persetujuan Proposal:</span>
                                        <p class="mt-0.5 text-ink-muted">{{ item.response_note }}</p>
                                    </div>
                                    <div v-if="item.collaboration_id || item.can_record_agreement" class="mt-3 flex flex-wrap gap-2 border-t border-hairline pt-2.5">
                                        <Link
                                            v-if="item.collaboration_id"
                                            :href="route('collaborations.show', item.collaboration_id)"
                                            class="inline-flex h-8 items-center rounded-full border border-primary/30 bg-lightprimary px-3 text-xs font-semibold text-brand-ink transition hover:opacity-90"
                                        >
                                            Lihat Detail Kesepakatan
                                        </Link>
                                        <Link
                                            v-else-if="item.can_record_agreement"
                                            :href="route('collaborations.create', { proposal_id: item.id })"
                                            class="inline-flex h-8 items-center rounded-full bg-primary px-3 text-xs font-semibold text-primary-foreground transition hover:bg-primary-emphasis"
                                        >
                                            Catat Kesepakatan &amp; Target
                                        </Link>
                                    </div>
                                </div>
                            </div>

                            <div class="lg:col-span-5">
                                <div class="rounded-xl border border-hairline bg-canvas/50 p-4">
                                    <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                        Persetujuan Kedua Pihak
                                    </h3>

                                    <div class="mt-3 grid grid-cols-2 gap-2.5 text-xs">
                                        <div
                                            class="rounded-xl border p-2.5"
                                            :class="item.bilateral.umkm_confirmed ? 'border-success/30 bg-lightsuccess' : 'border-hairline bg-card'"
                                        >
                                            <p class="font-semibold text-ink">UMKM</p>
                                            <p class="mt-0.5 text-[11px] text-ink-muted">
                                                {{ item.bilateral.umkm_confirmed ? 'Sudah mengonfirmasi' : 'Menunggu konfirmasi' }}
                                            </p>
                                        </div>
                                        <div
                                            class="rounded-xl border p-2.5"
                                            :class="item.bilateral.mitra_confirmed ? 'border-success/30 bg-lightsuccess' : 'border-hairline bg-card'"
                                        >
                                            <p class="font-semibold text-ink">Mitra Industri</p>
                                            <p class="mt-0.5 text-[11px] text-ink-muted">
                                                {{ item.bilateral.mitra_confirmed ? 'Sudah mengonfirmasi' : 'Menunggu konfirmasi' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div
                                        v-if="item.bilateral.has_pending_transition"
                                        class="mt-3 space-y-3 rounded-xl border border-secondary/30 bg-lightsecondary p-3 text-xs"
                                    >
                                        <div>
                                            <p class="font-semibold text-ink">
                                                Permintaan ke: {{ item.bilateral.pending_transition_label }}
                                            </p>
                                            <p class="mt-0.5 text-ink-muted">
                                                Diajukan oleh {{ item.bilateral.transition_requested_by_name }}
                                                <span v-if="item.bilateral.transition_requested_at_human">
                                                    ({{ item.bilateral.transition_requested_at_human }})
                                                </span>
                                            </p>
                                            <p v-if="item.bilateral.transition_note" class="mt-1.5 rounded-lg bg-card p-2 text-ink-secondary">
                                                "{{ item.bilateral.transition_note }}"
                                            </p>
                                        </div>

                                        <div v-if="item.bilateral.awaiting_my_confirmation" class="flex flex-wrap gap-2">
                                            <PrimaryButton
                                                type="button"
                                                class="h-9 px-3.5 text-xs"
                                                @click="openRespondModal(item, 'approve')"
                                            >
                                                Setujui Perubahan Status
                                            </PrimaryButton>
                                            <DangerButton
                                                type="button"
                                                class="h-9 px-3.5 text-xs"
                                                @click="openRespondModal(item, 'reject')"
                                            >
                                                Tolak
                                            </DangerButton>
                                        </div>

                                        <div v-else-if="item.bilateral.requested_by_me" class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-medium text-secondary-ink">
                                                Menunggu persetujuan pihak mitra terkait…
                                            </span>
                                            <SecondaryButton
                                                type="button"
                                                class="h-8 px-3 text-xs"
                                                :disabled="respondForm.processing"
                                                @click="cancelOwnTransition(item)"
                                            >
                                                Batalkan Permintaan
                                            </SecondaryButton>
                                        </div>
                                    </div>

                                    <div v-else-if="item.bilateral.can_manage" class="mt-3 space-y-2">
                                        <p class="text-xs text-ink-muted">
                                            Pilih perubahan status yang ingin diajukan ke pihak mitra:
                                        </p>
                                        <div class="flex flex-wrap gap-2">
                                            <button
                                                v-for="action in item.bilateral.allowed_next_statuses"
                                                :key="action.value"
                                                type="button"
                                                class="inline-flex h-9 items-center rounded-full px-3.5 text-xs font-semibold transition"
                                                :class="{
                                                    'bg-primary text-primary-foreground hover:bg-primary-emphasis': action.tone === 'primary',
                                                    'bg-success text-pop-ink hover:opacity-90': action.tone === 'success',
                                                    'border border-error/30 bg-lighterror text-error-emphasis hover:opacity-90': action.tone === 'danger',
                                                }"
                                                @click="openTransitionModal(item, action)"
                                            >
                                                {{ action.label }}
                                            </button>
                                        </div>
                                    </div>

                                    <div v-else class="mt-3 text-xs text-ink-muted">
                                        <template v-if="item.status === 'pending' || item.status === 'rejected'">
                                            Kemitraan hanya dapat dilanjutkan setelah proposal diterima.
                                        </template>
                                        <template v-else-if="item.status === 'completed'">
                                            Kemitraan telah selesai atas persetujuan kedua pihak.
                                        </template>
                                        <template v-else-if="item.status === 'terminated'">
                                            Kemitraan telah dihentikan atas persetujuan kedua pihak.
                                        </template>
                                        <template v-else>
                                            Mode pemantauan hanya-baca.
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="isOpen(item.id) && ['accepted', 'ongoing', 'completed', 'terminated'].includes(item.status)"
                            class="mt-4 border-t border-hairline pt-4"
                        >
                            <CollaborationProgressTimeline
                                :proposal-id="item.id"
                                :updates="item.updates || []"
                                :total-updates-count="item.updates_count ?? 0"
                                :latest-progress="item.latest_progress ?? 0"
                                :can-add-update="Boolean(item.can_add_update)"
                                :compact="true"
                            />
                        </div>

                        <div
                            v-if="isOpen(item.id) && (['ongoing', 'completed'].includes(item.status) || item.result)"
                            class="mt-4 flex flex-col gap-3 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold uppercase tracking-wider text-ink-muted">
                                        Hasil Kolaborasi
                                    </span>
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
                                        Belum Dicatat
                                    </StatusBadge>
                                </div>
                                <p v-if="item.result" class="line-clamp-2 text-ink-muted">
                                    {{ item.result.result_summary }}
                                </p>
                                <p v-else class="text-ink-muted">
                                    Catat hasil kolaborasi, realisasi kegiatan, dan pencapaian target kerja sama.
                                </p>
                            </div>

                            <Link
                                :href="route('partnerships.result.show', item.id)"
                                class="inline-flex h-9 shrink-0 items-center justify-center rounded-full px-4 text-xs font-semibold transition"
                                :class="
                                    item.result
                                        ? 'border border-hairline bg-card text-ink hover:bg-muted'
                                        : item.can_record_result
                                            ? 'bg-primary text-primary-foreground hover:bg-primary-emphasis'
                                            : 'border border-hairline bg-card text-ink-muted'
                                "
                            >
                                {{ item.result ? 'Lihat Hasil Kolaborasi' : item.can_record_result ? 'Catat Hasil Kolaborasi' : 'Detail Hasil' }}
                            </Link>
                        </div>
                    </article>

                    <nav
                        v-if="partnerships.links && partnerships.links.length > 3"
                        aria-label="Navigasi halaman kemitraan"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-hairline bg-card px-5 py-4 text-xs shadow-card"
                    >
                        <p class="text-ink-muted">
                            Menampilkan {{ partnerships.from }}–{{ partnerships.to }} dari {{ partnerships.total }} riwayat
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <template v-for="(link, idx) in partnerships.links" :key="idx">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-full border px-3 font-medium transition"
                                    :class="
                                        link.active
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-hairline bg-card text-ink-muted hover:bg-muted'
                                    "
                                >
                                    <span v-html="link.label"></span>
                                </Link>
                                <span
                                    v-else
                                    class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-full border border-hairline bg-canvas px-3 text-ink-muted"
                                    v-html="link.label"
                                ></span>
                            </template>
                        </div>
                    </nav>
                </section>
            </div>

            <Modal :show="Boolean(transitionModal)" max-width="lg" @close="closeTransitionModal">
                <form class="p-6" @submit.prevent="submitTransition">
                    <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-brand-ink">
                                Konfirmasi Bilateral Kemitraan
                            </p>
                            <h2 class="mt-1 text-lg font-semibold text-ink">{{ transitionModal?.action.label }}</h2>
                            <p class="mt-0.5 text-sm text-ink-muted">{{ transitionModal?.item.title }}</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-full px-3 py-1 text-sm font-medium text-ink-muted hover:bg-muted"
                            @click="closeTransitionModal"
                        >
                            Tutup
                        </button>
                    </div>

                    <p class="mt-4 rounded-xl border border-hairline bg-canvas p-3 text-xs leading-relaxed text-ink-muted">
                        Setelah Anda mengonfirmasi, permintaan akan dikirim ke pihak mitra terkait. Status kemitraan hanya akan berubah setelah kedua pihak menyetujuinya.
                    </p>

                    <div class="mt-4">
                        <InputLabel for="transition-note" value="Catatan Perubahan Status (Opsional)" />
                        <textarea
                            id="transition-note"
                            v-model="transitionForm.note"
                            rows="3"
                            maxlength="1000"
                            placeholder="Tuliskan catatan kesepakatan mulai berjalan, ringkasan penyelesaian, atau alasan penghentian..."
                            class="mt-1.5 block w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                        ></textarea>
                        <InputError class="mt-1.5" :message="transitionForm.errors.note || transitionForm.errors.target_status" />
                    </div>

                    <div class="mt-6 flex justify-end gap-2.5 border-t border-hairline pt-4">
                        <SecondaryButton type="button" :disabled="transitionForm.processing" @click="closeTransitionModal">
                            Batal
                        </SecondaryButton>
                        <PrimaryButton type="submit" :disabled="transitionForm.processing">
                            {{ transitionForm.processing ? 'Mengirim…' : 'Konfirmasi & Kirim Permintaan' }}
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>

            <Modal :show="Boolean(respondModal)" max-width="lg" @close="closeRespondModal">
                <form class="p-6" @submit.prevent="submitRespond">
                    <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-secondary-ink">
                                Persetujuan Pihak Kedua
                            </p>
                            <h2 class="mt-1 text-lg font-semibold text-ink">
                                {{
                                    respondModal?.decision === 'approve'
                                        ? `Setujui Status: ${respondModal?.item.bilateral.pending_transition_label}`
                                        : `Tolak Perubahan Status: ${respondModal?.item.bilateral.pending_transition_label}`
                                }}
                            </h2>
                            <p class="mt-0.5 text-sm text-ink-muted">{{ respondModal?.item.title }}</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-full px-3 py-1 text-sm font-medium text-ink-muted hover:bg-muted"
                            @click="closeRespondModal"
                        >
                            Tutup
                        </button>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="respond-note" value="Catatan Tanggapan (Opsional)" />
                        <textarea
                            id="respond-note"
                            v-model="respondForm.note"
                            rows="3"
                            maxlength="1000"
                            placeholder="Tambahkan catatan persetujuan atau alasan penolakan perubahan status..."
                            class="mt-1.5 block w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                        ></textarea>
                        <InputError class="mt-1.5" :message="respondForm.errors.note || respondForm.errors.decision" />
                    </div>

                    <div class="mt-6 flex justify-end gap-2.5 border-t border-hairline pt-4">
                        <SecondaryButton type="button" :disabled="respondForm.processing" @click="closeRespondModal">
                            Batal
                        </SecondaryButton>
                        <DangerButton v-if="respondModal?.decision === 'reject'" type="submit" :disabled="respondForm.processing">
                            {{ respondForm.processing ? 'Memproses…' : 'Ya, Tolak Permintaan' }}
                        </DangerButton>
                        <PrimaryButton v-else type="submit" :disabled="respondForm.processing">
                            {{ respondForm.processing ? 'Memproses…' : 'Setujui Perubahan Status' }}
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </component>
    </div>
</template>
