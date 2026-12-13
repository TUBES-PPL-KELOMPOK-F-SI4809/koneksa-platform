<script setup>
import AppShell from '@/Layouts/AppShell.vue';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    guideTitle: { type: String, default: 'Panduan Mitra Industri' },
    guideDescription: { type: String, default: 'Kelola profil mitra, solusi digital, dan kemitraan UMKM.' },
    guideSteps: { type: Array, default: () => [] },
});

const groups = [
    {
        title: 'Utama',
        items: [
            { label: 'Dashboard', mobileLabel: 'Beranda', routeName: 'dashboard', active: 'dashboard|mitra.dashboard', mobile: true, icon: 'M3.75 3.75h6v6h-6zm10.5 0h6v6h-6zm-10.5 10.5h6v6h-6zm10.5 0h6v6h-6z' },
            { label: 'Profil Organisasi', routeName: 'mitra.profile.edit', active: 'mitra.profile.*', icon: 'M3 21h18M5 21V4h14v17M9 8h1m4 0h1M9 12h1m4 0h1' },
            { label: 'Solusi Digital', routeName: 'mitra.offerings.index', active: 'mitra.offerings.*', icon: 'M9.75 17 9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z' },
        ],
    },
    {
        title: 'Kolaborasi & Program',
        items: [
            { label: 'Cari Peluang UMKM', mobileLabel: 'Cari UMKM', routeName: 'businesses.index', active: 'businesses.*|public.businesses.*', mobile: true, icon: 'm21 21-4.3-4.3M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z' },
            { label: 'Proposal', routeName: 'proposals.index', active: 'proposals.*', mobile: true, icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586l5.414 5.414V19a2 2 0 0 1-2 2Z' },
            { label: 'Kemitraan', routeName: 'partnerships.index', active: 'partnerships.*', mobile: true, icon: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z' },
            { label: 'Kesepakatan', routeName: 'collaborations.index', active: 'collaborations.*|proposals.collaboration.*', icon: 'M16.5 6v.75m0 3v.75m0 3v.75m0 3V18M3.375 5.25h17.25v13.5H3.375Z' },
            { label: 'Program Pemda', routeName: 'programs.index', active: 'programs.*', icon: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25' },
            { label: 'Pendaftaran Program', routeName: 'program-applications.index', active: 'program-applications.*', icon: 'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2' },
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
        role-label="Mitra Industri"
        :groups="groups"
        :guide-title="guideTitle"
        :guide-description="guideDescription"
        :guide-steps="guideSteps"
    >
        <template #header-actions><slot name="header-actions" /></template>
        <slot />
    </AppShell>
</template>
