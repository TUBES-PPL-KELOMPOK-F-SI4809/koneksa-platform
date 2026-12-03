<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    isAuthenticated: {
        type: Boolean,
        default: false,
    },
    directoryUrl: {
        type: String,
        required: true,
    },
    programsUrl: {
        type: String,
        required: true,
    },
});

const openFaqIndex = ref(0);

const faqs = [
    {
        q: 'Siapa saja yang dapat menggunakan platform KONEKSA?',
        a: 'Pelaku UMKM dan Mitra Industri dapat mendaftar langsung melalui formulir registrasi publik. Akun petugas Pemerintah Daerah dibuat khusus oleh Superadmin guna menjaga kewenangan pembinaan wilayah.',
    },
    {
        q: 'Apakah pendaftaran akun UMKM dan Mitra Industri berbayar?',
        a: 'Tidak. Seluruh fitur operasional dasar UMKM, direktori publik, pengajuan proposal kemitraan, hingga pendaftaran program pembinaan Pemerintah Kota Bandung tersedia gratis.',
    },
    {
        q: 'Bagaimana Mitra Industri mengajukan proposal kerja sama ke UMKM?',
        a: 'Masuk sebagai Mitra Industri, telusuri direktori UMKM terpublikasi, tinjau kebutuhan pengembangan usaha yang tercantum, lalu kirim proposal kolaborasi resmi beserta ruang lingkupnya.',
    },
    {
        q: 'Apakah catatan omzet dan transaksi UMKM terlihat oleh publik?',
        a: 'Tidak. Data kasir penjualan, nilai omzet internal, draft usaha, dan isi proposal kemitraan dilindungi hak akses role dan hanya tampil ke pemilik atau pihak terkait.',
    },
    {
        q: 'Bagaimana cara mendaftar program pembinaan Pemerintah Daerah?',
        a: 'Buka menu Program Pemerintah untuk melihat kuota dan sasaran peran program aktif, atau respons undangan VIP jika akun usaha Anda diundang langsung oleh petugas Pemda.',
    },
];

function toggleFaq(index) {
    openFaqIndex.value = openFaqIndex.value === index ? -1 : index;
}
</script>

<template>
    <div>
        <!-- FAQ Split Section (Exact Taskly max-w-6xl, 5/7 grid, 16px body) -->
        <section id="faq" class="border-t border-hairline bg-white py-20 md:py-28">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                    <!-- Left Intro + Support Box -->
                    <div data-gsap="section-header" class="lg:col-span-5">
                        <span class="relative z-10 -mb-2 inline-block rotate-6 whitespace-nowrap rounded-full bg-secondary-100 px-3 py-0.5 text-sm font-medium text-secondary-700">
                            FAQ
                        </span>
                        <h2 class="text-[32px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink md:text-[44px] md:tracking-[-0.025em]">
                            Pertanyaan, terjawab
                        </h2>
                        <p class="mt-4 text-base leading-[1.7] text-ink-secondary">
                            Panduan ringkas mengenai akses peran, privasi data bisnis, serta alur kemitraan di KONEKSA.
                        </p>

                        <div class="mt-8 rounded-panel border border-hairline bg-canvas p-6">
                            <div class="flex -space-x-2" aria-hidden="true">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-primary-600 text-xs font-bold text-white ring-2 ring-white">
                                    UK
                                </span>
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-secondary-600 text-xs font-bold text-white ring-2 ring-white">
                                    MT
                                </span>
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-success text-xs font-bold text-white ring-2 ring-white">
                                    PD
                                </span>
                            </div>
                            <h3 class="mt-5 text-[20px] font-semibold leading-[1.25] text-ink">Masih ada pertanyaan?</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-ink-secondary">
                                Mulai akun UMKM atau Mitra Industri Anda sekarang dan jelajahi ruang kerja secara langsung.
                            </p>
                            <div class="mt-5 flex flex-wrap gap-2.5">
                                <Link
                                    v-if="canRegister && !isAuthenticated"
                                    :href="route('register')"
                                    class="inline-flex items-center rounded-xl bg-ink px-6 py-3 text-base font-bold leading-tight text-white transition hover:bg-ink-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                >
                                    Daftar Sekarang
                                </Link>
                                <Link
                                    :href="programsUrl"
                                    class="inline-flex items-center rounded-xl border border-hairline bg-white px-5 py-3 text-sm font-bold text-ink transition hover:bg-neutral-50"
                                >
                                    Program Aktif
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Right Accordion -->
                    <div data-gsap="stagger-group" class="space-y-3 lg:col-span-7">
                        <div
                            v-for="(item, index) in faqs"
                            :key="item.q"
                            data-gsap="stagger-card"
                            class="rounded-2xl border border-hairline bg-canvas transition"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 md:px-6"
                                :aria-expanded="openFaqIndex === index"
                                @click="toggleFaq(index)"
                            >
                                <span class="text-base font-medium leading-[1.7] text-ink">{{ item.q }}</span>
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border text-sm transition"
                                    :class="
                                        openFaqIndex === index
                                            ? 'border-ink bg-ink text-white'
                                            : 'border-hairline bg-white text-ink-secondary'
                                    "
                                    aria-hidden="true"
                                >
                                    {{ openFaqIndex === index ? '×' : '+' }}
                                </span>
                            </button>

                            <div
                                v-if="openFaqIndex === index"
                                class="pb-5 pl-5 pr-12 text-base leading-[1.7] text-ink-secondary md:pl-6"
                            >
                                {{ item.a }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Pre-Footer Overlapping CTA Banner (mirrors Taskly -mt-32 lg:-mt-40 bridge onto Dark Footer) -->
        <section class="relative z-10 mx-auto -mb-32 max-w-[1200px] px-4 sm:px-6 lg:-mb-40 lg:px-8">
            <div data-gsap="reveal-block" class="flex flex-col justify-between gap-8 rounded-card bg-gradient-to-br from-primary-600 via-primary-600 to-secondary-600 p-8 text-white md:p-12 lg:flex-row lg:items-center lg:p-14">
                <div class="max-w-xl">
                    <span class="mb-4 inline-block -rotate-6 whitespace-nowrap rounded-full bg-white px-3 py-0.5 text-sm font-medium text-primary-700">
                        Mulai Sekarang
                    </span>
                    <h2 class="text-[32px] font-semibold leading-[1.15] tracking-[-0.02em] text-white md:text-[44px] md:tracking-[-0.025em]">
                        Satukan langkah
                        <em class="font-landing-display mx-1 inline-block rounded-full border-2 border-white px-4 pb-1 not-italic text-white">
                            kolaborasi
                        </em>
                        usahamu minggu ini
                    </h2>
                    <p class="mt-4 text-base leading-[1.7] text-primary-100">
                        Bergabung dengan pelaku UMKM, mitra industri, dan program pembinaan Kota Bandung dalam satu platform terintegrasi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <Link
                        v-if="canRegister && !isAuthenticated"
                        :href="route('register')"
                        class="inline-flex items-center justify-center rounded-xl bg-white px-8 py-4 text-base font-bold leading-tight text-primary-700 transition hover:bg-primary-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        Mulai gratis
                    </Link>
                    <Link
                        v-if="canLogin && !isAuthenticated"
                        :href="route('login')"
                        class="inline-flex items-center justify-center rounded-xl border border-white/40 bg-white/10 px-6 py-4 text-base font-bold leading-tight text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        Masuk akun
                    </Link>
                    <Link
                        v-if="isAuthenticated"
                        :href="route('dashboard')"
                        class="inline-flex items-center justify-center rounded-xl bg-white px-8 py-4 text-base font-bold leading-tight text-primary-700 transition hover:bg-primary-50"
                    >
                        Buka Dashboard Saya
                    </Link>
                    <Link
                        :href="directoryUrl"
                        class="inline-flex items-center justify-center rounded-xl bg-ink px-8 py-4 text-base font-bold leading-tight text-white transition hover:bg-ink-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        Direktori UMKM
                    </Link>
                </div>
            </div>
        </section>

        <!-- Dark Footer with Container-Query Oversized Bricolage Wordmark -->
        <footer class="overflow-hidden bg-ink-deep pt-44 text-neutral-300 lg:pt-52">
            <div class="mx-auto max-w-[1200px] px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 border-b border-neutral-800 pb-12 lg:grid-cols-12">
                    <div class="lg:col-span-5">
                        <KoneksaLogo :inverted="true" />
                        <p class="mt-4 max-w-sm text-base leading-[1.7] text-neutral-200">
                            Platform kolaborasi terpadu yang memfasilitasi operasional UMKM, kemitraan industri, dan pembinaan daerah Kota Bandung.
                        </p>
                        <div class="mt-5 inline-flex items-center gap-2 rounded-full border border-neutral-800 bg-neutral-900 px-3.5 py-1.5 text-xs text-neutral-300">
                            <span class="h-2 w-2 rounded-full bg-success"></span>
                            Semua layanan portal publik aktif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-6 lg:col-start-7">
                        <div>
                            <p class="font-landing-note text-xs uppercase tracking-normal text-neutral-400">
                                Navigasi
                            </p>
                            <ul class="mt-4 space-y-2.5 text-sm">
                                <li><a href="#tentang" class="transition hover:text-secondary-500">Tentang</a></li>
                                <li><a href="#manfaat" class="transition hover:text-secondary-500">Manfaat 3 Peran</a></li>
                                <li><a href="#fitur" class="transition hover:text-secondary-500">Fitur Utama</a></li>
                                <li><a href="#integrasi" class="transition hover:text-secondary-500">Ekosistem</a></li>
                            </ul>
                        </div>

                        <div>
                            <p class="font-landing-note text-xs uppercase tracking-normal text-neutral-400">
                                Portal Publik
                            </p>
                            <ul class="mt-4 space-y-2.5 text-sm">
                                <li><Link :href="directoryUrl" class="transition hover:text-secondary-500">Direktori UMKM</Link></li>
                                <li><Link :href="programsUrl" class="transition hover:text-secondary-500">Program Pemerintah</Link></li>
                                <li><a href="#direktori" class="transition hover:text-secondary-500">UMKM Terpublikasi</a></li>
                                <li><a href="#faq" class="transition hover:text-secondary-500">FAQ</a></li>
                            </ul>
                        </div>

                        <div>
                            <p class="font-landing-note text-xs uppercase tracking-normal text-neutral-400">
                                Akses Akun
                            </p>
                            <ul class="mt-4 space-y-2.5 text-sm">
                                <li v-if="canLogin && !isAuthenticated">
                                    <Link :href="route('login')" class="transition hover:text-secondary-500">Masuk</Link>
                                </li>
                                <li v-if="canRegister && !isAuthenticated">
                                    <Link :href="route('register')" class="transition hover:text-secondary-500">Daftar Akun Baru</Link>
                                </li>
                                <li v-if="isAuthenticated">
                                    <Link :href="route('dashboard')" class="transition hover:text-secondary-500">Dashboard Saya</Link>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col items-center justify-between gap-3 py-6 text-xs text-neutral-400 sm:flex-row">
                    <p>&copy; 2026 KONEKSA Platform · Kota Bandung</p>
                    <p>Infrastruktur Kolaborasi UMKM, Mitra Industri &amp; Pemerintah Daerah</p>
                </div>

                <!-- Signature Clipped Oversized Wordmark (Taskly calc(155cqi / chars) formula) -->
                <div class="w-full select-none overflow-hidden pt-2 text-center [container-type:inline-size]" aria-hidden="true">
                    <p
                        data-gsap="footer-wordmark"
                        class="font-landing-heading translate-y-[18%] font-bold leading-none tracking-[-0.05em] text-primary-500/25"
                        style="font-size: calc(155cqi / 7);"
                    >
                        Koneksa
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>
