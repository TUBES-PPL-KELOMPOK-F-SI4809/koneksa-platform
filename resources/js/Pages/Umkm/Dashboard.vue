<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatCard from '@/Components/StatCard.vue';
import StockBadge from '@/Components/StockBadge.vue';

const props = defineProps({
    counts: { type: Object, default: () => ({ active: 0, low: 0, out: 0, healthy: 0 }) },
    financials: {
        type: Object,
        default: () => ({ totalRevenue: 0, totalSalesCount: 0 }),
    },
    salesTrend: { type: Array, default: () => [] },
    lowStockVariants: { type: Array, default: () => [] },
    hasBusiness: { type: Boolean, default: false },
    pendingVipInvitationsCount: { type: Number, default: 0 },
});

const selectedTrendIndex = ref(props.salesTrend?.length ? props.salesTrend.length - 1 : 0);
const selectedTrend = computed(
    () => props.salesTrend[selectedTrendIndex.value] || { day: '-', amount: 0, count: 0, date: '-' },
);
const maxTrendAmount = computed(() => Math.max(...props.salesTrend.map((t) => t.amount), 1));

const formatCurrency = (value) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(value || 0);

const guideSteps = [
    { title: '1. Pantau omzet', description: 'Lihat ringkasan pendapatan dan tren penjualan harian Anda.' },
    { title: '2. Cek stok menipis', description: 'Perhatikan varian yang membutuhkan penambahan persediaan.' },
    { title: '3. Aksi operasional', description: 'Gunakan navigasi cepat untuk mencatat penjualan atau restock.' },
];
</script>

<template>
    <UmkmLayout
        title="Dashboard Usaha"
        subtitle="Ringkasan performa penjualan, omzet, dan status persediaan usaha Anda."
        guide-title="Panduan dashboard usaha"
        guide-description="Tiga langkah mengoptimalkan operasional usaha."
        :guide-steps="guideSteps"
        :inventory-count="counts.active"
    >
        <Head title="Dashboard Usaha" />

        <template #header-actions>
            <Link
                :href="route('umkm.sales.create')"
                class="inline-flex h-10 items-center rounded-full bg-primary px-4 text-xs font-semibold text-primary-foreground shadow-[0_8px_16px_-8px_var(--primary)] hover:bg-primary-emphasis"
            >
                + Catat Penjualan
            </Link>
            <Link
                :href="route('umkm.inventory.index')"
                class="hidden h-10 items-center rounded-full border border-hairline bg-card px-4 text-xs font-semibold text-ink hover:border-primary hover:text-brand-ink sm:inline-flex"
            >
                Persediaan
            </Link>
        </template>

        <div class="space-y-6">
            <!-- VIP Banner -->
            <div
                v-if="pendingVipInvitationsCount > 0"
                role="status"
                class="flex flex-col gap-3 rounded-2xl border border-primary/25 bg-lightprimary p-5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p class="text-sm font-semibold text-ink">
                        Anda memiliki {{ pendingVipInvitationsCount }} undangan khusus (VIP) program Pemerintah Daerah.
                    </p>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Segera tinjau dan konfirmasi kehadiran Anda sebelum kuota kegiatan penuh.
                    </p>
                </div>
                <Link
                    :href="route('program-invitations.index')"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground hover:bg-primary-emphasis"
                >
                    Lihat Undangan VIP →
                </Link>
            </div>

            <!-- Missing Business Prompt -->
            <div
                v-if="!hasBusiness"
                class="flex flex-col gap-3 rounded-2xl border border-warning/30 bg-lightwarning p-5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p class="text-sm font-semibold text-ink">Profil Usaha Belum Dilengkapi</p>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Lengkapi profil usaha agar produk dan kebutuhan kolaborasi Anda dapat dipublikasikan.
                    </p>
                </div>
                <Link
                    :href="route('business-profile.edit')"
                    class="inline-flex h-10 shrink-0 items-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground"
                >
                    Lengkapi Profil Usaha →
                </Link>
            </div>

            <!-- Hero + KPIs -->
            <div class="grid gap-6 xl:grid-cols-[1.2fr_2fr]">
                <div class="relative flex flex-col justify-between overflow-hidden rounded-xl bg-primary p-6 text-primary-foreground">
                    <div aria-hidden="true" class="absolute -top-10 -right-10 size-40 rounded-full bg-primary-foreground/10" />
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-primary-foreground/80 uppercase">Ringkasan Penjualan</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight tabular-nums">
                            {{ formatCurrency(financials.totalRevenue) }}
                        </p>
                        <p class="mt-1 text-sm text-primary-foreground/85">
                            Dari {{ formatNumber(financials.totalSalesCount) }} transaksi tercatat
                        </p>
                    </div>
                    <div class="mt-6 flex flex-wrap gap-2">
                        <Link
                            :href="route('umkm.sales.create')"
                            class="inline-flex h-9 items-center rounded-full bg-white px-4 text-xs font-semibold text-primary-foreground hover:bg-white/90"
                        >
                            Buka Kasir
                        </Link>
                        <Link
                            :href="route('umkm.sales.report')"
                            class="inline-flex h-9 items-center rounded-full bg-primary-foreground/15 px-4 text-xs font-semibold text-primary-foreground hover:bg-primary-foreground/25"
                        >
                            Laporan &amp; CSV
                        </Link>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Varian Produk Aktif"
                        :value="formatNumber(counts.active ?? 0)"
                        tone="primary"
                        :href="route('umkm.products.index')"
                    />
                    <StatCard
                        label="Stok Menipis"
                        :value="formatNumber(counts.low ?? 0)"
                        tone="warning"
                        :href="route('umkm.inventory.index')"
                    />
                    <StatCard
                        label="Stok Habis"
                        :value="formatNumber(counts.out ?? 0)"
                        tone="error"
                        :href="route('umkm.inventory.index')"
                    />
                </div>
            </div>

            <!-- Sales Trend + Low Stock -->
            <div class="grid gap-6 lg:grid-cols-12">
                <section class="rounded-xl border border-hairline bg-card p-6 shadow-card lg:col-span-7">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Tren Penjualan Harian</h2>
                            <p class="text-xs text-ink-muted">
                                {{ selectedTrend.date }} · {{ formatNumber(selectedTrend.count) }} transaksi ·
                                <strong class="text-ink">{{ formatCurrency(selectedTrend.amount) }}</strong>
                            </p>
                        </div>
                        <Link :href="route('umkm.sales.index')" class="text-xs font-semibold text-brand-ink hover:underline">
                            Riwayat →
                        </Link>
                    </div>

                    <div v-if="salesTrend.length" class="mt-6 flex h-44 items-end gap-2">
                        <button
                            v-for="(item, idx) in salesTrend"
                            :key="item.date || idx"
                            type="button"
                            class="group flex flex-1 flex-col items-center gap-2 focus:outline-none"
                            @click="selectedTrendIndex = idx"
                        >
                            <div class="flex h-36 w-full items-end">
                                <div
                                    class="w-full rounded-t-lg transition-all"
                                    :class="selectedTrendIndex === idx ? 'bg-primary' : 'bg-lightprimary group-hover:bg-primary/60'"
                                    :style="{ height: `${Math.max(8, Math.round((item.amount / maxTrendAmount) * 100))}%` }"
                                />
                            </div>
                            <span class="text-[11px] font-medium text-ink-muted">{{ item.day }}</span>
                        </button>
                    </div>
                    <p v-else class="py-12 text-center text-sm text-ink-muted">
                        Belum ada data tren penjualan untuk ditampilkan.
                    </p>
                </section>

                <section class="rounded-xl border border-hairline bg-card p-6 shadow-card lg:col-span-5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Peringatan Stok</h2>
                            <p class="text-xs text-ink-muted">Varian dengan stok menipis atau habis</p>
                        </div>
                        <Link :href="route('umkm.inventory.index')" class="text-xs font-semibold text-brand-ink hover:underline">
                            Restock →
                        </Link>
                    </div>

                    <div v-if="lowStockVariants?.length" class="mt-4 divide-y divide-hairline">
                        <div
                            v-for="v in lowStockVariants"
                            :key="v.id"
                            class="flex items-center justify-between gap-3 py-3"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ v.product?.name }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ v.variant_key === 'default' ? 'Varian standar' : v.variant_key }} · Sisa {{ v.stock_quantity }}
                                </p>
                            </div>
                            <StockBadge :status="v.stock_quantity <= 0 ? 'out' : 'low'" />
                        </div>
                    </div>

                    <EmptyState
                        v-else
                        class="mt-4"
                        title="Semua stok aman"
                        description="Belum ada varian dengan stok rendah atau habis."
                    />
                </section>
            </div>
        </div>
    </UmkmLayout>
</template>
