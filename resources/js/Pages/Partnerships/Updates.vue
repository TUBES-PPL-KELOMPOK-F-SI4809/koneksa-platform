<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import CollaborationProgressTimeline from '@/Components/CollaborationProgressTimeline.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    partnership: {
        type: Object,
        required: true,
    },
    updates: {
        type: Array,
        default: () => [],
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
        title: '1. Catat perkembangan berkala',
        description: 'UMKM atau Mitra Industri dapat mencatat aktivitas dan persentase progres secara kronologis.',
    },
    {
        title: '2. Pantau pencapaian target',
        description: 'Kedua pihak melihat linimasa progres terbaru berdasarkan ringkasan kesepakatan.',
    },
    {
        title: '3. Monitoring Pemerintah Daerah',
        description: 'Petugas Pemda dapat memantau riwayat perkembangan kemitraan secara hanya-baca.',
    },
];
</script>

<template>
    <div>
        <Head :title="`Linimasa Progres: ${partnership.title}`" />

        <component
            :is="activeLayout"
            title="Linimasa Perkembangan Kemitraan"
            subtitle="Riwayat aktivitas, catatan perkembangan, dan capaian progres kemitraan secara kronologis."
            guide-title="Panduan linimasa progres"
            guide-description="Tiga langkah pencatatan dan pemantauan perkembangan kemitraan."
            :guide-steps="guideSteps"
        >
            <template #search>
                <span class="text-sm text-ink-secondary">Monitoring progres kolaborasi</span>
            </template>

            <template #header-actions>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('partnerships.result.show', partnership.id)"
                        class="inline-flex min-h-11 items-center rounded-xl border border-primary-200 bg-primary-50 px-4 text-xs font-semibold text-primary-700 transition hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Hasil Kolaborasi
                    </Link>
                    <Link
                        :href="route('partnerships.index')"
                        class="inline-flex min-h-11 items-center rounded-xl border border-hairline bg-white px-4 text-xs font-semibold text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        ← Kembali ke Daftar Kemitraan
                    </Link>
                </div>
            </template>

            <div class="space-y-6">
                <div
                    v-if="status"
                    role="status"
                    class="rounded-2xl border border-success/25 bg-success-light px-4 py-3 text-sm font-medium text-success-dark"
                >
                    {{ status }}
                </div>

                <div
                    v-if="user_role === 'pemda' || user_role === 'admin'"
                    role="status"
                    class="rounded-2xl border border-primary-200 bg-primary-50 px-4 py-3 text-xs font-medium text-primary-900"
                >
                    Mode Pemantauan ({{ user_role === 'pemda' ? 'Pemerintah Daerah' : 'Superadmin' }}): Anda dapat melihat seluruh riwayat perkembangan kemitraan secara hanya-baca sesuai kewenangan akses (BR-13).
                </div>

                <!-- Header Ringkasan Kemitraan -->
                <section class="rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge :tone="partnership.status_tone" dot size="sm">
                            {{ partnership.status_label }}
                        </StatusBadge>
                        <span
                            v-if="partnership.cooperation_type"
                            class="rounded-full bg-primary-50 px-2.5 py-0.5 text-[11px] font-semibold text-primary-700"
                        >
                            {{ partnership.cooperation_type.name }}
                        </span>
                        <span
                            v-if="partnership.digital_offering"
                            class="rounded-full bg-secondary-50 px-2.5 py-0.5 text-[11px] font-semibold text-secondary-700"
                        >
                            Solusi: {{ partnership.digital_offering.title }}
                        </span>
                    </div>

                    <h2 class="mt-3 text-lg font-bold text-ink">
                        {{ partnership.title }}
                    </h2>

                    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-ink-secondary">
                        <span>
                            UMKM: <strong class="text-ink">{{ partnership.business?.name || '-' }}</strong>
                        </span>
                        <span>
                            Mitra Industri: <strong class="text-ink">{{ partnership.partner?.organization_name || '-' }}</strong>
                        </span>
                        <span v-if="partnership.period_start || partnership.period_end">
                            Periode: {{ partnership.period_start || '-' }} s.d. {{ partnership.period_end || '-' }}
                        </span>
                    </div>

                    <div v-if="partnership.agreement_summary || partnership.target_goals" class="mt-4 rounded-xl border border-hairline bg-canvas/70 p-4 text-xs">
                        <p v-if="partnership.agreement_summary" class="text-ink-secondary">
                            <strong class="text-ink">Kesepakatan:</strong> {{ partnership.agreement_summary }}
                        </p>
                        <p v-if="partnership.target_goals" class="mt-1.5 text-ink-secondary">
                            <strong class="text-ink">Target Kolaborasi:</strong> {{ partnership.target_goals }}
                        </p>
                    </div>
                </section>

                <!-- Linimasa Lengkap (FR-25.1 & FR-25.2) -->
                <CollaborationProgressTimeline
                    :proposal-id="partnership.id"
                    :updates="updates"
                    :latest-progress="partnership.latest_progress"
                    :can-add-update="partnership.can_add_update"
                    :compact="false"
                />
            </div>
        </component>
    </div>
</template>
