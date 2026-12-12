<script setup>
import AppShell from '@/Layouts/AppShell.vue';

defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    inventoryCount: { type: Number, default: 0 },
    guideTitle: { type: String, default: 'Panduan UMKM' },
    guideDescription: { type: String, default: 'Kelola operasional usaha dan kemitraan UMKM.' },
    guideSteps: { type: Array, default: () => [] },
});

const groups = [
    {
        title: 'Utama',
        items: [
            { label: 'Dashboard', mobileLabel: 'Beranda', routeName: 'dashboard', active: 'dashboard|umkm.dashboard', mobile: true, icon: 'M3.75 3.75h6v6h-6zm10.5 0h6v6h-6zm-10.5 10.5h6v6h-6zm10.5 0h6v6h-6z' },
            { label: 'Profil Usaha', routeName: 'business-profile.edit', active: 'business-profile.*', icon: 'M3 21h18M5 21V4h14v17M9 8h1m4 0h1M9 12h1m4 0h1M10 21v-5h4v5' },
            { label: 'Verifikasi Usaha', routeName: 'umkm.verification.index', active: 'umkm.verification.*', icon: 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z' },
            { label: 'Produk', routeName: 'umkm.products.index', active: 'umkm.products.*', icon: 'M3 7h18M5 7V4h14v3M5 7v13h14V7M9 11h6' },
            { label: 'Persediaan', routeName: 'umkm.inventory.index', active: 'umkm.inventory.*', icon: 'm3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7M12 11v10' },
        ],
    },
    {
        title: 'Kasir & Penjualan',
        items: [
            { label: 'Catat Penjualan', mobileLabel: 'Kasir', routeName: 'umkm.sales.create', active: 'umkm.sales.create', mobile: true, icon: 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z' },
            { label: 'Riwayat Penjualan', routeName: 'umkm.sales.index', active: 'umkm.sales.index|umkm.sales.show', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z' },
            { label: 'Laporan & Ekspor', routeName: 'umkm.sales.report', active: 'umkm.sales.report*', icon: 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75c0 .621-.504 1.125-1.125 1.125h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z' },
        ],
    },
    {
        title: 'Kolaborasi & Program',
        items: [
            { label: 'Solusi Digital', routeName: 'umkm.offerings.index', active: 'umkm.offerings.*', icon: 'M9.75 17 9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z' },
            { label: 'Proposal', routeName: 'proposals.index', active: 'proposals.*', mobile: true, icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586l5.414 5.414V19a2 2 0 0 1-2 2Z' },
            { label: 'Kemitraan', routeName: 'partnerships.index', active: 'partnerships.*', mobile: true, icon: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z' },
            { label: 'Kesepakatan', routeName: 'collaborations.index', active: 'collaborations.*|proposals.collaboration.*', icon: 'M16.5 6v.75m0 3v.75m0 3v.75m0 3V18M3.375 5.25h17.25v13.5H3.375Z' },
            { label: 'Program Pemda', routeName: 'programs.index', active: 'programs.*', icon: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25' },
            { label: 'Pendaftaran Program', routeName: 'program-applications.index', active: 'program-applications.*', icon: 'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2' },
            { label: 'Undangan VIP', routeName: 'program-invitations.index', active: 'program-invitations.*', icon: 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75l9.75 6 9.75-6Z' },
        ],
    },
    {
        title: 'Akun',
        items: [
            { label: 'Pengaturan Akun', routeName: 'profile.edit', active: 'profile.*', icon: 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20a7.5 7.5 0 0 1 15 0' },
        ],
    },
];
</script>

<template>
    <AppShell
        :title="title"
        :subtitle="subtitle"
        role-label="UMKM"
        :groups="groups"
        :guide-title="guideTitle"
        :guide-description="guideDescription"
        :guide-steps="guideSteps"
    >
        <template #header-actions><slot name="header-actions" /></template>
        <slot />
    </AppShell>
</template>
