<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
        default: false,
    },
});

const classes = computed(() =>
    props.active
        ? 'flex w-full items-center rounded-xl bg-lightprimary px-3.5 py-2.5 text-sm font-semibold text-brand-ink transition'
        : 'flex w-full items-center rounded-xl px-3.5 py-2.5 text-sm font-medium text-ink-muted transition hover:bg-muted hover:text-ink',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
