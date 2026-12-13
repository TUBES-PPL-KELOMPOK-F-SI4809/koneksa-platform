<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    delta: {
        type: String,
        default: '',
    },
    badge: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'primary',
    },
    href: {
        type: String,
        default: '',
    },
});

const toneMap = {
    primary: {
        surface: 'bg-lightprimary',
        iconBg: 'bg-primary',
        pill: 'bg-card/80 text-brand-ink',
        iconPath: 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z',
    },
    secondary: {
        surface: 'bg-lightsecondary',
        iconBg: 'bg-secondary',
        pill: 'bg-card/80 text-secondary-ink',
        iconPath: 'M13.5 16.875h3.375m0 0h3.375m-3.375 0V13.5m0 3.375v3.375M6 10.5h2.25a2.25 2.25 0 0 0 2.25-2.25V6a2.25 2.25 0 0 0-2.25-2.25H6A2.25 2.25 0 0 0 3.75 6v2.25A2.25 2.25 0 0 0 6 10.5Zm0 9.75h2.25A2.25 2.25 0 0 0 10.5 18v-2.25a2.25 2.25 0 0 0-2.25-2.25H6a2.25 2.25 0 0 0-2.25 2.25V18A2.25 2.25 0 0 0 6 20.25Zm9.75-9.75H18a2.25 2.25 0 0 0 2.25-2.25V6A2.25 2.25 0 0 0 18 3.75h-2.25A2.25 2.25 0 0 0 13.5 6v2.25a2.25 2.25 0 0 0 2.25 2.25Z',
    },
    success: {
        surface: 'bg-lightsuccess',
        iconBg: 'bg-success',
        pill: 'bg-card/80 text-success-emphasis',
        iconPath: 'M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941',
    },
    warning: {
        surface: 'bg-lightwarning',
        iconBg: 'bg-warning',
        pill: 'bg-card/80 text-warning-emphasis',
        iconPath: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
    },
    danger: {
        surface: 'bg-lighterror',
        iconBg: 'bg-error',
        pill: 'bg-card/80 text-error-emphasis',
        iconPath: 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
    },
    error: {
        surface: 'bg-lighterror',
        iconBg: 'bg-error',
        pill: 'bg-card/80 text-error-emphasis',
        iconPath: 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
    },
    info: {
        surface: 'bg-lightinfo',
        iconBg: 'bg-info',
        pill: 'bg-card/80 text-info-emphasis',
        iconPath: 'M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0',
    },
};

// Lencana hanya ditampilkan bila memuat angka (informasi tambahan), bukan label generik.
const showBadge = computed(() => /\d/.test(props.badge));

const cfg = computed(() => toneMap[props.tone] ?? toneMap.primary);
</script>

<template>
    <component
        :is="href ? Link : 'article'"
        :href="href || undefined"
        class="group relative block h-full overflow-hidden rounded-xl p-4 transition-all duration-200"
        :class="[cfg.surface, href ? 'hover:-translate-y-0.5 hover:shadow-raised' : '']"
    >
        <div class="relative flex items-center gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-full text-white shadow-sm transition-transform duration-200 group-hover:scale-105"
                :class="cfg.iconBg"
                aria-hidden="true"
            >
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" :d="cfg.iconPath" />
                </svg>
            </span>

            <div class="min-w-0 flex-1">
                <p class="text-2xl font-bold leading-tight tracking-tight text-ink tabular-nums">
                    {{ value }}
                </p>
                <p class="truncate text-sm font-medium text-ink-muted" :title="label">
                    {{ label }}
                </p>
            </div>
        </div>

        <p v-if="delta || showBadge" class="relative mt-2 flex flex-wrap items-center gap-x-2 text-xs text-ink-subtle">
            <span v-if="delta">{{ delta }}</span>
            <span v-if="showBadge" class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="cfg.pill">{{ badge }}</span>
        </p>
    </component>
</template>
