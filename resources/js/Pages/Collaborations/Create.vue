<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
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
    cooperation_type_id: props.proposal.cooperation_type?.id || (props.cooperation_types.length > 0 ? props.cooperation_types[0].id : ''),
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
    <Head title="Catat Kesepakatan Kemitraan (FR-24.1)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 text-xs text-ink-secondary">
                        <Link :href="route('proposals.index')" class="hover:text-primary-600 transition">
                            Proposal Kolaborasi
                        </Link>
                        <span>/</span>
                        <span class="font-medium text-ink">Pencatatan Kesepakatan</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink mt-1">
                        Pencatatan Kesepakatan & Target Kerja Sama
                    </h1>
                </div>

                <Link :href="route('proposals.index')">
                    <SecondaryButton class="h-9 text-xs">
                        Batal
                    </SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- Ringkasan Proposal Acuan -->
                <div class="rounded-2xl border border-hairline bg-white p-5 sm:p-6 shadow-xs space-y-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full">
                        Proposal Disetujui
                    </span>
                    <h2 class="text-base sm:text-lg font-bold text-ink">
                        {{ proposal.title }}
                    </h2>
                    <p class="text-xs text-ink-secondary leading-relaxed">
                        {{ proposal.description }}
                    </p>

                    <div class="pt-2 border-t border-hairline flex flex-wrap items-center gap-4 text-xs text-ink-secondary">
                        <div>
                            <span class="text-ink-muted">Pihak Mitra:</span>
                            <span class="font-semibold text-ink ml-1">{{ proposal.partner?.organization_name || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-ink-muted">Pihak UMKM:</span>
                            <span class="font-semibold text-ink ml-1">{{ proposal.business?.name || '-' }}</span>
                        </div>
                        <div v-if="proposal.cooperation_type">
                            <span class="text-ink-muted">Bentuk Awal:</span>
                            <span class="font-semibold text-primary-700 ml-1">{{ proposal.cooperation_type.name }}</span>
                        </div>
                    </div>
                </div>

                <!-- Form Kesepakatan & Target -->
                <form @submit.prevent="submit" class="rounded-2xl border border-hairline bg-white p-5 sm:p-7 shadow-xs space-y-6">
                    <div class="border-b border-hairline pb-4">
                        <h2 class="text-base font-semibold text-ink">
                            Formulir Rincian Kesepakatan Kemitraan (FR-24.1)
                        </h2>
                        <p class="text-xs text-ink-secondary mt-1">
                            Isi ringkasan klausul kesepakatan, durasi periode waktu, dan target capaian kolaborasi yang disetujui kedua belah pihak.
                        </p>
                    </div>

                    <!-- Bentuk / Jenis Kerja Sama -->
                    <div class="space-y-1.5">
                        <InputLabel for="cooperation_type_id" value="Bentuk / Jenis Kerja Sama" class="text-xs font-semibold" />
                        <select
                            id="cooperation_type_id"
                            v-model="form.cooperation_type_id"
                            class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-xs text-ink focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"
                        >
                            <option
                                v-for="ct in cooperation_types"
                                :key="ct.id"
                                :value="ct.id"
                            >
                                {{ ct.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.cooperation_type_id" />
                    </div>

                    <!-- Ringkasan Kesepakatan / Klausul Kerja Sama -->
                    <div class="space-y-1.5">
                        <InputLabel for="agreement_summary" value="Ringkasan Kesepakatan & Klausul Kerja Sama *" class="text-xs font-semibold" />
                        <textarea
                            id="agreement_summary"
                            v-model="form.agreement_summary"
                            rows="5"
                            placeholder="Tuliskan poin-poin kesepakatan utama, hak & kewajiban masing-masing pihak, skema operasional, atau ketentuan pembayaran..."
                            class="w-full rounded-xl border border-hairline bg-canvas p-3.5 text-xs text-ink placeholder-ink-muted focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"
                            required
                        ></textarea>
                        <p class="text-[11px] text-ink-muted">Minimal 10 karakter.</p>
                        <InputError :message="form.errors.agreement_summary" />
                    </div>

                    <!-- Periode Mulai & Berakhir -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <InputLabel for="period_start" value="Tanggal Mulai Periode *" class="text-xs font-semibold" />
                            <input
                                id="period_start"
                                v-model="form.period_start"
                                type="date"
                                class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-xs text-ink focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"
                                required
                            />
                            <InputError :message="form.errors.period_start" />
                        </div>

                        <div class="space-y-1.5">
                            <InputLabel for="period_end" value="Tanggal Berakhir Periode *" class="text-xs font-semibold" />
                            <input
                                id="period_end"
                                v-model="form.period_end"
                                type="date"
                                :min="form.period_start"
                                class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-xs text-ink focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"
                                required
                            />
                            <InputError :message="form.errors.period_end" />
                        </div>
                    </div>

                    <!-- Target Kolaborasi & Indikator Capaian KPI -->
                    <div class="space-y-1.5">
                        <InputLabel for="target_kpi" value="Target Kolaborasi & Indikator Capaian (KPI) *" class="text-xs font-semibold" />
                        <textarea
                            id="target_kpi"
                            v-model="form.target_kpi"
                            rows="4"
                            placeholder="Contoh: Penjualan minimal 500 unit produk per bulan, ketersediaan pasokan 98%, ekspansi ke 10 gerai baru ritel modern dalam 3 bulan..."
                            class="w-full rounded-xl border border-hairline bg-canvas p-3.5 text-xs text-ink placeholder-ink-muted focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"
                            required
                        ></textarea>
                        <InputError :message="form.errors.target_kpi" />
                    </div>

                    <!-- Tombol Aksi Simpan -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-hairline">
                        <Link :href="route('proposals.index')">
                            <SecondaryButton type="button" class="h-10 text-xs">
                                Batal
                            </SecondaryButton>
                        </Link>
                        <PrimaryButton
                            type="submit"
                            :disabled="form.processing"
                            class="h-10 text-xs px-5"
                        >
                            <span v-if="form.processing">Menyimpan...</span>
                            <span v-else>Simpan Kesepakatan (FR-24.1)</span>
                        </PrimaryButton>
                    </div>
                </form>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

