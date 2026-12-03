<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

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
    <Head title="Kemitraan & Kesepakatan Berjalan (FR-24)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink">
                        Kemitraan & Kesepakatan Berjalan
                    </h1>
                    <p class="text-xs text-ink-secondary mt-0.5">
                        Daftar kesepakatan kolaborasi bisnis yang telah disetujui dan aktif berjalan (FR-24).
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <Link :href="route('proposals.index')">
                        <SecondaryButton class="h-9 text-xs">
                            Lihat Inbox Proposal
                        </SecondaryButton>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- KPI Bento Stats -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Total Kemitraan"
                        :value="String(stats.total)"
                        badge="Semua"
                        delta="Kesepakatan tercatat"
                        tone="primary"
                    />
                    <StatCard
                        label="Sedang Berjalan"
                        :value="String(stats.ongoing)"
                        badge="Aktif"
                        tone="success"
                        delta="Kemitraan aktif (ongoing)"
                    />
                    <StatCard
                        label="Selesai"
                        :value="String(stats.completed)"
                        badge="Tuntas"
                        tone="secondary"
                        delta="Kemitraan rampung"
                    />
                </div>

                <!-- Kontrol Pencarian -->
                <div class="flex items-center justify-between gap-4 rounded-2xl border border-hairline bg-white p-4 shadow-xs">
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari kemitraan, nama mitra/UMKM, atau klausul..."
                        class="h-9 w-full sm:w-80 rounded-xl border border-hairline bg-canvas px-3 text-xs text-ink placeholder-ink-muted focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"
                    />
                    <span class="text-xs text-ink-muted shrink-0">
                        {{ filteredCollaborations.length }} kemitraan
                    </span>
                </div>

                <!-- Daftar Kemitraan -->
                <div v-if="filteredCollaborations.length > 0" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <article
                        v-for="c in filteredCollaborations"
                        :key="c.id"
                        class="rounded-2xl border border-hairline bg-white p-5 shadow-xs transition hover:border-neutral-300 hover:shadow-sm space-y-3.5 flex flex-col justify-between"
                    >
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm font-semibold text-ink line-clamp-1">
                                    {{ c.proposal?.title || 'Kesepakatan Kolaborasi' }}
                                </h3>
                                <StatusBadge :tone="c.status_tone" dot size="sm">
                                    {{ c.status_label }}
                                </StatusBadge>
                            </div>

                            <p class="text-xs text-ink-secondary">
                                <span class="font-medium text-ink">Mitra:</span> {{ c.partner?.organization_name || '-' }}
                                <span class="text-ink-muted mx-1">·</span>
                                <span class="font-medium text-ink">UMKM:</span> {{ c.business?.name || '-' }}
                            </p>

                            <div class="rounded-xl border border-hairline bg-canvas/40 p-3 text-xs text-ink-secondary line-clamp-2">
                                {{ c.agreement_summary }}
                            </div>
                        </div>

                        <div class="pt-3 border-t border-hairline flex items-center justify-between text-xs">
                            <span class="text-ink-muted">
                                Periode: {{ c.period_start }} s/d {{ c.period_end }}
                            </span>
                            <Link
                                :href="route('collaborations.show', c.id)"
                                class="font-semibold text-primary-600 hover:text-primary-700 transition"
                            >
                                Detail Kesepakatan →
                            </Link>
                        </div>
                    </article>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="rounded-2xl border border-dashed border-hairline bg-white p-12 text-center space-y-3"
                >
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-canvas text-2xl">
                        🤝
                    </div>
                    <h3 class="text-sm font-semibold text-ink">Belum Ada Kemitraan Tercatat</h3>
                    <p class="text-xs text-ink-secondary max-w-sm mx-auto">
                        Kesepakatan kemitraan baru dapat dicatat setelah proposal kolaborasi diterima oleh pihak penerima.
                    </p>
                    <div class="pt-2">
                        <Link :href="route('proposals.index')">
                            <SecondaryButton class="text-xs h-9">
                                Buka Inbox Proposal
                            </SecondaryButton>
                        </Link>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

