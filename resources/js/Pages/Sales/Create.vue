<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    variants: { type: Array, default: () => [] },
    hasBusiness: { type: Boolean, default: false },
});

const search = ref('');
const cart = ref([]);
const notes = ref('');

const filteredVariants = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('id-ID');
    return props.variants.filter((variant) =>
        [variant.product?.name, variant.variant_key, variant.sku].some((v) =>
            v?.toLocaleLowerCase('id-ID').includes(query),
        ),
    );
});

const cartTotal = computed(() =>
    cart.value.reduce((sum, item) => sum + parseFloat(item.variant.selling_price) * item.quantity, 0),
);
const cartItemCount = computed(() => cart.value.reduce((sum, item) => sum + item.quantity, 0));

const formatCurrency = (value) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
const variantLabel = (variant) =>
    variant.variant_key === 'default'
        ? 'Varian standar'
        : variant.variant_key.replace(/[-_]/g, ' ').replace(/^./, (l) => l.toUpperCase());

function addToCart(variant) {
    const existing = cart.value.find((item) => item.variant.id === variant.id);
    if (existing) {
        if (existing.quantity < variant.stock_quantity) existing.quantity++;
    } else if (variant.stock_quantity > 0) {
        cart.value.push({ variant, quantity: 1 });
    }
}

function updateQuantity(item, quantity) {
    const qty = parseInt(quantity, 10);
    if (Number.isNaN(qty) || qty < 1) item.quantity = 1;
    else if (qty > item.variant.stock_quantity) item.quantity = item.variant.stock_quantity;
    else item.quantity = qty;
}

function removeFromCart(variantId) {
    cart.value = cart.value.filter((item) => item.variant.id !== variantId);
}

function clearCart() {
    cart.value = [];
    notes.value = '';
}

const form = useForm({});

function submit() {
    if (!cart.value.length) return;
    form.transform(() => ({
        items: cart.value.map((item) => ({
            product_variant_id: item.variant.id,
            quantity: item.quantity,
        })),
        notes: notes.value || null,
    })).post(route('umkm.sales.store'), {
        preserveScroll: true,
        onSuccess: () => clearCart(),
    });
}
</script>

<template>
    <UmkmLayout
        title="Catat Penjualan (Kasir)"
        subtitle="Pilih produk, atur jumlah keranjang, dan simpan transaksi atomik."
    >
        <Head title="Catat Penjualan" />

        <template #header-actions>
            <Link
                :href="route('umkm.sales.index')"
                class="inline-flex h-10 items-center rounded-full border border-hairline bg-card px-4 text-xs font-semibold text-ink hover:border-primary hover:text-brand-ink"
            >
                Riwayat Penjualan
            </Link>
        </template>

        <div v-if="!hasBusiness" class="rounded-2xl border border-warning/30 bg-lightwarning p-8 text-center">
            <p class="text-sm font-semibold text-ink">Lengkapi profil usaha untuk mulai mencatat penjualan.</p>
            <Link :href="route('business-profile.edit')" class="mt-3 inline-flex h-10 items-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground">
                Lengkapi Profil Usaha →
            </Link>
        </div>

        <div v-else class="grid gap-6 lg:grid-cols-[1.35fr_1fr]">
            <!-- Katalog Produk -->
            <section class="space-y-4 rounded-2xl border border-hairline bg-card p-5 shadow-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-ink">Pilih Produk</h2>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari produk atau SKU..."
                        class="h-10 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary sm:w-64"
                    />
                </div>

                <div v-if="filteredVariants.length" class="grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="v in filteredVariants"
                        :key="v.id"
                        class="flex flex-col justify-between rounded-xl border border-hairline bg-canvas p-4"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <p class="line-clamp-2 break-words font-semibold text-ink">{{ v.product?.name }}</p>
                                <StatusBadge :tone="v.stock_quantity > 0 ? 'success' : 'error'" size="sm">
                                    Stok: {{ v.stock_quantity }}
                                </StatusBadge>
                            </div>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ variantLabel(v) }}</p>
                            <p class="mt-2 text-sm font-bold text-brand-ink tabular-nums">
                                {{ formatCurrency(v.selling_price) }}
                            </p>
                        </div>
                        <PrimaryButton
                            type="button"
                            class="mt-3 h-9 w-full text-xs"
                            :disabled="v.stock_quantity <= 0"
                            @click="addToCart(v)"
                        >
                            + Tambah ke Keranjang
                        </PrimaryButton>
                    </div>
                </div>
                <EmptyState v-else title="Produk tidak tersedia" description="Tambahkan produk atau restock persediaan terlebih dahulu." />
            </section>

            <!-- Keranjang Kasir -->
            <aside class="flex h-fit flex-col gap-4 rounded-2xl border border-hairline bg-card p-5 shadow-card lg:sticky lg:top-24">
                <div class="flex items-center justify-between border-b border-hairline pb-3">
                    <h2 class="text-base font-semibold text-ink">Keranjang ({{ cartItemCount }} item)</h2>
                    <button v-if="cart.length" type="button" class="text-xs font-semibold text-error-emphasis hover:underline" @click="clearCart">
                        Kosongkan
                    </button>
                </div>

                <InputError :message="form.errors.items || form.errors.stock" />

                <div v-if="cart.length" class="divide-y divide-hairline">
                    <div v-for="item in cart" :key="item.variant.id" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ item.variant.product?.name }}</p>
                            <p class="text-xs text-ink-muted">
                                {{ variantLabel(item.variant) }} · {{ formatCurrency(item.variant.selling_price) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <input
                                type="number"
                                :value="item.quantity"
                                min="1"
                                :max="item.variant.stock_quantity"
                                class="h-9 w-16 rounded-lg border border-input bg-card px-2 text-center text-sm text-ink tabular-nums"
                                @input="updateQuantity(item, $event.target.value)"
                            />
                            <button
                                type="button"
                                class="size-8 rounded-full text-xs font-semibold text-error-emphasis hover:bg-lighterror"
                                aria-label="Hapus item"
                                @click="removeFromCart(item.variant.id)"
                            >
                                ✕
                            </button>
                        </div>
                    </div>
                </div>
                <p v-else class="py-8 text-center text-sm text-ink-muted">Keranjang masih kosong.</p>

                <div>
                    <label for="sale-notes" class="mb-1 block text-xs font-semibold text-ink">Catatan Transaksi (Opsional)</label>
                    <textarea
                        id="sale-notes"
                        v-model="notes"
                        rows="2"
                        class="w-full rounded-lg border border-input bg-card p-3 text-sm text-ink outline-none focus:border-primary"
                        placeholder="Catatan pembeli atau metode pembayaran..."
                    />
                </div>

                <div class="flex items-center justify-between border-t border-hairline pt-4">
                    <span class="text-sm font-semibold text-ink-muted">Total Tagihan</span>
                    <span class="text-xl font-bold text-brand-ink tabular-nums">{{ formatCurrency(cartTotal) }}</span>
                </div>

                <div class="flex gap-2">
                    <SecondaryButton v-if="cart.length" class="flex-1" @click="clearCart">Reset</SecondaryButton>
                    <PrimaryButton type="button" class="flex-1" :disabled="!cart.length || form.processing" @click="submit">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Penjualan' }}
                    </PrimaryButton>
                </div>
            </aside>
        </div>
    </UmkmLayout>
</template>
