<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    sales: { type: Object, required: true },
    status: { type: String, default: '' },
});

const feedback = ref(props.status);
const expandedId = ref(null);

const formatCurrency = (value) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(value || 0);
const formatDate = (value) =>
    new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
</script>

<template>
    <UmkmLayout title="Riwayat Penjualan" subtitle="Telusuri seluruh transaksi penjualan yang telah tercatat.">
        <Head title="Riwayat Penjualan" />

        <template #header-actions>
            <Link
                :href="route('umkm.sales.create')"
                class="inline-flex h-10 items-center rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground hover:bg-primary-emphasis"
            >
                + Catat Penjualan
            </Link>
        </template>

        <div class="space-y-6">
            <div v-if="feedback" role="status" class="flex items-center justify-between gap-3 rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis">
                <p>{{ feedback }}</p>
                <button type="button" class="text-xs font-semibold underline" @click="feedback = ''">Tutup</button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <StatCard label="Total Transaksi Tercatat" :value="formatNumber(sales.total)" tone="primary" />
            </div>

            <section v-if="sales.data?.length" class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <h2 class="text-base font-semibold text-ink">Daftar Transaksi</h2>
                <ul class="mt-4 divide-y divide-hairline">
                    <li v-for="sale in sales.data" :key="sale.id" class="py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <Link :href="route('umkm.sales.show', sale.id)" class="font-semibold text-ink hover:text-brand-ink">
                                    {{ sale.invoice_number }}
                                </Link>
                                <p class="text-xs text-ink-muted">{{ formatDate(sale.sold_at) }}</p>
                            </div>
                            <StatusBadge :tone="sale.status === 'recorded' ? 'success' : 'neutral'">
                                {{ sale.status === 'recorded' ? 'Tercatat' : sale.status }}
                            </StatusBadge>
                            <p class="text-base font-bold text-ink tabular-nums">{{ formatCurrency(sale.total_amount) }}</p>
                            <div class="flex gap-2">
                                <button
                                    type="button"
                                    class="rounded-full border border-hairline px-3 py-1 text-xs font-semibold text-ink-muted hover:border-primary hover:text-brand-ink"
                                    @click="expandedId = expandedId === sale.id ? null : sale.id"
                                >
                                    {{ expandedId === sale.id ? 'Tutup ▴' : 'Rincian ▾' }}
                                </button>
                                <Link
                                    :href="route('umkm.sales.show', sale.id)"
                                    class="rounded-full bg-lightprimary px-3 py-1 text-xs font-semibold text-brand-ink"
                                >
                                    Detail →
                                </Link>
                            </div>
                        </div>

                        <div v-if="expandedId === sale.id" class="mt-3 rounded-xl bg-canvas p-4 text-xs">
                            <p v-if="sale.notes" class="mb-2 text-ink-muted"><strong>Catatan:</strong> {{ sale.notes }}</p>
                            <div v-for="item in sale.items" :key="item.id" class="flex justify-between py-1">
                                <span class="text-ink">{{ item.product_name_snapshot }} ({{ item.quantity }} {{ item.unit_snapshot }})</span>
                                <span class="font-semibold text-ink tabular-nums">{{ formatCurrency(parseFloat(item.unit_price) * item.quantity) }}</span>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>

            <EmptyState
                v-else
                title="Belum ada transaksi penjualan"
                description="Mulai catat transaksi penjualan pertama Anda melalui halaman Kasir."
            >
                <template #action>
                    <Link :href="route('umkm.sales.create')" class="inline-flex h-10 items-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground">
                        + Catat Penjualan
                    </Link>
                </template>
            </EmptyState>
        </div>
    </UmkmLayout>
</template>
