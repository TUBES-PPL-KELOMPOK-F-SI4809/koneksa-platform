<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    active: { type: String, required: true },
});

const tabs = [
    { key: 'applications', label: 'Pendaftaran Saya', href: () => route('program-applications.index') },
    { key: 'invitations', label: 'Undangan VIP', href: () => route('program-invitations.index') },
];
</script>

<template>
    <nav aria-label="Program saya" class="inline-flex rounded-full bg-muted p-1">
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="tab.href()"
            class="rounded-full px-4 py-2 text-xs font-semibold transition"
            :class="active === tab.key ? 'bg-card text-brand-ink shadow-xs' : 'text-ink-muted hover:text-ink'"
            :aria-current="active === tab.key ? 'page' : undefined"
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
