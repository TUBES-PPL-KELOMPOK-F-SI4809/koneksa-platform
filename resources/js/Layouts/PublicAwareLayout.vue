<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import PublicNavbar from '@/Components/PublicNavbar.vue';

defineProps({
    active: { type: String, default: '' },
    title: { type: String, default: '' },
});

const isAuthenticated = computed(() => Boolean(usePage().props.auth?.user));
</script>

<template>
    <!-- Pengguna login tetap berada di shell role (sidebar sama); tamu memakai navbar publik. -->
    <AuthenticatedLayout v-if="isAuthenticated" :title="title">
        <slot />
    </AuthenticatedLayout>
    <div v-else class="public-surface min-h-dvh bg-canvas font-sans text-ink antialiased">
        <EvaluatorHeaderBar />
        <PublicNavbar :active="active" />
        <slot />
    </div>
</template>
