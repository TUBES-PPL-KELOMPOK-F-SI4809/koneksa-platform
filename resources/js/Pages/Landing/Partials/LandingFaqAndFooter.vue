<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';

const openFaq = ref(0);

const faqs = [
    { q: 'Berapa biaya mendaftar di KONEKSA?', a: 'Gratis untuk UMKM dan Mitra Industri.' },
    { q: 'Bagaimana cara UMKM tampil di direktori publik?', a: 'Lengkapi profil usaha di menu Profil Usaha lalu aktifkan publikasi etalase.' },
    { q: 'Apakah data penjualan kasir terlihat oleh publik?', a: 'Tidak. Data transaksi kasir bersifat privat; hanya ringkasan non-finansial yang diizinkan pemilik UMKM yang dapat tampil.' },
    { q: 'Bagaimana jika kemitraan mengalami kendala?', a: 'UMKM atau Mitra dapat mengajukan fasilitasi & mediasi administratif langsung kepada Pemerintah Daerah.' },
];
</script>

<template>
    <div>
        <section id="tanya" class="mx-auto max-w-4xl scroll-mt-24 px-4 py-10 sm:px-6 sm:py-16">
            <div class="mb-8 text-center">
                <p class="font-landing-note text-xs uppercase text-ink-subtle">Tanya jawab</p>
                <h2 class="font-landing-heading mt-1 text-3xl font-bold text-ink">Pertanyaan umum</h2>
            </div>

            <div class="space-y-3">
                <div
                    v-for="(item, idx) in faqs"
                    :key="item.q"
                    class="rounded-2xl border border-hairline bg-card px-5 py-4 shadow-card"
                >
                    <button
                        type="button"
                        class="flex w-full items-center justify-between gap-4 text-left text-sm font-semibold text-ink sm:text-base"
                        @click="openFaq = openFaq === idx ? -1 : idx"
                    >
                        <span>{{ item.q }}</span>
                        <span class="text-ink-muted">{{ openFaq === idx ? '−' : '+' }}</span>
                    </button>
                    <p v-if="openFaq === idx" class="mt-2.5 text-sm leading-relaxed text-ink-muted">
                        {{ item.a }}
                    </p>
                </div>
            </div>
        </section>

        <footer class="border-t border-hairline bg-card/70">
            <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-center gap-3">
                    <KoneksaLogo />
                    <span class="text-xs text-ink-muted">Ekosistem Digital UMKM, Mitra Industri &amp; Pemda</span>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-ink-muted">
                    <Link :href="route('businesses.index')" class="hover:text-ink">Direktori UMKM</Link>
                    <Link :href="route('programs.index')" class="hover:text-ink">Program Pemda</Link>
                    <Link :href="route('login')" class="hover:text-ink">Masuk</Link>
                    <span>© {{ new Date().getFullYear() }} KONEKSA</span>
                </div>
            </div>
        </footer>
    </div>
</template>
