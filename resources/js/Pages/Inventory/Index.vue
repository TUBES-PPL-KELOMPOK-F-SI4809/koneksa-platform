<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import StockBadge from '@/Components/StockBadge.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    variants: { type: Object, required: true },
    movements: { type: Object, required: true },
    status: { type: String, default: '' },
});

const selected = ref(null);
const showHistory = ref(false);
const quantityInput = ref(null);
const searchInput = ref(null);
const search = ref('');
const feedback = ref(props.status);

const filteredVariants = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('id-ID');
    return (props.variants.data || []).filter((variant) =>
        [variant.product?.name, variant.variant_key, variant.sku, variant.size, variant.color].some((val) =>
            val?.toLocaleLowerCase('id-ID').includes(query),
        ),
    );
});

watch(() => props.variants.current_page, () => {
    search.value = '';
});

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(value || 0);
const form = useForm({ quantity: '', notes: '' });
const movementLabels = {
    opening: 'Stok awal',
    restock: 'Restock',
    sale: 'Penjualan',
    sale_reversal: 'Pembatalan penjualan',
    adjustment: 'Penyesuaian',
};
const variantLabel = (variant) =>
    variant.variant_key === 'default'
        ? 'Varian standar'
        : variant.variant_key.replace(/[-_]/g, ' ').replace(/^./, (letter) => letter.toUpperCase());
const formatDate = (value) =>
    new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));

async function selectVariant(variant) {
    selected.value = variant;
    form.reset();
    form.clearErrors();
    await nextTick();
    quantityInput.value?.focus();
}

function cancel() {
    selected.value = null;
    form.reset();
    form.clearErrors();
}

function submit() {
    form.post(
        route('umkm.inventory.restocks.store', {
            variant: selected.value.id,
            stock_page: props.variants.current_page,
            history_page: 1,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                feedback.value = props.status || 'Stok berhasil ditambahkan.';
                cancel();
            },
        },
    );
}

function focusSearch(event) {
    if (
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target?.matches('input, textarea, select, [contenteditable="true"]')
    ) {
        event.preventDefault();
        searchInput.value?.focus();
    }
}

onMounted(() => document.addEventListener('keydown', focusSearch));
onUnmounted(() => document.removeEventListener('keydown', focusSearch));
</script>

<template>
    <UmkmLayout
        title="Persediaan &amp; Restock"
        subtitle="Catat barang masuk, perbarui stok, dan telusuri riwayat mutasi persediaan."
        :inventory-count="variants.total"
    >
        <Head title="Persediaan & Restock" />

        <div class="space-y-6">
            <div
                v-if="feedback"
                role="status"
                class="flex items-center justify-between gap-3 rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
            >
                <p>{{ feedback }}</p>
                <button type="button" class="text-xs font-semibold underline" @click="feedback = ''">Tutup</button>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard label="Total Varian Terdaftar" :value="formatNumber(variants.total)" tone="primary" />
                <StatCard
                    label="Varian Stok Menipis"
                    :value="formatNumber((variants.data || []).filter((v) => v.stock_quantity > 0 && v.stock_quantity <= (v.low_stock_threshold ?? 0)).length)"
                    tone="warning"
                />
                <StatCard
                    label="Mutasi Tercatat"
                    :value="formatNumber(movements.total)"
                    tone="info"
                />
            </div>

            <!-- Stok Varian -->
            <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-ink">Daftar Stok Varian</h2>
                        <p class="text-xs text-ink-muted">Klik Tambah Stok untuk mencatat barang masuk.</p>
                    </div>
                    <input
                        ref="searchInput"
                        v-model="search"
                        type="search"
                        placeholder="Cari produk atau SKU (/)"
                        class="h-10 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary sm:w-64"
                    />
                </div>

                <div v-if="filteredVariants.length" class="divide-y divide-hairline">
                    <div
                        v-for="v in filteredVariants"
                        :key="v.id"
                        class="flex flex-wrap items-center justify-between gap-3 py-3.5"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="line-clamp-2 break-words font-semibold text-ink">{{ v.product?.name }}</p>
                            <p class="text-xs text-ink-muted">
                                {{ variantLabel(v) }}
                                <span v-if="v.sku" class="ml-1 font-mono">· {{ v.sku }}</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <StockBadge :status="v.stock_quantity <= 0 ? 'out' : v.stock_quantity <= (v.low_stock_threshold ?? 0) ? 'low' : 'healthy'" />
                            <span class="min-w-[64px] text-right font-mono text-sm font-bold text-ink tabular-nums">
                                {{ formatNumber(v.stock_quantity) }} {{ v.product?.unit }}
                            </span>
                            <PrimaryButton :id="`restock-${v.id}`" type="button" class="h-9 px-3.5 text-xs" @click="selectVariant(v)">
                                + Tambah Stok
                            </PrimaryButton>
                        </div>
                    </div>
                </div>
                <p v-else class="py-8 text-center text-sm text-ink-muted">Tidak ada varian yang cocok.</p>
            </section>

            <!-- Riwayat Mutasi -->
            <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-3 text-left"
                    :aria-expanded="showHistory"
                    @click="showHistory = !showHistory"
                >
                    <span>
                        <span class="block text-base font-semibold text-ink">Riwayat Pergerakan Stok</span>
                        <span class="block text-xs text-ink-muted">{{ formatNumber(movements.total) }} mutasi tercatat</span>
                    </span>
                    <span class="rounded-full border border-hairline px-3 py-1 text-xs font-semibold text-ink-muted">
                        {{ showHistory ? 'Sembunyikan ▴' : 'Tampilkan ▾' }}
                    </span>
                </button>
                <div v-if="showHistory && movements.data?.length" class="mt-4 divide-y divide-hairline">
                    <div
                        v-for="m in movements.data"
                        :key="m.id"
                        class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                    >
                        <div>
                            <p class="font-medium text-ink">
                                {{ m.product_variant?.product?.name || 'Produk' }} · {{ m.product_variant ? variantLabel(m.product_variant) : '' }}
                            </p>
                            <p class="text-xs text-ink-muted">
                                {{ formatDate(m.created_at) }}
                                <span v-if="m.notes"> · {{ m.notes }}</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <StatusBadge :tone="m.quantity_delta >= 0 ? 'success' : 'warning'">
                                {{ movementLabels[m.type] ?? m.type }}
                            </StatusBadge>
                            <span class="font-mono font-bold tabular-nums" :class="m.quantity_delta >= 0 ? 'text-success-emphasis' : 'text-error-emphasis'">
                                {{ m.quantity_delta >= 0 ? `+${m.quantity_delta}` : m.quantity_delta }}
                            </span>
                        </div>
                    </div>
                </div>
                <p v-else-if="showHistory" class="py-6 text-center text-sm text-ink-muted">Belum ada mutasi stok tercatat.</p>
            </section>
        </div>

        <Modal :show="Boolean(selected)" max-width="md" @close="cancel">
            <form class="space-y-4 p-6" @submit.prevent="submit">
                <div>
                    <h3 class="text-lg font-bold text-ink">Tambah Stok Masuk</h3>
                    <p class="mt-1 text-xs text-ink-muted">
                        {{ selected?.product?.name }} · {{ selected ? variantLabel(selected) : '' }} (Stok saat ini: {{ selected?.stock_quantity }})
                    </p>
                </div>

                <div>
                    <InputLabel for="restock-qty" value="Jumlah Masuk" />
                    <TextInput
                        id="restock-qty"
                        ref="quantityInput"
                        v-model="form.quantity"
                        type="number"
                        min="1"
                        class="mt-1.5"
                        required
                    />
                    <InputError :message="form.errors.quantity" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="restock-notes" value="Catatan (Opsional)" />
                    <TextInput id="restock-notes" v-model="form.notes" type="text" class="mt-1.5" placeholder="Contoh: Produksi batch pagi" />
                    <InputError :message="form.errors.notes" class="mt-1" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <SecondaryButton @click="cancel">Batal</SecondaryButton>
                    <PrimaryButton type="submit" :disabled="form.processing">Simpan Restock</PrimaryButton>
                </div>
            </form>
        </Modal>
    </UmkmLayout>
</template>
