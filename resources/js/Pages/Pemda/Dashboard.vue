<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    summary: {
        type: Object,
        required: true,
    },
});

const umkm = computed(() => props.summary?.umkm ?? { total: 0, published: 0, verified: 0, unverified: 0 });
const verifications = computed(() => props.summary?.verifications ?? { pending: 0, approved: 0, rejected: 0, total: 0 });
const categories = computed(() => props.summary?.categories ?? []);
const programs = computed(() => props.summary?.programs ?? {
    total: 0,
    published: 0,
    draft: 0,
    closed: 0,
    total_quota: 0,
    occupied_slots: 0,
    applications_total: 0,
    applications_pending: 0,
    applications_accepted: 0,
    applications_confirmed: 0,
    applications_rejected: 0,
});
const activePrograms = computed(() => props.summary?.active_programs ?? []);
const proposals = computed(() => props.summary?.proposals ?? {
    total: 0,
    pending: 0,
    accepted: 0,
    rejected: 0,
    ongoing: 0,
    completed: 0,
    terminated: 0,
});
const partnerships = computed(() => props.summary?.partnerships ?? {
    active_total: 0,
    accepted: 0,
    ongoing: 0,
    completed: 0,
    terminated: 0,
    mediations_open: 0,
});

const kpiCards = computed(() => [
    {
        label: 'Total UMKM Terdaftar',
        value: umkm.value.total,
        delta: `${umkm.value.published} terpublikasi`,
        tone: 'primary',
        href: route('businesses.index'),
    },
    {
        label: 'UMKM Terverifikasi',
        value: umkm.value.verified,
        delta: `${verifications.value.pending} antrean pending`,
        tone: 'success',
    },
    {
        label: 'Program Pembinaan Aktif',
        value: programs.value.published,
        delta: `${programs.value.occupied_slots} / ${programs.value.total_quota} kuota terisi`,
        tone: 'secondary',
        href: route('pemda.programs.index'),
    },
    {
        label: 'Kemitraan Tercatat',
        value: partnerships.value.active_total,
        delta: `${partnerships.value.ongoing} berjalan · ${partnerships.value.completed} selesai`,
        tone: 'info',
        href: route('partnerships.index'),
    },
]);

const guideSteps = [
    { title: 'Pantau Ekosistem', detail: 'Lihat sebaran kategori usaha dan status verifikasi UMKM daerah.' },
    { title: 'Kelola Program', detail: 'Awasi keterisian kuota pelatihan dan antrean pendaftar.' },
    { title: 'Tindak Lanjuti Kemitraan', detail: 'Tinjau proposal, progres kemitraan, dan permintaan mediasi.' },
];
</script>

<template>
    <Head title="Dashboard Monitoring Pemda" />

    <PemdaLayout
        title="Dashboard Monitoring Ekosistem"
        subtitle="Ringkasan UMKM, verifikasi administratif, program pembinaan, proposal, dan kemitraan daerah."
        :guide-steps="guideSteps"
    >
        <template #header-actions>
            <Link
                :href="route('pemda.programs.index')"
                class="inline-flex h-9 items-center rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground shadow-xs transition hover:bg-primary-emphasis"
            >
                Kelola Program
            </Link>
        </template>

        <div class="space-y-6">
            <PageHeader
                title="Ringkasan Ekosistem UMKM Daerah"
                description="Pantau indikator utama perkembangan UMKM, status verifikasi, partisipasi program, dan aktivitas kemitraan."
            />

            <!-- Row 1: 4 Bento KPI Cards -->
            <section aria-label="Metrik Utama Ekosistem Pemda" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    v-for="kpi in kpiCards"
                    :key="kpi.label"
                    :label="kpi.label"
                    :value="kpi.value"
                    :delta="kpi.delta"
                    :tone="kpi.tone"
                    :href="kpi.href"
                />
            </section>

            <!-- Row 2: 7+5 Bento (Kategori & Verifikasi + Kuota Program) -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left (7 cols): Sebaran Kategori UMKM & Status Verifikasi -->
                <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card lg:col-span-7">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-ink">
                                Sebaran Kategori Usaha & Verifikasi
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Distribusi UMKM berdasarkan kategori beserta proporsi usaha terverifikasi.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <StatusBadge tone="warning" size="sm">
                                Pending: {{ verifications.pending }}
                            </StatusBadge>
                            <StatusBadge tone="success" size="sm">
                                Disetujui: {{ verifications.approved }}
                            </StatusBadge>
                            <StatusBadge tone="danger" size="sm">
                                Ditolak: {{ verifications.rejected }}
                            </StatusBadge>
                        </div>
                    </div>

                    <div v-if="categories.length > 0" class="mt-5 space-y-4">
                        <div v-for="cat in categories" :key="cat.id">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-ink">{{ cat.name }}</span>
                                <span class="font-mono text-ink-muted">
                                    <strong class="text-ink">{{ cat.verified_businesses }}</strong>/{{ cat.total_businesses }} terverifikasi · {{ cat.share_percentage }}% total
                                </span>
                            </div>
                            <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-hairline">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-primary to-secondary transition-all duration-300"
                                    :style="{ width: `${cat.share_percentage}%` }"
                                />
                            </div>
                        </div>
                    </div>

                    <div v-else class="mt-5">
                        <EmptyState
                            title="Belum ada kategori UMKM"
                            description="Data sebaran kategori akan muncul setelah kategori usaha dan profil UMKM terdaftar."
                        />
                    </div>
                </section>

                <!-- Right (5 cols): Program & Keterisian Peserta -->
                <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card lg:col-span-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ink">
                                Program & Kuota Peserta
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Total {{ programs.total }} program ({{ programs.published }} tayang, {{ programs.draft }} draf, {{ programs.closed }} tutup).
                            </p>
                        </div>
                        <Link
                            :href="route('pemda.programs.index')"
                            class="text-xs font-semibold text-brand-ink hover:underline"
                        >
                            Semua →
                        </Link>
                    </div>

                    <div class="mt-4 grid grid-cols-3 gap-2 rounded-xl border border-hairline bg-canvas p-3 text-center">
                        <div>
                            <p class="text-[11px] text-ink-muted">Pendaftar</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-ink">{{ programs.applications_total }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-ink-muted">Menunggu</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-warning-emphasis">{{ programs.applications_pending }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-ink-muted">Diterima/Hadir</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-success-emphasis">{{ programs.occupied_slots }}</p>
                        </div>
                    </div>

                    <div v-if="activePrograms.length > 0" class="mt-5 space-y-3.5">
                        <div v-for="prog in activePrograms" :key="prog.id" class="rounded-xl border border-hairline bg-canvas/60 p-3">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="truncate font-semibold text-ink">{{ prog.title }}</span>
                                <StatusBadge tone="primary" size="sm">{{ prog.category }}</StatusBadge>
                            </div>
                            <div class="mt-2 flex items-center justify-between text-[11px] text-ink-muted">
                                <span>Terisi {{ prog.occupied }} / {{ prog.quota }} peserta</span>
                                <span class="font-mono font-semibold text-ink">{{ prog.fill_percentage }}%</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-card ring-1 ring-inset ring-hairline">
                                <div
                                    class="h-full rounded-full bg-primary transition-all duration-300"
                                    :style="{ width: `${prog.fill_percentage}%` }"
                                />
                            </div>
                        </div>
                    </div>

                    <div v-else class="mt-5">
                        <EmptyState
                            title="Belum ada program aktif"
                            description="Buat atau publikasikan program pembinaan untuk memantau kuota peserta."
                        />
                    </div>
                </section>
            </div>

            <!-- Row 3: Proposal & Kemitraan Summary + Akses Cepat -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card lg:col-span-7">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ink">
                                Aktivitas Proposal & Kemitraan
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Ringkasan seluruh proposal kolaborasi dan status pelaksanaan kemitraan daerah.
                            </p>
                        </div>
                        <Link
                            :href="route('partnerships.index')"
                            class="text-xs font-semibold text-brand-ink hover:underline"
                        >
                            Pantau Kemitraan →
                        </Link>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div class="rounded-xl border border-hairline bg-canvas p-3.5">
                            <p class="text-xs text-ink-muted">Total Proposal</p>
                            <p class="mt-1 font-mono text-xl font-bold text-ink">{{ proposals.total }}</p>
                        </div>
                        <div class="rounded-xl border border-hairline bg-canvas p-3.5">
                            <p class="text-xs text-ink-muted">Proposal Pending</p>
                            <p class="mt-1 font-mono text-xl font-bold text-warning-emphasis">{{ proposals.pending }}</p>
                        </div>
                        <div class="rounded-xl border border-hairline bg-canvas p-3.5">
                            <p class="text-xs text-ink-muted">Proposal Ditolak</p>
                            <p class="mt-1 font-mono text-xl font-bold text-error-emphasis">{{ proposals.rejected }}</p>
                        </div>
                        <div class="rounded-xl border border-hairline bg-canvas p-3.5">
                            <p class="text-xs text-ink-muted">Kemitraan Berjalan</p>
                            <p class="mt-1 font-mono text-xl font-bold text-brand-ink">{{ partnerships.ongoing }}</p>
                        </div>
                        <div class="rounded-xl border border-hairline bg-canvas p-3.5">
                            <p class="text-xs text-ink-muted">Kemitraan Selesai</p>
                            <p class="mt-1 font-mono text-xl font-bold text-success-emphasis">{{ partnerships.completed }}</p>
                        </div>
                        <div class="rounded-xl border border-hairline bg-canvas p-3.5">
                            <p class="text-xs text-ink-muted">Mediasi Terbuka</p>
                            <p class="mt-1 font-mono text-xl font-bold text-secondary-ink">{{ partnerships.mediations_open }}</p>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card lg:col-span-5">
                    <h2 class="text-base font-semibold text-ink">
                        Tindakan Cepat Pemda
                    </h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Akses modul pengawasan, mediasi, dan evaluasi kemitraan daerah.
                    </p>

                    <div class="mt-4 space-y-2.5">
                        <Link
                            :href="route('pemda.programs.index')"
                            class="flex items-center justify-between rounded-xl border border-hairline bg-canvas px-4 py-3 text-xs font-medium text-ink transition hover:border-primary/40 hover:bg-lightprimary/40"
                        >
                            <span>Program & Seleksi Peserta</span>
                            <span class="text-brand-ink">→</span>
                        </Link>
                        <Link
                            :href="route('pemda.mediation.index')"
                            class="flex items-center justify-between rounded-xl border border-hairline bg-canvas px-4 py-3 text-xs font-medium text-ink transition hover:border-primary/40 hover:bg-lightprimary/40"
                        >
                            <span>Fasilitasi & Mediasi ({{ partnerships.mediations_open }} terbuka)</span>
                            <span class="text-brand-ink">→</span>
                        </Link>
                        <Link
                            :href="route('pemda.partnership-results.index')"
                            class="flex items-center justify-between rounded-xl border border-hairline bg-canvas px-4 py-3 text-xs font-medium text-ink transition hover:border-primary/40 hover:bg-lightprimary/40"
                        >
                            <span>Rekap Hasil Kemitraan</span>
                            <span class="text-brand-ink">→</span>
                        </Link>
                        <Link
                            :href="route('businesses.index')"
                            class="flex items-center justify-between rounded-xl border border-hairline bg-canvas px-4 py-3 text-xs font-medium text-ink transition hover:border-primary/40 hover:bg-lightprimary/40"
                        >
                            <span>Direktori UMKM Terpublikasi</span>
                            <span class="text-brand-ink">→</span>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </PemdaLayout>
</template>
