<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import StockBadge from '@/Components/StockBadge.vue';
import ProductForm from './Partials/ProductForm.vue';

const props = defineProps({
    products: { type: Object, required: true },
    counts: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '', status: 'active' }) },
    hasBusiness: { type: Boolean, default: false },
    status: { type: String, default: '' },
});

const search = ref(props.filters.search ?? '');
const filter = ref(props.filters.status ?? 'active');
const searchInput = ref(null);
const showForm = ref(false);
const selectedProduct = ref(null);
const archiveProduct = ref(null);
const processing = ref(false);
const feedbackVisible = ref(true);
const addButton = ref(null);
const archiveCancel = ref(null);
const expandedId = ref(null);
const archiveForm = useForm({});

const total = computed(() => (props.counts.active ?? 0) + (props.counts.archived ?? 0));
const guideSteps = [
    { title: '1. Tambahkan produk', description: 'Isi nama, satuan, dan harga jual. Tambahkan varian bila diperlukan.' },
    { title: '2. Perbarui informasi', description: 'Buka Rincian untuk melihat varian, lalu pilih Edit produk.' },
    { title: '3. Arsipkan produk', description: 'Arsipkan produk yang sudah tidak dijual. Riwayat lama tetap tersimpan.' },
];

const rupiah = (value) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 }).format(value);

function price(product) {
    const prices = (product.variants || []).filter((v) => !v.archived_at).map((v) => Number(v.selling_price));
    if (!prices.length) return 'Tidak ada varian aktif';
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    return min === max ? rupiah(min) : `${rupiah(min)} – ${rupiah(max)}`;
}

function applyFilters() {
    router.get(route('umkm.products.index'), { search: search.value, status: filter.value }, { preserveState: true, preserveScroll: true });
}

async function openForm(product = null) {
    selectedProduct.value = product;
    showForm.value = true;
    await nextTick();
    document.getElementById('product-name')?.focus();
}

function closeForm() {
    if (processing.value) return;
    showForm.value = false;
}

function restoreFocus() {
    if (document.activeElement === document.body) addButton.value?.$el?.focus();
}

async function confirmArchive(product) {
    archiveForm.clearErrors();
    archiveProduct.value = product;
    await nextTick();
    archiveCancel.value?.$el?.focus();
}

function archive() {
    archiveForm.post(route('umkm.products.archive', archiveProduct.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            archiveProduct.value = null;
        },
    });
}

function shortcut(event) {
    if (
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target.matches('input,textarea,select,[contenteditable="true"]') &&
        !showForm.value &&
        !archiveProduct.value
    ) {
        event.preventDefault();
        searchInput.value?.focus();
    }
}

watch(() => props.status, () => {
    feedbackVisible.value = true;
});
watch(() => props.filters, (value) => {
    search.value = value.search;
    filter.value = value.status;
});
onMounted(() => document.addEventListener('keydown', shortcut));
onUnmounted(() => document.removeEventListener('keydown', shortcut));
</script>

<template>
    <UmkmLayout
        title="Katalog Produk"
        subtitle="Kelola produk dan varian harga jual untuk kasir dan etalase UMKM."
        guide-title="Panduan produk"
        guide-description="Tiga langkah mengelola produk UMKM."
        :guide-steps="guideSteps"
        :inventory-count="counts.active"
    >
        <Head title="Produk" />

        <template #header-actions>
            <PrimaryButton ref="addButton" :disabled="!hasBusiness" @click="openForm(null)">
                + Tambah Produk
            </PrimaryButton>
        </template>

        <div class="space-y-6">
            <div
                v-if="status && feedbackVisible"
                role="status"
                class="flex items-center justify-between gap-3 rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
            >
                <p>{{ status }}</p>
                <button type="button" class="text-xs font-semibold underline" @click="feedbackVisible = false">Tutup</button>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard label="Total Produk" :value="total" tone="primary" />
                <StatCard label="Produk Aktif" :value="counts.active ?? 0" tone="success" />
                <StatCard label="Diarsipkan" :value="counts.archived ?? 0" tone="warning" />
            </div>

            <div v-if="!hasBusiness" class="rounded-2xl border border-warning/30 bg-lightwarning p-6 text-center">
                <p class="text-sm font-semibold text-ink">Lengkapi profil usaha terlebih dahulu sebelum menambahkan produk.</p>
                <Link :href="route('business-profile.edit')" class="mt-3 inline-flex h-10 items-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground">
                    Lengkapi Profil Usaha →
                </Link>
            </div>

            <template v-else>
                <section class="rounded-2xl border border-hairline bg-card p-4 shadow-card">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="inline-flex rounded-full border border-hairline bg-muted p-1">
                            <button
                                v-for="tab in [
                                    { key: 'active', label: `Aktif (${counts.active ?? 0})` },
                                    { key: 'archived', label: `Arsip (${counts.archived ?? 0})` },
                                    { key: 'all', label: 'Semua' },
                                ]"
                                :key="tab.key"
                                type="button"
                                class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                                :class="filter === tab.key ? 'bg-primary text-primary-foreground' : 'text-ink-muted hover:text-ink'"
                                @click="filter = tab.key; applyFilters()"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <div class="flex gap-2">
                            <input
                                ref="searchInput"
                                v-model="search"
                                type="search"
                                placeholder="Cari produk (/)"
                                class="h-10 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary sm:w-64"
                                @keydown.enter="applyFilters"
                            />
                            <SecondaryButton @click="applyFilters">Cari</SecondaryButton>
                        </div>
                    </div>
                </section>

                <div v-if="products.data?.length" class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="product in products.data"
                        :key="product.id"
                        class="flex flex-col justify-between rounded-2xl border border-hairline bg-card p-5 shadow-card"
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <StatusBadge :tone="product.archived_at ? 'neutral' : 'success'">
                                            {{ product.archived_at ? 'Diarsipkan' : 'Aktif' }}
                                        </StatusBadge>
                                        <span class="rounded-full bg-muted px-2.5 py-0.5 text-xs text-ink-muted">{{ product.unit }}</span>
                                    </div>
                                    <h2 class="mt-2 text-base font-bold text-ink">{{ product.name }}</h2>
                                    <p class="mt-0.5 text-sm font-semibold text-brand-ink tabular-nums">{{ price(product) }}</p>
                                </div>

                                <div class="flex shrink-0 gap-1.5">
                                    <SecondaryButton class="h-8 px-3 text-xs" @click="openForm(product)">Edit</SecondaryButton>
                                    <button
                                        v-if="!product.archived_at"
                                        type="button"
                                        class="inline-flex h-8 items-center rounded-full bg-lighterror px-3 text-xs font-semibold text-error-emphasis hover:bg-error hover:text-pop-ink"
                                        @click="confirmArchive(product)"
                                    >
                                        Arsipkan
                                    </button>
                                </div>
                            </div>

                            <p v-if="product.description" class="line-clamp-2 text-xs text-ink-muted">{{ product.description }}</p>

                            <button
                                type="button"
                                class="text-xs font-semibold text-brand-ink hover:underline"
                                @click="expandedId = expandedId === product.id ? null : product.id"
                            >
                                {{ expandedId === product.id ? 'Sembunyikan varian ▴' : `Lihat ${product.variants?.length ?? 0} varian ▾` }}
                            </button>

                            <div v-if="expandedId === product.id" class="space-y-2 rounded-xl bg-canvas p-3">
                                <div
                                    v-for="v in product.variants"
                                    :key="v.id"
                                    class="flex items-center justify-between gap-2 text-xs"
                                >
                                    <div>
                                        <span class="font-semibold text-ink">{{ v.variant_key === 'default' ? 'Varian standar' : v.variant_key }}</span>
                                        <span v-if="v.sku" class="ml-1.5 font-mono text-ink-subtle">({{ v.sku }})</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-ink tabular-nums">{{ rupiah(v.selling_price) }}</span>
                                        <StockBadge :status="v.archived_at ? 'archived' : v.stock_quantity <= 0 ? 'out' : v.stock_quantity <= (v.low_stock_threshold ?? 0) ? 'low' : 'healthy'" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

                <EmptyState
                    v-else
                    title="Belum ada produk"
                    description="Tambahkan produk pertama Anda untuk mulai mencatat persediaan dan penjualan."
                >
                    <template #action>
                        <PrimaryButton @click="openForm(null)">+ Tambah Produk</PrimaryButton>
                    </template>
                </EmptyState>
            </template>
        </div>

        <Modal :show="showForm" max-width="2xl" @close="closeForm(); restoreFocus()">
            <div class="p-6">
                <ProductForm
                    :product="selectedProduct"
                    @saved="showForm = false; restoreFocus()"
                    @cancel="closeForm(); restoreFocus()"
                    @processing="(val) => { processing = val; }"
                />
            </div>
        </Modal>

        <Modal :show="Boolean(archiveProduct)" max-width="md" @close="archiveProduct = null">
            <div class="p-6">
                <h3 class="text-lg font-bold text-ink">Arsipkan {{ archiveProduct?.name }}?</h3>
                <p class="mt-1 text-sm text-ink-muted">
                    Produk yang diarsipkan tidak dapat dijual di kasir, tetapi riwayat transaksi lama tetap tersimpan.
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton ref="archiveCancel" @click="archiveProduct = null">Batal</SecondaryButton>
                    <button
                        type="button"
                        class="inline-flex h-10 items-center rounded-full bg-error px-5 text-sm font-semibold text-pop-ink hover:bg-error-emphasis"
                        :disabled="archiveForm.processing"
                        @click="archive"
                    >
                        Arsipkan
                    </button>
                </div>
            </div>
        </Modal>
    </UmkmLayout>
</template>
