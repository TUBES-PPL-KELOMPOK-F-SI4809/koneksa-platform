<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    offerings: {
        type: Object,
        required: true,
    },
    cooperationTypes: {
        type: Array,
        default: () => [],
    },
    entityCategories: {
        type: Array,
        default: () => [],
    },
    hasBusiness: {
        type: Boolean,
        default: false,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', cooperation_type_id: null, industry: '' }),
    },
    stats: {
        type: Object,
        default: () => ({ published_offerings: 0, active_partners: 0, my_interests_count: 0 }),
    },
    status: {
        type: String,
        default: '',
    },
});

const search = ref(props.filters.search ?? '');
const cooperationTypeId = ref(props.filters.cooperation_type_id ?? '');
const industry = ref(props.filters.industry ?? '');
const searchInput = ref(null);

const selectedOffering = ref(null);
const localSuccessMessage = ref(props.status || '');

const interestForm = useForm({
    partner_profile_id: '',
    digital_offering_id: '',
    cooperation_type_id: '',
    title: '',
    description: '',
});

const guideSteps = [
    {
        title: '1. Jelajahi penawaran',
        description: 'Cari solusi digital atau pendampingan berdasarkan kebutuhan usaha dan jenis dukungan.',
    },
    {
        title: '2. Tinjau profil mitra',
        description: 'Buka Rincian untuk melihat deskripsi layanan, cakupan kerja sama, dan kontak mitra.',
    },
    {
        title: '3. Ajukan minat kolaborasi',
        description: 'Kirim minat melalui formulir proposal dan pantau responnya di menu Proposal kolaborasi.',
    },
];

const hasActiveFilters = computed(() =>
    Boolean(search.value.trim() || cooperationTypeId.value || industry.value),
);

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

function resetFilters() {
    search.value = '';
    cooperationTypeId.value = '';
    industry.value = '';
    applyFilters();
}

async function openInterestModal(offering) {
    if (!props.hasBusiness || !offering.partner) {
        return;
    }

    selectedOffering.value = offering;
    interestForm.clearErrors();

    const partnerTypes = offering.partner.cooperation_types ?? [];
    const defaultCoopId = partnerTypes[0]?.id ?? props.cooperationTypes[0]?.id ?? '';

    interestForm.partner_profile_id = offering.partner.id;
    interestForm.digital_offering_id = offering.id;
    interestForm.cooperation_type_id = defaultCoopId;
    interestForm.title = `Minat Kolaborasi: ${offering.title}`.slice(0, 200);
    interestForm.description = '';

    await nextTick();
    document.getElementById('interest-title')?.focus();
}

function closeInterestModal() {
    if (interestForm.processing) {
        return;
    }
    selectedOffering.value = null;
}

function submitInterest() {
    if (!selectedOffering.value) {
        return;
    }

    const offeringTitle = selectedOffering.value.title;

    interestForm.post(route('proposals.store'), {
        preserveScroll: true,
        onSuccess: () => {
            selectedOffering.value = null;
            interestForm.reset();
            localSuccessMessage.value = `Minat kolaborasi untuk "${offeringTitle}" berhasil dikirim sebagai proposal ke Mitra Industri.`;
        },
    });
}

function handleShortcut(event) {
    if (
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target?.matches('input, textarea, select, [contenteditable="true"]') &&
        !selectedOffering.value
    ) {
        event.preventDefault();
        searchInput.value?.focus();
    }
}

watch(
    () => props.filters,
    (value) => {
        search.value = value?.search ?? '';
        cooperationTypeId.value = value?.cooperation_type_id ?? '';
        industry.value = value?.industry ?? '';
    },
);

onMounted(() => document.addEventListener('keydown', handleShortcut));
onUnmounted(() => document.removeEventListener('keydown', handleShortcut));
</script>

<template>
    <div>
        <Head title="Katalog Solusi Digital Mitra" />

        <UmkmLayout
            title="Solusi Digital & Pendampingan Mitra"
            subtitle="Temukan penawaran teknologi, akses pembiayaan, dan pendampingan usaha dari Mitra Industri lalu ajukan minat kolaborasi."
            guide-title="Panduan katalog solusi"
            guide-description="Tiga langkah mengajukan minat kolaborasi kepada Mitra Industri."
            :guide-steps="guideSteps"
        >
            <template #search>
                <span class="text-sm text-ink-secondary">Katalog dukungan Mitra Industri</span>
            </template>

            <template #header-actions>
                <Link
                    :href="route('proposals.index')"
                    class="inline-flex min-h-11 items-center rounded-xl border border-hairline bg-white px-4 text-xs font-semibold text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Lihat Proposal Saya
                </Link>
            </template>

            <div
                v-if="localSuccessMessage || $page.props.flash?.success"
                role="status"
                class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-success/25 bg-success-light px-4 py-3 text-sm font-medium text-success-dark"
            >
                <span>{{ localSuccessMessage || $page.props.flash?.success }}</span>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('proposals.index')"
                        class="rounded-lg bg-white/80 px-3 py-1.5 text-xs font-semibold text-success-dark hover:bg-white"
                    >
                        Buka Proposal
                    </Link>
                    <button
                        type="button"
                        class="rounded-lg px-2.5 py-1.5 text-xs font-semibold hover:bg-white/60"
                        @click="localSuccessMessage = ''"
                    >
                        Tutup
                    </button>
                </div>
            </div>

            <section
                v-if="!hasBusiness"
                aria-label="Profil usaha belum lengkap"
                class="mb-6 rounded-2xl border border-warning/30 bg-warning-light p-5"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-warning-dark">
                            Lengkapi profil usaha untuk mengajukan minat
                        </h2>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Anda tetap dapat menelusuri katalog penawaran, namun pengajuan minat kolaborasi membutuhkan profil usaha UMKM yang aktif.
                        </p>
                    </div>
                    <Link
                        :href="route('business-profile.edit')"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-primary-600 px-4 text-xs font-semibold text-white transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Lengkapi Profil Usaha
                    </Link>
                </div>
            </section>

            <!-- KPI Bento Row -->
            <section aria-label="Ringkasan katalog solusi digital" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard
                    label="Penawaran tersedia"
                    :value="String(stats.published_offerings)"
                    badge="Aktif"
                    delta="Solusi & pendampingan dipublikasikan"
                    tone="primary"
                />
                <StatCard
                    label="Mitra penyedia"
                    :value="String(stats.active_partners)"
                    badge="Terverifikasi"
                    delta="Organisasi mitra aktif"
                    tone="secondary"
                />
                <StatCard
                    label="Minat diajukan"
                    :value="String(stats.my_interests_count)"
                    badge="Proposal Anda"
                    delta="Terkait penawaran digital"
                    tone="success"
                />
            </section>

            <!-- Search & Filter Bar -->
            <section aria-label="Filter katalog solusi" class="mb-6 rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                <form class="grid grid-cols-1 gap-3 md:grid-cols-12" role="search" @submit.prevent="applyFilters">
                    <label class="md:col-span-5">
                        <span class="sr-only">Cari solusi atau mitra</span>
                        <input
                            ref="searchInput"
                            v-model="search"
                            type="search"
                            maxlength="150"
                            placeholder="Cari solusi, layanan, atau nama mitra… /"
                            class="h-11 w-full rounded-full border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                        />
                    </label>
                    <label class="md:col-span-3">
                        <span class="sr-only">Filter jenis kerja sama</span>
                        <select
                            v-model="cooperationTypeId"
                            class="h-11 w-full rounded-xl border-hairline bg-canvas px-3 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                            @change="applyFilters"
                        >
                            <option value="">Semua jenis dukungan</option>
                            <option v-for="type in cooperationTypes" :key="type.id" :value="type.id">
                                {{ type.name }}
                            </option>
                        </select>
                    </label>
                    <label class="md:col-span-2">
                        <span class="sr-only">Filter kategori mitra</span>
                        <select
                            v-model="industry"
                            class="h-11 w-full rounded-xl border-hairline bg-canvas px-3 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                            @change="applyFilters"
                        >
                            <option value="">Semua industri</option>
                            <option v-for="cat in entityCategories" :key="cat" :value="cat">
                                {{ cat }}
                            </option>
                        </select>
                    </label>
                    <div class="flex gap-2 md:col-span-2 md:justify-end">
                        <SecondaryButton type="submit" class="min-h-11 flex-1 md:flex-none">
                            Terapkan
                        </SecondaryButton>
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="min-h-11 rounded-xl px-3 text-xs font-semibold text-primary-700 hover:bg-primary-50"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </form>
            </section>

            <!-- Offerings Grid -->
            <section aria-label="Daftar penawaran solusi digital mitra">
                <div
                    v-if="!offerings.data.length"
                    class="rounded-2xl border border-hairline bg-white p-10 text-center shadow-xs"
                >
                    <h2 class="text-base font-semibold text-ink">
                        Belum ada penawaran yang sesuai
                    </h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        Coba ubah kata kunci pencarian atau hapus filter untuk melihat seluruh solusi yang dipublikasikan Mitra Industri.
                    </p>
                    <SecondaryButton v-if="hasActiveFilters" type="button" class="mt-5 min-h-11" @click="resetFilters">
                        Tampilkan Semua Penawaran
                    </SecondaryButton>
                </div>

                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="item in offerings.data"
                        :key="item.id"
                        class="flex flex-col justify-between rounded-2xl border border-hairline bg-white p-5 shadow-xs transition hover:border-primary-200"
                    >
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-full bg-secondary-50 px-2.5 py-0.5 text-[11px] font-semibold text-secondary-700">
                                    {{ item.partner?.industry || 'Mitra Industri' }}
                                </span>
                                <StatusBadge v-if="item.my_proposal" :tone="item.my_proposal.status_tone" dot size="sm">
                                    {{ item.my_proposal.status_label }}
                                </StatusBadge>
                            </div>

                            <div>
                                <h2 class="text-base font-semibold leading-snug text-ink">
                                    {{ item.title }}
                                </h2>
                                <p class="mt-1 text-xs font-medium text-primary-700">
                                    Oleh {{ item.partner?.organization_name || 'Mitra Industri' }}
                                </p>
                            </div>

                            <p class="line-clamp-3 text-sm leading-relaxed text-ink-secondary">
                                {{ item.description }}
                            </p>

                            <details class="rounded-xl border border-hairline bg-canvas/60 text-xs">
                                <summary class="cursor-pointer px-3 py-2.5 font-semibold text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                    Rincian layanan & mitra
                                </summary>
                                <div class="space-y-2.5 border-t border-hairline bg-white p-3 text-ink-secondary">
                                    <p class="whitespace-pre-wrap break-words leading-relaxed">
                                        {{ item.description }}
                                    </p>
                                    <div v-if="item.partner?.cooperation_types?.length" class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="coop in item.partner.cooperation_types"
                                            :key="coop.id"
                                            class="rounded-full border border-hairline bg-canvas px-2 py-0.5 text-[11px] font-medium"
                                        >
                                            {{ coop.name }}
                                        </span>
                                    </div>
                                    <p v-if="item.partner?.contact_phone || item.partner?.website_url" class="text-[11px] text-ink-muted">
                                        <span v-if="item.partner.contact_phone">Telp: {{ item.partner.contact_phone }}</span>
                                        <span v-if="item.partner.contact_phone && item.partner.website_url"> · </span>
                                        <a
                                            v-if="item.partner.website_url"
                                            :href="item.partner.website_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="font-medium text-primary-700 underline"
                                        >
                                            Kunjungi situs mitra
                                        </a>
                                    </p>
                                </div>
                            </details>
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-2 border-t border-hairline pt-4">
                            <span class="text-xs text-ink-muted">
                                Terbit {{ item.published_at_human || '-' }}
                            </span>

                            <Link
                                v-if="item.my_proposal?.status === 'pending'"
                                :href="route('proposals.index')"
                                class="inline-flex min-h-10 items-center rounded-xl border border-hairline bg-canvas px-3.5 text-xs font-semibold text-ink-secondary hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            >
                                Pantau Proposal
                            </Link>

                            <PrimaryButton
                                v-else
                                type="button"
                                class="min-h-10 rounded-xl bg-primary-600 text-xs hover:bg-primary-500 disabled:opacity-50"
                                :disabled="!hasBusiness"
                                @click="openInterestModal(item)"
                            >
                                Ajukan Minat
                            </PrimaryButton>
                        </div>
                    </article>
                </div>

                <!-- Pagination -->
                <nav
                    v-if="offerings.links && offerings.links.length > 3"
                    aria-label="Navigasi halaman katalog"
                    class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-hairline bg-white px-5 py-4 text-xs shadow-xs"
                >
                    <p class="text-ink-muted">
                        Menampilkan {{ offerings.from }}–{{ offerings.to }} dari {{ offerings.total }} penawaran
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <template v-for="(link, idx) in offerings.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border px-3 font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                :class="
                                    link.active
                                        ? 'border-primary-600 bg-primary-600 text-white'
                                        : 'border-hairline bg-white text-ink-secondary hover:bg-canvas'
                                "
                            >
                                <span v-html="link.label"></span>
                            </Link>
                            <span
                                v-else
                                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border border-hairline bg-canvas px-3 text-ink-muted"
                                v-html="link.label"
                            ></span>
                        </template>
                    </div>
                </nav>
            </section>

            <!-- Modal Pengajuan Minat Kolaborasi (FR-18.2) -->
            <Modal :show="Boolean(selectedOffering)" max-width="xl" @close="closeInterestModal">
                <form class="p-6" @submit.prevent="submitInterest">
                    <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-secondary-700">
                                Pengajuan Minat Kolaborasi
                            </p>
                            <h2 class="mt-1 text-lg font-semibold text-ink">
                                {{ selectedOffering?.title }}
                            </h2>
                            <p class="mt-0.5 text-sm text-ink-secondary">
                                Kepada {{ selectedOffering?.partner?.organization_name }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="min-h-9 rounded-lg px-2.5 text-sm font-medium text-ink-muted hover:bg-canvas hover:text-ink"
                            @click="closeInterestModal"
                        >
                            Tutup
                        </button>
                    </div>

                    <div
                        v-if="interestForm.errors.digital_offering_id || interestForm.errors.business_id || interestForm.errors.partner_profile_id"
                        role="alert"
                        class="mt-4 rounded-xl border border-danger/25 bg-danger-light p-3 text-xs font-medium text-danger-dark"
                    >
                        {{
                            interestForm.errors.digital_offering_id ||
                            interestForm.errors.business_id ||
                            interestForm.errors.partner_profile_id
                        }}
                    </div>

                    <div class="mt-5 space-y-4">
                        <div>
                            <InputLabel for="interest-cooperation-type" value="Jenis Kerja Sama yang Diajukan" />
                            <select
                                id="interest-cooperation-type"
                                v-model="interestForm.cooperation_type_id"
                                required
                                class="mt-1.5 block h-11 w-full rounded-xl border-hairline bg-white text-sm shadow-xs focus:border-primary-500 focus:ring-primary-500"
                            >
                                <option value="" disabled>Pilih jenis kerja sama…</option>
                                <option v-for="type in cooperationTypes" :key="type.id" :value="type.id">
                                    {{ type.name }}
                                </option>
                            </select>
                            <InputError class="mt-1.5" :message="interestForm.errors.cooperation_type_id" />
                        </div>

                        <div>
                            <InputLabel for="interest-title" value="Judul Proposal Minat" />
                            <TextInput
                                id="interest-title"
                                v-model="interestForm.title"
                                type="text"
                                maxlength="200"
                                required
                                class="mt-1.5 block w-full"
                            />
                            <InputError class="mt-1.5" :message="interestForm.errors.title" />
                        </div>

                        <div>
                            <InputLabel for="interest-description" value="Kebutuhan & Rencana Pemanfaatan di Usaha Anda" />
                            <textarea
                                id="interest-description"
                                v-model="interestForm.description"
                                rows="4"
                                maxlength="5000"
                                required
                                placeholder="Jelaskan kondisi usaha saat ini, kendala operasional yang ingin diselesaikan, atau harapan kolaborasi Anda (minimal 10 karakter)..."
                                class="mt-1.5 block w-full rounded-xl border-hairline bg-white text-sm shadow-xs focus:border-primary-500 focus:ring-primary-500"
                            ></textarea>
                            <InputError class="mt-1.5" :message="interestForm.errors.description" />
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap justify-end gap-2.5 border-t border-hairline pt-4">
                        <SecondaryButton
                            type="button"
                            class="min-h-11"
                            :disabled="interestForm.processing"
                            @click="closeInterestModal"
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton
                            type="submit"
                            class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500"
                            :disabled="interestForm.processing"
                        >
                            {{ interestForm.processing ? 'Mengirim…' : 'Kirim Minat Kolaborasi' }}
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </UmkmLayout>
    </div>
</template>
