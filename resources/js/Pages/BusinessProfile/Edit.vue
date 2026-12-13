<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    business: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    identityLocked: { type: Boolean, default: false },
});

const valuesFromBusiness = () => ({
    name: props.business?.name ?? '',
    business_category_id: props.business?.business_category_id ?? '',
    description: props.business?.description ?? '',
    address: props.business?.address ?? '',
    district: props.business?.district ?? '',
    subdistrict: props.business?.subdistrict ?? '',
    contact_phone: props.business?.contact_phone ?? '',
    business_needs: props.business?.business_needs ?? '',
    is_published: Boolean(props.business?.published_at),
    public_performance_config: {
        show_performance_stats: props.business?.public_performance_config?.show_performance_stats ?? true,
        show_sales_volume: props.business?.public_performance_config?.show_sales_volume ?? true,
        show_active_products: props.business?.public_performance_config?.show_active_products ?? true,
    },
});

const form = useForm(valuesFromBusiness());
const errorSummary = ref(null);
const feedback = ref('');
const showPublicationConfirmation = ref(false);
const publicationCancel = ref(null);
const saveButton = ref(null);

const categoryName = computed(
    () => props.categories.find((c) => c.id === Number(form.business_category_id))?.name ?? 'Kategori belum dipilih',
);
const businessInitials = computed(
    () => (form.name.trim() || 'Usaha').split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase(),
);
const locationLabel = computed(() => [form.subdistrict, form.district].filter(Boolean).join(', '));

const guideSteps = [
    { title: '1. Isi identitas usaha', description: 'Masukkan nama usaha dan pilih kategori yang paling sesuai.' },
    { title: '2. Lengkapi lokasi dan kontak', description: 'Tambahkan deskripsi, alamat, dan telepon usaha bila tersedia.' },
    { title: '3. Atur kebutuhan dan publikasi', description: 'Jelaskan kebutuhan kolaborasi, atur privasi performa, lalu simpan.' },
];

function focusField(field) {
    const input = document.getElementById(`business-${field}`);
    (input?.disabled ? document.getElementById('identity-lock-help') : input)?.focus();
}

function resetChanges() {
    form.defaults(valuesFromBusiness());
    form.reset();
    form.clearErrors();
    feedback.value = '';
    focusField('name');
}

async function submit() {
    if (form.is_published !== Boolean(props.business?.published_at)) {
        showPublicationConfirmation.value = true;
        await nextTick();
        publicationCancel.value?.$el?.focus();
        return;
    }
    save();
}

function restoreFocus() {
    (form.hasErrors ? errorSummary.value : saveButton.value)?.focus();
}

function save() {
    feedback.value = '';
    form.put(route('business-profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults(valuesFromBusiness());
            form.reset();
            showPublicationConfirmation.value = false;
            feedback.value = `Profil usaha berhasil disimpan. Status: ${form.is_published ? 'Publik' : 'Draft / privat'}.`;
        },
        onError: async () => {
            showPublicationConfirmation.value = false;
            await nextTick();
            errorSummary.value?.focus();
        },
    });
}
</script>

<template>
    <UmkmLayout
        title="Profil Usaha &amp; Kebutuhan"
        subtitle="Kelola identitas UMKM, kebutuhan kerja sama, publikasi direktori, dan kontrol privasi performa."
        guide-title="Panduan profil usaha"
        guide-description="Tiga langkah melengkapi profil dan publikasi etalase UMKM."
        :guide-steps="guideSteps"
    >
        <Head title="Profil Usaha" />

        <template #header-actions>
            <Link
                v-if="business?.id && business?.published_at"
                :href="route('public.businesses.show', business.id)"
                class="inline-flex h-10 items-center rounded-full border border-hairline bg-card px-4 text-xs font-semibold text-ink hover:border-primary hover:text-brand-ink"
            >
                Lihat Profil Publik →
            </Link>
        </template>

        <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
            <form class="space-y-6" @submit.prevent="submit">
                <div
                    v-if="feedback"
                    role="status"
                    class="rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
                >
                    {{ feedback }}
                </div>

                <div
                    v-if="form.hasErrors"
                    ref="errorSummary"
                    tabindex="-1"
                    role="alert"
                    class="rounded-2xl border border-error/30 bg-lighterror p-4 text-sm text-error-emphasis"
                >
                    <p class="font-semibold">Periksa kembali isian profil usaha</p>
                    <ul class="mt-2 list-inside list-disc text-xs">
                        <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                    </ul>
                </div>

                <!-- Identitas Usaha -->
                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-hairline pb-4">
                        <h2 class="text-base font-semibold text-ink">Identitas Usaha</h2>
                        <StatusBadge :tone="form.is_published ? 'success' : 'neutral'">
                            {{ form.is_published ? 'Terpublikasi' : 'Draft / Privat' }}
                        </StatusBadge>
                    </div>

                    <p v-if="identityLocked" id="identity-lock-help" tabindex="-1" class="mt-4 rounded-xl bg-lightwarning p-3 text-xs text-warning-emphasis">
                        Nama dan kategori usaha dikunci sementara setelah pengajuan verifikasi disetujui/diproses.
                    </p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="business-name" value="Nama Usaha (Wajib)" />
                            <TextInput
                                id="business-name"
                                v-model="form.name"
                                type="text"
                                class="mt-1.5"
                                :disabled="identityLocked || form.processing"
                                required
                            />
                            <InputError :message="form.errors.name" class="mt-1" />
                        </div>

                        <div>
                            <InputLabel for="business-business_category_id" value="Kategori Usaha (Wajib)" />
                            <select
                                id="business-business_category_id"
                                v-model="form.business_category_id"
                                class="mt-1.5 h-11 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary"
                                :disabled="identityLocked || form.processing"
                                required
                            >
                                <option value="" disabled>Pilih kategori...</option>
                                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                            <InputError :message="form.errors.business_category_id" class="mt-1" />
                        </div>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="business-description" value="Deskripsi Usaha" />
                        <textarea
                            id="business-description"
                            v-model="form.description"
                            rows="4"
                            class="mt-1.5 w-full rounded-lg border border-input bg-card p-3.5 text-sm text-ink outline-none focus:border-primary"
                            placeholder="Jelaskan produk unggulan, keunggulan produksi, dan kapasitas usaha..."
                        />
                        <InputError :message="form.errors.description" class="mt-1" />
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <InputLabel for="business-district" value="Kecamatan / Kota" />
                            <TextInput id="business-district" v-model="form.district" type="text" class="mt-1.5" placeholder="Coblong" />
                            <InputError :message="form.errors.district" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="business-subdistrict" value="Kelurahan" />
                            <TextInput id="business-subdistrict" v-model="form.subdistrict" type="text" class="mt-1.5" placeholder="Dago" />
                            <InputError :message="form.errors.subdistrict" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="business-contact_phone" value="Telepon Narahubung" />
                            <TextInput id="business-contact_phone" v-model="form.contact_phone" type="text" class="mt-1.5" placeholder="08..." />
                            <InputError :message="form.errors.contact_phone" class="mt-1" />
                        </div>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="business-address" value="Alamat Lengkap" />
                        <TextInput id="business-address" v-model="form.address" type="text" class="mt-1.5" />
                        <InputError :message="form.errors.address" class="mt-1" />
                    </div>
                </section>

                <!-- Kebutuhan Kolaborasi (FR-23) -->
                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                    <h2 class="border-b border-hairline pb-4 text-base font-semibold text-ink">
                        Kebutuhan Kolaborasi Bisnis (FR-23)
                    </h2>
                    <div class="mt-4">
                        <InputLabel for="business-business_needs" value="Rincian Kebutuhan Kerja Sama" />
                        <textarea
                            id="business-business_needs"
                            v-model="form.business_needs"
                            rows="3"
                            class="mt-1.5 w-full rounded-lg border border-input bg-card p-3.5 text-sm text-ink outline-none focus:border-primary"
                            placeholder="Contoh: Membutuhkan mitra distribusi ritel modern, reseller regional, atau pendampingan kemasan."
                        />
                        <InputError :message="form.errors.business_needs" class="mt-1" />
                    </div>
                </section>

                <!-- Publikasi & Privasi Performa (FR-22) -->
                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card space-y-4">
                    <h2 class="border-b border-hairline pb-4 text-base font-semibold text-ink">
                        Kontrol Publikasi &amp; Privasi Performa (FR-22)
                    </h2>

                    <label class="flex items-start gap-3 rounded-xl bg-canvas p-4 cursor-pointer">
                        <input
                            v-model="form.is_published"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input text-brand-ink"
                        />
                        <div>
                            <p class="text-sm font-semibold text-ink">Publikasikan profil UMKM ke direktori publik</p>
                            <p class="text-xs text-ink-muted">
                                Jika aktif, Mitra Industri dan pengunjung publik dapat menemukan profil dan katalog aktif Anda.
                            </p>
                        </div>
                    </label>

                    <div class="space-y-3 rounded-xl border border-hairline p-4">
                        <p class="text-xs font-semibold tracking-wider text-ink-subtle uppercase">
                            Pengaturan Visibilitas Performa Usaha
                        </p>

                        <label class="flex items-center justify-between gap-3 text-sm text-ink">
                            <span>Tampilkan ringkasan performa usaha di halaman publik</span>
                            <input
                                v-model="form.public_performance_config.show_performance_stats"
                                type="checkbox"
                                class="size-4 rounded border-input text-brand-ink"
                            />
                        </label>

                        <label class="flex items-center justify-between gap-3 text-sm text-ink">
                            <span>Tampilkan jumlah produk aktif &amp; varian</span>
                            <input
                                v-model="form.public_performance_config.show_active_products"
                                type="checkbox"
                                :disabled="!form.public_performance_config.show_performance_stats"
                                class="size-4 rounded border-input text-brand-ink"
                            />
                        </label>

                        <label class="flex items-center justify-between gap-3 text-sm text-ink">
                            <span>Tampilkan jumlah pesanan selesai (non-nominal)</span>
                            <input
                                v-model="form.public_performance_config.show_sales_volume"
                                type="checkbox"
                                :disabled="!form.public_performance_config.show_performance_stats"
                                class="size-4 rounded border-input text-brand-ink"
                            />
                        </label>
                    </div>
                </section>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <SecondaryButton type="button" :disabled="form.processing" @click="resetChanges">
                        Reset Perubahan
                    </SecondaryButton>
                    <PrimaryButton ref="saveButton" type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Profil Usaha' }}
                    </PrimaryButton>
                </div>
            </form>

            <!-- Preview Card -->
            <aside class="space-y-4">
                <div class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                    <p class="text-xs font-semibold tracking-wider text-ink-subtle uppercase">Pratinjau Kartu Direktori</p>
                    <div class="mt-4 flex items-center gap-3">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-lightprimary font-bold text-brand-ink">
                            {{ businessInitials }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-ink">{{ form.name || 'Nama Usaha' }}</p>
                            <p class="text-xs text-ink-muted">{{ categoryName }}</p>
                            <p v-if="locationLabel" class="text-[11px] text-ink-subtle">{{ locationLabel }}</p>
                        </div>
                    </div>
                    <p class="mt-3 line-clamp-3 text-xs leading-relaxed text-ink-muted">
                        {{ form.description || 'Deskripsi usaha akan tampil di sini.' }}
                    </p>
                </div>
            </aside>
        </div>

        <Modal :show="showPublicationConfirmation" max-width="md" @close="showPublicationConfirmation = false; restoreFocus()">
            <div class="p-6">
                <h3 class="text-lg font-bold text-ink">
                    {{ form.is_published ? 'Publikasikan Profil UMKM?' : 'Jadikan Profil Draft / Privat?' }}
                </h3>
                <p class="mt-2 text-sm text-ink-muted">
                    {{
                        form.is_published
                            ? 'Profil usaha dan katalog produk aktif akan tampil di direktori publik KONEKSA.'
                            : 'Profil usaha akan disembunyikan dari direktori publik.'
                    }}
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton ref="publicationCancel" @click="showPublicationConfirmation = false; restoreFocus()">
                        Batal
                    </SecondaryButton>
                    <PrimaryButton :disabled="form.processing" @click="save">
                        Konfirmasi &amp; Simpan
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    </UmkmLayout>
</template>
