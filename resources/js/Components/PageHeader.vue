<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    crumbs: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <nav v-if="crumbs.length" aria-label="Breadcrumb" class="mb-1.5 flex flex-wrap items-center gap-1.5 text-xs text-ink-muted">
                <template v-for="(c, idx) in crumbs" :key="c.label">
                    <span v-if="idx > 0" aria-hidden="true" class="text-ink-subtle">/</span>
                    <Link
                        v-if="c.href"
                        :href="c.href"
                        class="transition hover:text-brand-ink"
                    >
                        {{ c.label }}
                    </Link>
                    <span v-else class="font-medium text-ink">{{ c.label }}</span>
                </template>
            </nav>
            <h1 class="text-2xl font-bold tracking-tight text-ink">
                {{ title }}
            </h1>
            <p v-if="description" class="mt-1 max-w-2xl text-sm text-ink-muted">
                {{ description }}
            </p>
        </div>

        <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
