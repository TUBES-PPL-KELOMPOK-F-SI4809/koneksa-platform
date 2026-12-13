<script setup>
defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md',
    },
});
</script>

<template>
    <span class="inline-flex items-center gap-2.5 select-none">
        <span
            class="flex shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-[0_8px_16px_-8px_var(--primary)]"
            :class="size === 'lg' ? 'size-10' : size === 'sm' ? 'size-8' : 'size-9'"
            aria-hidden="true"
        >
            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <path d="M7 5v14" />
                <path d="M17 5l-7 7 7 7" />
                <circle cx="17.5" cy="5.5" r="1.5" fill="currentColor" stroke="none" />
            </svg>
        </span>
        <span v-if="!compact" class="font-display text-lg font-bold tracking-tight text-ink">
            KONEKSA
        </span>
    </span>
</template>
