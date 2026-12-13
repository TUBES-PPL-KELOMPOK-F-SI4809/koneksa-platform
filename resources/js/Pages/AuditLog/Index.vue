<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    modules: {
        type: Array,
        default: () => [],
    },
});

const filterForm = reactive({
    search: props.filters.search || '',
    module: props.filters.module || '',
    action: props.filters.action || '',
    actor_role: props.filters.actor_role || '',
    date_from: props.filters.date_from || '',
    date_to: props.filters.date_to || '',
});

const expandedRowId = ref(null);

function toggleMetadata(id) {
    expandedRowId.value = expandedRowId.value === id ? null : id;
}

function applyFilters() {
    router.get(
        route('admin.audit_logs.index'),
        {
            search: filterForm.search || undefined,
            module: filterForm.module || undefined,
            action: filterForm.action || undefined,
            actor_role: filterForm.actor_role || undefined,
            date_from: filterForm.date_from || undefined,
            date_to: filterForm.date_to || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters() {
    filterForm.search = '';
    filterForm.module = '';
    filterForm.action = '';
    filterForm.actor_role = '';
    filterForm.date_from = '';
    filterForm.date_to = '';
    router.get(route('admin.audit_logs.index'));
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
}
</script>

<template>
    <AuthenticatedLayout title="Audit Trail">
        <Head title="Audit Trail Sistem" />

        <div class="space-y-6">
            <PageHeader
                badge="Audit Trail · Keamanan"
                title="Audit Trail & Log Aktivitas Sistem"
                subtitle="Penelusuran riwayat tindakan kritis dan perubahan administratif KONEKSA (Khusus Superadmin)."
            >
                <template #actions>
                    <StatusBadge tone="primary" size="md">Total Log: {{ logs.total ?? 0 }}</StatusBadge>
                </template>
            </PageHeader>

            <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <form class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="applyFilters">
                    <div class="lg:col-span-2">
                        <InputLabel for="search" value="Cari Deskripsi / Aktor / IP" />
                        <TextInput id="search" v-model="filterForm.search" type="text" class="mt-1 block w-full text-sm" placeholder="Nama, email, IP, atau deskripsi..." />
                    </div>

                    <div>
                        <InputLabel for="module" value="Modul" />
                        <select
                            id="module"
                            v-model="filterForm.module"
                            class="mt-1 h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                        >
                            <option value="">Semua Modul</option>
                            <option v-for="mod in modules" :key="mod" :value="mod">{{ mod.toUpperCase() }}</option>
                        </select>
                    </div>

                    <div>
                        <InputLabel for="actor_role" value="Peran Aktor" />
                        <select
                            id="actor_role"
                            v-model="filterForm.actor_role"
                            class="mt-1 h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                        >
                            <option value="">Semua Peran</option>
                            <option value="admin">Superadmin</option>
                            <option value="pemda">Pemda</option>
                            <option value="mitra">Mitra Industri</option>
                            <option value="umkm">UMKM</option>
                        </select>
                    </div>

                    <div>
                        <InputLabel for="date_from" value="Dari Tanggal" />
                        <TextInput id="date_from" v-model="filterForm.date_from" type="date" class="mt-1 block w-full text-sm" />
                    </div>

                    <div>
                        <InputLabel for="date_to" value="Sampai Tanggal" />
                        <TextInput id="date_to" v-model="filterForm.date_to" type="date" class="mt-1 block w-full text-sm" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2 sm:col-span-2 lg:col-span-6">
                        <SecondaryButton type="button" @click="resetFilters">Reset Filter</SecondaryButton>
                        <PrimaryButton type="submit">Terapkan Filter</PrimaryButton>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-hairline">
                        <thead class="bg-canvas text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3.5 text-left">Waktu</th>
                                <th scope="col" class="px-4 py-3.5 text-left">Aktor Pelaksana</th>
                                <th scope="col" class="px-4 py-3.5 text-left">Modul &amp; Aksi</th>
                                <th scope="col" class="px-4 py-3.5 text-left">Deskripsi Aktivitas</th>
                                <th scope="col" class="px-4 py-3.5 text-left">IP Address</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-card">
                            <template v-if="logs.data && logs.data.length > 0">
                                <template v-for="log in logs.data" :key="log.id">
                                    <tr class="transition hover:bg-muted/40">
                                        <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">{{ formatDate(log.created_at) }}</td>
                                        <td class="px-4 py-3 text-sm">
                                            <div v-if="log.actor" class="font-semibold text-ink">{{ log.actor.name }}</div>
                                            <div v-else class="italic text-ink-muted">Sistem / Terhapus</div>
                                            <div class="mt-0.5 flex items-center gap-1.5">
                                                <StatusBadge v-if="log.actor_role" tone="neutral" size="sm">{{ log.actor_role }}</StatusBadge>
                                                <span v-if="log.actor?.email" class="text-xs text-ink-muted">{{ log.actor.email }}</span>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-xs">
                                            <StatusBadge tone="primary" size="sm">{{ log.module }}</StatusBadge>
                                            <div class="mt-1 font-mono text-ink-muted">{{ log.action }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-ink">{{ log.description }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-muted">{{ log.ip_address || '-' }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right text-xs">
                                            <button
                                                v-if="log.metadata"
                                                type="button"
                                                class="font-semibold text-brand-ink underline"
                                                @click="toggleMetadata(log.id)"
                                            >
                                                {{ expandedRowId === log.id ? 'Tutup' : 'Lihat Metadata' }}
                                            </button>
                                            <span v-else class="text-ink-muted">-</span>
                                        </td>
                                    </tr>
                                    <tr v-if="expandedRowId === log.id && log.metadata" class="bg-canvas/70">
                                        <td colspan="6" class="px-6 py-3">
                                            <div class="mb-1 text-xs font-semibold text-ink-muted">
                                                Konteks Metadata (Target: {{ log.auditable_type || '-' }} #{{ log.auditable_id || '-' }}):
                                            </div>
                                            <pre class="overflow-x-auto rounded-xl bg-slate-900 p-3 font-mono text-xs text-slate-100">{{ JSON.stringify(log.metadata, null, 2) }}</pre>
                                        </td>
                                    </tr>
                                </template>
                            </template>
                            <tr v-else>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-ink-muted">
                                    Tidak ada catatan audit trail yang sesuai dengan filter pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="logs.links && logs.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline bg-canvas/50 px-5 py-3.5 text-xs"
                >
                    <div class="text-ink-muted">Menampilkan {{ logs.from ?? 0 }} sampai {{ logs.to ?? 0 }} dari {{ logs.total ?? 0 }} entri</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template v-for="(link, idx) in logs.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-full border px-3 py-1 font-medium transition"
                                :class="link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-hairline bg-card text-ink-muted hover:bg-muted'"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="rounded-full border border-hairline bg-canvas px-3 py-1 text-ink-muted"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
