<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const fmtDay = (v) => (v ? new Date(`${v}T00:00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-');

const props = defineProps({
    sales: { type: Object, required: true },
    summary: { type: Object, required: true },
    filters: { type: Object, default: () => ({ start_date: '', end_date: '' }) },
});

const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');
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

function applyFilter() {
    router.get(route('umkm.sales.report'), { start_date: startDate.value, end_date: endDate.value }, { preserveState: true, preserveScroll: true });
}

function resetFilter() {
    startDate.value = '';
    endDate.value = '';
    router.get(route('umkm.sales.report'), {}, { preserveState: true, preserveScroll: true });
}

function exportCsv() {
    window.location.href = route('umkm.sales.report.export', {
        start_date: startDate.value || props.filters.start_date,
        end_date: endDate.value || props.filters.end_date,
    });
}
</script>

<template>
    <UmkmLayout title="Rekap &amp; Ekspor Penjualan" subtitle="Analisis riwayat penjualan usaha berdasarkan periode dan unduh laporan CSV.">
        <Head title="Rekap & Ekspor Penjualan" />

        <template #header-actions>
            <button
                type="button"
                class="inline-flex h-10 items-center gap-2 rounded-full bg-success px-4 text-xs font-semibold text-pop-ink hover:bg-success-emphasis"
                @click="exportCsv"
            >
                Ekspor CSV
            </button>
            <Link
                :href="route('umkm.sales.create')"
                class="inline-flex h-10 items-center rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground hover:bg-primary-emphasis"
            >
                + Catat Penjualan
            </Link>
        </template>

        <div class="space-y-6">
            <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                <h2 class="text-base font-semibold text-ink">Filter Periode Laporan</h2>
                <form class="mt-4 flex flex-wrap items-end gap-4" @submit.prevent="applyFilter">
                    <div class="min-w-40 flex-1">
                        <label for="start-date" class="block text-xs font-semibold text-ink-muted uppercase">Dari Tanggal</label>
                        <input id="start-date" v-model="startDate" type="date" class="mt-1.5 h-11 w-full rounded-lg border border-input bg-card px-3 text-sm text-ink" />
                    </div>
                    <div class="min-w-40 flex-1">
                        <label for="end-date" class="block text-xs font-semibold text-ink-muted uppercase">Sampai Tanggal</label>
                        <input id="end-date" v-model="endDate" type="date" class="mt-1.5 h-11 w-full rounded-lg border border-input bg-card px-3 text-sm text-ink" />
                    </div>
                    <div class="flex gap-2">
                        <PrimaryButton type="submit">Terapkan Filter</PrimaryButton>
                        <SecondaryButton @click="resetFilter">Reset</SecondaryButton>
                    </div>
                </form>
            </section>

            <section class="grid gap-4 sm:grid-cols-3">
                <StatCard label="Omzet Periode Ini" :value="formatCurrency(summary.totalRevenue)" tone="primary" />
                <StatCard label="Jumlah Transaksi" :value="formatNumber(summary.totalSalesCount)" tone="secondary" />
                <StatCard label="Total Item Terjual" :value="formatNumber(summary.totalItemsSold)" tone="success" />
            </section>

            <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-ink">Daftar Transaksi Periode Ini</h2>
                        <p class="text-xs text-ink-muted">{{ fmtDay(filters.start_date) }} s.d. {{ fmtDay(filters.end_date) }}</p>
                    </div>
                    <StatusBadge tone="primary">{{ formatNumber(sales.total) }} transaksi</StatusBadge>
                </div>

                <ul v-if="sales.data?.length" class="mt-4 divide-y divide-hairline">
                    <li v-for="sale in sales.data" :key="sale.id" class="py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-ink">{{ sale.invoice_number }}</p>
                                <time :datetime="sale.sold_at" class="text-xs text-ink-muted">{{ formatDate(sale.sold_at) }}</time>
                            </div>
                            <StatusBadge :tone="sale.status === 'recorded' ? 'success' : 'neutral'">
                                {{ sale.status === 'recorded' ? 'Tercatat' : sale.status }}
                            </StatusBadge>
                            <p class="text-base font-bold text-ink tabular-nums">{{ formatCurrency(sale.total_amount) }}</p>
                            <button
                                type="button"
                                class="rounded-full border border-hairline px-3 py-1 text-xs font-semibold text-brand-ink"
                                @click="expandedId = expandedId === sale.id ? null : sale.id"
                            >
                                {{ expandedId === sale.id ? 'Tutup ▴' : 'Rincian ▾' }}
                            </button>
                        </div>

                        <div v-if="expandedId === sale.id" class="mt-3 rounded-xl bg-canvas p-4 text-xs">
                            <div v-for="item in sale.items" :key="item.id" class="flex justify-between py-1">
                                <span>{{ item.product_name_snapshot }} ({{ item.quantity }} {{ item.unit_snapshot }})</span>
                                <span class="font-semibold tabular-nums">{{ formatCurrency(parseFloat(item.unit_price) * item.quantity) }}</span>
                            </div>
                        </div>
                    </li>
                </ul>
                <p v-else class="py-8 text-center text-sm text-ink-muted">Tidak ada transaksi penjualan pada rentang tanggal ini.</p>
            </section>
        </div>
    </UmkmLayout>
</template>
