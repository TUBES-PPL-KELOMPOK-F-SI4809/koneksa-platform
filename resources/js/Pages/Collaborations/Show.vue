<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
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
    if (!props.collaboration.period_start || !props.collaboration.period_end) return '-';
    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    const start = new Date(props.collaboration.period_start).toLocaleDateString('id-ID', options);
    const end = new Date(props.collaboration.period_end).toLocaleDateString('id-ID', options);
    return `${start} – ${end}`;
});

const durationInMonths = computed(() => {
    if (!props.collaboration.period_start || !props.collaboration.period_end) return null;
    const start = new Date(props.collaboration.period_start);
    const end = new Date(props.collaboration.period_end);
    const diffDays = Math.ceil(Math.abs(end - start) / (1000 * 60 * 60 * 24));
    const months = Math.round(diffDays / 30);
    return months > 0 ? `${months} Bulan (${diffDays} Hari)` : `${diffDays} Hari`;
});
</script>

<template>
    <AuthenticatedLayout title="Detail Kesepakatan">
        <Head :title="`Detail Kesepakatan Kemitraan: ${collaboration.proposal?.title || 'Kolaborasi'}`" />

        <div class="space-y-6">
            <PageHeader
                badge="FR-24 · Dokumen Kesepakatan"
                :title="collaboration.proposal?.title || 'Kesepakatan Kemitraan'"
                subtitle="Rincian klausul kesepakatan, durasi periode kemitraan, dan target capaian KPI kedua pihak."
            >
                <template #actions>
                    <PrimaryButton v-if="can_update" type="button" @click="openEditModal">
                        Edit Kesepakatan
                    </PrimaryButton>
                    <Link v-if="collaboration.proposal" :href="route('partnerships.updates.index', collaboration.proposal.id)">
                        <SecondaryButton>Linimasa Progres</SecondaryButton>
                    </Link>
                    <Link :href="route('partnerships.index')">
                        <SecondaryButton>Status Kemitraan</SecondaryButton>
                    </Link>
                    <Link :href="route('proposals.index')">
                        <SecondaryButton>← Proposal</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-primary/30 bg-lightprimary p-4 text-xs text-ink">
                <StatusBadge :tone="collaboration.status_tone" dot size="sm">
                    {{ collaboration.status_label }}
                </StatusBadge>
                <span
                    v-if="collaboration.cooperation_type"
                    class="rounded-full bg-card px-3 py-0.5 font-semibold text-brand-ink"
                >
                    {{ collaboration.cooperation_type.name }}
                </span>
                <span class="text-ink-muted">
                    Dokumen digital resmi ini memuat klausul dan indikator keberhasilan kemitraan UMKM &amp; Mitra Industri.
                </span>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <section class="space-y-4 rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <div class="flex items-center justify-between border-b border-hairline pb-3">
                            <div>
                                <h2 class="text-sm font-bold text-ink">Klausul &amp; Ringkasan Kesepakatan</h2>
                                <p class="text-[11px] text-ink-muted">
                                    Ketentuan umum, bentuk pembagian kerja, dan kesepakatan operasional
                                </p>
                            </div>
                            <span class="rounded-full bg-lightsuccess px-2.5 py-0.5 text-[11px] font-semibold text-success-emphasis">
                                FR-24.1
                            </span>
                        </div>

                        <div class="whitespace-pre-line rounded-xl border border-hairline bg-canvas p-4 text-xs leading-relaxed text-ink-secondary sm:text-sm">
                            {{ collaboration.agreement_summary }}
                        </div>
                    </section>

                    <section class="space-y-4 rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <div class="flex items-center justify-between border-b border-hairline pb-3">
                            <div>
                                <h2 class="text-sm font-bold text-ink">Target Kolaborasi &amp; Indikator KPI</h2>
                                <p class="text-[11px] text-ink-muted">
                                    Sasaran kuantitatif maupun kualitatif yang menjadi tolok ukur keberhasilan
                                </p>
                            </div>
                            <span class="rounded-full bg-lightinfo px-2.5 py-0.5 text-[11px] font-semibold text-info-emphasis">
                                KPI Target
                            </span>
                        </div>

                        <div class="whitespace-pre-line rounded-xl border border-info/30 bg-lightinfo/40 p-4 text-xs leading-relaxed text-ink sm:text-sm">
                            {{ collaboration.target_kpi || collaboration.target_goals || 'Target kerja sama belum ditentukan.' }}
                        </div>
                    </section>

                    <section v-if="collaboration.proposal" class="space-y-3 rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Referensi Proposal Asal (FR-12)
                        </h3>
                        <div class="space-y-2 rounded-xl border border-hairline bg-canvas p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-sm font-semibold text-ink">{{ collaboration.proposal.title }}</h4>
                                <span class="text-[11px] text-ink-muted">
                                    Disetujui:
                                    {{
                                        collaboration.proposal.responded_at
                                            ? new Date(collaboration.proposal.responded_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                                            : '-'
                                    }}
                                </span>
                            </div>
                            <p class="line-clamp-3 text-xs text-ink-muted">{{ collaboration.proposal.description }}</p>
                        </div>
                    </section>
                </div>

                <div class="space-y-6">
                    <section class="space-y-4 rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <h2 class="text-sm font-bold text-ink">Periode &amp; Durasi Kerja Sama</h2>

                        <div class="space-y-3">
                            <div class="rounded-xl border border-hairline bg-canvas p-3">
                                <span class="block text-[11px] font-medium text-ink-muted">Rentang Periode</span>
                                <span class="mt-0.5 block text-xs font-semibold text-ink sm:text-sm">{{ formattedPeriod }}</span>
                            </div>

                            <div v-if="durationInMonths" class="rounded-xl border border-hairline bg-canvas p-3">
                                <span class="block text-[11px] font-medium text-ink-muted">Estimasi Durasi</span>
                                <span class="mt-0.5 block text-xs font-semibold text-brand-ink sm:text-sm">{{ durationInMonths }}</span>
                            </div>

                            <div class="rounded-xl border border-hairline bg-canvas p-3">
                                <span class="block text-[11px] font-medium text-ink-muted">Bentuk Kerja Sama</span>
                                <span class="mt-0.5 block text-xs font-semibold text-ink sm:text-sm">
                                    {{ collaboration.cooperation_type?.name || 'Kolaborasi Bisnis' }}
                                </span>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4 rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <h2 class="text-sm font-bold text-ink">Pihak yang Terlibat</h2>

                        <div class="space-y-3">
                            <div class="space-y-1 rounded-xl border border-hairline bg-canvas p-3.5">
                                <span class="inline-flex rounded-full bg-lightprimary px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-brand-ink">
                                    UMKM Daerah
                                </span>
                                <p class="pt-1 text-sm font-bold text-ink">{{ collaboration.business?.name || 'Usaha UMKM' }}</p>
                                <p class="text-xs text-ink-muted">Kategori: {{ collaboration.business?.category_name || 'Umum' }}</p>
                                <p v-if="collaboration.business?.district" class="text-xs text-ink-muted">
                                    Wilayah: Kec. {{ collaboration.business.district }}
                                </p>
                                <p v-if="collaboration.business?.contact_phone" class="text-xs text-ink-muted">
                                    Kontak: {{ collaboration.business.contact_phone }}
                                </p>
                            </div>

                            <div class="space-y-1 rounded-xl border border-hairline bg-canvas p-3.5">
                                <span class="inline-flex rounded-full bg-lightsecondary px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-secondary-ink">
                                    Mitra Industri
                                </span>
                                <p class="pt-1 text-sm font-bold text-ink">
                                    {{ collaboration.partner?.organization_name || 'Mitra Industri' }}
                                </p>
                                <p class="text-xs text-ink-muted">Sektor: {{ collaboration.partner?.industry || 'Industri' }}</p>
                                <p v-if="collaboration.partner?.contact_phone" class="text-xs text-ink-muted">
                                    Kontak: {{ collaboration.partner.contact_phone }}
                                </p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <Modal :show="showEditModal" @close="showEditModal = false">
            <form class="space-y-4 p-6" @submit.prevent="submitEdit">
                <h2 class="text-base font-bold text-ink">Perbarui Kesepakatan &amp; Target (FR-24)</h2>

                <div class="space-y-1.5">
                    <InputLabel for="edit-cooperation-type" value="Bentuk Kerja Sama" />
                    <select
                        id="edit-cooperation-type"
                        v-model="editForm.cooperation_type_id"
                        class="h-10 w-full rounded-xl border border-hairline bg-canvas px-3 text-xs text-ink"
                    >
                        <option v-for="ct in cooperation_types" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
                    </select>
                    <InputError :message="editForm.errors.cooperation_type_id" />
                </div>

                <div class="space-y-1.5">
                    <InputLabel for="edit-summary" value="Ringkasan Klausul Kesepakatan *" />
                    <textarea
                        id="edit-summary"
                        v-model="editForm.agreement_summary"
                        rows="4"
                        required
                        class="w-full rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink"
                    ></textarea>
                    <InputError :message="editForm.errors.agreement_summary" />
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <InputLabel for="edit-period-start" value="Tanggal Mulai *" />
                        <input
                            id="edit-period-start"
                            v-model="editForm.period_start"
                            type="date"
                            required
                            class="h-10 w-full rounded-xl border border-hairline bg-canvas px-3 text-xs text-ink"
                        />
                        <InputError :message="editForm.errors.period_start" />
                    </div>
                    <div class="space-y-1.5">
                        <InputLabel for="edit-period-end" value="Tanggal Berakhir *" />
                        <input
                            id="edit-period-end"
                            v-model="editForm.period_end"
                            type="date"
                            :min="editForm.period_start"
                            required
                            class="h-10 w-full rounded-xl border border-hairline bg-canvas px-3 text-xs text-ink"
                        />
                        <InputError :message="editForm.errors.period_end" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <InputLabel for="edit-target" value="Target Kolaborasi & KPI *" />
                    <textarea
                        id="edit-target"
                        v-model="editForm.target_kpi"
                        rows="3"
                        required
                        class="w-full rounded-xl border border-hairline bg-canvas p-3 text-xs text-ink"
                    ></textarea>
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
