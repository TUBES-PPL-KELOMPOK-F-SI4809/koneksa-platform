<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    requests: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    counts: {
        type: Object,
        default: () => ({ pending: 0, approved: 0, rejected: 0 }),
    },
});

const filterForm = reactive({
    status: props.filters?.status ?? '',
    search: props.filters?.search ?? '',
});

const expandedId = ref(null);
const decisionTarget = ref(null);
const decisionForm = useForm({
    decision: 'approved',
    review_note: '',
});

function applyFilters() {
    router.get(route('pemda.verifications.index'), {
        status: filterForm.status || undefined,
        search: filterForm.search || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
}

function toggleDetail(id) {
    expandedId.value = expandedId.value === id ? null : id;
}

function openDecision(item, decision) {
    decisionTarget.value = item;
    decisionForm.decision = decision;
    decisionForm.review_note = '';
    decisionForm.clearErrors();
}

function submitDecision() {
    if (!decisionTarget.value) {
        return;
    }

    decisionForm.patch(route('pemda.verifications.decide', decisionTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            decisionTarget.value = null;
            decisionForm.reset();
        },
    });
}

function statusBadge(status) {
    if (status === 'approved') {
        return { tone: 'success', label: 'Disetujui' };
    }
    if (status === 'rejected') {
        return { tone: 'danger', label: 'Ditolak' };
    }

    return { tone: 'warning', label: 'Pending' };
}
</script>

<template>
    <Head title="Verifikasi Administratif UMKM" />

    <PemdaLayout
        title="Verifikasi Administratif UMKM"
        subtitle="Periksa pengajuan verifikasi usaha UMKM dan tetapkan keputusan administratif."
    >
        <div class="space-y-6">
            <PageHeader
                title="Pemeriksaan Verifikasi Administratif UMKM"
                description="Tinjau dokumen NIB/identitas usaha dan berikan keputusan beserta catatan pemeriksaan."
                :crumbs="[
                    { label: 'Dashboard', href: route('pemda.dashboard') },
                    { label: 'Verifikasi UMKM' },
                ]"
            />

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard label="Menunggu Pemeriksaan" :value="counts.pending" tone="warning" />
                <StatCard label="Disetujui" :value="counts.approved" tone="success" />
                <StatCard label="Ditolak" :value="counts.rejected" tone="danger" />
            </section>

            <!-- Filter Bar -->
            <section class="rounded-2xl border border-hairline bg-card p-4 shadow-card">
                <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
                    <input
                        v-model="filterForm.search"
                        type="search"
                        placeholder="Cari nama UMKM atau kecamatan..."
                        class="h-10 flex-1 rounded-xl border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                    <select
                        v-model="filterForm.status"
                        class="h-10 rounded-xl border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                        <option value="">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Disetujui</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-xl bg-primary px-5 text-xs font-semibold text-primary-foreground transition hover:bg-primary-emphasis"
                    >
                        Filter
                    </button>
                </form>
            </section>

            <!-- Panel Keputusan Cepat -->
            <section
                v-if="decisionTarget"
                class="rounded-2xl border border-primary/30 bg-lightprimary/40 p-5 shadow-card"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-ink">
                        {{ decisionForm.decision === 'approved' ? 'Setujui' : 'Tolak' }} Verifikasi: {{ decisionTarget.business.name }}
                    </h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-ink-muted hover:text-ink"
                        @click="decisionTarget = null"
                    >
                        Batal
                    </button>
                </div>

                <form class="mt-3 space-y-3" @submit.prevent="submitDecision">
                    <div>
                        <label class="block text-xs font-medium text-ink">
                            Catatan Pemeriksaan {{ decisionForm.decision === 'rejected' ? '(Wajib diisi saat menolak) *' : '(Opsional)' }}
                        </label>
                        <textarea
                            v-model="decisionForm.review_note"
                            rows="2"
                            :required="decisionForm.decision === 'rejected'"
                            placeholder="Tuliskan catatan atau alasan hasil pemeriksaan..."
                            class="mt-1 block w-full rounded-xl border-hairline bg-card px-3 py-2 text-xs text-ink focus:border-primary focus:ring-primary"
                        />
                        <p v-if="decisionForm.errors.review_note" class="mt-1 text-xs text-error-emphasis">
                            {{ decisionForm.errors.review_note }}
                        </p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button
                            type="submit"
                            :disabled="decisionForm.processing"
                            class="inline-flex h-9 items-center rounded-full px-4 text-xs font-semibold text-pop-ink transition"
                            :class="decisionForm.decision === 'approved' ? 'bg-success hover:opacity-90' : 'bg-error hover:opacity-90'"
                        >
                            {{ decisionForm.processing ? 'Menyimpan...' : 'Konfirmasi Keputusan' }}
                        </button>
                    </div>
                </form>
            </section>

            <!-- Tabel Antrean -->
            <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                <div v-if="requests.data && requests.data.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-hairline text-left text-xs">
                        <thead class="bg-canvas text-[11px] font-semibold uppercase tracking-wide text-ink-muted">
                            <tr>
                                <th class="px-4 py-3">UMKM</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            <template v-for="item in requests.data" :key="item.id">
                                <tr class="hover:bg-canvas/60">
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ item.business.name }}
                                    </td>
                                    <td class="px-4 py-3 text-ink-muted">{{ item.business.category_name }}</td>
                                    <td class="px-4 py-3">
                                        <StatusBadge :tone="statusBadge(item.status).tone" size="sm">
                                            {{ statusBadge(item.status).label }}
                                        </StatusBadge>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-ink-muted">{{ item.created_at }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-lg border border-hairline bg-canvas px-2.5 py-1 text-[11px] font-medium text-ink hover:bg-muted"
                                                :aria-expanded="expandedId === item.id"
                                                @click="toggleDetail(item.id)"
                                            >
                                                {{ expandedId === item.id ? 'Tutup ▴' : 'Lihat NIB ▾' }}
                                            </button>
                                            <template v-if="item.status === 'pending'">
                                                <button
                                                    type="button"
                                                    class="rounded-lg bg-success px-2.5 py-1 text-[11px] font-semibold text-pop-ink hover:opacity-90"
                                                    @click="openDecision(item, 'approved')"
                                                >
                                                    Setujui
                                                </button>
                                                <button
                                                    type="button"
                                                    class="rounded-lg bg-error px-2.5 py-1 text-[11px] font-semibold text-pop-ink hover:opacity-90"
                                                    @click="openDecision(item, 'rejected')"
                                                >
                                                    Tolak
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="expandedId === item.id" class="bg-canvas/80">
                                    <td colspan="5" class="px-4 py-3 text-xs text-ink-muted">
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            <div><strong class="text-ink">Pemilik:</strong> {{ item.business.owner_name }}</div>
                                            <div><strong class="text-ink">NIB:</strong> <span class="font-mono">{{ item.submitted_data?.nib ?? '-' }}</span></div>
                                            <div><strong class="text-ink">NPWP:</strong> <span class="font-mono">{{ item.submitted_data?.npwp ?? '-' }}</span></div>
                                            <div><strong class="text-ink">Kecamatan:</strong> {{ item.business.district }}</div>
                                            <div v-if="item.submitted_data?.notes" class="sm:col-span-2">
                                                <strong class="text-ink">Catatan UMKM:</strong> {{ item.submitted_data.notes }}
                                            </div>
                                            <div v-if="item.review_note" class="sm:col-span-3">
                                                <strong class="text-ink">Catatan Pemda:</strong> {{ item.review_note }} ({{ item.reviewer_name ?? 'Pemda' }})
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div v-else class="p-6">
                    <EmptyState
                        title="Tidak ada pengajuan verifikasi"
                        description="Belum ada pengajuan verifikasi administratif UMKM yang sesuai dengan filter."
                    />
                </div>

                <div
                    v-if="requests.links && requests.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-hairline bg-canvas px-4 py-3 text-xs"
                >
                    <span class="text-ink-muted">
                        Menampilkan {{ requests.from ?? 0 }}–{{ requests.to ?? 0 }} dari {{ requests.total ?? 0 }} pengajuan
                    </span>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in requests.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg border px-2.5 py-1 transition"
                                :class="link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-hairline bg-card text-ink hover:bg-muted'"
                            >
                                <span v-html="link.label" />
                            </Link>
                            <span
                                v-else
                                class="rounded-lg border border-hairline bg-canvas px-2.5 py-1 text-ink-subtle"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </PemdaLayout>
</template>
