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
    filters: {
        type: Object,
        default: () => ({ status: 'all', search: '' }),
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
const searchInput = ref(null);
const feedbackVisible = ref(true);

const activeLayout = computed(() => {
    if (props.user_role === 'umkm') {
        return UmkmLayout;
    }
    if (props.user_role === 'mitra') {
        return MitraLayout;
    }
    if (props.user_role === 'pemda') {
        return PemdaLayout;
    }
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

// Modal Ajukan Perubahan Status (Tahap 1)
const transitionModal = ref(null); // { item, action }
const transitionForm = useForm({
    target_status: '',
    note: '',
});

// Modal Respon Permintaan Bilateral (Tahap 2)
const respondModal = ref(null); // { item, decision }
const respondForm = useForm({
    decision: 'approve',
    note: '',
});

const hasActiveFilters = computed(() => Boolean(search.value.trim() || statusFilter.value !== 'all'));

function applyFilters() {
    router.get(
        route('partnerships.index'),
        {
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
            search: search.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    statusFilter.value = 'all';
    search.value = '';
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
    if (transitionForm.processing) {
        return;
    }
    transitionModal.value = null;
}

function submitTransition() {
    if (!transitionModal.value) {
        return;
    }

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
    if (respondForm.processing) {
        return;
    }
    respondModal.value = null;
}

function submitRespond() {
    if (!respondModal.value) {
        return;
    }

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
            title="Riwayat Proposal & Status Kemitraan"
            subtitle="Pantau ringkasan kesepakatan dan kelola perubahan status kemitraan secara bilateral bersama pihak mitra terkait."
            guide-title="Panduan status kemitraan"
            guide-description="Tiga langkah pengelolaan kemitraan bilateral antara UMKM dan Mitra Industri."
            :guide-steps="guideSteps"
        >
            <template #search>
                <span class="text-sm text-ink-secondary">Pengelolaan kemitraan bilateral</span>
            </template>

            <template #header-actions>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="user_role === 'pemda'"
                        :href="route('pemda.partnership-results.index')"
                        class="inline-flex min-h-11 items-center rounded-xl border border-primary-200 bg-primary-50 px-4 text-xs font-semibold text-primary-700 transition hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Rekap Hasil Kemitraan
                    </Link>
                    <Link
                        v-else
                        :href="route('proposals.index')"
                        class="inline-flex min-h-11 items-center rounded-xl border border-hairline bg-white px-4 text-xs font-semibold text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Ke Inbox Proposal
                    </Link>
                </div>
            </template>

            <div class="space-y-6">
                <!-- Flash Feedback Banner -->
                <div
                    v-if="status && feedbackVisible"
                    role="status"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-success/25 bg-success-light px-4 py-3 text-sm font-medium text-success-dark"
                >
                    <span>{{ status }}</span>
                    <button
                        type="button"
                        class="min-h-9 rounded-lg px-3 text-xs font-semibold hover:bg-white/60"
                        @click="feedbackVisible = false"
                    >
                        Tutup
                    </button>
                </div>

                <!-- Server Error Banner -->
                <div
                    v-if="$page.props.errors?.target_status || $page.props.errors?.decision"
                    role="alert"
                    class="rounded-2xl border border-danger/25 bg-danger-light px-4 py-3 text-sm font-medium text-danger-dark"
                >
                    {{ $page.props.errors.target_status || $page.props.errors.decision }}
                </div>

                <!-- Alert Permintaan Konfirmasi Menunggu -->
                <div
                    v-if="counts.awaiting_my_confirmation > 0"
                    role="status"
                    class="rounded-2xl border border-secondary-200 bg-secondary-50 p-4 text-sm text-secondary-900"
                >
                    <span class="font-semibold">
                        Ada {{ counts.awaiting_my_confirmation }} permintaan perubahan status kemitraan
                    </span>
                    yang menunggu konfirmasi persetujuan dari Anda.
                </div>

                <!-- KPI Bento Row -->
                <section aria-label="Ringkasan kemitraan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Total riwayat proposal"
                        :value="String(counts.total)"
                        badge="Semua"
                        delta="Proposal & kemitraan Anda"
                        tone="secondary"
                    />
                    <StatCard
                        label="Siap dimulai"
                        :value="String(counts.accepted)"
                        badge="Diterima"
                        delta="Menunggu konfirmasi berjalan"
                        tone="info"
                    />
                    <StatCard
                        label="Sedang berjalan"
                        :value="String(counts.ongoing)"
                        badge="Aktif"
                        delta="Kemitraan berlangsung"
                        tone="primary"
                    />
                    <StatCard
                        label="Selesai"
                        :value="String(counts.completed)"
                        :badge="counts.terminated ? `${counts.terminated} dihentikan` : 'Tuntas'"
                        delta="Disetujui kedua pihak"
                        tone="success"
                    />
                </section>

                <!-- Search & Filter Panel -->
                <section aria-label="Filter riwayat kemitraan" class="rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                    <form class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" role="search" @submit.prevent="applyFilters">
                        <div class="flex flex-1 flex-wrap items-center gap-3">
                            <label class="w-full sm:w-72">
                                <span class="sr-only">Cari kemitraan</span>
                                <input
                                    ref="searchInput"
                                    v-model="search"
                                    type="search"
                                    maxlength="150"
                                    placeholder="Cari judul, UMKM, atau mitra… /"
                                    class="h-11 w-full rounded-full border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                                />
                            </label>
                            <label>
                                <span class="sr-only">Filter status kemitraan</span>
                                <select
                                    v-model="statusFilter"
                                    class="h-11 rounded-xl border-hairline bg-canvas px-3 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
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
                        </div>

                        <div class="flex items-center gap-2">
                            <SecondaryButton type="submit" class="min-h-11">
                                Terapkan
                            </SecondaryButton>
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="min-h-11 rounded-xl px-3 text-xs font-semibold text-primary-700 hover:bg-primary-50"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Partnership Status Cards -->
                <section aria-label="Daftar kartu status kemitraan" class="space-y-4">
                    <div
                        v-if="!partnerships.data.length"
                        class="rounded-2xl border border-hairline bg-white p-10 text-center shadow-xs"
                    >
                        <h2 class="text-base font-semibold text-ink">
                            Belum ada data kemitraan
                        </h2>
                        <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                            {{
                                hasActiveFilters
                                    ? 'Tidak ada riwayat proposal atau kemitraan yang cocok dengan filter saat ini.'
                                    : 'Ajukan atau terima proposal kolaborasi terlebih dahulu agar status kemitraan dapat dikelola bersama.'
                            }}
                        </p>
                        <div class="mt-5 flex justify-center gap-2">
                            <SecondaryButton v-if="hasActiveFilters" type="button" class="min-h-11" @click="resetFilters">
                                Reset Filter
                            </SecondaryButton>
                            <Link
                                v-else
                                :href="route('proposals.index')"
                                class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-xs font-semibold text-white hover:bg-primary-500"
                            >
                                Buka Proposal Kolaborasi
                            </Link>
                        </div>
                    </div>

                    <article
                        v-for="item in partnerships.data"
                        :key="item.id"
                        class="rounded-2xl border bg-white p-5 shadow-xs transition"
                        :class="item.bilateral.awaiting_my_confirmation ? 'border-secondary-300 ring-1 ring-secondary-200' : 'border-hairline'"
                    >
                        <!-- Card Top Header -->
                        <div class="flex flex-col gap-3 border-b border-hairline pb-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <StatusBadge :tone="item.status_tone" dot size="sm">
                                        {{ item.status_label }}
                                    </StatusBadge>
                                    <span
                                        v-if="item.cooperation_type"
                                        class="rounded-full bg-primary-50 px-2.5 py-0.5 text-[11px] font-semibold text-primary-700"
                                    >
                                        {{ item.cooperation_type.name }}
                                    </span>
                                </div>

                                <h2 class="text-base font-semibold text-ink sm:text-lg">
                                    {{ item.title }}
                                </h2>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-secondary">
                                    <span>
                                        UMKM: <strong class="text-ink">{{ item.business?.name || '-' }}</strong>
                                    </span>
                                    <span>
                                        Mitra: <strong class="text-ink">{{ item.partner?.organization_name || '-' }}</strong>
                                    </span>
                                    <span class="text-ink-muted">Diajukan {{ item.created_at_human }}</span>
                                    <span v-if="item.started_at_human" class="text-ink-muted">
                                        · Mulai {{ item.started_at_human }}
                                    </span>
                                    <span v-if="item.completed_at_human" class="text-success-dark font-medium">
                                        · Selesai {{ item.completed_at_human }}
                                    </span>
                                    <span v-if="item.terminated_at_human" class="text-danger-dark font-medium">
                                        · Dihentikan {{ item.terminated_at_human }}
                                    </span>
                                </div>
                            </div>

                            <!-- Quick Pending Confirmation Pill -->
                            <div
                                v-if="item.bilateral.has_pending_transition"
                                class="shrink-0 rounded-xl border border-warning/30 bg-warning-light px-3 py-2 text-xs font-semibold text-warning-dark"
                            >
                                Menunggu persetujuan → {{ item.bilateral.pending_transition_label }}
                            </div>
                        </div>

                        <!-- Ringkasan Kesepakatan & Riwayat Proposal (FR-17.1) -->
                        <div class="mt-4 grid gap-4 lg:grid-cols-12">
                            <div class="space-y-3 lg:col-span-7">
                                <div class="rounded-xl border border-hairline bg-canvas/70 p-4 text-xs">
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
                                            <p class="text-ink-secondary">{{ item.target_goals }}</p>
                                        </div>
                                        <div v-if="item.period_start || item.period_end">
                                            <span class="font-semibold text-ink">Periode:</span>
                                            <p class="text-ink-secondary">
                                                {{ item.period_start || '-' }} s.d. {{ item.period_end || '-' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div v-if="item.response_note" class="mt-3 border-t border-hairline pt-2.5">
                                        <span class="font-semibold text-ink">Catatan Persetujuan Proposal:</span>
                                        <p class="mt-0.5 text-ink-secondary">{{ item.response_note }}</p>
                                    </div>
                                    <div v-if="item.collaboration_id || item.can_record_agreement" class="mt-3 flex flex-wrap gap-2 border-t border-hairline pt-2.5">
                                        <Link
                                            v-if="item.collaboration_id"
                                            :href="route('collaborations.show', item.collaboration_id)"
                                            class="inline-flex min-h-8 items-center rounded-lg border border-primary-200 bg-primary-50 px-3 text-xs font-semibold text-primary-700 hover:bg-primary-100"
                                        >
                                            Lihat Detail Kesepakatan
                                        </Link>
                                        <Link
                                            v-else-if="item.can_record_agreement"
                                            :href="route('collaborations.create', { proposal_id: item.id })"
                                            class="inline-flex min-h-8 items-center rounded-lg bg-primary-600 px-3 text-xs font-semibold text-white hover:bg-primary-500"
                                        >
                                            Catat Kesepakatan &amp; Target
                                        </Link>
                                    </div>
                                </div>
                            </div>

                            <!-- Panel Status Persetujuan Bilateral (FR-17.2) -->
                            <div class="lg:col-span-5">
                                <div class="rounded-xl border border-hairline bg-white p-4">
                                    <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                        Persetujuan Kedua Pihak
                                    </h3>

                                    <div class="mt-3 grid grid-cols-2 gap-2.5 text-xs">
                                        <div
                                            class="rounded-xl border p-2.5"
                                            :class="
                                                item.bilateral.umkm_confirmed
                                                    ? 'border-success/30 bg-success-light/60'
                                                    : 'border-hairline bg-canvas/60'
                                            "
                                        >
                                            <p class="font-semibold text-ink">UMKM</p>
                                            <p class="mt-0.5 text-[11px] text-ink-secondary">
                                                {{ item.bilateral.umkm_confirmed ? 'Sudah mengonfirmasi' : 'Menunggu konfirmasi' }}
                                            </p>
                                        </div>
                                        <div
                                            class="rounded-xl border p-2.5"
                                            :class="
                                                item.bilateral.mitra_confirmed
                                                    ? 'border-success/30 bg-success-light/60'
                                                    : 'border-hairline bg-canvas/60'
                                            "
                                        >
                                            <p class="font-semibold text-ink">Mitra Industri</p>
                                            <p class="mt-0.5 text-[11px] text-ink-secondary">
                                                {{ item.bilateral.mitra_confirmed ? 'Sudah mengonfirmasi' : 'Menunggu konfirmasi' }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Kondisi 1: Ada permintaan perubahan status tertunda -->
                                    <div
                                        v-if="item.bilateral.has_pending_transition"
                                        class="mt-3 space-y-3 rounded-xl border border-secondary-200 bg-secondary-50/70 p-3 text-xs"
                                    >
                                        <div>
                                            <p class="font-semibold text-ink">
                                                Permintaan ke: {{ item.bilateral.pending_transition_label }}
                                            </p>
                                            <p class="mt-0.5 text-ink-secondary">
                                                Diajukan oleh {{ item.bilateral.transition_requested_by_name }}
                                                <span v-if="item.bilateral.transition_requested_at_human">
                                                    ({{ item.bilateral.transition_requested_at_human }})
                                                </span>
                                            </p>
                                            <p v-if="item.bilateral.transition_note" class="mt-1.5 rounded-lg bg-white p-2 text-ink-secondary">
                                                "{{ item.bilateral.transition_note }}"
                                            </p>
                                        </div>

                                        <div v-if="item.bilateral.awaiting_my_confirmation" class="flex flex-wrap gap-2">
                                            <PrimaryButton
                                                type="button"
                                                class="min-h-10 rounded-xl bg-primary-600 text-xs hover:bg-primary-500"
                                                @click="openRespondModal(item, 'approve')"
                                            >
                                                Setujui Perubahan Status
                                            </PrimaryButton>
                                            <DangerButton
                                                type="button"
                                                class="min-h-10 rounded-xl text-xs"
                                                @click="openRespondModal(item, 'reject')"
                                            >
                                                Tolak
                                            </DangerButton>
                                        </div>

                                        <div v-else-if="item.bilateral.requested_by_me" class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-medium text-secondary-800">
                                                Menunggu persetujuan pihak mitra terkait…
                                            </span>
                                            <SecondaryButton
                                                type="button"
                                                class="min-h-9 text-xs"
                                                :disabled="respondForm.processing"
                                                @click="cancelOwnTransition(item)"
                                            >
                                                Batalkan Permintaan
                                            </SecondaryButton>
                                        </div>
                                    </div>

                                    <!-- Kondisi 2: Belum ada permintaan tertunda & bisa dikelola (accepted / ongoing) -->
                                    <div v-else-if="item.bilateral.can_manage" class="mt-3 space-y-2">
                                        <p class="text-xs text-ink-secondary">
                                            Pilih perubahan status yang ingin diajukan ke pihak mitra:
                                        </p>
                                        <div class="flex flex-wrap gap-2">
                                            <button
                                                v-for="action in item.bilateral.allowed_next_statuses"
                                                :key="action.value"
                                                type="button"
                                                class="inline-flex min-h-10 items-center rounded-xl px-3.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                                :class="{
                                                    'bg-primary-600 text-white hover:bg-primary-500': action.tone === 'primary',
                                                    'bg-success text-white hover:opacity-90': action.tone === 'success',
                                                    'border border-danger/30 bg-danger-light text-danger-dark hover:bg-danger/10': action.tone === 'danger',
                                                }"
                                                @click="openTransitionModal(item, action)"
                                            >
                                                {{ action.label }}
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Kondisi 3: Proposal belum diterima (BR-06) atau sudah selesai/dihentikan -->
                                    <div v-else class="mt-3 text-xs text-ink-muted">
                                        <template v-if="item.status === 'pending' || item.status === 'rejected'">
                                            Kemitraan hanya dapat dilanjutkan setelah proposal diterima (BR-06).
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

                        <!-- Linimasa Perkembangan Progres (FR-25) -->
                        <div
                            v-if="['accepted', 'ongoing', 'completed', 'terminated'].includes(item.status)"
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

                        <!-- Hasil Kolaborasi & Pencapaian Target (FR-30) -->
                        <div
                            v-if="['ongoing', 'completed'].includes(item.status) || item.result"
                            class="mt-4 flex flex-col gap-3 rounded-xl border border-hairline bg-canvas/70 p-4 text-xs sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold uppercase tracking-wider text-ink-muted">
                                        Hasil Kolaborasi (FR-30)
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
                                <p v-if="item.result" class="line-clamp-2 text-ink-secondary">
                                    {{ item.result.result_summary }}
                                </p>
                                <p v-else class="text-ink-muted">
                                    Catat hasil kolaborasi, realisasi kegiatan, dan pencapaian target kerja sama.
                                </p>
                            </div>

                            <Link
                                :href="route('partnerships.result.show', item.id)"
                                class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl px-3.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                :class="
                                    item.can_record_result && !item.result
                                        ? 'bg-primary-600 text-white hover:bg-primary-500'
                                        : 'border border-hairline bg-white text-ink hover:bg-canvas'
                                "
                            >
                                {{ item.result ? 'Lihat Hasil Kolaborasi' : item.can_record_result ? 'Catat Hasil Kolaborasi' : 'Detail Hasil' }}
                            </Link>
                        </div>
                    </article>

                    <!-- Pagination -->
                    <nav
                        v-if="partnerships.links && partnerships.links.length > 3"
                        aria-label="Navigasi halaman kemitraan"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-hairline bg-white px-5 py-4 text-xs shadow-xs"
                    >
                        <p class="text-ink-muted">
                            Menampilkan {{ partnerships.from }}–{{ partnerships.to }} dari {{ partnerships.total }} riwayat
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

            <!-- Modal Pengajuan Perubahan Status (Tahap 1) -->
            <Modal :show="Boolean(transitionModal)" max-width="lg" @close="closeTransitionModal">
                <form class="p-6" @submit.prevent="submitTransition">
                    <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-primary-700">
                                Konfirmasi Bilateral Kemitraan
                            </p>
                            <h2 class="mt-1 text-lg font-semibold text-ink">
                                {{ transitionModal?.action.label }}
                            </h2>
                            <p class="mt-0.5 text-sm text-ink-secondary">
                                {{ transitionModal?.item.title }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="min-h-9 rounded-lg px-2.5 text-sm font-medium text-ink-muted hover:bg-canvas"
                            @click="closeTransitionModal"
                        >
                            Tutup
                        </button>
                    </div>

                    <p class="mt-4 rounded-xl border border-hairline bg-canvas p-3 text-xs leading-relaxed text-ink-secondary">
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
                            class="mt-1.5 block w-full rounded-xl border-hairline bg-white text-sm shadow-xs focus:border-primary-500 focus:ring-primary-500"
                        ></textarea>
                        <InputError class="mt-1.5" :message="transitionForm.errors.note || transitionForm.errors.target_status" />
                    </div>

                    <div class="mt-6 flex justify-end gap-2.5 border-t border-hairline pt-4">
                        <SecondaryButton
                            type="button"
                            class="min-h-11"
                            :disabled="transitionForm.processing"
                            @click="closeTransitionModal"
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton
                            type="submit"
                            class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500"
                            :disabled="transitionForm.processing"
                        >
                            {{ transitionForm.processing ? 'Mengirim…' : 'Konfirmasi & Kirim Permintaan' }}
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>

            <!-- Modal Respon Persetujuan Bilateral (Tahap 2) -->
            <Modal :show="Boolean(respondModal)" max-width="lg" @close="closeRespondModal">
                <form class="p-6" @submit.prevent="submitRespond">
                    <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-secondary-700">
                                Persetujuan Pihak Kedua
                            </p>
                            <h2 class="mt-1 text-lg font-semibold text-ink">
                                {{
                                    respondModal?.decision === 'approve'
                                        ? `Setujui Status: ${respondModal?.item.bilateral.pending_transition_label}`
                                        : `Tolak Perubahan Status: ${respondModal?.item.bilateral.pending_transition_label}`
                                }}
                            </h2>
                            <p class="mt-0.5 text-sm text-ink-secondary">
                                {{ respondModal?.item.title }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="min-h-9 rounded-lg px-2.5 text-sm font-medium text-ink-muted hover:bg-canvas"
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
                            class="mt-1.5 block w-full rounded-xl border-hairline bg-white text-sm shadow-xs focus:border-primary-500 focus:ring-primary-500"
                        ></textarea>
                        <InputError class="mt-1.5" :message="respondForm.errors.note || respondForm.errors.decision" />
                    </div>

                    <div class="mt-6 flex justify-end gap-2.5 border-t border-hairline pt-4">
                        <SecondaryButton
                            type="button"
                            class="min-h-11"
                            :disabled="respondForm.processing"
                            @click="closeRespondModal"
                        >
                            Batal
                        </SecondaryButton>
                        <DangerButton
                            v-if="respondModal?.decision === 'reject'"
                            type="submit"
                            class="min-h-11"
                            :disabled="respondForm.processing"
                        >
                            {{ respondForm.processing ? 'Memproses…' : 'Ya, Tolak Permintaan' }}
                        </DangerButton>
                        <PrimaryButton
                            v-else
                            type="submit"
                            class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500"
                            :disabled="respondForm.processing"
                        >
                            {{ respondForm.processing ? 'Memproses…' : 'Setujui Perubahan Status' }}
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </component>
    </div>
</template>
