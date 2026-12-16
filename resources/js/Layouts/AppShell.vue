<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import Modal from '@/Components/Modal.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const props = defineProps({
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    roleLabel: {
        type: String,
        default: 'Pengguna',
    },
    groups: {
        type: Array,
        required: true,
    },
    guideTitle: {
        type: String,
        default: '',
    },
    guideDescription: {
        type: String,
        default: '',
    },
    guideSteps: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const evaluatorEnabled = computed(() => Boolean(page.props.evaluator?.enabled));
const collapsed = ref(false);
const mobileOpen = ref(false);
const showGuide = ref(false);

// Pesan flash global dari server (kunci `success` / `error`); halaman yang punya banner sendiri memakai prop `status`.
const flashMessage = computed(() => {
    const flash = page.props.flash ?? {};

    return flash.error ? { type: 'error', text: flash.error } : flash.success ? { type: 'success', text: flash.success } : null;
});
const flashVisible = ref(false);
let flashTimer = null;
watch(
    flashMessage,
    (message) => {
        clearTimeout(flashTimer);
        flashVisible.value = Boolean(message);
        if (message) flashTimer = setTimeout(() => (flashVisible.value = false), 7000);
    },
    { immediate: true },
);
onBeforeUnmount(() => clearTimeout(flashTimer));

const user = computed(() => page.props.auth?.user ?? { name: 'Pengguna', email: '', role: 'umkm' });
const initials = computed(() =>
    (user.value?.name ?? 'K')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p[0])
        .join('')
        .toUpperCase() || 'K',
);

const mobileItems = computed(() =>
    props.groups.flatMap((g) => g.items).filter((i) => i.mobile).slice(0, 4),
);

function isActive(item) {
    if (item.active && typeof route === 'function') {
        try {
            return route().current(item.active);
        } catch {
            return false;
        }
    }
    return false;
}

function itemHref(item) {
    if (item.routeName && typeof route === 'function') {
        return route(item.routeName);
    }
    return item.href || '#';
}
</script>

<template>
    <div class="min-h-dvh bg-canvas text-ink">
        <EvaluatorHeaderBar />

        <div class="mx-auto flex min-h-dvh max-w-[1600px] gap-4 px-3 py-3 sm:px-4">
            <!-- Desktop Sidebar -->
            <aside
                class="sticky hidden shrink-0 flex-col rounded-xl border border-hairline bg-card shadow-card transition-all duration-200 lg:flex"
                :class="[
                    collapsed ? 'w-[76px]' : 'w-[256px]',
                    evaluatorEnabled ? 'top-14 h-[calc(100dvh-4.25rem)]' : 'top-4 h-[calc(100dvh-2rem)]',
                ]"
            >
                <div class="flex h-16 items-center justify-between border-b border-hairline px-4">
                    <Link :href="route('dashboard')" class="min-w-0">
                        <KoneksaLogo :compact="collapsed" />
                    </Link>
                    <button
                        type="button"
                        class="inline-flex size-8 items-center justify-center rounded-full text-ink-muted transition hover:bg-lightprimary hover:text-brand-ink"
                        :aria-label="collapsed ? 'Lebarkan menu' : 'Kecilkan menu'"
                        @click="collapsed = !collapsed"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            class="size-4 transition-transform"
                            :class="collapsed ? 'rotate-180' : ''"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="m11 17-5-5 5-5" />
                            <path d="m18 17-5-5 5-5" />
                        </svg>
                    </button>
                </div>

                <nav class="min-h-0 flex-1 space-y-5 overflow-y-auto px-3 py-4 scrollbar-none" aria-label="Navigasi utama">
                    <div v-for="group in groups" :key="group.title">
                        <p
                            v-if="!collapsed"
                            class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-ink-subtle uppercase"
                        >
                            {{ group.title }}
                        </p>
                        <ul class="space-y-1">
                            <li v-for="item in group.items" :key="item.label">
                                <Link
                                    :href="itemHref(item)"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                                    :class="[
                                        isActive(item)
                                            ? 'bg-lightprimary font-semibold text-brand-ink'
                                            : 'text-ink-muted hover:bg-muted hover:text-ink',
                                        collapsed ? 'justify-center px-0' : '',
                                    ]"
                                    :title="collapsed ? item.label : undefined"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        class="size-5 shrink-0"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path :d="item.icon" />
                                    </svg>
                                    <span v-if="!collapsed" class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                                    <span
                                        v-if="!collapsed && item.badge"
                                        class="rounded-full bg-primary px-2 py-0.5 text-[11px] font-semibold text-primary-foreground tabular-nums"
                                    >
                                        {{ item.badge }}
                                    </span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>

                <div class="border-t border-hairline p-3">
                    <div v-if="!collapsed" class="rounded-xl bg-muted/70 px-3 py-2.5">
                        <p class="text-[11px] font-semibold text-ink-subtle uppercase">{{ roleLabel }}</p>
                        <p class="truncate text-sm font-semibold text-ink">{{ user.name }}</p>
                    </div>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="mt-2 flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-lighterror hover:text-error-emphasis"
                        :class="collapsed ? 'justify-center px-0' : ''"
                    >
                        <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <path d="m16 17 5-5-5-5" />
                            <path d="M21 12H9" />
                        </svg>
                        <span v-if="!collapsed">Keluar</span>
                    </Link>
                </div>
            </aside>

            <!-- Main Column -->
            <div class="flex min-w-0 flex-1 flex-col pb-20 lg:pb-6">
                <header class="sticky top-3 z-30 mb-4 flex h-16 items-center justify-between gap-3 rounded-xl border border-hairline bg-card/90 px-4 shadow-card backdrop-blur-md">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted hover:bg-muted hover:text-ink lg:hidden"
                            aria-label="Buka menu navigasi"
                            @click="mobileOpen = true"
                        >
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            <slot name="header">
                                <div class="flex items-center gap-2">
                                    <h1 v-if="title" class="truncate text-base font-bold text-ink sm:text-lg">
                                        {{ title }}
                                    </h1>
                                    <span class="hidden shrink-0 whitespace-nowrap rounded-full bg-lightprimary px-2.5 py-0.5 text-[11px] font-semibold text-brand-ink xl:inline-flex">
                                        {{ roleLabel }}
                                    </span>
                                </div>
                                <p v-if="subtitle" class="hidden truncate text-xs text-ink-muted sm:block">
                                    {{ subtitle }}
                                </p>
                            </slot>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <div v-if="$slots['header-actions']" class="hidden items-center gap-2 sm:flex">
                            <slot name="header-actions" />
                        </div>

                        <button
                            v-if="guideSteps.length"
                            type="button"
                            class="hidden size-10 items-center justify-center rounded-full text-ink-muted transition hover:bg-muted hover:text-brand-ink sm:inline-flex"
                            aria-label="Buka panduan halaman"
                            title="Panduan halaman"
                            @click="showGuide = true"
                        >
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M9.6 9.4a2.5 2.5 0 1 1 3.6 2.2c-.8.4-1.2 1-1.2 1.8M12 17h.01" />
                            </svg>
                        </button>

                        <ThemeToggle />

                        <Dropdown align="right" width="56">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-full border border-hairline bg-canvas py-1 pr-3 pl-1 text-sm font-medium text-ink transition hover:border-primary"
                                >
                                    <span class="flex size-8 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">
                                        {{ initials }}
                                    </span>
                                    <span class="hidden max-w-[140px] truncate xl:inline">{{ user.name }}</span>
                                </button>
                            </template>
                            <template #content>
                                <div class="border-b border-hairline px-3 py-2">
                                    <p class="truncate text-sm font-semibold text-ink">{{ user.name }}</p>
                                    <p class="truncate text-xs text-ink-muted">{{ user.email }}</p>
                                </div>
                                <DropdownLink :href="route('profile.edit')">Profil Akun</DropdownLink>
                                <DropdownLink :href="route('landing')">Beranda Publik</DropdownLink>
                                <DropdownLink :href="route('logout')" method="post" as="button">
                                    Keluar
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </header>

                <div v-if="$slots['header-actions']" class="mb-4 flex flex-wrap items-center gap-2 sm:hidden">
                    <slot name="header-actions" />
                </div>

                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="translate-y-2 opacity-0"
                    leave-active-class="transition duration-150 ease-in"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="flashVisible && flashMessage"
                        :role="flashMessage.type === 'error' ? 'alert' : 'status'"
                        class="fixed inset-x-4 top-20 z-50 mx-auto flex max-w-md items-start gap-3 rounded-2xl border px-4 py-3 text-sm font-medium shadow-raised sm:inset-x-auto sm:right-6"
                        :class="
                            flashMessage.type === 'error'
                                ? 'border-error/30 bg-lighterror text-error-emphasis'
                                : 'border-success/30 bg-lightsuccess text-success-emphasis'
                        "
                    >
                        <span class="min-w-0 flex-1">{{ flashMessage.text }}</span>
                        <button type="button" class="shrink-0 text-xs font-semibold underline-offset-2 hover:underline" @click="flashVisible = false">
                            Tutup
                        </button>
                    </div>
                </Transition>

                <main class="min-w-0 flex-1">
                    <slot />
                </main>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div v-if="mobileOpen" class="fixed inset-0 z-50 lg:hidden">
            <div class="fixed inset-0 bg-[#0b1220]/50" @click="mobileOpen = false" />
            <div class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-card p-4 shadow-raised">
                <div class="flex items-center justify-between border-b border-hairline pb-3">
                    <KoneksaLogo />
                    <button
                        type="button"
                        class="rounded-full p-1.5 text-ink-muted hover:bg-muted"
                        aria-label="Tutup menu"
                        @click="mobileOpen = false"
                    >
                        ✕
                    </button>
                </div>
                <nav class="mt-4 flex-1 space-y-4 overflow-y-auto">
                    <div v-for="group in groups" :key="group.title">
                        <p class="mb-1.5 px-3 text-[11px] font-semibold tracking-wider text-ink-subtle uppercase">
                            {{ group.title }}
                        </p>
                        <ul class="space-y-1">
                            <li v-for="item in group.items" :key="item.label">
                                <Link
                                    :href="itemHref(item)"
                                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium"
                                    :class="isActive(item) ? 'bg-lightprimary font-semibold text-brand-ink' : 'text-ink-muted hover:bg-muted'"
                                    @click="mobileOpen = false"
                                >
                                    <span>{{ item.label }}</span>
                                    <span v-if="item.badge" class="rounded-full bg-primary px-2 py-0.5 text-[11px] font-semibold text-primary-foreground">
                                        {{ item.badge }}
                                    </span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </div>

        <!-- Mobile Bottom Nav -->
        <nav
            v-if="mobileItems.length"
            aria-label="Navigasi cepat"
            class="fixed inset-x-0 bottom-0 z-40 grid border-t border-hairline bg-card/95 backdrop-blur-md pb-safe lg:hidden"
            :style="{ gridTemplateColumns: `repeat(${mobileItems.length}, minmax(0, 1fr))` }"
        >
            <Link
                v-for="item in mobileItems"
                :key="item.label"
                :href="itemHref(item)"
                class="flex flex-col items-center justify-center gap-0.5 py-2 text-[11px] font-medium"
                :class="isActive(item) ? 'text-brand-ink' : 'text-ink-muted'"
            >
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path :d="item.icon" />
                </svg>
                <span class="truncate">{{ item.mobileLabel || item.label }}</span>
            </Link>
        </nav>

        <!-- Panduan Modal -->
        <Modal :show="showGuide" max-width="md" @close="showGuide = false">
            <div class="p-6">
                <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">{{ guideTitle || 'Panduan Halaman' }}</h2>
                        <p v-if="guideDescription" class="mt-1 text-sm text-ink-muted">{{ guideDescription }}</p>
                    </div>
                    <button type="button" class="rounded-full p-1 text-ink-muted hover:bg-muted" @click="showGuide = false">✕</button>
                </div>
                <ol class="mt-4 space-y-3">
                    <li v-for="step in guideSteps" :key="step.title" class="rounded-xl bg-canvas p-3.5">
                        <p class="text-sm font-semibold text-ink">{{ step.title }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ step.description }}</p>
                    </li>
                </ol>
            </div>
        </Modal>
    </div>
</template>
