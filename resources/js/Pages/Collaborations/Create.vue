<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    proposal: {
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
});

const today = new Date().toISOString().split('T')[0];

const form = useForm({
    collaboration_proposal_id: props.proposal.id,
    cooperation_type_id:
        props.proposal.cooperation_type?.id ||
        (props.cooperation_types.length > 0 ? props.cooperation_types[0].id : ''),
    agreement_summary: '',
    period_start: today,
    period_end: '',
    target_kpi: '',
});

function submit() {
    form.post(route('collaborations.store'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <AuthenticatedLayout title="Buat Kesepakatan">
        <Head title="Catat Kesepakatan Kemitraan" />

        <div class="mx-auto max-w-4xl space-y-6">
            <PageHeader
                badge="FR-24.1 · Pencatatan Kesepakatan"
                title="Pencatatan Kesepakatan & Target Kerja Sama"
                subtitle="Tetapkan ringkasan klausul kesepakatan, durasi periode kerja sama, dan target capaian KPI."
            >
                <template #actions>
                    <Link :href="route('proposals.index')">
                        <SecondaryButton>Batal</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <section class="space-y-3 rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <span class="inline-flex rounded-full bg-lightsuccess px-3 py-1 text-[11px] font-semibold text-success-emphasis">
                    Proposal Disetujui
                </span>
                <h2 class="text-base font-bold text-ink sm:text-lg">{{ proposal.title }}</h2>
                <p class="text-xs leading-relaxed text-ink-muted">{{ proposal.description }}</p>

                <div class="flex flex-wrap items-center gap-4 border-t border-hairline pt-3 text-xs text-ink-muted">
                    <div>
                        <span>Pihak Mitra:</span>
                        <span class="ml-1 font-semibold text-ink">{{ proposal.partner?.organization_name || '-' }}</span>
                    </div>
                    <div>
                        <span>Pihak UMKM:</span>
                        <span class="ml-1 font-semibold text-ink">{{ proposal.business?.name || '-' }}</span>
                    </div>
                    <div v-if="proposal.cooperation_type">
                        <span>Bentuk Awal:</span>
                        <span class="ml-1 font-semibold text-brand-ink">{{ proposal.cooperation_type.name }}</span>
                    </div>
                </div>
            </section>

            <form class="space-y-6 rounded-2xl border border-hairline bg-card p-6 shadow-card" @submit.prevent="submit">
                <div class="border-b border-hairline pb-4">
                    <h2 class="text-base font-bold text-ink">Formulir Rincian Kesepakatan Kemitraan (FR-24.1)</h2>
                    <p class="mt-1 text-xs text-ink-muted">
                        Isi ringkasan klausul kesepakatan, durasi periode waktu, dan target capaian kolaborasi yang disetujui kedua belah pihak.
                    </p>
                </div>

                <div class="space-y-1.5">
                    <InputLabel for="cooperation_type_id" value="Bentuk / Jenis Kerja Sama" />
                    <select
                        id="cooperation_type_id"
                        v-model="form.cooperation_type_id"
                        class="h-10 w-full rounded-xl border border-hairline bg-canvas px-3.5 text-sm text-ink focus:border-primary focus:ring-primary"
                    >
                        <option v-for="ct in cooperation_types" :key="ct.id" :value="ct.id">
                            {{ ct.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.cooperation_type_id" />
                </div>

                <div class="space-y-1.5">
                    <InputLabel for="agreement_summary" value="Ringkasan Kesepakatan & Klausul Kerja Sama *" />
                    <textarea
                        id="agreement_summary"
                        v-model="form.agreement_summary"
                        rows="5"
                        placeholder="Tuliskan poin-poin kesepakatan utama, hak & kewajiban masing-masing pihak, skema operasional, atau ketentuan pembayaran..."
                        class="w-full rounded-xl border border-hairline bg-canvas p-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary"
                        required
                    ></textarea>
                    <p class="text-[11px] text-ink-muted">Minimal 10 karakter.</p>
                    <InputError :message="form.errors.agreement_summary" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <InputLabel for="period_start" value="Tanggal Mulai Periode *" />
                        <input
                            id="period_start"
                            v-model="form.period_start"
                            type="date"
                            class="h-10 w-full rounded-xl border border-hairline bg-canvas px-3.5 text-sm text-ink focus:border-primary focus:ring-primary"
                            required
                        />
                        <InputError :message="form.errors.period_start" />
                    </div>

                    <div class="space-y-1.5">
                        <InputLabel for="period_end" value="Tanggal Berakhir Periode *" />
                        <input
                            id="period_end"
                            v-model="form.period_end"
                            type="date"
                            :min="form.period_start"
                            class="h-10 w-full rounded-xl border border-hairline bg-canvas px-3.5 text-sm text-ink focus:border-primary focus:ring-primary"
                            required
                        />
                        <InputError :message="form.errors.period_end" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <InputLabel for="target_kpi" value="Target Kolaborasi & Indikator Capaian (KPI) *" />
                    <textarea
                        id="target_kpi"
                        v-model="form.target_kpi"
                        rows="4"
                        placeholder="Contoh: Penjualan minimal 500 unit produk per bulan, ketersediaan pasokan 98%..."
                        class="w-full rounded-xl border border-hairline bg-canvas p-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary"
                        required
                    ></textarea>
                    <InputError :message="form.errors.target_kpi" />
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-hairline pt-4">
                    <Link :href="route('proposals.index')">
                        <SecondaryButton type="button">Batal</SecondaryButton>
                    </Link>
                    <PrimaryButton type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Kesepakatan (FR-24.1)' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
