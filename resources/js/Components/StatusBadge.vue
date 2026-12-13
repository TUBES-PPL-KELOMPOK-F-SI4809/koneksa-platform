<script setup>
import { computed } from 'vue';

const props = defineProps({
    tone: {
        type: String,
        default: 'neutral',
    },
    size: {
        type: String,
        default: 'md',
    },
    dot: {
        type: Boolean,
        default: true,
    },
});

const toneClasses = {
    primary: 'bg-lightprimary text-brand-ink',
    secondary: 'bg-lightsecondary text-secondary-ink',
    success: 'bg-lightsuccess text-success-emphasis',
    warning: 'bg-lightwarning text-warning-emphasis',
    danger: 'bg-lighterror text-error-emphasis',
    error: 'bg-lighterror text-error-emphasis',
    info: 'bg-lightinfo text-info-emphasis',
    neutral: 'bg-muted text-ink-muted',
};

const dotClasses = {
    primary: 'bg-primary',
    secondary: 'bg-secondary',
    success: 'bg-success',
    warning: 'bg-warning',
    danger: 'bg-error',
    error: 'bg-error',
    info: 'bg-info',
    neutral: 'bg-ink-subtle',
};

const badgeTone = computed(() => toneClasses[props.tone] ?? toneClasses.neutral);
const dotTone = computed(() => dotClasses[props.tone] ?? dotClasses.neutral);
const sizeClass = computed(() =>
    props.size === 'sm' ? 'h-5 px-2 text-[11px]' : 'h-6 px-2.5 text-xs',
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full font-semibold whitespace-nowrap"
        :class="[badgeTone, sizeClass]"
    >
        <span
            v-if="dot"
            class="size-1.5 rounded-full"
            :class="dotTone"
            aria-hidden="true"
        />
        <slot />
    </span>
</template>
