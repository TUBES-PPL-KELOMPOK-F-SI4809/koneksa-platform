<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const fmtDay = (v) => (/^\d{4}-\d{2}-\d{2}$/.test(v ?? '') ? new Date(`${v}T00:00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : (v ?? '-'));

const props = defineProps({
    businesses: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    summary: {
        type: Object,
        default: () => ({ total: 0, published: 0, verified: 0 }),
    },
});

const filterForm = reactive({
    search: props.filters?.search ?? '',
    category_id: props.filters?.category_id ?? '',
    publication_status: props.filters?.publication_status ?? '',
    verification_status: props.filters?.verification_status ?? '',
});

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (filterForm.search) {
        params.set('search', filterForm.search);
    }
    if (filterForm.category_id) {
        params.set('category_id', String(filterForm.category_id));
    }
    if (filterForm.publication_status) {
        params.set('publication_status', filterForm.publication_status);
    }
    if (filterForm.verification_status) {
        params.set('verification_status', filterForm.verification_status);
    }
    const qs = params.toString();

    return qs ? `${route('pemda.umkm-recap.export')}?${qs}` : route('pemda.umkm-recap.export');
});

function applyFilters() {
    router.get(route('pemda.umkm-recap.index'), {
        search: filterForm.search || undefined,
        category_id: filterForm.category_id || undefined,
        publication_status: filterForm.publication_status || undefined,
        verification_status: filterForm.verification_status || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters() {
    filterForm.search = '';
    filterForm.category_id = '';
    filterForm.publication_status = '';
    filterForm.verification_status = '';
    applyFilters();
}

function verificationBadge(status) {
    if (status === 'approved') {
        return { tone: 'success', label: 'Terverifikasi' };
    }
    if (status === 'pending') {
        return { tone: 'warning', label: 'Pending' };
    }
    if (status === 'rejected') {
        return { tone: 'danger', label: 'Ditolak' };
    }

    return { tone: 'neutral', label: 'Belum Diajukan' };
}
</script>

<template>
    <Head title="Rekapitulasi Data UMKM Daerah" />

    <PemdaLayout
        title="Rekapitulasi Data UMKM"
        subtitle="Filter UMKM berdasarkan kategori dan status usaha serta ekspor laporan ke format CSV."
    >
        <template #header-actions>
            <a
                :href="exportUrl"
                class="inline-flex h-9 items-center rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground shadow-xs transition hover:bg-primary-emphasis"
            >
                Ekspor CSV
            </a>
        </template>

        <div class="space-y-6">
            <PageHeader
                title="Rekapitulasi Data UMKM Daerah"
                description="Pantau sebaran UMKM berdasarkan kategori usaha, status publikasi, dan status verifikasi administratif."
                :crumbs="[
                    { label: 'Dashboard', href: route('pemda.dashboard') },
                    { label: 'Rekap Data UMKM' },
                ]"
            />

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard label="Total UMKM Terdaftar" :value="summary.total" tone="primary" />
                <StatCard label="UMKM Terpublikasi" :value="summary.published" tone="secondary" />
                <StatCard label="UMKM Terverifikasi" :value="summary.verified" tone="success" />
            </section>

            <!-- Filter Bar -->
            <section class="rounded-2xl border border-hairline bg-card p-4 shadow-card">
                <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilters">
                    <input
                        v-model="filterForm.search"
                        type="search"
                        placeholder="Cari nama usaha, pemilik, kecamatan..."
                        class="h-10 rounded-xl border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                    <select
                        v-model="filterForm.category_id"
                        class="h-10 rounded-xl border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                        <option value="">Semua Kategori</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.name }}
                        </option>
                    </select>
                    <select
                        v-model="filterForm.publication_status"
                        class="h-10 rounded-xl border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                        <option value="">Semua Status Publikasi</option>
                        <option value="published">Terpublikasi</option>
                        <option value="draft">Draf (Privat)</option>
                    </select>
                    <select
                        v-model="filterForm.verification_status"
                        class="h-10 rounded-xl border-hairline bg-canvas px-3 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                        <option value="">Semua Status Verifikasi</option>
                        <option value="approved">Terverifikasi</option>
                        <option value="pending">Menunggu Verifikasi</option>
                        <option value="rejected">Ditolak</option>
                        <option value="unverified">Belum Terverifikasi</option>
                    </select>
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex h-10 flex-1 items-center justify-center rounded-xl bg-primary px-4 text-xs font-semibold text-primary-foreground transition hover:bg-primary-emphasis"
                        >
                            Terapkan
                        </button>
                        <button
                            type="button"
                            class="inline-flex h-10 items-center justify-center rounded-xl border border-hairline bg-canvas px-3 text-xs font-medium text-ink transition hover:bg-muted"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </form>
            </section>

            <!-- Tabel Rekap UMKM -->
            <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                <div v-if="businesses.data && businesses.data.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-hairline text-left text-xs">
                        <thead class="bg-canvas text-[11px] font-semibold uppercase tracking-wide text-ink-muted">
                            <tr>
                                <th class="px-4 py-3">Nama Usaha</th>
                                <th class="px-4 py-3">Pemilik</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Wilayah</th>
                                <th class="px-4 py-3">Publikasi</th>
                                <th class="px-4 py-3">Verifikasi</th>
                                <th class="px-4 py-3">Terdaftar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            <tr v-for="row in businesses.data" :key="row.id" class="hover:bg-canvas/60">
                                <td class="px-4 py-3 font-semibold text-ink">{{ row.name }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ row.owner_name }}</td>
                                <td class="px-4 py-3 text-ink">{{ row.category_name }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ row.district }} / {{ row.subdistrict }}</td>
                                <td class="px-4 py-3">
                                    <StatusBadge :tone="row.publication_status === 'published' ? 'primary' : 'neutral'" size="sm">
                                        {{ row.publication_status === 'published' ? 'Terpublikasi' : 'Draf' }}
                                    </StatusBadge>
                                </td>
                                <td class="px-4 py-3">
                                    <StatusBadge :tone="verificationBadge(row.verification_status).tone" size="sm">
                                        {{ verificationBadge(row.verification_status).label }}
                                    </StatusBadge>
                                </td>
                                <td class="px-4 py-3 font-mono text-ink-muted">{{ fmtDay(row.registered_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="p-6">
                    <EmptyState
                        title="Tidak ada data UMKM"
                        description="Ubah filter pencarian atau tunggu hingga pelaku UMKM mendaftarkan profil usahanya."
                    />
                </div>

                <div
                    v-if="businesses.links && businesses.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-hairline bg-canvas px-4 py-3 text-xs"
                >
                    <span class="text-ink-muted">
                        Menampilkan {{ businesses.from ?? 0 }}–{{ businesses.to ?? 0 }} dari {{ businesses.total ?? 0 }} UMKM
                    </span>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in businesses.links" :key="idx">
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
