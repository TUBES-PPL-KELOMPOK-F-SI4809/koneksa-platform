
<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    mediationRequests: {
        type: Object,
        required: true,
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

const statusFilter = ref(props.filters.status ?? 'all');
const selectedRequest = ref(null);
const feedbackVisible = ref(true);

const updateForm = useForm({
    status: 'in_progress',
    follow_up_note: '',
});

function statusLabel(status) {
    const labels = {
        pending: 'Menunggu',
        in_progress: 'Sedang Ditangani',
        resolved: 'Selesai',
        closed: 'Ditutup',
    };

    return labels[status] ?? status;
}

function statusTone(status) {
    const tones = {
        pending: 'warning',
        in_progress: 'info',
        resolved: 'success',
        closed: 'neutral',
    };

    return tones[status] ?? 'neutral';
}

function formatDate(value) {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }) + ' WIB';
}

function applyFilter() {
    router.get(
        route('pemda.mediation.index'),
        {
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function resetFilter() {
    statusFilter.value = 'all';

    router.get(
        route('pemda.mediation.index'),
        {},
        {
            preserveScroll: true,
        },
    );
}

function openUpdateForm(item) {
    selectedRequest.value = item.id;

    updateForm.clearErrors();
    updateForm.status = item.status === 'pending'
        ? 'in_progress'
        : item.status;

    updateForm.follow_up_note = item.follow_up_note ?? '';
}

function closeUpdateForm() {
    if (updateForm.processing) {
        return;
    }

    selectedRequest.value = null;
    updateForm.reset();
    updateForm.clearErrors();
}

function submitUpdate(item) {
    updateForm.patch(
        route('pemda.mediation.update', item.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedRequest.value = null;
                updateForm.reset();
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
        statusFilter.value = value.status ?? 'all';
    },
);
</script>

<template>
    <div>
        <Head title="Fasilitasi &amp; Mediasi Kemitraan" />

        <PemdaLayout
            title="Fasilitasi &amp; Mediasi Kemitraan"
            subtitle="Pantau kendala kemitraan yang diajukan UMKM dan Mitra Industri, serta lakukan tindak lanjut penyelesaian."
            guide-title="Panduan penanganan mediasi"
            guide-description="Tinjau pengajuan, perbarui status penanganan, dan catat tindak lanjut yang dilakukan."
            :guide-steps="[
                {
                    title: '1. Tinjau pengajuan',
                    description: 'Periksa pihak yang mengajukan, proposal kemitraan, dan deskripsi kendala.',
                },
                {
                    title: '2. Lakukan tindak lanjut',
                    description: 'Koordinasikan penyelesaian kendala dengan pihak yang terlibat.',
                },
                {
                    title: '3. Perbarui status',
                    description: 'Catat tindak lanjut dan ubah status sesuai perkembangan penanganan.',
                },
            ]"
        >
            <template #search>
                <span class="text-sm text-ink-secondary">
                    Manajemen fasilitasi kemitraan
                </span>
            </template>

            <div
                v-if="status && feedbackVisible"
                role="status"
                class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-success/25 bg-success-light p-4 text-sm text-success-dark"
            >
                <p class="py-1 font-medium">{{ status }}</p>

                <button
                    type="button"
                    aria-label="Tutup pemberitahuan"
                    class="min-h-11 rounded-lg px-3 font-semibold hover:bg-white/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    @click="feedbackVisible = false"
                >
                    Tutup
                </button>
            </div>

            <section
                aria-label="Ringkasan jumlah pengajuan"
                class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2"
            >
                <div class="rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                    <p class="text-sm text-ink-secondary">Total pengajuan pada halaman ini</p>
                    <p class="mt-2 text-2xl font-bold text-ink tabular-nums">
                        {{ mediationRequests.total }}
                    </p>
                </div>

                <div class="rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                    <p class="text-sm text-ink-secondary">Halaman aktif</p>
                    <p class="mt-2 text-2xl font-bold text-ink tabular-nums">
                        {{ mediationRequests.current_page }} / {{ mediationRequests.last_page }}
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-hairline bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-hairline p-5">
                    <div>
                        <h2 class="text-base font-semibold text-ink">
                            Daftar Pengajuan Mediasi
                        </h2>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Daftar kendala kemitraan yang membutuhkan fasilitasi pemerintah daerah.
                        </p>
                    </div>

                    <form
                        class="flex flex-wrap items-center gap-3"
                        @submit.prevent="applyFilter"
                    >
                        <label>
                            <span class="sr-only">Filter status mediasi</span>
                            <select
                                v-model="statusFilter"
                                class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilter"
                            >
                                <option value="all">Semua status</option>
                                <option value="pending">Menunggu</option>
                                <option value="in_progress">Sedang Ditangani</option>
                                <option value="resolved">Selesai</option>
                                <option value="closed">Ditutup</option>
                            </select>
                        </label>

                        <SecondaryButton
                            type="submit"
                            class="min-h-11"
                        >
                            Terapkan
                        </SecondaryButton>

                        <button
                            v-if="statusFilter !== 'all'"
                            type="button"
                            class="min-h-11 rounded-xl px-3 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
                            @click="resetFilter"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <div
                    v-if="!mediationRequests.data.length"
                    class="p-10 text-center"
                >
                    <h3 class="text-base font-semibold text-ink">
                        Belum ada pengajuan mediasi
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        Pengajuan fasilitasi dan mediasi dari UMKM atau Mitra Industri akan muncul di halaman ini.
                    </p>
                </div>

                <div v-else class="divide-y divide-hairline px-5">
                    <article
                        v-for="item in mediationRequests.data"
                        :key="item.id"
                        class="py-5"
                    >
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-semibold text-ink">
                                        Pengajuan Mediasi #{{ item.id }}
                                    </h3>

                                    <StatusBadge
                                        :tone="statusTone(item.status)"
                                        dot
                                    >
                                        {{ statusLabel(item.status) }}
                                    </StatusBadge>
                                </div>

                                <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                                    <p class="text-ink-secondary">
                                        <span class="font-medium text-ink">Pengaju:</span>
                                        {{ item.requester?.name ?? 'Pengguna tidak tersedia' }}
                                    </p>

                                    <p class="text-ink-secondary">
                                        <span class="font-medium text-ink">Proposal:</span>
                                        #{{ item.collaboration_proposal_id }}
                                    </p>

                                    <p class="text-ink-secondary">
                                        <span class="font-medium text-ink">Tanggal pengajuan:</span>
                                        {{ formatDate(item.created_at) }}
                                    </p>

                                    <p class="text-ink-secondary">
                                        <span class="font-medium text-ink">Petugas:</span>
                                        {{ item.handler?.name ?? 'Belum ditugaskan' }}
                                    </p>
                                </div>

                                <div class="mt-4 rounded-xl border border-hairline bg-canvas p-4">
                                    <h4 class="text-sm font-semibold text-ink">
                                        Deskripsi kendala
                                    </h4>

                                    <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-secondary">{{ item.issue_description }}</p>
                                </div>

                                <div
                                    v-if="item.follow_up_note"
                                    class="mt-3 rounded-xl border border-success/20 bg-success-light p-4"
                                >
                                    <h4 class="text-sm font-semibold text-success-dark">
                                        Catatan tindak lanjut
                                    </h4>

                                    <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-secondary">{{ item.follow_up_note }}</p>
                                </div>

                                <p
                                    v-if="item.resolved_at"
                                    class="mt-3 text-xs text-ink-muted"
                                >
                                    Waktu penyelesaian: {{ formatDate(item.resolved_at) }}
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap gap-2">
                                <SecondaryButton
                                    class="min-h-11"
                                    @click="openUpdateForm(item)"
                                >
                                    Perbarui Penanganan
                                </SecondaryButton>
                            </div>
                        </div>

                        <form
                            v-if="selectedRequest === item.id"
                            class="mt-5 rounded-xl border border-primary-200 bg-primary-50/50 p-4"
                            @submit.prevent="submitUpdate(item)"
                        >
                            <h4 class="text-sm font-semibold text-ink">
                                Perbarui Penanganan Mediasi
                            </h4>

                            <div class="mt-4 grid gap-4">
                                <label class="block">
                                    <span class="mb-2 block text-sm font-medium text-ink">
                                        Status penanganan
                                    </span>

                                    <select
                                        v-model="updateForm.status"
                                        required
                                        class="h-11 w-full rounded-xl border-hairline bg-white text-sm focus:border-primary-500 focus:ring-primary-500"
                                    >
                                        <option value="in_progress">Sedang Ditangani</option>
                                        <option value="resolved">Selesai</option>
                                        <option value="closed">Ditutup</option>
                                    </select>

                                    <p
                                        v-if="updateForm.errors.status"
                                        class="mt-1 text-sm text-danger-dark"
                                    >
                                        {{ updateForm.errors.status }}
                                    </p>
                                </label>

                                <label class="block">
                                    <span class="mb-2 block text-sm font-medium text-ink">
                                        Catatan tindak lanjut
                                    </span>

                                    <textarea
                                        v-model="updateForm.follow_up_note"
                                        rows="4"
                                        maxlength="5000"
                                        placeholder="Tuliskan hasil koordinasi atau tindak lanjut yang dilakukan..."
                                        class="w-full rounded-xl border-hairline bg-white text-sm focus:border-primary-500 focus:ring-primary-500"
                                    ></textarea>

                                    <p class="mt-1 text-xs text-ink-muted">
                                        Maksimal 5.000 karakter.
                                    </p>

                                    <p
                                        v-if="updateForm.errors.follow_up_note"
                                        class="mt-1 text-sm text-danger-dark"
                                    >
                                        {{ updateForm.errors.follow_up_note }}
                                    </p>
                                </label>
                            </div>

                            <div class="mt-4 flex flex-wrap justify-end gap-2">
                                <SecondaryButton
                                    type="button"
                                    class="min-h-11"
                                    :disabled="updateForm.processing"
                                    @click="closeUpdateForm"
                                >
                                    Batal
                                </SecondaryButton>

                                <PrimaryButton
                                    type="submit"
                                    class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500"
                                    :disabled="updateForm.processing"
                                >
                                    {{
                                        updateForm.processing
                                            ? 'Menyimpan...'
                                            : 'Simpan Perubahan'
                                    }}
                                </PrimaryButton>
                            </div>
                        </form>
                    </article>
                </div>

                <nav
                    v-if="mediationRequests.last_page > 1"
                    aria-label="Halaman daftar pengajuan mediasi"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline p-5 text-sm"
                >
                    <span class="text-ink-secondary">
                        Menampilkan {{ mediationRequests.from }}–{{ mediationRequests.to }}
                        dari {{ mediationRequests.total }} pengajuan
                    </span>

                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-if="mediationRequests.prev_page_url"
                            :href="mediationRequests.prev_page_url"
                            class="inline-flex min-h-11 items-center rounded-xl border border-hairline px-4 font-medium text-ink-secondary hover:bg-canvas"
                        >
                            Sebelumnya
                        </Link>

                        <Link
                            v-if="mediationRequests.next_page_url"
                            :href="mediationRequests.next_page_url"
                            class="inline-flex min-h-11 items-center rounded-xl border border-hairline px-4 font-medium text-ink-secondary hover:bg-canvas"
                        >
                            Berikutnya
                        </Link>
                    </div>
                </nav>
            </section>
        </PemdaLayout>
    </div>
</template>
