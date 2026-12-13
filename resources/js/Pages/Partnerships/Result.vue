<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    partnership: {
        type: Object,
        required: true,
    },
    result: {
        type: Object,
        default: null,
    },
    achievement_options: {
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

const isEditing = ref(!props.result && props.partnership.can_record_result);

const form = useForm({
    result_summary: props.result?.result_summary ?? '',
    activity_realization: props.result?.activity_realization ?? '',
    target_achievement: props.result?.target_achievement ?? '',
    achievement_status: props.result?.achievement_status ?? 'achieved',
    achievement_percentage:
        props.result?.achievement_percentage !== null && props.result?.achievement_percentage !== undefined
            ? String(props.result.achievement_percentage)
            : '',
    evaluation_note: props.result?.evaluation_note ?? '',
});

watch(
    () => props.result,
    (nextResult) => {
        if (!nextResult) return;
        form.result_summary = nextResult.result_summary ?? '';
        form.activity_realization = nextResult.activity_realization ?? '';
        form.target_achievement = nextResult.target_achievement ?? '';
        form.achievement_status = nextResult.achievement_status ?? 'achieved';
        form.achievement_percentage =
            nextResult.achievement_percentage !== null && nextResult.achievement_percentage !== undefined
                ? String(nextResult.achievement_percentage)
                : '';
        form.evaluation_note = nextResult.evaluation_note ?? '';
    },
);

const activeLayout = computed(() => {
    if (props.user_role === 'umkm') return UmkmLayout;
    if (props.user_role === 'mitra') return MitraLayout;
    if (props.user_role === 'pemda') return PemdaLayout;
    return AuthenticatedLayout;
});

const guideSteps = [
    {
        title: '1. Pastikan status kemitraan aktif/selesai',
        description: 'Hasil kolaborasi hanya dicatat pada kemitraan resmi berstatus Sedang Berjalan atau Selesai.',
    },
    {
        title: '2. Catat realisasi & capaian target',
        description: 'Isi ringkasan hasil kolaborasi, realisasi kegiatan, serta status pencapaian target secara objektif.',
    },
    {
        title: '3. Bahan evaluasi pemberdayaan',
        description: 'Rekap hasil kolaborasi dapat dipantau oleh Pemda secara hanya-baca untuk evaluasi pembinaan UMKM.',
    },
];

function startEdit() {
    form.clearErrors();
    if (props.result) {
        form.result_summary = props.result.result_summary ?? '';
        form.activity_realization = props.result.activity_realization ?? '';
        form.target_achievement = props.result.target_achievement ?? '';
        form.achievement_status = props.result.achievement_status ?? 'achieved';
        form.achievement_percentage =
            props.result.achievement_percentage !== null && props.result.achievement_percentage !== undefined
                ? String(props.result.achievement_percentage)
                : '';
        form.evaluation_note = props.result.evaluation_note ?? '';
    }
    isEditing.value = true;
}

function cancelEdit() {
    form.clearErrors();
    isEditing.value = false;
}

function submit() {
    form.post(route('partnerships.result.store', props.partnership.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
        },
    });
}
</script>

<template>
    <div>
        <Head :title="`Hasil Kolaborasi: ${partnership.title}`" />

        <component
            :is="activeLayout"
            title="Hasil Kolaborasi Kemitraan"
            subtitle="Pencatatan realisasi kegiatan, pencapaian target kerja sama, dan ringkasan hasil kolaborasi."
            guide-title="Panduan hasil kolaborasi"
            guide-description="Tiga langkah pencatatan dan evaluasi hasil kemitraan."
            :guide-steps="guideSteps"
        >
            <template #header-actions>
                <Link v-if="user_role === 'pemda'" :href="route('pemda.partnership-results.index')">
                    <SecondaryButton>← Rekap Evaluasi Pemda</SecondaryButton>
                </Link>
                <Link :href="route('partnerships.updates.index', partnership.id)">
                    <SecondaryButton>Linimasa Progres ({{ partnership.updates_count }})</SecondaryButton>
                </Link>
                <Link :href="route('partnerships.index')">
                    <SecondaryButton>Daftar Kemitraan</SecondaryButton>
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
                    v-if="form.errors.collaboration_result"
                    role="alert"
                    class="rounded-2xl border border-error/30 bg-lighterror px-4 py-3 text-sm font-medium text-error-emphasis"
                >
                    {{ form.errors.collaboration_result }}
                </div>

                <div
                    v-if="user_role === 'pemda' || user_role === 'admin'"
                    role="status"
                    class="rounded-2xl border border-primary/30 bg-lightprimary px-4 py-3 text-xs font-medium text-ink"
                >
                    Mode Evaluasi ({{ user_role === 'pemda' ? 'Pemerintah Daerah' : 'Superadmin' }}): Data hasil kolaborasi ditampilkan secara hanya-baca sesuai kewenangan monitoring (BR-13).
                </div>

                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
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

                        <PrimaryButton
                            v-if="partnership.can_record_result && result && !isEditing"
                            type="button"
                            @click="startEdit"
                        >
                            Perbarui Hasil Kolaborasi
                        </PrimaryButton>
                    </div>

                    <h2 class="mt-3 text-lg font-bold text-ink">
                        {{ partnership.title }}
                    </h2>

                    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-ink-muted">
                        <span>
                            UMKM: <strong class="text-ink">{{ partnership.business?.name || '-' }}</strong>
                            <span v-if="partnership.business?.district"> ({{ partnership.business.district }})</span>
                        </span>
                        <span>Mitra Industri: <strong class="text-ink">{{ partnership.partner?.organization_name || '-' }}</strong></span>
                        <span v-if="partnership.period_start || partnership.period_end">
                            Periode: {{ partnership.period_start || '-' }} s.d. {{ partnership.period_end || '-' }}
                        </span>
                    </div>

                    <div
                        v-if="partnership.agreement_summary || partnership.target_goals"
                        class="mt-4 grid gap-3 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:grid-cols-2"
                    >
                        <div v-if="partnership.agreement_summary">
                            <p class="font-semibold text-ink">Ringkasan Kesepakatan</p>
                            <p class="mt-1 whitespace-pre-line text-ink-muted">{{ partnership.agreement_summary }}</p>
                        </div>
                        <div v-if="partnership.target_goals">
                            <p class="font-semibold text-ink">Target Kerja Sama yang Disepakati</p>
                            <p class="mt-1 whitespace-pre-line text-ink-muted">{{ partnership.target_goals }}</p>
                        </div>
                    </div>
                </section>

                <section
                    v-if="result && !isEditing"
                    aria-label="Ringkasan hasil kolaborasi tersimpan"
                    class="rounded-2xl border border-hairline bg-card p-6 shadow-card"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-hairline pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                Laporan Hasil Kolaborasi (FR-30)
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2.5">
                                <StatusBadge :tone="result.achievement_tone" dot size="md">
                                    {{ result.achievement_label }}
                                </StatusBadge>
                                <span
                                    v-if="result.achievement_percentage !== null"
                                    class="rounded-full border border-hairline bg-canvas px-3 py-0.5 text-xs font-semibold text-ink tabular-nums"
                                >
                                    Capaian Target: {{ result.achievement_percentage }}%
                                </span>
                            </div>
                        </div>

                        <div class="text-xs text-ink-muted sm:text-right">
                            <p>
                                Dicatat oleh <strong class="text-ink">{{ result.recorder?.name }}</strong>
                                ({{ result.recorder?.role_label }})
                            </p>
                            <p v-if="result.recorded_at_formatted" class="mt-0.5">{{ result.recorded_at_formatted }}</p>
                            <p v-if="result.updater && result.updated_at_formatted" class="mt-0.5">
                                Diperbarui oleh {{ result.updater.name }} ({{ result.updated_at_formatted }})
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-5 lg:grid-cols-2">
                        <div class="rounded-xl border border-hairline bg-canvas p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Hasil Kolaborasi</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink">{{ result.result_summary }}</p>
                        </div>

                        <div class="rounded-xl border border-hairline bg-canvas p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Realisasi Kegiatan</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink">{{ result.activity_realization }}</p>
                        </div>

                        <div
                            class="rounded-xl border border-hairline bg-canvas p-4"
                            :class="result.evaluation_note ? '' : 'lg:col-span-2'"
                        >
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Pencapaian Target Kerja Sama</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink">{{ result.target_achievement }}</p>
                        </div>

                        <div v-if="result.evaluation_note" class="rounded-xl border border-hairline bg-canvas p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Catatan Evaluasi &amp; Tindak Lanjut</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-muted">{{ result.evaluation_note }}</p>
                        </div>
                    </div>
                </section>

                <section
                    v-else-if="!result && !isEditing"
                    class="rounded-2xl border border-dashed border-hairline bg-card p-8 text-center shadow-card"
                >
                    <p class="text-sm font-semibold text-ink">
                        Belum ada catatan hasil kolaborasi untuk kemitraan ini.
                    </p>
                    <p class="mt-1 text-xs text-ink-muted">
                        <template v-if="partnership.status === 'accepted'">
                            Kemitraan masih berstatus Diterima. Hasil kolaborasi dapat dicatat setelah kemitraan berstatus Sedang Berjalan atau Selesai (BR-06).
                        </template>
                        <template v-else-if="partnership.status === 'terminated'">
                            Kemitraan telah dihentikan sebelum pencatatan hasil kolaborasi dilakukan.
                        </template>
                        <template v-else>
                            Pihak UMKM atau Mitra Industri yang terlibat dapat mencatat hasil kolaborasi begitu realisasi kegiatan tersedia.
                        </template>
                    </p>
                </section>

                <section
                    v-if="partnership.can_record_result && isEditing"
                    aria-label="Form pencatatan hasil kolaborasi"
                    class="rounded-2xl border border-hairline bg-card p-6 shadow-card"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-hairline pb-4">
                        <div>
                            <h3 class="text-base font-bold text-ink">
                                {{ result ? 'Perbarui Hasil Kolaborasi' : 'Catat Hasil Kolaborasi & Pencapaian Target' }}
                            </h3>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Dokumentasikan realisasi kegiatan dan pencapaian target non-keuangan (tanpa pencatatan transaksi pembayaran atau bagi hasil otomatis, BR-07).
                            </p>
                        </div>
                        <SecondaryButton v-if="result" type="button" @click="cancelEdit">Batal</SecondaryButton>
                    </div>

                    <form class="mt-5 space-y-5" @submit.prevent="submit">
                        <div>
                            <InputLabel for="result-summary" value="Ringkasan Hasil Kolaborasi *" />
                            <textarea
                                id="result-summary"
                                v-model="form.result_summary"
                                rows="4"
                                required
                                placeholder="Jelaskan dampak dan hasil utama yang diperoleh dari kerja sama kemitraan ini..."
                                class="mt-1.5 w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                            ></textarea>
                            <InputError class="mt-1.5" :message="form.errors.result_summary" />
                        </div>

                        <div>
                            <InputLabel for="activity-realization" value="Realisasi Kegiatan Kerja Sama *" />
                            <textarea
                                id="activity-realization"
                                v-model="form.activity_realization"
                                rows="4"
                                required
                                placeholder="Uraikan kegiatan yang sudah terlaksana selama periode kemitraan..."
                                class="mt-1.5 w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                            ></textarea>
                            <InputError class="mt-1.5" :message="form.errors.activity_realization" />
                        </div>

                        <div>
                            <InputLabel for="target-achievement" value="Pencapaian Target Kerja Sama *" />
                            <textarea
                                id="target-achievement"
                                v-model="form.target_achievement"
                                rows="3"
                                required
                                placeholder="Jelaskan sejauh mana target kesepakatan yang ditetapkan di awal telah tercapai..."
                                class="mt-1.5 w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                            ></textarea>
                            <InputError class="mt-1.5" :message="form.errors.target_achievement" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel for="achievement-status" value="Status Pencapaian Target *" />
                                <select
                                    id="achievement-status"
                                    v-model="form.achievement_status"
                                    required
                                    class="mt-1.5 h-10 w-full rounded-xl border border-hairline bg-canvas px-3 text-sm text-ink focus:border-primary focus:ring-primary"
                                >
                                    <option v-for="opt in achievement_options" :key="opt.value" :value="opt.value">
                                        {{ opt.label }}
                                    </option>
                                </select>
                                <InputError class="mt-1.5" :message="form.errors.achievement_status" />
                            </div>

                            <div>
                                <InputLabel for="achievement-percentage" value="Persentase Capaian Target (0–100%, opsional)" />
                                <TextInput
                                    id="achievement-percentage"
                                    v-model="form.achievement_percentage"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="1"
                                    placeholder="Contoh: 90"
                                    class="mt-1.5 block w-full"
                                />
                                <InputError class="mt-1.5" :message="form.errors.achievement_percentage" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="evaluation-note" value="Catatan Evaluasi / Kendala / Tindak Lanjut (opsional)" />
                            <textarea
                                id="evaluation-note"
                                v-model="form.evaluation_note"
                                rows="3"
                                placeholder="Tambahkan catatan evaluasi lapangan, kendala, atau rencana keberlanjutan kerja sama..."
                                class="mt-1.5 w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                            ></textarea>
                            <InputError class="mt-1.5" :message="form.errors.evaluation_note" />
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-hairline pt-4">
                            <SecondaryButton v-if="result" type="button" @click="cancelEdit">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="form.processing">
                                {{ form.processing ? 'Menyimpan…' : result ? 'Simpan Pembaruan Hasil' : 'Simpan Hasil Kolaborasi' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </section>
            </div>
        </component>
    </div>
</template>
