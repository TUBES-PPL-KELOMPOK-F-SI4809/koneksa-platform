<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import Modal from '@/Components/Modal.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    invitations: {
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
const statusFilter = ref(props.filters.status ?? 'all');
const expandedId = ref(null);
const feedbackVisible = ref(true);

const activeInvitation = ref(null);
const rsvpTarget = ref('confirmed');
const noteInput = ref(null);

const rsvpForm = useForm({
    status: 'confirmed',
    response_note: '',
});

const guideSteps = [
    {
        title: '1. Tinjau undangan khusus',
        description: 'Periksa rincian program, jadwal pelaksanaan, persyaratan, serta pesan dari Pemerintah Daerah.',
    },
    {
        title: '2. Periksa ketersediaan kuota',
        description: 'Konfirmasi kehadiran tetap mengikuti batas kuota dan ketentuan kegiatan yang berlaku.',
    },
    {
        title: '3. Konfirmasi atau tolak kehadiran',
        description: 'Berikan respon RSVP Anda agar status kepesertaan tercatat resmi di sistem.',
    },
];

function statusBadge(invStatus) {
    const map = {
        pending: { label: 'Menunggu Konfirmasi', tone: 'warning' },
        confirmed: { label: 'Terkonfirmasi Hadir', tone: 'success' },
        accepted: { label: 'Diterima', tone: 'success' },
        rejected: { label: 'Undangan Ditolak', tone: 'danger' },
    };

    return map[invStatus] ?? { label: invStatus, tone: 'neutral' };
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

function applyFilter() {
    router.get(
        route('program-invitations.index'),
        {
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function toggleDetail(id) {
    expandedId.value = expandedId.value === id ? null : id;
}

async function openRsvpModal(invitation, decision) {
    rsvpForm.clearErrors();
    activeInvitation.value = invitation;
    rsvpTarget.value = decision;
    rsvpForm.status = decision;
    rsvpForm.response_note = '';
    await nextTick();
    noteInput.value?.focus();
}

function closeRsvpModal() {
    if (rsvpForm.processing) {
        return;
    }
    activeInvitation.value = null;
}

function submitRsvp() {
    rsvpForm.patch(route('program-invitations.respond', activeInvitation.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            activeInvitation.value = null;
            rsvpForm.reset();
        },
    });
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
        <Head title="Undangan Khusus (VIP)" />

        <component
            :is="layoutComponent"
            title="Undangan Khusus (VIP)"
            :subtitle="`Daftar undangan resmi Pemerintah Daerah untuk ${organizationName}. Konfirmasi atau tolak kehadiran sesuai jadwal.`"
            guide-title="Panduan undangan VIP"
            guide-description="Tiga langkah merespon undangan khusus dari Pemerintah Daerah."
            :guide-steps="guideSteps"
        >
            <template #header-actions>
                <Link
                    :href="route('program-applications.index')"
                    class="inline-flex min-h-11 items-center rounded-xl border border-hairline bg-white px-4 text-sm font-semibold text-ink shadow-xs hover:bg-canvas"
                >
                    Lihat Riwayat Pendaftaran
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
            <section aria-label="Ringkasan undangan VIP" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total undangan VIP"
                    :value="String(summary.total)"
                    badge="Undangan"
                    delta="Seluruh undangan khusus Pemda"
                    tone="primary"
                />
                <StatCard
                    label="Menunggu konfirmasi"
                    :value="String(summary.pending)"
                    badge="Perlu RSVP"
                    delta="Belum dikonfirmasi atau ditolak"
                    tone="warning"
                />
                <StatCard
                    label="Terkonfirmasi hadir"
                    :value="String(summary.confirmed)"
                    badge="Hadir"
                    delta="Tercatat dalam kuota kegiatan"
                    tone="success"
                />
                <StatCard
                    label="Ditolak"
                    :value="String(summary.rejected)"
                    badge="Tidak hadir"
                    delta="Undangan yang tidak dihadiri"
                    tone="danger"
                />
            </section>

            <!-- Daftar Undangan VIP -->
            <section class="overflow-hidden rounded-2xl border border-hairline bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline p-5">
                    <div>
                        <h2 class="text-base font-semibold text-ink">Daftar Undangan Kegiatan</h2>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Konfirmasi kehadiran sebelum kuota kegiatan terpenuhi.
                        </p>
                    </div>

                    <label>
                        <span class="sr-only">Filter status undangan</span>
                        <select
                            v-model="statusFilter"
                            class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                            @change="applyFilter"
                        >
                            <option value="all">Semua status</option>
                            <option value="pending">Menunggu Konfirmasi</option>
                            <option value="confirmed">Terkonfirmasi Hadir</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                    </label>
                </div>

                <div v-if="!hasProfile" class="p-10 text-center">
                    <h3 class="text-base font-semibold text-ink">Profil organisasi belum dilengkapi</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        Lengkapi profil organisasi Anda agar dapat menerima dan merespon undangan resmi Pemerintah Daerah.
                    </p>
                    <Link
                        :href="route(profileRoute)"
                        class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-500"
                    >
                        Lengkapi Profil
                    </Link>
                </div>

                <div v-else-if="!invitations.data.length" class="p-10 text-center">
                    <h3 class="text-base font-semibold text-ink">
                        {{ summary.total ? 'Undangan tidak ditemukan' : 'Belum ada undangan VIP' }}
                    </h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        {{
                            summary.total
                                ? 'Coba pilih filter status lainnya.'
                                : 'Undangan khusus dari Pemerintah Daerah akan muncul di halaman ini.'
                        }}
                    </p>
                </div>

                <div v-else class="divide-y divide-hairline px-5">
                    <article v-for="inv in invitations.data" :key="inv.id" class="py-5">
                        <div class="grid items-center gap-4 lg:grid-cols-12">
                            <div class="min-w-0 lg:col-span-5">
                                <h3 class="text-sm font-semibold text-ink">
                                    <Link
                                        v-if="inv.program"
                                        :href="route('programs.show', inv.program.id)"
                                        class="hover:text-primary-700"
                                    >
                                        {{ inv.program.title }}
                                    </Link>
                                </h3>
                                <div class="mt-1.5 flex flex-wrap gap-2">
                                    <StatusBadge tone="info">Undangan VIP</StatusBadge>
                                    <StatusBadge tone="primary">{{ inv.program?.category || 'Umum' }}</StatusBadge>
                                </div>
                            </div>

                            <div class="text-xs text-ink-secondary lg:col-span-3">
                                <p v-if="inv.program">Pelaksanaan: {{ formatWib(inv.program.starts_at) }}</p>
                                <p v-if="inv.program" class="mt-1">
                                    Sisa kuota: <strong>{{ inv.program.remaining_quota }}</strong> / {{ inv.program.quota }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 lg:col-span-4 lg:justify-end">
                                <StatusBadge :tone="statusBadge(inv.status).tone" dot size="md">
                                    {{ statusBadge(inv.status).label }}
                                </StatusBadge>

                                <template v-if="inv.status === 'pending'">
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl bg-primary-600 px-3 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-500 disabled:opacity-50"
                                        :disabled="inv.program && inv.program.remaining_quota <= 0"
                                        @click="openRsvpModal(inv, 'confirmed')"
                                    >
                                        Konfirmasi Hadir
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl border border-danger/30 bg-white px-3 text-xs font-semibold text-danger-dark transition hover:bg-danger-light"
                                        @click="openRsvpModal(inv, 'rejected')"
                                    >
                                        Tolak
                                    </button>
                                </template>

                                <button
                                    type="button"
                                    class="inline-flex min-h-9 items-center rounded-xl border border-hairline bg-canvas px-3 text-xs font-medium text-ink-secondary hover:text-primary-700"
                                    :aria-expanded="expandedId === inv.id"
                                    @click="toggleDetail(inv.id)"
                                >
                                    {{ expandedId === inv.id ? 'Tutup ▴' : 'Rincian ▾' }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="expandedId === inv.id"
                            class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-sm text-ink-secondary"
                        >
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Pesan undangan Pemda</h4>
                                    <p class="mt-1 whitespace-pre-wrap break-words">
                                        {{ inv.invitation_note || 'Tidak ada pesan tambahan.' }}
                                    </p>
                                    <p class="mt-2 text-xs text-ink-muted">
                                        Diundang oleh {{ inv.invited_by_name }} pada {{ formatWib(inv.created_at) }}
                                    </p>
                                </div>
                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Persyaratan &amp; lokasi</h4>
                                    <p class="mt-1 whitespace-pre-wrap break-words">
                                        {{ inv.program?.requirements || 'Tidak ada persyaratan khusus.' }}
                                    </p>
                                    <p class="mt-2 text-xs text-ink-muted">
                                        Lokasi: {{ inv.program?.location || 'Akan diinformasikan' }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="inv.responded_at" class="mt-4 border-t border-hairline pt-3 text-xs">
                                <span class="font-semibold text-ink">Respon Anda ({{ formatWib(inv.responded_at) }}):</span>
                                {{ inv.response_note || 'Tidak ada catatan tambahan.' }}
                            </div>
                        </div>
                    </article>
                </div>

                <nav
                    v-if="invitations.last_page > 1"
                    aria-label="Halaman daftar undangan VIP"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline p-5 text-sm"
                >
                    <Link
                        v-if="invitations.prev_page_url"
                        :href="invitations.prev_page_url"
                        class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50"
                    >
                        ← Sebelumnya
                    </Link>
                    <span v-else class="px-3 py-2.5 text-ink-muted">← Sebelumnya</span>

                    <p class="text-ink-secondary">
                        Halaman {{ invitations.current_page }} dari {{ invitations.last_page }}
                    </p>

                    <Link
                        v-if="invitations.next_page_url"
                        :href="invitations.next_page_url"
                        class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50"
                    >
                        Berikutnya →
                    </Link>
                    <span v-else class="px-3 py-2.5 text-ink-muted">Berikutnya →</span>
                </nav>
            </section>
        </component>

        <!-- RSVP Modal -->
        <Modal
            :show="!!activeInvitation"
            :closeable="!rsvpForm.processing"
            max-width="md"
            aria-labelledby="rsvp-modal-title"
            @close="closeRsvpModal"
        >
            <form class="p-6" @submit.prevent="submitRsvp">
                <h2 id="rsvp-modal-title" class="text-xl font-bold text-ink">
                    {{ rsvpTarget === 'confirmed' ? 'Konfirmasi kehadiran VIP?' : 'Tolak undangan VIP?' }}
                </h2>
                <p class="mt-2 text-sm text-ink-secondary">
                    Program: <strong>{{ activeInvitation?.program?.title }}</strong>.
                    <span v-if="rsvpTarget === 'confirmed'">
                        Kehadiran Anda akan dicatat dan mengisi kuota kegiatan.
                    </span>
                    <span v-else>
                        Anda dapat menuliskan alasan singkat bila berhalangan hadir.
                    </span>
                </p>

                <div class="mt-4">
                    <InputLabel for="rsvp-response-note" value="Catatan respon (opsional)" />
                    <textarea
                        id="rsvp-response-note"
                        ref="noteInput"
                        v-model="rsvpForm.response_note"
                        rows="3"
                        maxlength="2000"
                        :placeholder="
                            rsvpTarget === 'confirmed'
                                ? 'Contoh: Kami akan hadir sesuai jadwal yang ditentukan.'
                                : 'Contoh: Mohon maaf, jadwal bentrok dengan agenda produksi.'
                        "
                        class="mt-1.5 block w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                        :disabled="rsvpForm.processing"
                    />
                    <InputError
                        :message="rsvpForm.errors.response_note || rsvpForm.errors.decision || rsvpForm.errors.status"
                        class="mt-1.5"
                    />
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-11" :disabled="rsvpForm.processing" @click="closeRsvpModal">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton
                        v-if="rsvpTarget === 'confirmed'"
                        type="submit"
                        class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500 disabled:opacity-50"
                        :disabled="rsvpForm.processing"
                    >
                        {{ rsvpForm.processing ? 'Mengonfirmasi…' : 'Ya, Konfirmasi Hadir' }}
                    </PrimaryButton>
                    <button
                        v-else
                        type="submit"
                        class="min-h-11 rounded-xl bg-danger px-4 text-sm font-semibold text-white hover:bg-danger-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                        :disabled="rsvpForm.processing"
                    >
                        {{ rsvpForm.processing ? 'Memproses…' : 'Ya, Tolak Undangan' }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
