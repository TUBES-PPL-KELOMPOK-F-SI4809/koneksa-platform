<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
    method: {
        type: String,
        default: 'get',
    },
    as: {
        type: String,
        default: 'a',
    },
});
</script>

<template>
    <Link
        :href="href"
        :method="method"
        :as="as"
        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start text-sm text-ink transition hover:bg-lightprimary hover:text-brand-ink focus:bg-lightprimary focus:outline-none"
    >
        <slot />
    </Link>
</template>
