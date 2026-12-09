<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, useSlots } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
    SidebarRail,
    SidebarTrigger,
} from '@/Components/ui/sidebar';

defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    guideTitle: {
        type: String,
        default: 'Panduan kelola program',
    },
    guideDescription: {
        type: String,
        default: 'Tiga langkah untuk membuat, mempublikasikan, dan mengatur pendaftaran program Pemda.',
    },
    guideSteps: {
        type: Array,
        default: () => [
            {
                title: '1. Buat program atau event',
                description: 'Isi judul, kategori, sasaran peserta, persyaratan, jadwal pendaftaran, dan kuota.',
            },
            {
                title: '2. Publikasikan & buka pendaftaran',
                description: 'Ubah status dari Draft menjadi Dipublikasikan agar program tampil dan pendaftaran dibuka.',
            },
            {
                title: '3. Pantau & tutup pendaftaran',
                description: 'Perbarui rincian atau tutup pendaftaran sewaktu-waktu sesuai kapasitas kegiatan.',
            },
        ],
    },
});

const page = usePage();
const slots = useSlots();
const menuQuery = ref('');
const menuSearch = ref(null);
const showGuide = ref(false);
const guideHeading = ref(null);
const guideTrigger = ref(null);

const initials = computed(() =>
    page.props.auth.user.name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase(),
);

const navigation = [
    {
        label: 'Dashboard',
        name: 'dashboard',
        match: 'dashboard',
        icon: 'M3.75 3.75h6v6h-6zm10.5 0h6v6h-6zm-10.5 10.5h6v6h-6zm10.5 0h6v6h-6z',
    },
    {
        label: 'Program & Event',
        name: 'pemda.programs.index',
        match: 'pemda.programs.*',
        icon: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
    },
    {
        label: 'Kesepakatan kemitraan',
        name: 'collaborations.index',
        match: 'collaborations.*',
        icon: 'M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z',
    },
    {
        label: 'Status & progres kemitraan',
        name: 'partnerships.index',
        match: 'partnerships.*',
        icon: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    },
    {
        label: 'Rekap hasil kemitraan',
        name: 'pemda.partnership-results.index',
        match: 'pemda.partnership-results.*',
        icon: 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
    },
    {
        label: 'Fasilitasi & Mediasi',
        name: 'pemda.mediation.index',
        match: 'pemda.mediation.*',
        icon: 'M12 3v18m9-9H3m16.5-6.75-15 13.5',
    },
    {
        label: 'Profil akun',
        name: 'profile.edit',
        match: 'profile.*',
        icon: 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20a7.5 7.5 0 0 1 15 0',
    },
];

const filteredNavigation = computed(() =>
    navigation.filter((item) =>
        item.label.toLocaleLowerCase('id-ID').includes(menuQuery.value.trim().toLocaleLowerCase('id-ID')),
    ),
);

function focusMenuSearch(event) {
    if (
        !slots.search &&
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target?.matches('input, textarea, select, [contenteditable="true"]') &&
        menuSearch.value?.offsetParent
    ) {
        event.preventDefault();
        menuSearch.value.focus();
    }
}

onMounted(() => document.addEventListener('keydown', focusMenuSearch));
onUnmounted(() => document.removeEventListener('keydown', focusMenuSearch));

async function toggleGuide(setOpenMobile) {
    if (setOpenMobile) {
        setOpenMobile(false);
        await nextTick();
    }
    showGuide.value = !showGuide.value;
    await nextTick();
    if (showGuide.value) {
        guideHeading.value?.focus();
    } else {
        guideTrigger.value?.focus();
    }
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-canvas font-sans text-ink">
        <a
            href="#main-content"
            class="sr-only z-50 rounded-xl bg-white p-3 text-primary-700 focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:ring-2 focus:ring-primary-500"
        >
            Lewati ke konten utama
        </a>
        <EvaluatorHeaderBar />
        <SidebarProvider v-slot="{ state, isMobile, setOpenMobile }">
            <Sidebar collapsible="icon">
                <SidebarHeader>
                    <Link
                        :href="route('dashboard')"
                        aria-label="Koneksa — Dashboard"
                        class="flex min-h-11 items-center rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        :class="state === 'collapsed' && !isMobile ? 'justify-center' : 'px-1'"
                    >
                        <KoneksaLogo size="sm" :show-wordmark="state !== 'collapsed' || isMobile" />
                    </Link>
                </SidebarHeader>

                <SidebarContent>
                    <label v-if="!slots.search && (state !== 'collapsed' || isMobile)" class="mx-2 mb-1 block sm:hidden">
                        <span class="sr-only">Cari menu Pemda</span>
                        <input
                            v-model="menuQuery"
                            type="search"
                            placeholder="Cari menu…"
                            class="h-11 w-full rounded-full border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:ring-primary-500"
                        />
                    </label>

                    <SidebarGroup>
                        <SidebarGroupLabel>Ruang Pemda</SidebarGroupLabel>
                        <SidebarGroupContent>
                            <nav aria-label="Menu Pemerintah Daerah">
                                <SidebarMenu>
                                    <SidebarMenuItem v-for="item in filteredNavigation" :key="item.name">
                                        <SidebarMenuButton
                                            :href="route(item.name)"
                                            :is-active="route().current(item.match)"
                                            :tooltip="item.label"
                                            @click="setOpenMobile(false)"
                                        >
                                            <svg
                                                class="h-5 w-5 shrink-0"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.75"
                                                aria-hidden="true"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                                            </svg>
                                            <span v-if="state !== 'collapsed' || isMobile" class="truncate">
                                                {{ item.label }}
                                            </span>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                    <li
                                        v-if="!filteredNavigation.length && (state !== 'collapsed' || isMobile)"
                                        role="status"
                                        class="p-3 text-sm text-ink-muted"
                                    >
                                        Menu tidak ditemukan.
                                    </li>
                                </SidebarMenu>
                            </nav>
                        </SidebarGroupContent>
                    </SidebarGroup>

                    <SidebarGroup class="mt-auto">
                        <SidebarGroupLabel>Bantuan</SidebarGroupLabel>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                <SidebarMenuItem>
                                    <SidebarMenuButton
                                        :tooltip="guideTitle"
                                        :aria-expanded="showGuide"
                                        aria-controls="quick-guide"
                                        @click="toggleGuide(setOpenMobile)"
                                    >
                                        <svg
                                            class="h-5 w-5 shrink-0"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.75"
                                            aria-hidden="true"
                                        >
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" d="M9.5 9a2.5 2.5 0 1 1 4 2c-1 .5-1.5 1-1.5 2M12 16h.01" />
                                        </svg>
                                        <span v-if="state !== 'collapsed' || isMobile">{{ guideTitle }}</span>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                </SidebarContent>

                <SidebarFooter>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        aria-label="Keluar dari akun"
                        class="flex min-h-11 w-full items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-danger-dark hover:bg-danger-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        :class="state === 'collapsed' && !isMobile ? 'justify-center px-0' : ''"
                    >
                        <svg
                            class="h-5 w-5 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4H4v16h5m6-12 4 4-4 4m-6-4h10" />
                        </svg>
                        <span v-if="state !== 'collapsed' || isMobile">Keluar</span>
                    </Link>
                </SidebarFooter>
                <SidebarRail />
            </Sidebar>

            <SidebarInset>
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline bg-white px-4 py-3 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <SidebarTrigger />
                        <span class="text-sm font-semibold text-ink-secondary sm:hidden">Portal Pemda</span>
                        <div class="hidden sm:block">
                            <slot name="search">
                                <label class="relative block">
                                    <span class="sr-only">Cari menu Pemda</span>
                                    <input
                                        ref="menuSearch"
                                        v-model="menuQuery"
                                        type="search"
                                        placeholder="Cari menu cepat…"
                                        class="h-11 w-56 rounded-full border-hairline bg-canvas pl-4 pr-10 text-sm placeholder:text-ink-muted focus:border-primary-500 focus:ring-primary-500"
                                    />
                                    <kbd
                                        class="pointer-events-none absolute right-4 top-3 font-mono text-sm text-ink-muted"
                                        aria-hidden="true"
                                    >
                                        /
                                    </kbd>
                                </label>
                            </slot>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            ref="guideTrigger"
                            type="button"
                            class="flex h-11 items-center gap-2 rounded-full border border-hairline bg-canvas px-3 text-sm font-medium text-ink-secondary hover:bg-primary-50 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            :aria-expanded="showGuide"
                            aria-controls="quick-guide"
                            :aria-label="`Tampilkan ${guideTitle.toLocaleLowerCase('id-ID')}`"
                            @click="toggleGuide()"
                        >
                            <span
                                aria-hidden="true"
                                class="flex h-5 w-5 items-center justify-center rounded-full border border-current font-semibold"
                            >
                                ?
                            </span>
                            <span class="hidden lg:inline">Panduan</span>
                        </button>

                        <Link
                            :href="route('profile.edit')"
                            :aria-label="`Profil akun ${page.props.auth.user.name}`"
                            class="flex min-h-11 items-center gap-2 rounded-full border border-hairline bg-canvas py-1 pl-1 pr-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 sm:pr-3"
                        >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-success-dark text-xs font-semibold text-white"
                                aria-hidden="true"
                            >
                                {{ initials }}
                            </span>
                            <span class="hidden min-w-0 sm:block">
                                <span class="block max-w-36 truncate text-xs font-semibold">{{ page.props.auth.user.name }}</span>
                                <span class="block text-left text-xs text-success-dark">Pemerintah Daerah</span>
                            </span>
                        </Link>
                    </div>
                </header>

                <main id="main-content" class="flex-1 p-4 sm:p-6 lg:p-8" tabindex="-1">
                    <div class="mx-auto max-w-6xl">
                        <section
                            v-if="showGuide"
                            id="quick-guide"
                            aria-labelledby="guide-heading"
                            class="mb-6 rounded-2xl border border-success/25 bg-success-light p-5"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2
                                        id="guide-heading"
                                        ref="guideHeading"
                                        tabindex="-1"
                                        class="rounded text-base font-semibold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    >
                                        Panduan langkah awal
                                    </h2>
                                    <p class="mt-1 text-sm text-success-dark">{{ guideDescription }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="min-h-11 rounded-xl px-3 text-sm font-semibold text-success-dark hover:bg-white/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    @click="toggleGuide()"
                                >
                                    Tutup
                                </button>
                            </div>
                            <ol class="mt-4 grid gap-3 sm:grid-cols-3">
                                <li
                                    v-for="step in guideSteps"
                                    :key="step.title"
                                    class="rounded-xl border border-success/20 bg-white p-4"
                                >
                                    <h3 class="text-sm font-semibold text-ink">{{ step.title }}</h3>
                                    <p class="mt-1 text-sm text-ink-secondary">{{ step.description }}</p>
                                </li>
                            </ol>
                        </section>

                        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-success-dark">
                                    Pemerintah Daerah
                                </p>
                                <h1 class="text-2xl font-bold tracking-tight">{{ title }}</h1>
                                <p v-if="subtitle" class="mt-2 max-w-2xl text-sm leading-relaxed text-ink-secondary">
                                    {{ subtitle }}
                                </p>
                            </div>
                            <slot name="header-actions" />
                        </div>

                        <slot />
                    </div>
                </main>
            </SidebarInset>
        </SidebarProvider>
    </div>
</template>
