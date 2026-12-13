<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import CollaborationProgressTimeline from '@/Components/CollaborationProgressTimeline.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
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
    if (props.user_role === 'umkm') return UmkmLayout;
    if (props.user_role === 'mitra') return MitraLayout;
    if (props.user_role === 'pemda') return PemdaLayout;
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
            <template #header-actions>
                <Link
                    v-if="['ongoing', 'completed'].includes(partnership.status) || partnership.can_record_result"
                    :href="route('partnerships.result.show', partnership.id)"
                >
                    <SecondaryButton>Hasil Kolaborasi</SecondaryButton>
                </Link>
                <Link :href="route('partnerships.index')">
                    <SecondaryButton>← Daftar Kemitraan</SecondaryButton>
                </Link>
            </template>

            <div class="space-y-6">
                <div
                    v-if="status"
                    role="status"
                    class="rounded-2xl border border-success/30 bg-lightsuccess px-4 py-3 text-sm font-medium text-success-emphasis"
                >
                    {{ status }}
                </div>

                <div
                    v-if="user_role === 'pemda' || user_role === 'admin'"
                    role="status"
                    class="rounded-2xl border border-primary/30 bg-lightprimary px-4 py-3 text-xs font-medium text-ink"
                >
                    Mode Pemantauan ({{ user_role === 'pemda' ? 'Pemerintah Daerah' : 'Superadmin' }}): Anda dapat melihat seluruh riwayat perkembangan kemitraan secara hanya-baca sesuai kewenangan akses (BR-13).
                </div>

                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge :tone="partnership.status_tone" dot size="sm">
                            {{ partnership.status_label }}
                        </StatusBadge>
                        <span
                            v-if="partnership.cooperation_type"
                            class="rounded-full bg-lightprimary px-2.5 py-0.5 text-[11px] font-semibold text-brand-ink"
                        >
                            {{ partnership.cooperation_type.name }}
                        </span>
                        <span
                            v-if="partnership.digital_offering"
                            class="rounded-full bg-lightsecondary px-2.5 py-0.5 text-[11px] font-semibold text-secondary-ink"
                        >
                            Solusi: {{ partnership.digital_offering.title }}
                        </span>
                    </div>

                    <h2 class="mt-3 text-lg font-bold text-ink">
                        {{ partnership.title }}
                    </h2>

                    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-ink-muted">
                        <span>UMKM: <strong class="text-ink">{{ partnership.business?.name || '-' }}</strong></span>
                        <span>Mitra Industri: <strong class="text-ink">{{ partnership.partner?.organization_name || '-' }}</strong></span>
                        <span v-if="partnership.period_start || partnership.period_end">
                            Periode: {{ partnership.period_start || '-' }} s.d. {{ partnership.period_end || '-' }}
                        </span>
                    </div>

                    <div v-if="partnership.agreement_summary || partnership.target_goals" class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-xs">
                        <p v-if="partnership.agreement_summary" class="text-ink-muted">
                            <strong class="text-ink">Kesepakatan:</strong> {{ partnership.agreement_summary }}
                        </p>
                        <p v-if="partnership.target_goals" class="mt-1.5 text-ink-muted">
                            <strong class="text-ink">Target Kolaborasi:</strong> {{ partnership.target_goals }}
                        </p>
                    </div>
                </section>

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
