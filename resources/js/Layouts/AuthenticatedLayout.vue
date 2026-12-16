<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';

const props = defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const role = computed(() => page.props.auth?.user?.role ?? 'admin');

const adminGroups = [
    {
        title: 'Administrasi Sistem',
        items: [
            { label: 'Dashboard', mobileLabel: 'Beranda', routeName: 'dashboard', active: 'dashboard|admin.dashboard', mobile: true, icon: 'M3.75 3.75h6v6h-6zm10.5 0h6v6h-6zm-10.5 10.5h6v6h-6zm10.5 0h6v6h-6z' },
            { label: 'Manajemen Pengguna', mobileLabel: 'Pengguna', routeName: 'admin.users.index', active: 'admin.users.*', mobile: true, icon: 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z' },
            { label: 'Panel Supervisi', mobileLabel: 'Supervisi', routeName: 'admin.supervision.index', active: 'admin.supervision.*', mobile: true, icon: 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z' },
            { label: 'Audit Trail', mobileLabel: 'Audit', routeName: 'admin.audit_logs.index', active: 'admin.audit_logs.*', mobile: true, icon: 'M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z' },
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
    <UmkmLayout v-if="role === 'umkm'" :title="title || 'Ruang Kerja UMKM'">
        <template v-if="$slots.header" #header><slot name="header" /></template>
        <slot />
    </UmkmLayout>
    <MitraLayout v-else-if="role === 'mitra'" :title="title || 'Ruang Kerja Mitra'">
        <template v-if="$slots.header" #header><slot name="header" /></template>
        <slot />
    </MitraLayout>
    <PemdaLayout v-else-if="role === 'pemda'" :title="title || 'Monitoring Pemda'">
        <template v-if="$slots.header" #header><slot name="header" /></template>
        <slot />
    </PemdaLayout>
    <AppShell v-else :title="title || 'Panel Superadmin'" role-label="Superadmin" :groups="adminGroups">
        <template v-if="$slots.header" #header><slot name="header" /></template>
        <slot />
    </AppShell>
</template>
