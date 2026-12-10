<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import EmptyState from '@/Components/EmptyState.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const props = defineProps({
    business: { type: Object, required: true },
    cooperation_types: { type: Array, default: () => [] },
});

const expandedProductId = ref(null);
const showProposalModal = ref(false);
const proposalSuccessMessage = ref('');
const productSearch = ref('');

const proposalForm = useForm({
    business_id: props.business.id,
    partner_profile_id: null,
    cooperation_type_id: '',
    title: '',
    description: '',
});

function toggleProductVariants(productId) {
    expandedProductId.value = expandedProductId.value === productId ? null : productId;
}

function formatRupiah(amount) {
    if (amount === null || amount === undefined || Number.isNaN(amount)) return '-';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

const filteredProducts = computed(() => {
    const q = productSearch.value.trim().toLowerCase();
    const list = props.business.products || [];
    if (!q) return list;
    return list.filter(
        (p) =>
            p.name.toLowerCase().includes(q) ||
            (p.description && p.description.toLowerCase().includes(q)),
    );
});

const verificationTone = computed(() => {
    switch (props.business.verification?.status) {
        case 'approved':
            return 'success';
        case 'pending':
            return 'warning';
        case 'rejected':
            return 'error';
        default:
            return 'neutral';
    }
});

function openProposalAction() {
    showProposalModal.value = true;
    proposalSuccessMessage.value = '';
    proposalForm.clearErrors();
    proposalForm.business_id = props.business.id;
    if (!proposalForm.title) {
        proposalForm.title = `Proposal Kerja Sama dengan ${props.business.name}`;
    }
    if (!proposalForm.cooperation_type_id && props.cooperation_types.length > 0) {
        proposalForm.cooperation_type_id = props.cooperation_types[0].id;
    }
}

function submitProposal() {
    proposalForm.post(route('proposals.store'), {
        preserveScroll: true,
        onSuccess: () => {
            proposalSuccessMessage.value = `Proposal kerja sama berhasil diajukan kepada ${props.business.name}.`;
            proposalForm.reset('description');
        },
    });
}
</script>

<template>
    <div class="public-surface min-h-dvh bg-canvas font-sans text-ink antialiased">
        <Head :title="`${business.name} — Profil Publik UMKM`" />
        <EvaluatorHeaderBar />

        <header class="sticky top-0 z-40 px-3 pt-3 sm:px-6">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 rounded-2xl border border-hairline bg-card/90 px-4 backdrop-blur-md">
                <div class="flex items-center gap-4">
                    <Link href="/" class="rounded-lg"><KoneksaLogo /></Link>
                    <nav class="hidden items-center gap-2 text-xs font-medium text-ink-muted md:flex">
                        <Link href="/" class="hover:text-ink">Beranda</Link>
                        <span>/</span>
                        <Link :href="route('businesses.index')" class="hover:text-ink">Direktori UMKM</Link>
                        <span>/</span>
                        <span class="font-semibold text-ink">{{ business.name }}</span>
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    <ThemeToggle />
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="inline-flex h-10 items-center rounded-full bg-ink px-4 text-xs font-semibold text-canvas hover:bg-ink/85"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link :href="route('login')" class="inline-flex h-10 items-center rounded-full px-4 text-xs font-medium text-ink-muted hover:bg-muted">
                            Masuk
                        </Link>
                        <Link :href="route('register')" class="inline-flex h-10 items-center rounded-full bg-ink px-4 text-xs font-semibold text-canvas hover:bg-ink/85">
                            Daftar
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6">
            <!-- Header Card -->
            <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card sm:p-8">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                    <div class="flex flex-col items-start gap-5 sm:flex-row">
                        <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-hairline bg-lightprimary text-2xl font-bold text-primary">
                            <img
                                v-if="business.logo_path"
                                :src="business.logo_path"
                                :alt="`Logo ${business.name}`"
                                class="size-full object-cover"
                            />
                            <span v-else>{{ business.name ? business.name.charAt(0).toUpperCase() : 'U' }}</span>
                        </div>

                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                                    {{ business.name }}
                                </h1>
                                <StatusBadge :tone="verificationTone" dot size="md">
                                    {{ business.verification?.label || 'Belum Terverifikasi' }}
                                </StatusBadge>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted sm:text-sm">
                                <span class="rounded-full bg-lightprimary px-2.5 py-0.5 text-xs font-semibold text-primary">
                                    {{ business.category_name || 'UMKM Daerah' }}
                                </span>
                                <span>·</span>
                                <span>
                                    Kec. {{ business.district || 'Kota Bandung' }}
                                    <template v-if="business.subdistrict">, Kel. {{ business.subdistrict }}</template>
                                </span>
                            </div>

                            <p class="max-w-2xl pt-1 text-sm leading-relaxed text-ink-muted">
                                {{ business.description || 'Pelaku UMKM lokal terdaftar di platform KONEKSA.' }}
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <Link
                            v-if="business.proposal_action?.is_owner"
                            :href="route('business-profile.edit')"
                            class="inline-flex h-11 items-center gap-2 rounded-full border border-hairline bg-card px-5 text-sm font-semibold text-ink hover:border-primary hover:text-primary"
                        >
                            Kelola Profil Usaha
                        </Link>
                        <PrimaryButton
                            v-else
                            type="button"
                            data-testid="proposal-action-btn"
                            @click="openProposalAction"
                        >
                            Ajukan Proposal Kerja Sama
                        </PrimaryButton>
                    </div>
                </div>
            </section>

            <!-- Bento Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <section class="flex flex-col justify-between rounded-2xl border border-hairline bg-card p-6 shadow-card lg:col-span-7">
                    <div>
                        <div class="flex items-center justify-between gap-3 border-b border-hairline pb-4">
                            <div>
                                <h2 class="text-base font-semibold text-ink">Kebutuhan Kerja Sama &amp; Usaha</h2>
                                <p class="text-xs text-ink-muted">Peluang kolaborasi yang dibuka oleh UMKM</p>
                            </div>
                            <span class="rounded-full bg-lightsecondary px-2.5 py-0.5 text-xs font-semibold text-secondary">Kemitraan</span>
                        </div>

                        <div class="mt-4 space-y-4">
                            <div v-if="business.business_needs" class="rounded-xl bg-canvas p-4">
                                <p class="text-xs font-semibold tracking-wider text-ink-subtle uppercase">Rincian Kebutuhan</p>
                                <p class="mt-1.5 text-sm leading-relaxed whitespace-pre-line text-ink">
                                    {{ business.business_needs }}
                                </p>
                            </div>
                            <p v-else class="rounded-xl border border-dashed border-hairline p-6 text-center text-xs text-ink-muted">
                                Pelaku UMKM belum mencantumkan rincian kebutuhan kerja sama secara spesifik.
                            </p>

                            <div v-if="business.needs_list?.length">
                                <p class="mb-2 text-xs font-medium text-ink-muted">Fokus Kolaborasi:</p>
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="(need, idx) in business.needs_list"
                                        :key="idx"
                                        class="rounded-full bg-lightprimary px-3 py-1 text-xs font-semibold text-brand-ink"
                                    >
                                        {{ need }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-hairline pt-4 text-xs text-ink-muted">
                        <span>Kemitraan difasilitasi melalui platform KONEKSA.</span>
                        <button
                            v-if="business.proposal_action?.can_submit_proposal"
                            type="button"
                            class="font-semibold text-primary hover:underline"
                            @click="openProposalAction"
                        >
                            Kirim Proposal Sekarang →
                        </button>
                    </div>
                </section>

                <!-- Info Performa Usaha (FR-22 Privacy Control) -->
                <section class="flex flex-col justify-between rounded-2xl border border-hairline bg-card p-6 shadow-card lg:col-span-5">
                    <div>
                        <div class="flex items-center justify-between gap-3 border-b border-hairline pb-4">
                            <div>
                                <h2 class="text-base font-semibold text-ink">Info Performa Usaha</h2>
                                <p class="text-xs text-ink-muted">Indikator publik performa operasional UMKM</p>
                            </div>
                            <StatusBadge tone="success" size="sm">Aktif</StatusBadge>
                        </div>

                        <div v-if="business.performance?.is_visible !== false" class="mt-4 grid grid-cols-2 gap-3">
                            <div v-if="business.performance?.config?.show_active_products !== false" class="rounded-xl bg-lightprimary p-4">
                                <p class="text-xs text-ink-muted">Katalog Aktif</p>
                                <p class="mt-1 text-2xl font-bold text-ink tabular-nums">
                                    {{ business.performance?.active_products_count ?? 0 }}
                                </p>
                            </div>
                            <div v-if="business.performance?.config?.show_active_products !== false" class="rounded-xl bg-lightsecondary p-4">
                                <p class="text-xs text-ink-muted">Total Varian</p>
                                <p class="mt-1 text-2xl font-bold text-ink tabular-nums">
                                    {{ business.performance?.total_variants_count ?? 0 }}
                                </p>
                            </div>
                            <div v-if="business.performance?.config?.show_sales_volume !== false" class="rounded-xl bg-lightsuccess p-4">
                                <p class="text-xs text-ink-muted">Pesanan Sukses</p>
                                <p class="mt-1 text-2xl font-bold text-ink tabular-nums">
                                    {{ business.performance?.completed_sales_count ?? 0 }}
                                </p>
                            </div>
                            <div class="rounded-xl bg-canvas p-4">
                                <p class="text-xs text-ink-muted">Bergabung</p>
                                <p class="mt-1 text-base font-bold text-ink">
                                    {{ business.performance?.joined_since || 'Terdaftar' }}
                                </p>
                            </div>
                        </div>

                        <div v-else class="mt-4 rounded-xl border border-dashed border-hairline bg-canvas p-5 text-center">
                            <p class="text-xs font-medium text-ink-muted">
                                Indikator performa operasional disetel privat oleh pemilik UMKM.
                            </p>
                            <p class="mt-1 text-[11px] text-ink-subtle">
                                Data transaksi kasir dan statistik penjualan tidak dipublikasikan.
                            </p>
                        </div>
                    </div>

                    <p v-if="business.performance?.is_visible !== false" class="mt-4 rounded-xl bg-canvas p-3 text-[11px] text-ink-muted">
                        Indikator dirangkum dari aktivitas operasional usaha dan bukan verifikasi keuangan resmi (BR-04).
                    </p>
                </section>
            </div>

            <!-- Katalog Produk -->
            <section class="space-y-5 rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <div class="flex flex-col gap-3 border-b border-hairline pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-bold text-ink">Katalog Produk &amp; Varian</h2>
                            <span class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-semibold text-ink-muted">
                                {{ filteredProducts.length }} Produk
                            </span>
                        </div>
                        <p class="text-xs text-ink-muted">Katalog produk aktif yang siap dipasok atau dikerjasamakan</p>
                    </div>
                    <input
                        id="catalog-search"
                        v-model="productSearch"
                        type="search"
                        placeholder="Cari produk usaha..."
                        class="h-10 w-full rounded-lg border border-input bg-card px-3.5 text-xs text-ink outline-none focus:border-primary sm:w-64"
                    />
                </div>

                <div v-if="filteredProducts.length" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="product in filteredProducts"
                        :key="product.id"
                        class="flex flex-col justify-between rounded-xl border border-hairline bg-canvas p-4"
                    >
                        <div class="space-y-3">
                            <div class="flex aspect-video items-center justify-center overflow-hidden rounded-lg border border-hairline bg-card">
                                <img v-if="product.image_path" :src="product.image_path" :alt="product.name" class="size-full object-cover" />
                                <span v-else class="text-xs font-medium text-ink-subtle">Katalog {{ product.unit || 'Unit' }}</span>
                            </div>
                            <div>
                                <h3 class="text-base font-semibold text-ink">{{ product.name }}</h3>
                                <p class="mt-1 line-clamp-2 text-xs text-ink-muted">
                                    {{ product.description || 'Tidak ada deskripsi tambahan.' }}
                                </p>
                            </div>
                            <div class="flex items-baseline justify-between">
                                <p class="text-sm font-bold text-primary tabular-nums">
                                    <template v-if="product.min_price !== null">
                                        {{ formatRupiah(product.min_price) }}
                                        <template v-if="product.max_price && product.max_price > product.min_price">
                                            – {{ formatRupiah(product.max_price) }}
                                        </template>
                                    </template>
                                    <template v-else>-</template>
                                </p>
                                <span class="text-xs font-medium text-ink-muted">{{ product.unit || 'Pcs' }}</span>
                            </div>
                        </div>

                        <div class="mt-4 border-t border-hairline pt-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-ink-muted">{{ product.variants?.length ?? 0 }} varian</span>
                                <button
                                    type="button"
                                    class="rounded-full border border-hairline bg-card px-3 py-1 font-medium text-ink hover:border-primary hover:text-primary"
                                    @click="toggleProductVariants(product.id)"
                                >
                                    {{ expandedProductId === product.id ? 'Tutup Varian ▴' : 'Rincian Varian ▾' }}
                                </button>
                            </div>
                            <div v-if="expandedProductId === product.id" class="mt-3 space-y-2 text-xs">
                                <div
                                    v-for="v in product.variants"
                                    :key="v.id"
                                    class="flex items-center justify-between rounded-lg border border-hairline bg-card p-2.5"
                                >
                                    <div>
                                        <span class="font-medium text-ink">{{ v.variant_name }}</span>
                                        <span class="block font-mono text-[11px] text-ink-subtle">{{ v.variant_key }}</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="block font-semibold text-primary tabular-nums">{{ formatRupiah(v.selling_price) }}</span>
                                        <span class="text-[11px] text-ink-muted">Stok: {{ v.stock_quantity }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

                <EmptyState
                    v-else
                    title="Tidak ada produk ditemukan"
                    description="UMKM belum mempublikasikan produk aktif atau kata kunci tidak cocok."
                />
            </section>

            <!-- Kontak & Wilayah -->
            <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <h2 class="border-b border-hairline pb-3 text-base font-semibold text-ink">
                    Informasi Lokasi &amp; Kontak Resmi
                </h2>
                <div class="mt-4 grid grid-cols-1 gap-4 text-xs sm:grid-cols-3">
                    <div class="rounded-xl bg-canvas p-4">
                        <p class="font-medium text-ink-muted">Alamat Lengkap</p>
                        <p class="mt-1 font-semibold text-ink">{{ business.address || 'Bandung, Jawa Barat' }}</p>
                    </div>
                    <div class="rounded-xl bg-canvas p-4">
                        <p class="font-medium text-ink-muted">Wilayah Administratif</p>
                        <p class="mt-1 font-semibold text-ink">
                            Kecamatan {{ business.district || 'Kota Bandung' }}
                            <span v-if="business.subdistrict">, Kelurahan {{ business.subdistrict }}</span>
                        </p>
                    </div>
                    <div class="rounded-xl bg-canvas p-4">
                        <p class="font-medium text-ink-muted">Kontak Narahubung</p>
                        <p class="mt-1 font-semibold text-ink">{{ business.contact_phone || 'Hubungi melalui platform KONEKSA' }}</p>
                    </div>
                </div>
            </section>
        </main>

        <!-- Modal Pengajuan Proposal -->
        <Modal :show="showProposalModal" max-width="lg" @close="showProposalModal = false">
            <div class="p-6">
                <template v-if="business.proposal_action?.can_submit_proposal">
                    <div class="flex items-start justify-between gap-3 border-b border-hairline pb-4">
                        <div>
                            <span class="rounded-full bg-lightprimary px-2.5 py-0.5 text-xs font-semibold text-primary">
                                Portal Kemitraan Industri
                            </span>
                            <h3 class="mt-2 text-lg font-bold text-ink">Ajukan Kerja Sama Bisnis</h3>
                            <p class="text-xs text-ink-muted">Kirim usulan proposal kolaborasi kepada <strong>{{ business.name }}</strong></p>
                        </div>
                        <button type="button" class="rounded-full p-1 text-ink-muted hover:bg-muted" @click="showProposalModal = false">✕</button>
                    </div>

                    <div v-if="!business.proposal_action?.has_partner_profile" class="mt-4 rounded-xl bg-lightwarning p-5 text-center">
                        <p class="text-sm font-semibold text-ink">Profil Organisasi Mitra Belum Lengkap</p>
                        <p class="mt-1 text-xs text-ink-muted">Lengkapi profil organisasi Mitra Industri terlebih dahulu sebelum mengirim proposal.</p>
                        <div class="mt-4 flex justify-center gap-2">
                            <Link :href="route('mitra.profile.edit')" class="inline-flex h-10 items-center rounded-full bg-primary px-5 text-xs font-semibold text-white">
                                Lengkapi Profil Mitra →
                            </Link>
                            <SecondaryButton @click="showProposalModal = false">Tutup</SecondaryButton>
                        </div>
                    </div>

                    <div v-else-if="proposalSuccessMessage" class="mt-4 rounded-xl bg-lightsuccess p-5 text-center">
                        <p class="text-sm font-semibold text-success-emphasis">{{ proposalSuccessMessage }}</p>
                        <div class="mt-4 flex justify-center gap-2">
                            <Link :href="route('proposals.index')" class="inline-flex h-10 items-center rounded-full bg-primary px-5 text-xs font-semibold text-white">
                                Buka Daftar Proposal →
                            </Link>
                            <SecondaryButton @click="showProposalModal = false">Tutup</SecondaryButton>
                        </div>
                    </div>

                    <form v-else class="mt-4 space-y-4" @submit.prevent="submitProposal">
                        <div>
                            <label for="proposal-title" class="mb-1 block text-xs font-semibold text-ink">Judul Proposal</label>
                            <input
                                id="proposal-title"
                                v-model="proposalForm.title"
                                type="text"
                                class="h-11 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary"
                                required
                            />
                            <p v-if="proposalForm.errors.title" class="mt-1 text-xs text-error-emphasis">{{ proposalForm.errors.title }}</p>
                        </div>
                        <div>
                            <label for="proposal-cooperation-type" class="mb-1 block text-xs font-semibold text-ink">Jenis Kerja Sama</label>
                            <select
                                id="proposal-cooperation-type"
                                v-model="proposalForm.cooperation_type_id"
                                class="h-11 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary"
                                required
                            >
                                <option value="" disabled>Pilih Jenis Kerja Sama...</option>
                                <option v-for="ctype in cooperation_types" :key="ctype.id" :value="ctype.id">{{ ctype.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="proposal-description" class="mb-1 block text-xs font-semibold text-ink">Rincian Penawaran</label>
                            <textarea
                                id="proposal-description"
                                v-model="proposalForm.description"
                                rows="4"
                                class="w-full rounded-lg border border-input bg-card p-3.5 text-sm text-ink outline-none focus:border-primary"
                                required
                            />
                            <p v-if="proposalForm.errors.description" class="mt-1 text-xs text-error-emphasis">{{ proposalForm.errors.description }}</p>
                        </div>
                        <div class="flex justify-end gap-2">
                            <SecondaryButton @click="showProposalModal = false">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="proposalForm.processing">
                                {{ proposalForm.processing ? 'Mengirim...' : 'Kirim Proposal' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </template>

                <template v-else-if="business.proposal_action?.requires_auth">
                    <div class="space-y-4 text-center">
                        <h3 class="text-base font-bold text-ink">Masuk Sebagai Mitra Industri</h3>
                        <p class="text-xs text-ink-muted">
                            Pengajuan proposal kepada <strong>{{ business.name }}</strong> memerlukan akun Mitra Industri.
                        </p>
                        <div class="flex justify-center gap-2">
                            <Link :href="route('login')" class="inline-flex h-10 items-center rounded-full bg-primary px-5 text-xs font-semibold text-white">Masuk</Link>
                            <Link :href="route('register')" class="inline-flex h-10 items-center rounded-full border border-hairline px-5 text-xs font-semibold text-ink">Daftar Mitra</Link>
                        </div>
                    </div>
                </template>

                <template v-else>
                    <div class="space-y-3 text-center">
                        <h3 class="text-base font-bold text-ink">Akses Khusus Mitra Industri</h3>
                        <p class="text-xs text-ink-muted">
                            Pengajuan proposal ke UMKM tersedia untuk akun berstatus <strong>Mitra Industri</strong>.
                        </p>
                        <SecondaryButton @click="showProposalModal = false">Tutup</SecondaryButton>
                    </div>
                </template>
            </div>
        </Modal>
    </div>
</template>
