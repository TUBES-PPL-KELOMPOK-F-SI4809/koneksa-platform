<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import EmptyState from '@/Components/EmptyState.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const props = defineProps({
    businesses: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    filters: {
        type: Object,
        default: () => ({ search: '', category_id: null, need: '' }),
    },
    total_count: { type: Number, default: 0 },
});

const searchQuery = ref(props.filters.search || '');
const selectedCategoryId = ref(props.filters.category_id || null);
const selectedNeed = ref(props.filters.need || '');
const filtering = ref(false);
const filterError = ref('');
let debounceTimer = null;

watch(() => props.filters, (filters) => {
    searchQuery.value = filters.search || '';
    selectedCategoryId.value = filters.category_id || null;
    selectedNeed.value = filters.need || '';
});

onUnmounted(() => clearTimeout(debounceTimer));

function applyFilter() {
    clearTimeout(debounceTimer);
    router.get(
        route('businesses.index'),
        {
            search: searchQuery.value || undefined,
            category_id: selectedCategoryId.value || undefined,
            need: selectedNeed.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                filtering.value = true;
                filterError.value = '';
            },
            onFinish: () => {
                filtering.value = false;
            },
            onError: (errors) => {
                filterError.value = Object.values(errors)[0] || 'Gagal memuat direktori.';
            },
        },
    );
}

function handleSearchInput() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilter, 350);
}

function selectCategory(categoryId) {
    selectedCategoryId.value = selectedCategoryId.value === categoryId ? null : categoryId;
    applyFilter();
}

function resetFilters() {
    searchQuery.value = '';
    selectedCategoryId.value = null;
    selectedNeed.value = '';
    applyFilter();
}

const hasActiveFilters = computed(() =>
    Boolean(searchQuery.value || selectedCategoryId.value || selectedNeed.value),
);

function detailUrl(id) {
    return typeof route === 'function' ? route('public.businesses.show', id) : `/businesses/${id}`;
}

function initials(name) {
    return (name || 'U')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase();
}
</script>

<template>
    <div class="public-surface min-h-dvh bg-canvas font-sans text-ink antialiased">
        <Head title="Direktori Publik UMKM" />
        <EvaluatorHeaderBar />

        <header class="sticky top-0 z-40 px-3 pt-3 sm:px-6">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 rounded-2xl border border-hairline bg-card/90 px-4 backdrop-blur-md">
                <div class="flex items-center gap-5">
                    <Link href="/" class="rounded-lg">
                        <KoneksaLogo />
                    </Link>
                    <nav class="hidden items-center gap-2 text-sm font-medium text-ink-muted md:flex">
                        <Link href="/" class="rounded-full px-3 py-1.5 hover:bg-muted hover:text-ink">Beranda</Link>
                        <span class="rounded-full bg-muted px-3 py-1.5 font-semibold text-ink">Direktori UMKM</span>
                        <Link :href="route('programs.index')" class="rounded-full px-3 py-1.5 hover:bg-muted hover:text-ink">Program Pemda</Link>
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    <ThemeToggle />
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="inline-flex h-10 items-center rounded-full bg-ink px-4 text-sm font-medium text-canvas hover:bg-ink/85"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link :href="route('login')" class="hidden h-10 items-center rounded-full px-4 text-sm font-medium text-ink-muted hover:bg-muted sm:inline-flex">
                            Masuk
                        </Link>
                        <Link :href="route('register')" class="inline-flex h-10 items-center rounded-full bg-ink px-4 text-sm font-medium text-canvas hover:bg-ink/85">
                            Daftar
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <div class="mb-6">
                <span class="inline-flex items-center gap-2 rounded-full bg-lightprimary px-3 py-1 text-xs font-semibold text-brand-ink">
                    Direktori Usaha Terkurasi · {{ total_count }} UMKM
                </span>
                <h1 class="font-landing-heading mt-3 text-3xl font-bold tracking-tight text-ink">
                    Temukan Pelaku UMKM &amp; Peluang Kolaborasi
                </h1>
                <p class="mt-1.5 max-w-2xl text-sm text-ink-muted">
                    Jelajahi profil publik UMKM berdasarkan kategori dan kebutuhan kerja sama. Data transaksi privat tidak pernah ditampilkan di sini.
                </p>
            </div>

            <!-- Filters -->
            <section class="mb-6 rounded-2xl border border-hairline bg-card p-4 shadow-card sm:p-5">
                <div class="grid gap-3 md:grid-cols-[1.5fr_1fr_auto]">
                    <div class="relative">
                        <label for="directory-search" class="sr-only">Cari nama UMKM</label>
                        <input
                            id="directory-search"
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari nama usaha, produk, atau wilayah..."
                            class="h-11 w-full rounded-lg border border-input bg-card px-4 text-sm text-ink outline-none placeholder:text-ink-subtle focus:border-primary focus:ring-[3px] focus:ring-primary/15"
                            @input="handleSearchInput"
                            @keydown.enter="applyFilter"
                        />
                    </div>
                    <div>
                        <label for="directory-need" class="sr-only">Filter kebutuhan kerja sama</label>
                        <input
                            id="directory-need"
                            v-model="selectedNeed"
                            type="text"
                            placeholder="Filter kebutuhan (misal: distribusi, kemasan)..."
                            class="h-11 w-full rounded-lg border border-input bg-card px-4 text-sm text-ink outline-none placeholder:text-ink-subtle focus:border-primary focus:ring-[3px] focus:ring-primary/15"
                            @input="handleSearchInput"
                            @keydown.enter="applyFilter"
                        />
                    </div>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex h-11 items-center justify-center rounded-full border border-hairline px-4 text-sm font-medium text-ink-muted hover:border-primary hover:text-brand-ink"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>

                <div v-if="categories.length" class="mt-4 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                        :class="!selectedCategoryId ? 'bg-primary text-primary-foreground' : 'bg-muted text-ink-muted hover:text-ink'"
                        @click="selectCategory(null)"
                    >
                        Semua kategori
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                        :class="selectedCategoryId === cat.id ? 'bg-primary text-primary-foreground' : 'bg-muted text-ink-muted hover:text-ink'"
                        @click="selectCategory(cat.id)"
                    >
                        {{ cat.name }}
                    </button>
                </div>

                <p v-if="filterError" role="alert" class="mt-3 text-xs font-medium text-error-emphasis">
                    {{ filterError }}
                </p>
            </section>

            <!-- Grid -->
            <div v-if="businesses.data?.length" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" :class="filtering ? 'opacity-60' : ''">
                <article
                    v-for="b in businesses.data"
                    :key="b.id"
                    class="group relative flex flex-col overflow-hidden rounded-2xl border border-hairline bg-card shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-raised"
                >
                    <div class="relative aspect-[16/9] overflow-hidden bg-muted">
                        <img
                            v-if="b.logo_path"
                            :src="b.logo_path"
                            :alt="b.name"
                            loading="lazy"
                            class="size-full object-cover transition-transform duration-500 group-hover:scale-105"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center bg-gradient-to-br from-lightprimary to-lightinfo text-5xl font-bold text-brand-ink/40"
                        >
                            {{ initials(b.name) }}
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-bold text-ink group-hover:text-brand-ink">
                                    <Link :href="detailUrl(b.id)" class="after:absolute after:inset-0">
                                        {{ b.name }}
                                    </Link>
                                </h2>
                                <p class="mt-0.5 text-xs text-ink-muted">
                                    {{ b.district || 'Daerah' }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-ink-muted">
                                {{ b.category_name || 'Umum' }}
                            </span>
                        </div>

                        <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-ink-muted">
                            {{ b.description || 'Profil pelaku UMKM terpublikasi di KONEKSA.' }}
                        </p>

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-4 text-xs">
                            <div class="flex flex-wrap gap-1.5">
                                <StatusBadge v-if="b.is_verified" tone="success" size="sm">Terverifikasi</StatusBadge>
                                <span v-if="b.business_needs" class="rounded-full bg-lightprimary px-2.5 py-0.5 font-semibold text-brand-ink">
                                    Butuh kolaborasi
                                </span>
                            </div>
                            <span v-if="b.active_products_count !== undefined" class="text-ink-subtle">
                                {{ b.active_products_count }} produk
                            </span>
                        </div>
                    </div>
                </article>
            </div>

            <EmptyState
                v-else
                title="Belum ada UMKM ditemukan"
                description="Coba ubah kata kunci pencarian atau pilih kategori lain."
            >
                <template #action>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex h-10 items-center rounded-full bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-emphasis"
                        @click="resetFilters"
                    >
                        Reset filter
                    </button>
                </template>
            </EmptyState>

            <!-- Pagination -->
            <nav v-if="businesses.links?.length > 3" aria-label="Navigasi halaman" class="mt-8 flex flex-wrap justify-center gap-1.5">
                <template v-for="(link, idx) in businesses.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="inline-flex h-9 min-w-9 items-center justify-center rounded-full px-3 text-xs font-semibold transition"
                        :class="link.active ? 'bg-primary text-primary-foreground' : 'border border-hairline bg-card text-ink-muted hover:text-ink'"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="inline-flex h-9 min-w-9 items-center justify-center rounded-full px-3 text-xs text-ink-subtle"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </main>
    </div>
</template>
