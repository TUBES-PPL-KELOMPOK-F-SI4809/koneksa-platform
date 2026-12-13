<script setup>
import { Head, Link } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({ sale: { type: Object, required: true } });

const formatCurrency = (value) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(value || 0);
const formatDate = (value) =>
    new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'full',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
</script>

<template>
    <UmkmLayout title="Detail Penjualan" :subtitle="`Invoice ${sale.invoice_number}`">
        <Head :title="`Penjualan ${sale.invoice_number}`" />

        <template #header-actions>
            <Link
                :href="route('umkm.sales.index')"
                class="inline-flex h-10 items-center rounded-full border border-hairline bg-card px-4 text-xs font-semibold text-ink hover:border-primary hover:text-brand-ink"
            >
                ← Kembali
            </Link>
        </template>

        <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline pb-4">
                <div>
                    <h2 class="text-lg font-bold text-ink">{{ sale.invoice_number }}</h2>
                    <time :datetime="sale.sold_at" class="text-sm text-ink-muted">{{ formatDate(sale.sold_at) }}</time>
                </div>
                <StatusBadge :tone="sale.status === 'recorded' ? 'success' : 'neutral'">
                    {{ sale.status === 'recorded' ? 'Tercatat' : sale.status }}
                </StatusBadge>
            </div>

            <p v-if="sale.notes" class="mt-4 rounded-xl bg-canvas p-4 text-sm text-ink-muted">{{ sale.notes }}</p>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-hairline text-xs text-ink-subtle uppercase">
                            <th class="pb-2 font-medium">Produk</th>
                            <th class="pb-2 font-medium">Varian</th>
                            <th class="pb-2 text-right font-medium">Qty</th>
                            <th class="pb-2 text-right font-medium">Harga Satuan</th>
                            <th class="pb-2 text-right font-medium">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in sale.items" :key="item.id" class="border-b border-hairline last:border-0">
                            <td class="py-3 font-medium text-ink">{{ item.product_name_snapshot }}</td>
                            <td class="py-3 text-ink-muted">
                                {{ item.variant_label_snapshot === 'default' ? 'Varian standar' : item.variant_label_snapshot }}
                            </td>
                            <td class="py-3 text-right tabular-nums">{{ formatNumber(item.quantity) }} {{ item.unit_snapshot }}</td>
                            <td class="py-3 text-right tabular-nums">{{ formatCurrency(item.unit_price) }}</td>
                            <td class="py-3 text-right font-semibold text-ink tabular-nums">
                                {{ formatCurrency(parseFloat(item.unit_price) * item.quantity) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-hairline pt-4">
                <span class="text-base font-semibold text-ink">Total Penjualan</span>
                <span class="text-xl font-bold text-brand-ink tabular-nums">{{ formatCurrency(sale.total_amount) }}</span>
            </div>
        </section>
    </UmkmLayout>
</template>
