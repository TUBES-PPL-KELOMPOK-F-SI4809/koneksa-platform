<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center gap-2 rounded-full border border-hairline bg-card px-5 py-2.5 text-sm font-medium text-ink transition-all outline-none hover:border-primary hover:text-brand-ink focus-visible:ring-[3px] focus-visible:ring-primary/30 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-55"
    >
        <slot />
    </button>
</template>
