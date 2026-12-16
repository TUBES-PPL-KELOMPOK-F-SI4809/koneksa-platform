<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const dark = ref(false);
let observer = null;

function sync() {
    dark.value = document.documentElement.classList.contains('dark');
}

function toggle() {
    const next = !dark.value;
    document.documentElement.classList.toggle('dark', next);
    try {
        localStorage.setItem('koneksa-theme', next ? 'dark' : 'light');
    } catch {
        /* Abaikan bila storage diblokir. */
    }
}

onMounted(() => {
    sync();
    observer = new MutationObserver(sync);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
});

onUnmounted(() => {
    observer?.disconnect();
});
</script>

<template>
    <button
        type="button"
        :aria-label="dark ? 'Gunakan tema terang' : 'Gunakan tema gelap'"
        class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted transition hover:bg-lightprimary hover:text-brand-ink focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-primary/30"
        @click="toggle"
    >
        <svg v-if="dark" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
        </svg>
        <svg v-else viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
        </svg>
    </button>
</template>
