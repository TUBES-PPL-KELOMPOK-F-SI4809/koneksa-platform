<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

defineProps({
    active: { type: String, default: '' },
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
});

const mobileOpen = ref(false);

const page = usePage();
const onLanding = computed(() => page.url === '/' || page.url.startsWith('/?'));
const anchor = (hash) => (onLanding.value ? hash : `/${hash}`);

const links = computed(() => [
    { href: anchor('#alur'), label: 'Cara kerja' },
    { href: anchor('#peran'), label: 'Untuk siapa' },
    { href: route('businesses.index'), label: 'Direktori UMKM', routeLink: true, key: 'businesses' },
    { href: route('programs.index'), label: 'Program Pemda', routeLink: true, key: 'programs' },
    { href: anchor('#tanya'), label: 'Tanya jawab' },
]);
</script>

<template>
    <header class="public-surface sticky top-0 z-40 px-3 pt-3 sm:px-6">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-4 rounded-2xl border border-hairline bg-card/90 px-3 backdrop-blur-md sm:px-5">
            <Link href="/" aria-label="KONEKSA beranda" class="rounded-lg">
                <KoneksaLogo />
            </Link>

            <nav aria-label="Navigasi publik" class="hidden items-center gap-1 lg:flex">
                <template v-for="item in links" :key="item.label">
                    <Link
                        v-if="item.routeLink"
                        :href="item.href"
                        :class="['rounded-full px-3.5 py-2 text-[15px] font-medium transition hover:bg-muted hover:text-ink', item.key && item.key === active ? 'bg-muted font-semibold text-ink' : 'text-ink-muted']"
                    >
                        {{ item.label }}
                    </Link>
                    <a
                        v-else
                        :href="item.href"
                        :class="['rounded-full px-3.5 py-2 text-[15px] font-medium transition hover:bg-muted hover:text-ink', item.key && item.key === active ? 'bg-muted font-semibold text-ink' : 'text-ink-muted']"
                    >
                        {{ item.label }}
                    </a>
                </template>
            </nav>

            <div class="ml-auto flex items-center gap-2">
                <ThemeToggle />

                <template v-if="$page.props.auth?.user">
                    <Link
                        :href="route('dashboard')"
                        class="hidden h-10 items-center gap-2 rounded-full bg-ink px-5 text-sm font-medium text-canvas transition hover:bg-ink/85 sm:inline-flex"
                    >
                        Dashboard
                    </Link>
                </template>
                <template v-else>
                    <Link
                        v-if="canLogin"
                        :href="route('login')"
                        class="hidden h-10 items-center rounded-full px-4 text-sm font-medium text-ink-muted transition hover:bg-muted hover:text-ink sm:inline-flex"
                    >
                        Masuk
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="hidden h-10 items-center rounded-full bg-ink px-5 text-sm font-medium text-canvas transition hover:bg-ink/85 sm:inline-flex"
                    >
                        Daftar gratis
                    </Link>
                </template>

                <button
                    type="button"
                    class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted hover:bg-muted hover:text-ink lg:hidden"
                    aria-label="Buka menu"
                    @click="mobileOpen = true"
                >
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <div v-if="mobileOpen" class="fixed inset-0 z-50 lg:hidden">
            <div class="fixed inset-0 bg-[#0b1220]/45" @click="mobileOpen = false" />
            <div class="public-surface fixed inset-y-0 right-0 flex w-72 max-w-[85vw] flex-col gap-2 bg-card p-5 shadow-raised">
                <div class="mb-3 flex items-center justify-between">
                    <KoneksaLogo />
                    <button type="button" class="rounded-full p-1.5 text-ink-muted hover:bg-muted" @click="mobileOpen = false">✕</button>
                </div>
                <template v-for="item in links" :key="item.label">
                    <Link
                        v-if="item.routeLink"
                        :href="item.href"
                        class="rounded-full px-4 py-2.5 text-base font-medium text-ink-muted hover:bg-muted hover:text-ink"
                        @click="mobileOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                    <a
                        v-else
                        :href="item.href"
                        class="rounded-full px-4 py-2.5 text-base font-medium text-ink-muted hover:bg-muted hover:text-ink"
                        @click="mobileOpen = false"
                    >
                        {{ item.label }}
                    </a>
                </template>
                <div class="mt-auto flex flex-col gap-2 pt-6">
                    <Link v-if="$page.props.auth?.user" :href="route('dashboard')" class="inline-flex h-11 items-center justify-center rounded-full bg-ink text-sm font-medium text-canvas">
                        Buka Dashboard
                    </Link>
                    <template v-else>
                        <Link v-if="canRegister" :href="route('register')" class="inline-flex h-11 items-center justify-center rounded-full bg-ink text-sm font-medium text-canvas">
                            Daftar gratis
                        </Link>
                        <Link v-if="canLogin" :href="route('login')" class="inline-flex h-11 items-center justify-center rounded-full border border-hairline text-sm font-medium text-ink">
                            Masuk
                        </Link>
                    </template>
                </div>
            </div>
        </div>
    </header>
</template>
