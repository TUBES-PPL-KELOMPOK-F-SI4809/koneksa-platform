<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    incoming: {
        type: Array,
        default: () => [],
    },
    outgoing: {
        type: Array,
        default: () => [],
    },
    cooperation_types: {
        type: Array,
        default: () => [],
    },
    available_partners: {
        type: Array,
        default: () => [],
    },
    available_businesses: {
        type: Array,
        default: () => [],
    },
    user_role: {
        type: String,
        required: true,
    },
    has_profile: {
        type: Boolean,
        default: true,
    },
    can_create: {
        type: Boolean,
        default: true,
    },
});

const activeTab = ref('incoming');
const searchQuery = ref('');
const statusFilter = ref('all');

const reviewingProposal = ref(null);
const responseForm = useForm({
    decision: 'accept',
    response_note: '',
});

const mediationForm = useForm({
    issue_description: '',
});

const showCreateModal = ref(false);
const createForm = useForm({
    title: '',
    description: '',
    cooperation_type_id: props.cooperation_types.length > 0 ? props.cooperation_types[0].id : '',
    business_id: props.available_businesses.length > 0 ? props.available_businesses[0].id : '',
    partner_profile_id: props.available_partners.length > 0 ? props.available_partners[0].id : '',
});

const activeList = computed(() => (activeTab.value === 'incoming' ? props.incoming : props.outgoing));

const filteredProposals = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const sf = statusFilter.value;

    return activeList.value.filter((item) => {
        const matchesStatus = sf === 'all' || item.status === sf;
        const targetName =
            props.user_role === 'umkm' ? item.partner?.organization_name : item.business?.name;

        const matchesQuery =
            !q ||
            item.title.toLowerCase().includes(q) ||
            (targetName && targetName.toLowerCase().includes(q)) ||
            (item.cooperation_type?.name && item.cooperation_type.name.toLowerCase().includes(q));

        return matchesStatus && matchesQuery;
    });
});

const stats = computed(() => {
    const list = activeList.value;
    return {
        total: list.length,
        pending: list.filter((p) => p.status === 'pending').length,
        accepted: list.filter((p) => ['accepted', 'ongoing', 'completed'].includes(p.status)).length,
        rejected: list.filter((p) => p.status === 'rejected').length,
    };
});

function openReviewModal(proposal) {
    reviewingProposal.value = proposal;
    responseForm.reset();
    responseForm.clearErrors();
    responseForm.decision = 'accept';
    mediationForm.reset();
    mediationForm.clearErrors();
}

function submitResponse(decision) {
    if (!reviewingProposal.value) return;

    responseForm.decision = decision;
    responseForm.post(route('proposals.respond', reviewingProposal.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            reviewingProposal.value = null;
            responseForm.reset();
        },
    });
}

function submitMediation() {
    if (!reviewingProposal.value) return;
    const proposalId = reviewingProposal.value.id;

    mediationForm.post(route('proposals.mediation.store', proposalId), {
        preserveScroll: true,
        onSuccess: () => {
            mediationForm.reset();
            const updatedProposal = [...props.incoming, ...props.outgoing].find(
                (proposal) => proposal.id === proposalId,
            );
            if (updatedProposal) {
                reviewingProposal.value = updatedProposal;
            }
        },
    });
}

function mediationStatusLabel(status) {
    const labels = {
        pending: 'Menunggu Penanganan',
        in_progress: 'Sedang Ditangani',
        resolved: 'Selesai',
        closed: 'Ditutup',
    };
    return labels[status] || status;
}

function mediationStatusTone(status) {
    const tones = {
        pending: 'warning',
        in_progress: 'info',
        resolved: 'success',
        closed: 'neutral',
    };
    return tones[status] || 'neutral';
}

function openCreateModal() {
    createForm.reset();
    if (props.cooperation_types.length > 0) {
        createForm.cooperation_type_id = props.cooperation_types[0].id;
    }
    if (props.available_businesses.length > 0) {
        createForm.business_id = props.available_businesses[0].id;
    }
    if (props.available_partners.length > 0) {
        createForm.partner_profile_id = props.available_partners[0].id;
    }
    showCreateModal.value = true;
}

function submitCreateProposal() {
    createForm.post(route('proposals.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
            activeTab.value = 'outgoing';
        },
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Proposal Kolaborasi — KONEKSA" />

        <div class="space-y-6">
            <div
                v-if="$page.props.flash?.success"
                role="status"
                class="rounded-2xl border border-success/30 bg-lightsuccess px-4 py-3 text-xs font-semibold text-success-emphasis"
            >
                {{ $page.props.flash.success }}
            </div>

            <PageHeader
                badge="FR-12 · Kolaborasi B2B"
                title="Proposal Kolaborasi Bisnis"
                subtitle="Kelola proposal kerja sama masuk, pantau penawaran terkirim, catat kesepakatan, atau ajukan mediasi ke Pemda."
            >
                <template #actions>
                    <Link :href="route('partnerships.index')">
                        <SecondaryButton>Status Kemitraan</SecondaryButton>
                    </Link>
                    <PrimaryButton v-if="can_create" type="button" @click="openCreateModal">
                        + Buat Proposal Baru
                    </PrimaryButton>
                </template>
            </PageHeader>

            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    :label="activeTab === 'incoming' ? 'Total Masuk' : 'Total Terkirim'"
                    :value="stats.total"
                    badge="Semua"
                    tone="primary"
                    delta="Proposal di tab aktif"
                />
                <StatCard
                    label="Menunggu Respon"
                    :value="stats.pending"
                    badge="Pending"
                    tone="warning"
                    delta="Perlu tindak lanjut"
                />
                <StatCard
                    label="Diterima / Aktif"
                    :value="stats.accepted"
                    badge="Disetujui"
                    tone="success"
                    delta="Siap atau sedang berjalan"
                />
                <StatCard
                    label="Ditolak"
                    :value="stats.rejected"
                    badge="Selesai"
                    tone="danger"
                    delta="Arsip penawaran"
                />
            </section>

            <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card space-y-5">
                <div class="flex flex-col gap-3 border-b border-hairline pb-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="inline-flex rounded-full bg-muted p-1">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition"
                            :class="
                                activeTab === 'incoming'
                                    ? 'bg-card text-primary shadow-xs'
                                    : 'text-ink-muted hover:text-ink'
                            "
                            @click="activeTab = 'incoming'"
                        >
                            <span>Proposal Masuk</span>
                            <span class="rounded-full bg-lightprimary px-2 py-0.5 text-[11px] font-bold text-primary">
                                {{ incoming.length }}
                            </span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition"
                            :class="
                                activeTab === 'outgoing'
                                    ? 'bg-card text-primary shadow-xs'
                                    : 'text-ink-muted hover:text-ink'
                            "
                            @click="activeTab = 'outgoing'"
                        >
                            <span>Proposal Terkirim</span>
                            <span class="rounded-full bg-lightsecondary px-2 py-0.5 text-[11px] font-bold text-secondary">
                                {{ outgoing.length }}
                            </span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <select
                            v-model="statusFilter"
                            class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs font-medium text-ink focus:border-primary focus:ring-primary"
                        >
                            <option value="all">Semua Status</option>
                            <option value="pending">Menunggu Respon</option>
                            <option value="accepted">Diterima</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari judul atau pihak lawan..."
                            class="h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary sm:w-64"
                        />
                    </div>
                </div>

                <div v-if="filteredProposals.length > 0" class="space-y-3">
                    <article
                        v-for="item in filteredProposals"
                        :key="item.id"
                        class="rounded-2xl border border-hairline bg-canvas/50 p-5 transition hover:border-primary/40 hover:bg-card"
                    >
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-bold text-ink sm:text-base">
                                        {{ item.title }}
                                    </h3>
                                    <StatusBadge :tone="item.status_tone" dot size="sm">
                                        {{ item.status_label }}
                                    </StatusBadge>
                                    <span class="rounded-full bg-lightprimary px-2.5 py-0.5 text-[11px] font-semibold text-primary">
                                        {{ item.cooperation_type?.name || 'Kolaborasi Bisnis' }}
                                    </span>
                                    <span
                                        v-if="item.digital_offering"
                                        class="rounded-full bg-lightsecondary px-2.5 py-0.5 text-[11px] font-semibold text-secondary"
                                    >
                                        Solusi: {{ item.digital_offering.title }}
                                    </span>
                                </div>

                                <p class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                    <span class="font-semibold text-ink">
                                        {{ activeTab === 'incoming' ? 'Dari:' : 'Tujuan:' }}
                                    </span>
                                    <span class="font-semibold text-primary">
                                        {{ user_role === 'umkm' ? (item.partner?.organization_name || 'Mitra Industri') : (item.business?.name || 'UMKM Daerah') }}
                                    </span>
                                    <span>·</span>
                                    <span>Pengaju: {{ item.initiator?.name }}</span>
                                    <span>·</span>
                                    <span>{{ item.created_at_human }}</span>
                                </p>

                                <p class="line-clamp-2 max-w-3xl text-xs leading-relaxed text-ink-muted">
                                    {{ item.description }}
                                </p>

                                <div
                                    v-if="item.response_note"
                                    class="rounded-xl border border-hairline bg-card p-3 text-xs text-ink-muted"
                                >
                                    <span class="font-semibold text-ink">Catatan Tanggapan:</span> {{ item.response_note }}
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <template v-if="item.can_record_agreement">
                                    <Link
                                        v-if="item.collaboration_id"
                                        :href="route('collaborations.show', item.collaboration_id)"
                                        class="inline-flex h-9 items-center rounded-full border border-success/30 bg-lightsuccess px-3.5 text-xs font-semibold text-success-emphasis transition hover:opacity-90"
                                    >
                                        Detail Kesepakatan
                                    </Link>
                                    <Link
                                        v-else
                                        :href="route('collaborations.create', { proposal_id: item.id })"
                                        class="inline-flex h-9 items-center rounded-full bg-success px-3.5 text-xs font-semibold text-white transition hover:opacity-90"
                                    >
                                        Catat Kesepakatan
                                    </Link>
                                </template>

                                <SecondaryButton type="button" class="h-9 px-3.5 text-xs" @click="openReviewModal(item)">
                                    Rincian &amp; Respon
                                </SecondaryButton>

                                <template v-if="item.can_respond">
                                    <DangerButton
                                        type="button"
                                        class="h-9 px-3 text-xs"
                                        @click="openReviewModal(item); responseForm.decision = 'reject'"
                                    >
                                        Tolak
                                    </DangerButton>
                                    <PrimaryButton
                                        type="button"
                                        class="h-9 px-3.5 text-xs"
                                        @click="openReviewModal(item); responseForm.decision = 'accept'"
                                    >
                                        Terima
                                    </PrimaryButton>
                                </template>
                            </div>
                        </div>
                    </article>
                </div>

                <EmptyState
                    v-else
                    title="Tidak ada proposal kolaborasi"
                    :description="activeTab === 'incoming' ? 'Belum ada proposal masuk dari pihak lain.' : 'Anda belum pernah mengajukan proposal kolaborasi.'"
                >
                    <PrimaryButton v-if="can_create" type="button" @click="openCreateModal">
                        Ajukan Proposal Pertama
                    </PrimaryButton>
                </EmptyState>
            </section>
        </div>

        <Modal :show="reviewingProposal !== null" max-width="lg" @close="reviewingProposal = null">
            <div v-if="reviewingProposal" class="space-y-4 p-6">
                <div class="flex items-start justify-between gap-3 border-b border-hairline pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge :tone="reviewingProposal.status_tone" dot size="sm">
                                {{ reviewingProposal.status_label }}
                            </StatusBadge>
                            <span class="text-xs text-ink-muted">{{ reviewingProposal.created_at_human }}</span>
                        </div>
                        <h3 class="mt-2 text-base font-bold text-ink">
                            {{ reviewingProposal.title }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-1.5 text-ink-muted hover:bg-muted hover:text-ink"
                        aria-label="Tutup"
                        @click="reviewingProposal = null"
                    >
                        ✕
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 rounded-xl bg-canvas p-3.5 text-xs sm:grid-cols-2">
                    <div>
                        <p class="font-medium text-ink-muted">UMKM Mitra</p>
                        <p class="mt-0.5 font-semibold text-ink">{{ reviewingProposal.business?.name || '-' }}</p>
                        <p class="text-[11px] text-ink-muted">
                            {{ reviewingProposal.business?.category_name }} · Kec. {{ reviewingProposal.business?.district }}
                        </p>
                    </div>
                    <div>
                        <p class="font-medium text-ink-muted">Mitra Industri</p>
                        <p class="mt-0.5 font-semibold text-ink">{{ reviewingProposal.partner?.organization_name || '-' }}</p>
                        <p class="text-[11px] text-ink-muted">{{ reviewingProposal.partner?.industry }}</p>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Rincian Penawaran</h4>
                    <p class="mt-1.5 whitespace-pre-line rounded-xl border border-hairline bg-canvas/50 p-3.5 text-xs leading-relaxed text-ink">
                        {{ reviewingProposal.description }}
                    </p>
                </div>

                <div v-if="reviewingProposal.response_note" class="space-y-1 rounded-xl border border-hairline bg-card p-3 text-xs">
                    <p class="font-semibold text-ink">Catatan Tanggapan</p>
                    <p class="text-ink-muted">{{ reviewingProposal.response_note }}</p>
                </div>

                <div v-if="reviewingProposal.can_respond" class="space-y-3 border-t border-hairline pt-4">
                    <h4 class="text-xs font-semibold text-ink">Beri Keputusan Proposal Masuk</h4>
                    <div>
                        <InputLabel for="response-note" value="Catatan atau Alasan Respon (Opsional)" />
                        <textarea
                            id="response-note"
                            v-model="responseForm.response_note"
                            rows="2"
                            placeholder="Tuliskan catatan tindak lanjut atau alasan persetujuan/penolakan..."
                            class="mt-1.5 w-full rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary"
                        ></textarea>
                        <InputError :message="responseForm.errors.response_note" class="mt-1" />
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <DangerButton
                            type="button"
                            :disabled="responseForm.processing"
                            @click="submitResponse('reject')"
                        >
                            Tolak Proposal
                        </DangerButton>
                        <PrimaryButton
                            type="button"
                            :disabled="responseForm.processing"
                            @click="submitResponse('accept')"
                        >
                            Terima Kerja Sama
                        </PrimaryButton>
                    </div>
                </div>

                <div v-else class="flex justify-end border-t border-hairline pt-3">
                    <SecondaryButton type="button" @click="reviewingProposal = null">Tutup</SecondaryButton>
                </div>

                <div
                    v-if="user_role === 'umkm' || user_role === 'mitra'"
                    class="space-y-3 border-t border-hairline pt-4"
                >
                    <div>
                        <h4 class="text-sm font-semibold text-ink">Fasilitasi &amp; Mediasi Pemda (FR-28)</h4>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            Ajukan bantuan kepada Pemda apabila terdapat kendala dalam proses kerja sama.
                        </p>
                    </div>

                    <p
                        v-if="!['accepted', 'ongoing'].includes(reviewingProposal.status)"
                        class="rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink-muted"
                    >
                        Mediasi dapat diajukan setelah proposal diterima dan selama kemitraan berjalan.
                    </p>

                    <form v-else class="space-y-3" @submit.prevent="submitMediation">
                        <div>
                            <InputLabel for="mediation-issue" value="Deskripsi Kendala" />
                            <textarea
                                id="mediation-issue"
                                v-model="mediationForm.issue_description"
                                rows="3"
                                maxlength="5000"
                                placeholder="Jelaskan kendala yang terjadi dalam kerja sama ini..."
                                class="mt-1.5 w-full rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary"
                                required
                            ></textarea>
                            <InputError :message="mediationForm.errors.issue_description" class="mt-1" />
                        </div>

                        <div class="flex justify-end">
                            <PrimaryButton
                                type="submit"
                                :disabled="mediationForm.processing || !mediationForm.issue_description.trim()"
                            >
                                {{ mediationForm.processing ? 'Mengirim...' : 'Ajukan Mediasi' }}
                            </PrimaryButton>
                        </div>
                    </form>

                    <div v-if="reviewingProposal.mediation_requests?.length" class="space-y-2.5 border-t border-hairline pt-3">
                        <h5 class="text-xs font-semibold text-ink">Riwayat Pengajuan Mediasi</h5>
                        <div
                            v-for="mediation in reviewingProposal.mediation_requests"
                            :key="mediation.id"
                            class="space-y-2 rounded-xl border border-hairline bg-canvas p-3"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-ink">Pengajuan #{{ mediation.id }}</span>
                                <StatusBadge :tone="mediationStatusTone(mediation.status)" dot size="sm">
                                    {{ mediationStatusLabel(mediation.status) }}
                                </StatusBadge>
                            </div>
                            <p class="whitespace-pre-line text-xs text-ink-muted">{{ mediation.issue_description }}</p>
                            <div
                                v-if="mediation.follow_up_note"
                                class="space-y-1 rounded-lg border border-hairline bg-card p-2.5"
                            >
                                <p class="text-[11px] font-semibold text-ink">Catatan Tindak Lanjut Pemda</p>
                                <p class="whitespace-pre-line text-xs text-ink-muted">{{ mediation.follow_up_note }}</p>
                            </div>
                        </div>
                    </div>

                    <p v-else class="rounded-xl bg-canvas p-3 text-xs text-ink-muted">
                        Belum ada pengajuan mediasi untuk proposal ini.
                    </p>
                </div>
            </div>
        </Modal>

        <Modal :show="showCreateModal" max-width="lg" @close="showCreateModal = false">
            <div class="space-y-4 p-6">
                <div class="flex items-start justify-between gap-3 border-b border-hairline pb-3">
                    <div>
                        <span class="rounded-full bg-lightprimary px-2.5 py-0.5 text-xs font-semibold text-primary">
                            Pengajuan Kolaborasi
                        </span>
                        <h3 class="mt-2 text-base font-bold text-ink">Buat Proposal Kolaborasi Baru</h3>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-1.5 text-ink-muted hover:bg-muted hover:text-ink"
                        aria-label="Tutup"
                        @click="showCreateModal = false"
                    >
                        ✕
                    </button>
                </div>

                <div v-if="!has_profile" class="space-y-3 rounded-xl border border-warning/30 bg-lightwarning p-5 text-center">
                    <p class="text-sm font-semibold text-ink">
                        Profil {{ user_role === 'umkm' ? 'Usaha UMKM' : 'Organisasi Mitra' }} Belum Dibuat
                    </p>
                    <p class="text-xs leading-relaxed text-ink-muted">
                        Lengkapi profil terlebih dahulu agar Anda dapat mengajukan proposal kolaborasi.
                    </p>
                    <div class="flex justify-center gap-2 pt-1">
                        <Link :href="user_role === 'umkm' ? route('business-profile.edit') : route('mitra.profile.edit')">
                            <PrimaryButton type="button">Lengkapi Profil Sekarang →</PrimaryButton>
                        </Link>
                        <SecondaryButton type="button" @click="showCreateModal = false">Tutup</SecondaryButton>
                    </div>
                </div>

                <form v-else class="space-y-4" @submit.prevent="submitCreateProposal">
                    <div v-if="user_role === 'mitra'">
                        <InputLabel for="target-business" value="Pilih Target UMKM" />
                        <select
                            id="target-business"
                            v-model="createForm.business_id"
                            class="mt-1.5 h-10 w-full rounded-xl border border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                            required
                        >
                            <option v-for="biz in available_businesses" :key="biz.id" :value="biz.id">
                                {{ biz.name }} (Kec. {{ biz.district }})
                            </option>
                        </select>
                        <InputError :message="createForm.errors.business_id" class="mt-1" />
                    </div>

                    <div v-else-if="user_role === 'umkm'">
                        <InputLabel for="target-partner" value="Pilih Mitra Industri Tujuan" />
                        <select
                            id="target-partner"
                            v-model="createForm.partner_profile_id"
                            class="mt-1.5 h-10 w-full rounded-xl border border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                            required
                        >
                            <option v-for="partner in available_partners" :key="partner.id" :value="partner.id">
                                {{ partner.organization_name }} ({{ partner.industry }})
                            </option>
                        </select>
                        <InputError :message="createForm.errors.partner_profile_id" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="coop-type" value="Jenis Kerja Sama" />
                        <select
                            id="coop-type"
                            v-model="createForm.cooperation_type_id"
                            class="mt-1.5 h-10 w-full rounded-xl border border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                            required
                        >
                            <option v-for="type in cooperation_types" :key="type.id" :value="type.id">
                                {{ type.name }}
                            </option>
                        </select>
                        <InputError :message="createForm.errors.cooperation_type_id" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="proposal-title" value="Judul Proposal Kolaborasi" />
                        <TextInput
                            id="proposal-title"
                            v-model="createForm.title"
                            type="text"
                            placeholder="Contoh: Kerja Sama Pasokan Bahan Baku Kripik Singkong"
                            class="mt-1.5 block w-full"
                            required
                        />
                        <InputError :message="createForm.errors.title" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="proposal-desc" value="Rincian Penawaran & Skema Kerja Sama" />
                        <textarea
                            id="proposal-desc"
                            v-model="createForm.description"
                            rows="4"
                            placeholder="Jelaskan ruang lingkup, estimasi durasi, dan nilai manfaat..."
                            class="mt-1.5 w-full rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary"
                            required
                        ></textarea>
                        <InputError :message="createForm.errors.description" class="mt-1" />
                    </div>

                    <div class="flex justify-end gap-2 border-t border-hairline pt-4">
                        <SecondaryButton type="button" @click="showCreateModal = false">Batal</SecondaryButton>
                        <PrimaryButton type="submit" :disabled="createForm.processing">
                            {{ createForm.processing ? 'Mengirim...' : 'Kirim Proposal Kolaborasi' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
