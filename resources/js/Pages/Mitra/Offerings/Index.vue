<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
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
    counts: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: 'all' }),
    },
    hasPartnerProfile: {
        type: Boolean,
        default: false,
    },
    partnerProfile: {
        type: Object,
        default: null,
    },
    status: {
        type: String,
        default: '',
    },
});

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? 'all');
const searchInput = ref(null);
const feedbackVisible = ref(true);

const showFormModal = ref(false);
const editingOffering = ref(null);
const archivingOffering = ref(null);
const archiveCancelButton = ref(null);

const form = useForm({
    title: '',
    description: '',
    publish_now: true,
});

const actionForm = useForm({});

const guideSteps = [
    {
        title: '1. Lengkapi profil organisasi',
        description: 'Pastikan profil organisasi Mitra sudah tersedia agar UMKM mengenali penyedia solusi.',
    },
    {
        title: '2. Tulis penawaran solusi',
        description: 'Cantumkan judul program, cakupan layanan digital atau pendampingan, dan manfaat bagi UMKM.',
    },
    {
        title: '3. Publikasikan ke katalog',
        description: 'Terbitkan penawaran agar pelaku UMKM dapat melihat dan mengajukan minat kolaborasi.',
    },
];

const hasActiveFilters = computed(() => Boolean(search.value.trim() || statusFilter.value !== 'all'));

function applyFilters() {
    router.get(
        route('mitra.offerings.index'),
        {
            search: search.value.trim() || undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    search.value = '';
    statusFilter.value = 'all';
    applyFilters();
}

async function openFormModal(offering = null) {
    editingOffering.value = offering;
    form.clearErrors();
    form.title = offering?.title ?? '';
    form.description = offering?.description ?? '';
    form.publish_now = offering ? offering.status === 'published' : true;
    showFormModal.value = true;

    await nextTick();
    document.getElementById('offering-title')?.focus();
}

function closeFormModal() {
    if (form.processing) {
        return;
    }
    showFormModal.value = false;
    editingOffering.value = null;
}

function submitOffering() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showFormModal.value = false;
            editingOffering.value = null;
            form.reset();
        },
    };

    if (editingOffering.value?.id) {
        form.put(route('mitra.offerings.update', editingOffering.value.id), options);
        return;
    }

    form.post(route('mitra.offerings.store'), options);
}

function togglePublish(offering) {
    actionForm.post(route('mitra.offerings.publish', offering.id), {
        preserveScroll: true,
    });
}

async function confirmArchive(offering) {
    archivingOffering.value = offering;
    await nextTick();
    archiveCancelButton.value?.$el?.focus();
}

function submitArchive() {
    if (!archivingOffering.value) {
        return;
    }

    actionForm.post(route('mitra.offerings.archive', archivingOffering.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            archivingOffering.value = null;
        },
    });
}

function handleShortcut(event) {
    if (
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target?.matches('input, textarea, select, [contenteditable="true"]') &&
        !showFormModal.value &&
        !archivingOffering.value
    ) {
        event.preventDefault();
        searchInput.value?.focus();
    }
}

watch(
    () => props.status,
    () => {
        feedbackVisible.value = true;
    },
);

watch(
    () => props.filters,
    (value) => {
        search.value = value?.search ?? '';
        statusFilter.value = value?.status ?? 'all';
    },
);

onMounted(() => document.addEventListener('keydown', handleShortcut));
onUnmounted(() => document.removeEventListener('keydown', handleShortcut));
</script>

<template>
    <div>
        <Head title="Penawaran Solusi Digital Mitra" />

        <MitraLayout
            title="Penawaran Solusi Digital & Pendampingan"
            subtitle="Publikasikan solusi teknologi, akses layanan, atau program pendampingan agar UMKM dapat mengajukan minat kolaborasi."
            guide-title="Panduan solusi digital"
            guide-description="Tiga langkah mempublikasikan penawaran dukungan bisnis kepada UMKM."
            :guide-steps="guideSteps"
        >
            <template #search>
                <span class="text-sm text-ink-secondary">
                    {{ partnerProfile?.organization_name || 'Portal Mitra Industri' }}
                </span>
            </template>

            <template #header-actions>
                <PrimaryButton
                    type="button"
                    class="min-h-11 rounded-xl bg-secondary-600 hover:bg-secondary-700 focus:bg-secondary-700 active:bg-secondary-700 disabled:opacity-50"
                    :disabled="!hasPartnerProfile"
                    @click="openFormModal()"
                >
                    + Publikasikan Penawaran
                </PrimaryButton>
            </template>

            <div
                v-if="status && feedbackVisible"
                role="status"
                class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-success/25 bg-success-light px-4 py-3 text-sm font-medium text-success-dark"
            >
                <span>{{ status }}</span>
                <button
                    type="button"
                    class="min-h-9 rounded-lg px-3 text-xs font-semibold hover:bg-white/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    @click="feedbackVisible = false"
                >
                    Tutup
                </button>
            </div>

            <div
                v-if="$page.props.errors?.offering"
                role="alert"
                class="mb-6 rounded-2xl border border-danger/25 bg-danger-light px-4 py-3 text-sm font-medium text-danger-dark"
            >
                {{ $page.props.errors.offering }}
            </div>

            <section
                v-if="!hasPartnerProfile"
                aria-label="Profil organisasi belum lengkap"
                class="mb-6 rounded-2xl border border-warning/30 bg-warning-light p-5"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-warning-dark">
                            Lengkapi profil organisasi terlebih dahulu
                        </h2>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Penawaran solusi digital terhubung dengan identitas organisasi Mitra Anda. Isi profil organisasi terlebih dahulu sebelum mempublikasikan penawaran.
                        </p>
                    </div>
                    <Link
                        :href="route('mitra.profile.edit')"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-secondary-600 px-4 text-xs font-semibold text-white transition hover:bg-secondary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Lengkapi Profil Mitra
                    </Link>
                </div>
            </section>

            <!-- KPI Bento Row -->
            <section aria-label="Ringkasan penawaran" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard
                    label="Total penawaran"
                    :value="String(counts.total)"
                    badge="Katalog mitra"
                    delta="Seluruh solusi & pendampingan"
                    tone="secondary"
                />
                <StatCard
                    label="Dipublikasikan"
                    :value="String(counts.published)"
                    badge="Aktif"
                    delta="Tampil di katalog UMKM"
                    tone="success"
                />
                <StatCard
                    label="Draft & arsip"
                    :value="String(counts.draft + counts.archived)"
                    :badge="`${counts.draft} draft · ${counts.archived} arsip`"
                    delta="Tidak tampil ke publik"
                    tone="info"
                />
            </section>

            <!-- Main Bento Card -->
            <section aria-labelledby="mitra-offerings-heading" class="overflow-hidden rounded-2xl border border-hairline bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline p-5">
                    <div>
                        <h2 id="mitra-offerings-heading" class="text-base font-semibold text-ink">
                            Daftar penawaran Anda
                        </h2>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Kelola status publikasi atau lihat jumlah minat kolaborasi yang masuk dari UMKM.
                        </p>
                    </div>

                    <form class="flex w-full flex-wrap items-center gap-2.5 sm:w-auto" role="search" @submit.prevent="applyFilters">
                        <label class="w-full min-w-0 sm:w-56">
                            <span class="sr-only">Cari penawaran</span>
                            <input
                                ref="searchInput"
                                v-model="search"
                                type="search"
                                maxlength="150"
                                placeholder="Cari judul atau deskripsi… /"
                                class="h-11 w-full rounded-full border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                            />
                        </label>
                        <label>
                            <span class="sr-only">Filter status</span>
                            <select
                                v-model="statusFilter"
                                class="h-11 rounded-xl border-hairline bg-canvas px-3 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua status</option>
                                <option value="published">Dipublikasikan</option>
                                <option value="draft">Draft</option>
                                <option value="archived">Diarsipkan</option>
                            </select>
                        </label>
                        <SecondaryButton type="submit" class="min-h-11">
                            Cari
                        </SecondaryButton>
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="min-h-11 rounded-xl px-3 text-xs font-semibold text-secondary-700 hover:bg-secondary-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <div v-if="!offerings.data.length" class="p-10 text-center">
                    <h3 class="text-base font-semibold text-ink">
                        {{ counts.total ? 'Penawaran tidak ditemukan' : 'Belum ada penawaran solusi digital' }}
                    </h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        {{
                            counts.total
                                ? 'Coba ubah kata kunci pencarian atau filter status.'
                                : 'Publikasikan layanan digital atau program pendampingan pertama Anda agar UMKM dapat mengajukan minat kolaborasi.'
                        }}
                    </p>
                    <PrimaryButton
                        v-if="!counts.total && hasPartnerProfile"
                        type="button"
                        class="mt-5 min-h-11 rounded-xl bg-secondary-600 hover:bg-secondary-700"
                        @click="openFormModal()"
                    >
                        + Buat Penawaran Pertama
                    </PrimaryButton>
                </div>

                <div v-else class="divide-y divide-hairline">
                    <article
                        v-for="item in offerings.data"
                        :key="item.id"
                        class="p-5 transition hover:bg-canvas/40"
                    >
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold text-ink">
                                        {{ item.title }}
                                    </h3>
                                    <StatusBadge :tone="item.status_tone" dot size="sm">
                                        {{ item.status_label }}
                                    </StatusBadge>
                                    <Link
                                        v-if="item.proposals_count > 0"
                                        :href="route('proposals.index')"
                                        class="rounded-full bg-secondary-50 px-2.5 py-0.5 text-xs font-semibold text-secondary-700 hover:bg-secondary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    >
                                        {{ item.proposals_count }} minat UMKM
                                    </Link>
                                </div>

                                <p class="whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-secondary">
                                    {{ item.description }}
                                </p>

                                <p class="text-xs text-ink-muted">
                                    <span v-if="item.published_at_human">Dipublikasikan {{ item.published_at_human }} · </span>
                                    Diperbarui {{ item.updated_at_human }}
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <SecondaryButton
                                    v-if="item.status !== 'archived'"
                                    type="button"
                                    class="min-h-10"
                                    @click="openFormModal(item)"
                                >
                                    Ubah
                                </SecondaryButton>

                                <button
                                    v-if="item.status !== 'archived'"
                                    type="button"
                                    :disabled="actionForm.processing"
                                    class="inline-flex min-h-10 items-center rounded-xl border px-3.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                                    :class="
                                        item.status === 'published'
                                            ? 'border-warning/30 bg-warning-light text-warning-dark hover:bg-warning/10'
                                            : 'border-secondary-200 bg-secondary-50 text-secondary-700 hover:bg-secondary-100'
                                    "
                                    @click="togglePublish(item)"
                                >
                                    {{ item.status === 'published' ? 'Jadikan Draft' : 'Publikasikan' }}
                                </button>

                                <button
                                    v-if="item.status !== 'archived'"
                                    type="button"
                                    :disabled="actionForm.processing"
                                    class="inline-flex min-h-10 items-center rounded-xl border border-hairline bg-white px-3.5 text-xs font-semibold text-danger-dark transition hover:bg-danger-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                                    @click="confirmArchive(item)"
                                >
                                    Arsipkan
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Pagination -->
                <nav
                    v-if="offerings.links && offerings.links.length > 3"
                    aria-label="Navigasi halaman penawaran"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline px-5 py-4 text-xs"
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
                                        ? 'border-secondary-600 bg-secondary-600 text-white'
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

            <!-- Create / Edit Modal -->
            <Modal :show="showFormModal" max-width="xl" @close="closeFormModal">
                <form class="p-6" @submit.prevent="submitOffering">
                    <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                        <div>
                            <h2 class="text-lg font-semibold text-ink">
                                {{ editingOffering ? 'Ubah Penawaran Solusi Digital' : 'Publikasikan Penawaran Solusi Digital' }}
                            </h2>
                            <p class="mt-1 text-sm text-ink-secondary">
                                Jelaskan layanan teknologi, platform, atau pendampingan usaha yang ditawarkan kepada UMKM.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="min-h-9 rounded-lg px-2.5 text-sm font-medium text-ink-muted hover:bg-canvas hover:text-ink"
                            @click="closeFormModal"
                        >
                            Tutup
                        </button>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div>
                            <InputLabel for="offering-title" value="Judul Penawaran" />
                            <TextInput
                                id="offering-title"
                                v-model="form.title"
                                type="text"
                                class="mt-1.5 block w-full"
                                maxlength="200"
                                placeholder="Contoh: Paket Kasir Digital Cloud & Integrasi QRIS Gratis 1 Tahun"
                                required
                            />
                            <InputError class="mt-1.5" :message="form.errors.title" />
                        </div>

                        <div>
                            <InputLabel for="offering-description" value="Deskripsi Solusi & Manfaat untuk UMKM" />
                            <textarea
                                id="offering-description"
                                v-model="form.description"
                                rows="5"
                                maxlength="5000"
                                required
                                placeholder="Jelaskan fitur utama, target UMKM yang sesuai, durasi atau skema pendampingan, serta dukungan teknis yang diberikan..."
                                class="mt-1.5 block w-full rounded-xl border-hairline bg-white text-sm shadow-xs focus:border-primary-500 focus:ring-primary-500"
                            ></textarea>
                            <InputError class="mt-1.5" :message="form.errors.description" />
                        </div>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-hairline bg-canvas p-3.5">
                            <input
                                v-model="form.publish_now"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-hairline text-secondary-600 focus:ring-secondary-500"
                            />
                            <span class="text-sm">
                                <span class="block font-semibold text-ink">Publikasikan langsung ke katalog UMKM</span>
                                <span class="block text-xs text-ink-secondary">
                                    Jika tidak dicentang, penawaran disimpan sebagai draft dan belum tampil di katalog UMKM.
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="mt-6 flex flex-wrap justify-end gap-2.5 border-t border-hairline pt-4">
                        <SecondaryButton type="button" class="min-h-11" :disabled="form.processing" @click="closeFormModal">
                            Batal
                        </SecondaryButton>
                        <PrimaryButton
                            type="submit"
                            class="min-h-11 rounded-xl bg-secondary-600 hover:bg-secondary-700 focus:bg-secondary-700"
                            :disabled="form.processing"
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan…'
                                    : editingOffering
                                        ? 'Simpan Perubahan'
                                        : form.publish_now
                                            ? 'Publikasikan Penawaran'
                                            : 'Simpan Draft'
                            }}
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>

            <!-- Archive Confirmation Modal -->
            <Modal :show="Boolean(archivingOffering)" max-width="md" @close="archivingOffering = null">
                <div class="p-6">
                    <h2 class="text-lg font-semibold text-ink">Arsipkan Penawaran Solusi?</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink-secondary">
                        Penawaran <span class="font-semibold text-ink">{{ archivingOffering?.title }}</span> akan disembunyikan dari katalog UMKM. Riwayat proposal kolaborasi yang sudah diajukan tetap tersimpan.
                    </p>

                    <div class="mt-6 flex justify-end gap-2.5">
                        <SecondaryButton
                            ref="archiveCancelButton"
                            type="button"
                            class="min-h-11"
                            :disabled="actionForm.processing"
                            @click="archivingOffering = null"
                        >
                            Batal
                        </SecondaryButton>
                        <DangerButton
                            type="button"
                            class="min-h-11"
                            :disabled="actionForm.processing"
                            @click="submitArchive"
                        >
                            {{ actionForm.processing ? 'Mengarsipkan…' : 'Ya, Arsipkan' }}
                        </DangerButton>
                    </div>
                </div>
            </Modal>
        </MitraLayout>
    </div>
</template>
