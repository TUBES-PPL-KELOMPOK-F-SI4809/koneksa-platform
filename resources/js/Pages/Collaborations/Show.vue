<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    collaboration: {
        type: Object,
        required: true,
    },
    cooperation_types: {
        type: Array,
        default: () => [],
    },
    user_role: {
        type: String,
        required: true,
    },
    can_update: {
        type: Boolean,
        default: false,
    },
});

const showEditModal = ref(false);
const editForm = useForm({
    cooperation_type_id: props.collaboration.cooperation_type?.id || '',
    agreement_summary: props.collaboration.agreement_summary || '',
    period_start: props.collaboration.period_start || '',
    period_end: props.collaboration.period_end || '',
    target_kpi: props.collaboration.target_kpi || props.collaboration.target_goals || '',
});

function openEditModal() {
    editForm.cooperation_type_id = props.collaboration.cooperation_type?.id || '';
    editForm.agreement_summary = props.collaboration.agreement_summary || '';
    editForm.period_start = props.collaboration.period_start || '';
    editForm.period_end = props.collaboration.period_end || '';
    editForm.target_kpi = props.collaboration.target_kpi || props.collaboration.target_goals || '';
    editForm.clearErrors();
    showEditModal.value = true;
}

function submitEdit() {
    editForm.put(route('collaborations.update', props.collaboration.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
}

const formattedPeriod = computed(() => {
    if (!props.collaboration.period_start || !props.collaboration.period_end) {
        return '-';
    }

    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    const start = new Date(props.collaboration.period_start).toLocaleDateString('id-ID', options);
    const end = new Date(props.collaboration.period_end).toLocaleDateString('id-ID', options);

    return `${start} – ${end}`;
});

const durationInMonths = computed(() => {
    if (!props.collaboration.period_start || !props.collaboration.period_end) {
        return null;
    }

    const start = new Date(props.collaboration.period_start);
    const end = new Date(props.collaboration.period_end);
    const diffTime = Math.abs(end - start);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    const months = Math.round(diffDays / 30);

    return months > 0 ? `${months} Bulan (${diffDays} Hari)` : `${diffDays} Hari`;
});
</script>

<template>
    <Head :title="`Detail Kesepakatan Kemitraan: ${collaboration.proposal?.title || 'Kolaborasi'}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs text-ink-secondary">
                        <Link :href="route('proposals.index')" class="hover:text-primary-600 transition">
                            Proposal Kolaborasi
                        </Link>
                        <span>/</span>
                        <span class="font-medium text-ink">Detail Kesepakatan</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink">
                            {{ collaboration.proposal?.title || 'Kesepakatan Kemitraan' }}
                        </h1>
                        <StatusBadge :tone="collaboration.status_tone" dot size="sm">
                            {{ collaboration.status_label }}
                        </StatusBadge>
                        <span
                            v-if="collaboration.cooperation_type"
                            class="rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700"
                        >
                            {{ collaboration.cooperation_type.name }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        v-if="can_update"
                        type="button"
                        class="inline-flex h-9 items-center rounded-lg border border-primary-200 bg-primary-50 px-3 text-xs font-semibold text-primary-700 hover:bg-primary-100 transition"
                        @click="openEditModal"
                    >
                        Edit Kesepakatan
                    </button>
                    <Link v-if="collaboration.proposal" :href="route('partnerships.updates.index', collaboration.proposal.id)">
                        <SecondaryButton class="h-9 text-xs">
                            Linimasa Progres
                        </SecondaryButton>
                    </Link>
                    <Link :href="route('partnerships.index')">
                        <SecondaryButton class="h-9 text-xs">
                            Status Kemitraan
                        </SecondaryButton>
                    </Link>
                    <Link :href="route('proposals.index')">
                        <SecondaryButton class="h-9 text-xs">
                            ← Kembali ke Proposal
                        </SecondaryButton>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- Alert info kemitraan resmi -->
                <div class="rounded-xl border border-primary-200 bg-primary-50/60 p-4 sm:p-5 text-xs text-primary-900 flex items-start gap-3">
                    <span class="text-base select-none">🤝</span>
                    <div>
                        <p class="font-semibold text-primary-950">
                            Kesepakatan Resmi Kemitraan Bisnis (FR-24)
                        </p>
                        <p class="mt-0.5 text-primary-800">
                            Dokumen digital ini memuat klausul kesepakatan, durasi periode kemitraan, serta target capaian KPI yang telah disepakati bersama antara pihak UMKM dan Mitra Industri.
                        </p>
                    </div>
                </div>

                <!-- Bento Grid Layout -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                    <!-- Kolom Kiri & Tengah: Klausul Kesepakatan & Target KPI (2 Kolom) -->
                    <div class="space-y-6 lg:col-span-2">

                        <!-- Kartu Ringkasan Klausul / Kesepakatan -->
                        <div class="rounded-2xl border border-hairline bg-white p-5 sm:p-6 shadow-xs space-y-4">
                            <div class="flex items-center justify-between border-b border-hairline pb-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 font-bold text-sm">
                                        📜
                                    </div>
                                    <div>
                                        <h2 class="text-sm font-semibold text-ink">
                                            Klausul & Ringkasan Kesepakatan
                                        </h2>
                                        <p class="text-[11px] text-ink-secondary">
                                            Ketentuan umum, bentuk pembagian kerja, dan kesepakatan operasional
                                        </p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-medium text-ink-muted">FR-24.1</span>
                            </div>

                            <div class="prose prose-sm max-w-none text-xs sm:text-sm text-ink-secondary leading-relaxed whitespace-pre-line bg-canvas/50 rounded-xl p-4 border border-hairline">
                                {{ collaboration.agreement_summary }}
                            </div>
                        </div>

                        <!-- Kartu Target Kolaborasi & Indikator Capaian KPI -->
                        <div class="rounded-2xl border border-hairline bg-white p-5 sm:p-6 shadow-xs space-y-4">
                            <div class="flex items-center justify-between border-b border-hairline pb-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-50 text-cyan-600 font-bold text-sm">
                                        🎯
                                    </div>
                                    <div>
                                        <h2 class="text-sm font-semibold text-ink">
                                            Target Kolaborasi & Indikator KPI
                                        </h2>
                                        <p class="text-[11px] text-ink-secondary">
                                            Sasaran kuantitatif maupun kualitatif yang menjadi tolak ukur keberhasilan
                                        </p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-medium text-cyan-700 bg-cyan-50 px-2 py-0.5 rounded-md font-mono">
                                    KPI Target
                                </span>
                            </div>

                            <div class="prose prose-sm max-w-none text-xs sm:text-sm text-ink-secondary leading-relaxed whitespace-pre-line bg-cyan-50/30 rounded-xl p-4 border border-cyan-100">
                                {{ collaboration.target_kpi || collaboration.target_goals || 'Target kerja sama belum ditentukan.' }}
                            </div>
                        </div>

                        <!-- Kartu Riwayat Proposal Asal -->
                        <div
                            v-if="collaboration.proposal"
                            class="rounded-2xl border border-hairline bg-white p-5 sm:p-6 shadow-xs space-y-3"
                        >
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                Referensi Proposal Asal (FR-12)
                            </h3>
                            <div class="rounded-xl border border-hairline bg-canvas/30 p-4 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="text-sm font-semibold text-ink">
                                        {{ collaboration.proposal.title }}
                                    </h4>
                                    <span class="text-[11px] text-ink-muted">
                                        Disetujui: {{ collaboration.proposal.responded_at ? new Date(collaboration.proposal.responded_at).toLocaleDateString('id-ID') : '-' }}
                                    </span>
                                </div>
                                <p class="text-xs text-ink-secondary line-clamp-3">
                                    {{ collaboration.proposal.description }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Durasi & Pihak Terlibat (1 Kolom) -->
                    <div class="space-y-6">

                        <!-- Kartu Durasi & Periode Waktu -->
                        <div class="rounded-2xl border border-hairline bg-white p-5 sm:p-6 shadow-xs space-y-4">
                            <h2 class="text-sm font-semibold text-ink flex items-center gap-2">
                                <span>🗓️</span> Periode & Durasi Kerja Sama
                            </h2>

                            <div class="space-y-3">
                                <div class="rounded-xl border border-hairline bg-canvas p-3">
                                    <span class="text-[11px] font-medium text-ink-muted block">Rentang Periode</span>
                                    <span class="text-xs sm:text-sm font-semibold text-ink mt-0.5 block">
                                        {{ formattedPeriod }}
                                    </span>
                                </div>

                                <div v-if="durationInMonths" class="rounded-xl border border-hairline bg-canvas p-3">
                                    <span class="text-[11px] font-medium text-ink-muted block">Estimasi Durasi</span>
                                    <span class="text-xs sm:text-sm font-semibold text-primary-700 mt-0.5 block">
                                        {{ durationInMonths }}
                                    </span>
                                </div>

                                <div class="rounded-xl border border-hairline bg-canvas p-3">
                                    <span class="text-[11px] font-medium text-ink-muted block">Bentuk Kerja Sama</span>
                                    <span class="text-xs sm:text-sm font-semibold text-ink mt-0.5 block">
                                        {{ collaboration.cooperation_type?.name || 'Kolaborasi Bisnis' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Kartu Entitas Pihak Terlibat -->
                        <div class="rounded-2xl border border-hairline bg-white p-5 sm:p-6 shadow-xs space-y-4">
                            <h2 class="text-sm font-semibold text-ink flex items-center gap-2">
                                <span>👥</span> Pihak yang Terlibat
                            </h2>

                            <div class="space-y-3">
                                <!-- UMKM -->
                                <div class="rounded-xl border border-hairline bg-canvas/60 p-3.5 space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-primary-700 bg-primary-50 px-2 py-0.5 rounded">
                                            UMKM Daerah
                                        </span>
                                    </div>
                                    <p class="text-sm font-bold text-ink pt-1">
                                        {{ collaboration.business?.name || 'Usaha UMKM' }}
                                    </p>
                                    <p class="text-xs text-ink-secondary">
                                        Kategori: {{ collaboration.business?.category_name || 'Umum' }}
                                    </p>
                                    <p v-if="collaboration.business?.district" class="text-xs text-ink-muted">
                                        Wilayah: Kec. {{ collaboration.business.district }}
                                    </p>
                                    <p v-if="collaboration.business?.contact_phone" class="text-xs text-ink-muted">
                                        Kontak: {{ collaboration.business.contact_phone }}
                                    </p>
                                </div>

                                <!-- Mitra Industri -->
                                <div class="rounded-xl border border-hairline bg-canvas/60 p-3.5 space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-cyan-700 bg-cyan-50 px-2 py-0.5 rounded">
                                            Mitra Industri
                                        </span>
                                    </div>
                                    <p class="text-sm font-bold text-ink pt-1">
                                        {{ collaboration.partner?.organization_name || 'Mitra Industri' }}
                                    </p>
                                    <p class="text-xs text-ink-secondary">
                                        Sektor: {{ collaboration.partner?.industry || 'Industri' }}
                                    </p>
                                    <p v-if="collaboration.partner?.contact_phone" class="text-xs text-ink-muted">
                                        Kontak: {{ collaboration.partner.contact_phone }}
                                    </p>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </div>

        <Modal :show="showEditModal" @close="showEditModal = false">
            <form @submit.prevent="submitEdit" class="p-6 space-y-4">
                <h2 class="text-base font-semibold text-ink">Perbarui Kesepakatan &amp; Target (FR-24)</h2>

                <div class="space-y-1.5">
                    <InputLabel for="edit-cooperation-type" value="Bentuk Kerja Sama" class="text-xs font-semibold" />
                    <select
                        id="edit-cooperation-type"
                        v-model="editForm.cooperation_type_id"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3 py-2 text-xs text-ink"
                    >
                        <option v-for="ct in cooperation_types" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
                    </select>
                    <InputError :message="editForm.errors.cooperation_type_id" />
                </div>

                <div class="space-y-1.5">
                    <InputLabel for="edit-summary" value="Ringkasan Klausul Kesepakatan *" class="text-xs font-semibold" />
                    <textarea id="edit-summary" v-model="editForm.agreement_summary" rows="4" required class="w-full rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink"></textarea>
                    <InputError :message="editForm.errors.agreement_summary" />
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <InputLabel for="edit-period-start" value="Tanggal Mulai *" class="text-xs font-semibold" />
                        <input id="edit-period-start" v-model="editForm.period_start" type="date" required class="w-full rounded-xl border border-hairline bg-canvas px-3 py-2 text-xs text-ink" />
                        <InputError :message="editForm.errors.period_start" />
                    </div>
                    <div class="space-y-1.5">
                        <InputLabel for="edit-period-end" value="Tanggal Berakhir *" class="text-xs font-semibold" />
                        <input id="edit-period-end" v-model="editForm.period_end" type="date" :min="editForm.period_start" required class="w-full rounded-xl border border-hairline bg-canvas px-3 py-2 text-xs text-ink" />
                        <InputError :message="editForm.errors.period_end" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <InputLabel for="edit-target" value="Target Kolaborasi & KPI *" class="text-xs font-semibold" />
                    <textarea id="edit-target" v-model="editForm.target_kpi" rows="3" required class="w-full rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink"></textarea>
                    <InputError :message="editForm.errors.target_kpi" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <SecondaryButton type="button" @click="showEditModal = false">Batal</SecondaryButton>
                    <PrimaryButton type="submit" :disabled="editForm.processing">
                        {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>

