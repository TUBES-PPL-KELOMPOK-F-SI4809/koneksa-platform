<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const fmtDate = (v) => (v ? new Date(v).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-');

const props = defineProps({
    collaborations: {
        type: Array,
        default: () => [],
    },
    user_role: {
        type: String,
        required: true,
    },
});

const searchQuery = ref('');

const filteredCollaborations = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.collaborations;

    return props.collaborations.filter((c) => {
        const title = c.proposal?.title?.toLowerCase() || '';
        const partnerName = c.partner?.organization_name?.toLowerCase() || '';
        const businessName = c.business?.name?.toLowerCase() || '';
        const summary = c.agreement_summary?.toLowerCase() || '';

        return title.includes(q) || partnerName.includes(q) || businessName.includes(q) || summary.includes(q);
    });
});

const stats = computed(() => ({
    total: props.collaborations.length,
    ongoing: props.collaborations.filter((c) => c.status === 'ongoing').length,
    completed: props.collaborations.filter((c) => c.status === 'completed').length,
}));
</script>

<template>
    <AuthenticatedLayout title="Kesepakatan Kemitraan">
        <Head title="Kemitraan & Kesepakatan Berjalan" />

        <div class="space-y-6">
            <PageHeader
                badge="FR-24 · Kesepakatan Kerja Sama"
                title="Kemitraan & Kesepakatan Berjalan"
                subtitle="Daftar kesepakatan kolaborasi bisnis yang telah disetujui dan aktif berjalan."
            >
                <template #actions>
                    <Link :href="route('proposals.index')">
                        <SecondaryButton>Lihat Inbox Proposal</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard
                    label="Total Kemitraan"
                    :value="stats.total"
                    badge="Semua"
                    delta="Kesepakatan tercatat"
                    tone="primary"
                />
                <StatCard
                    label="Sedang Berjalan"
                    :value="stats.ongoing"
                    badge="Aktif"
                    tone="success"
                    delta="Kemitraan aktif (ongoing)"
                />
                <StatCard
                    label="Selesai"
                    :value="stats.completed"
                    badge="Tuntas"
                    tone="secondary"
                    delta="Kemitraan rampung"
                />
            </section>

            <section class="flex flex-col gap-3 rounded-2xl border border-hairline bg-card p-4 shadow-card sm:flex-row sm:items-center sm:justify-between">
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari kemitraan, nama mitra/UMKM, atau klausul..."
                    class="h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary sm:w-80"
                />
                <span class="shrink-0 text-xs font-medium text-ink-muted">
                    {{ filteredCollaborations.length }} kemitraan
                </span>
            </section>

            <section v-if="filteredCollaborations.length > 0" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <article
                    v-for="c in filteredCollaborations"
                    :key="c.id"
                    class="flex flex-col justify-between space-y-4 rounded-2xl border border-hairline bg-card p-5 shadow-card transition hover:border-primary/40"
                >
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="line-clamp-1 text-sm font-bold text-ink">
                                {{ c.proposal?.title || 'Kesepakatan Kolaborasi' }}
                            </h3>
                            <StatusBadge :tone="c.status_tone" dot size="sm">
                                {{ c.status_label }}
                            </StatusBadge>
                        </div>

                        <p class="text-xs text-ink-muted">
                            <span class="font-semibold text-ink">Mitra:</span> {{ c.partner?.organization_name || '-' }}
                            <span class="mx-1.5">·</span>
                            <span class="font-semibold text-ink">UMKM:</span> {{ c.business?.name || '-' }}
                        </p>

                        <div class="line-clamp-2 rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink-muted">
                            {{ c.agreement_summary }}
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-hairline pt-3 text-xs">
                        <span class="text-ink-muted">Periode: {{ fmtDate(c.period_start) }} s/d {{ fmtDate(c.period_end) }}</span>
                        <Link
                            :href="route('collaborations.show', c.id)"
                            class="font-semibold text-brand-ink transition hover:text-primary-emphasis"
                        >
                            Detail Kesepakatan →
                        </Link>
                    </div>
                </article>
            </section>

            <EmptyState
                v-else
                title="Belum ada kesepakatan kemitraan"
                description="Catat kesepakatan dari proposal kolaborasi yang telah disetujui untuk mulai memantau periode dan target KPI."
            >
                <Link :href="route('proposals.index')">
                    <SecondaryButton>Buka Daftar Proposal</SecondaryButton>
                </Link>
            </EmptyState>
        </div>
    </AuthenticatedLayout>
</template>
