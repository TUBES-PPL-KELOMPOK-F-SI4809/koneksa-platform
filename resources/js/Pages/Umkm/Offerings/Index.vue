<script setup>
import { nextTick, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    offerings: { type: Object, required: true },
    cooperationTypes: { type: Array, default: () => [] },
    entityCategories: { type: Array, default: () => [] },
    hasBusiness: { type: Boolean, default: false },
    filters: { type: Object, default: () => ({ search: '', cooperation_type_id: null, industry: '' }) },
    stats: { type: Object, default: () => ({ published_offerings: 0, active_partners: 0, my_interests_count: 0 }) },
    status: { type: String, default: '' },
});

const search = ref(props.filters.search ?? '');
const cooperationTypeId = ref(props.filters.cooperation_type_id ?? '');
const industry = ref(props.filters.industry ?? '');
const selectedOffering = ref(null);
const localSuccessMessage = ref(props.status || '');

const interestForm = useForm({
    partner_profile_id: '',
    digital_offering_id: '',
    cooperation_type_id: '',
    title: '',
    description: '',
});

function applyFilters() {
    router.get(
        route('umkm.offerings.index'),
        {
            search: search.value.trim() || undefined,
            cooperation_type_id: cooperationTypeId.value || undefined,
            industry: industry.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

async function openInterestModal(offering) {
    if (!props.hasBusiness || !offering.partner) return;
    selectedOffering.value = offering;
    interestForm.clearErrors();
    const partnerTypes = offering.partner.cooperation_types ?? [];
    interestForm.partner_profile_id = offering.partner.id;
    interestForm.digital_offering_id = offering.id;
    interestForm.cooperation_type_id = partnerTypes[0]?.id ?? props.cooperationTypes[0]?.id ?? '';
    interestForm.title = `Minat Kolaborasi: ${offering.title}`.slice(0, 200);
    interestForm.description = '';
    await nextTick();
    document.getElementById('interest-title')?.focus();
}

function submitInterest() {
    if (!selectedOffering.value) return;
    const offeringTitle = selectedOffering.value.title;
    interestForm.post(route('proposals.store'), {
        preserveScroll: true,
        onSuccess: () => {
            selectedOffering.value = null;
            localSuccessMessage.value = `Minat kolaborasi untuk "${offeringTitle}" berhasil dikirim.`;
        },
    });
}
</script>

<template>
    <UmkmLayout title="Katalog Solusi Digital" subtitle="Temukan penawaran solusi digital dari Mitra Industri dan ajukan minat kolaborasi.">
        <Head title="Solusi Digital" />

        <div class="space-y-6">
            <div v-if="localSuccessMessage" role="status" class="flex items-center justify-between rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis">
                <p>{{ localSuccessMessage }}</p>
                <Link :href="route('proposals.index')" class="text-xs font-semibold underline">Lihat Proposal →</Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard label="Solusi Tersedia" :value="stats.published_offerings ?? 0" tone="primary" />
                <StatCard label="Mitra Aktif" :value="stats.active_partners ?? 0" tone="info" />
                <StatCard label="Minat Saya" :value="stats.my_interests_count ?? 0" tone="success" />
            </div>

            <section class="rounded-2xl border border-hairline bg-card p-4 shadow-card">
                <div class="grid gap-3 md:grid-cols-[2fr_1fr_1fr_auto]">
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari judul solusi atau nama mitra..."
                        class="h-11 rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary"
                        @keydown.enter="applyFilters"
                    />
                    <select v-model="cooperationTypeId" class="h-11 rounded-lg border border-input bg-card px-3.5 text-sm text-ink" @change="applyFilters">
                        <option value="">Semua dukungan</option>
                        <option v-for="ct in cooperationTypes" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
                    </select>
                    <select v-model="industry" class="h-11 rounded-lg border border-input bg-card px-3.5 text-sm text-ink" @change="applyFilters">
                        <option value="">Semua sektor</option>
                        <option v-for="cat in entityCategories" :key="cat" :value="cat">{{ cat }}</option>
                    </select>
                    <PrimaryButton type="button" @click="applyFilters">Filter</PrimaryButton>
                </div>
            </section>

            <div v-if="offerings.data?.length" class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="item in offerings.data"
                    :key="item.id"
                    class="flex flex-col justify-between rounded-2xl border border-hairline bg-card p-5 shadow-card"
                >
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full bg-lightprimary px-2.5 py-0.5 text-xs font-semibold text-brand-ink">
                                {{ item.partner?.organization_name || 'Mitra Industri' }}
                            </span>
                            <StatusBadge tone="info" size="sm">{{ item.partner?.industry || 'Industri' }}</StatusBadge>
                        </div>
                        <h3 class="mt-3 line-clamp-2 break-words text-base font-bold text-ink">{{ item.title }}</h3>
                        <p class="mt-1.5 text-sm text-ink-muted whitespace-pre-line">{{ item.description }}</p>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-hairline pt-3">
                        <span class="text-xs text-ink-subtle">{{ item.partner?.website_url || 'Terverifikasi KONEKSA' }}</span>
                        <PrimaryButton
                            type="button"
                            class="h-9 px-4 text-xs"
                            :disabled="!hasBusiness"
                            @click="openInterestModal(item)"
                        >
                            Ajukan Minat
                        </PrimaryButton>
                    </div>
                </article>
            </div>
            <EmptyState v-else title="Belum ada penawaran solusi digital" description="Coba ubah filter pencarian untuk melihat katalog lainnya." />
        </div>

        <Modal :show="Boolean(selectedOffering)" max-width="lg" @close="selectedOffering = null">
            <form class="space-y-4 p-6" @submit.prevent="submitInterest">
                <h3 class="text-lg font-bold text-ink">Ajukan Minat Kolaborasi</h3>
                <p class="text-xs text-ink-muted">Ditujukan ke {{ selectedOffering?.partner?.organization_name }}</p>
                <div>
                    <InputLabel for="interest-title" value="Judul Proposal" />
                    <TextInput id="interest-title" v-model="interestForm.title" required class="mt-1.5" />
                    <InputError :message="interestForm.errors.title" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="interest-type" value="Jenis Kerja Sama" />
                    <select id="interest-type" v-model="interestForm.cooperation_type_id" class="mt-1.5 h-11 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink" required>
                        <option v-for="ct in cooperationTypes" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
                    </select>
                </div>
                <div>
                    <InputLabel for="interest-desc" value="Pesan &amp; Kebutuhan UMKM" />
                    <textarea id="interest-desc" v-model="interestForm.description" rows="3" class="mt-1.5 w-full rounded-lg border border-input bg-card p-3.5 text-sm text-ink" required />
                    <InputError :message="interestForm.errors.description" class="mt-1" />
                </div>
                <div class="flex justify-end gap-2">
                    <SecondaryButton @click="selectedOffering = null">Batal</SecondaryButton>
                    <PrimaryButton type="submit" :disabled="interestForm.processing">Kirim Minat</PrimaryButton>
                </div>
            </form>
        </Modal>
    </UmkmLayout>
</template>
