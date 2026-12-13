<script setup>
import AppShell from '@/Layouts/AppShell.vue';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    guideTitle: { type: String, default: 'Panduan Pemerintah Daerah' },
    guideDescription: { type: String, default: 'Kelola program, mediasi, dan evaluasi kemitraan daerah.' },
    guideSteps: { type: Array, default: () => [] },
});

const groups = [
    {
        title: 'Monitoring & Program',
        items: [
            { label: 'Dashboard', mobileLabel: 'Beranda', routeName: 'pemda.dashboard', active: 'pemda.dashboard', mobile: true, icon: 'M3.75 3.75h6v6h-6zm10.5 0h6v6h-6zm-10.5 10.5h6v6h-6zm10.5 0h6v6h-6z' },
            { label: 'Rekap Data UMKM', mobileLabel: 'Rekap', routeName: 'pemda.umkm-recap.index', active: 'pemda.umkm-recap.*', icon: 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3' },
            { label: 'Verifikasi UMKM', mobileLabel: 'Verifikasi', routeName: 'pemda.verifications.index', active: 'pemda.verifications.*', icon: 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z' },
            { label: 'Program & Peserta', mobileLabel: 'Program', routeName: 'pemda.programs.index', active: 'pemda.programs.*', mobile: true, icon: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25' },
            { label: 'Fasilitasi & Mediasi', mobileLabel: 'Mediasi', routeName: 'pemda.mediation.index', active: 'pemda.mediation.*', mobile: true, icon: 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z' },
            { label: 'Rekap Hasil Kemitraan', mobileLabel: 'Evaluasi', routeName: 'pemda.partnership-results.index', active: 'pemda.partnership-results.*', mobile: true, icon: 'M6 9H4.5a2.5 2.5 0 0 1 0-5H6m12 5h1.5a2.5 2.5 0 0 0 0-5H18M4 22h16M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22m7-7.34V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22M18 2H6v7a6 6 0 0 0 12 0V2Z' },
            { label: 'Status & Progres Kemitraan', routeName: 'partnerships.index', active: 'partnerships.*', icon: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z' },
            { label: 'Kesepakatan Kemitraan', routeName: 'collaborations.index', active: 'collaborations.*', icon: 'M16.5 6v.75m0 3v.75m0 3v.75m0 3V18M3.375 5.25h17.25v13.5H3.375Z' },
            { label: 'Direktori UMKM', routeName: 'businesses.index', active: 'businesses.*|public.businesses.*', icon: 'm21 21-4.3-4.3M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z' },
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
        role-label="Pemerintah Daerah"
        :groups="groups"
        :guide-title="guideTitle"
        :guide-description="guideDescription"
        :guide-steps="guideSteps"
    >
        <template #header-actions><slot name="header-actions" /></template>
        <slot />
    </AppShell>
</template>
