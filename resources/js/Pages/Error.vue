<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const props = defineProps({
    status: { type: Number, required: true },
    message: { type: String, default: '' },
});

const titles = {
    403: 'Akses ditolak',
    404: 'Halaman tidak ditemukan',
    405: 'Aksi tidak diizinkan',
    419: 'Sesi berakhir',
    429: 'Terlalu banyak permintaan',
    500: 'Terjadi kesalahan',
    503: 'Sedang pemeliharaan',
};

const defaults = {
    403: 'Role Anda tidak memiliki izin untuk mengakses halaman ini.',
    404: 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.',
    405: 'Halaman ini tidak dapat dibuka dengan cara tersebut. Kembali lalu gunakan tombol di aplikasi.',
    419: 'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.',
    429: 'Anda terlalu sering mencoba. Tunggu sebentar lalu coba lagi.',
    500: 'Terjadi gangguan di sisi kami. Silakan coba lagi beberapa saat lagi.',
    503: 'Layanan sedang dipelihara. Silakan kembali beberapa saat lagi.',
};

const title = computed(() => titles[props.status] ?? 'Terjadi kesalahan');
const description = computed(() => {
    const text = props.message.replace(/^Akses ditolak:\s*/i, '');

    return text ? text.charAt(0).toUpperCase() + text.slice(1) : defaults[props.status] || defaults[500];
});
const homeHref = computed(() => (usePage().props.auth?.user ? route('dashboard') : '/'));
const homeLabel = computed(() => (usePage().props.auth?.user ? 'Ke Dashboard' : 'Ke Beranda'));
const goBack = () => (window.history.length > 1 ? window.history.back() : (window.location.href = homeHref.value));
</script>

<template>
    <Head :title="`${status} · ${title}`" />

    <div class="flex min-h-dvh flex-col bg-canvas text-ink">
        <header class="flex items-center justify-between px-4 py-4 sm:px-8">
            <Link href="/" aria-label="KONEKSA beranda">
                <KoneksaLogo />
            </Link>
            <ThemeToggle />
        </header>

        <main class="flex flex-1 items-center justify-center px-4 pb-16">
            <div class="w-full max-w-md rounded-2xl border border-hairline bg-card p-8 text-center shadow-card">
                <p class="font-mono text-5xl font-bold text-brand-ink tabular-nums">{{ status }}</p>
                <h1 class="mt-3 text-xl font-bold text-ink">{{ title }}</h1>
                <p class="mt-2 text-sm text-ink-muted">{{ description }}</p>

                <div class="mt-6 flex flex-col-reverse justify-center gap-3 sm:flex-row">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center justify-center rounded-full border border-hairline px-5 text-sm font-semibold text-ink transition hover:bg-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        @click="goBack"
                    >
                        Kembali
                    </button>
                    <a
                        :href="homeHref"
                        class="inline-flex h-11 items-center justify-center rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground transition hover:bg-primary-emphasis focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        {{ homeLabel }}
                    </a>
                </div>
            </div>
        </main>
    </div>
</template>
