<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

defineProps({
    metrics: {
        type: Object,
        default: () => ({}),
    },
    businesses: {
        type: Array,
        default: () => [],
    },
    partners: {
        type: Array,
        default: () => [],
    },
    categories: {
        type: Array,
        default: () => [],
    },
    recentAudits: {
        type: Array,
        default: () => [],
    },
    status: {
        type: String,
        default: '',
    },
});

const categoryForm = useForm({
    name: '',
});

function submitCategory() {
    categoryForm.post(route('admin.categories.store'), {
        onSuccess: () => categoryForm.reset(),
    });
}

function toggleBusinessPublication(business) {
    const publish = !business.published_at;
    router.patch(
        route('admin.businesses.publication', business.id),
        {
            publish,
            reason: publish
                ? 'Publikasi profil usaha disetujui via supervisi Superadmin'
                : 'Publikasi profil usaha ditangguhkan via supervisi Superadmin',
        },
        { preserveScroll: true },
    );
}
</script>

<template>
    <AuthenticatedLayout title="Panel Supervisi">
        <Head title="Panel Supervisi Sistem" />

        <div class="space-y-6">
            <PageHeader
                badge="FR-31 · Supervisi Lintas Modul"
                title="Panel Supervisi Administratif Lintas Modul"
                subtitle="Pemantauan entitas usaha UMKM, profil organisasi Mitra, referensi master, dan tindakan administratif lintas modul."
            >
                <template #actions>
                    <Link :href="route('admin.users.index')">
                        <SecondaryButton>Manajemen Pengguna →</SecondaryButton>
                    </Link>
                    <Link :href="route('admin.audit_logs.index')">
                        <PrimaryButton>Audit Trail Lengkap →</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div
                v-if="status"
                role="status"
                class="rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
            >
                <span v-if="status === 'business-publication-updated'">
                    Status publikasi usaha UMKM berhasil diperbarui oleh Superadmin dan tercatat di Audit Trail.
                </span>
                <span v-else-if="status === 'category-created'">Kategori usaha master baru berhasil ditambahkan.</span>
                <span v-else>{{ status }}</span>
            </div>

            <section class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                <StatCard label="Profil UMKM" :value="metrics.businesses_total ?? 0" :badge="`${metrics.businesses_published ?? 0} Publik`" tone="primary" />
                <StatCard label="Organisasi Mitra" :value="metrics.partners_total ?? 0" badge="Mitra" tone="info" />
                <StatCard label="Kategori Master" :value="metrics.categories_total ?? 0" badge="Referensi" tone="secondary" />
                <StatCard label="Verifikasi" :value="metrics.verifications_total ?? 0" badge="Berkas" tone="warning" />
                <StatCard label="Program Pemda" :value="metrics.programs_total ?? 0" badge="Program" tone="success" />
                <StatCard label="Proposal" :value="metrics.collaborations_total ?? 0" badge="B2B" tone="secondary" />
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card lg:col-span-2">
                    <div class="border-b border-hairline px-5 py-4">
                        <h3 class="text-base font-bold text-ink">Supervisi Profil Usaha UMKM</h3>
                        <p class="text-xs text-ink-muted">Kendali publikasi direktori lintas modul dengan pencatatan Actor ID Superadmin.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-hairline">
                            <thead class="bg-canvas text-xs font-semibold uppercase text-ink-muted">
                                <tr>
                                    <th class="px-4 py-3 text-left">Nama Usaha</th>
                                    <th class="px-4 py-3 text-left">Pemilik &amp; Kategori</th>
                                    <th class="px-4 py-3 text-left">Wilayah</th>
                                    <th class="px-4 py-3 text-left">Publikasi</th>
                                    <th class="px-4 py-3 text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-card text-xs">
                                <template v-if="businesses.length > 0">
                                    <tr v-for="biz in businesses" :key="biz.id" class="transition hover:bg-muted/40">
                                        <td class="px-4 py-3 font-semibold text-ink">{{ biz.name }}</td>
                                        <td class="px-4 py-3">
                                            <div class="text-ink">{{ biz.user?.name || '-' }}</div>
                                            <div class="text-ink-muted">{{ biz.category?.name || '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-ink-muted">{{ biz.district || '-' }}</td>
                                        <td class="px-4 py-3">
                                            <StatusBadge :tone="biz.published_at ? 'success' : 'neutral'" dot size="sm">
                                                {{ biz.published_at ? 'Terpublikasi' : 'Draft / Ditangguhkan' }}
                                            </StatusBadge>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <button
                                                type="button"
                                                class="font-semibold underline"
                                                :class="biz.published_at ? 'text-warning-emphasis' : 'text-brand-ink'"
                                                @click="toggleBusinessPublication(biz)"
                                            >
                                                {{ biz.published_at ? 'Tangguhkan' : 'Publikasikan' }}
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr v-else>
                                    <td colspan="5" class="px-4 py-6 text-center text-ink-muted">Belum ada entitas usaha UMKM yang terdaftar.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="space-y-4 rounded-2xl border border-hairline bg-card p-5 shadow-card">
                    <div>
                        <h3 class="text-base font-bold text-ink">Master Kategori Usaha</h3>
                        <p class="text-xs text-ink-muted">Kelola referensi kategori yang digunakan oleh profil UMKM.</p>
                    </div>

                    <form class="space-y-3" @submit.prevent="submitCategory">
                        <div>
                            <InputLabel for="cat_name" value="Nama Kategori Baru" />
                            <div class="mt-1.5 flex gap-2">
                                <TextInput id="cat_name" v-model="categoryForm.name" type="text" class="block w-full text-sm" placeholder="Contoh: Kuliner & Pangan" required />
                                <PrimaryButton type="submit" :disabled="categoryForm.processing">Tambah</PrimaryButton>
                            </div>
                            <InputError class="mt-1" :message="categoryForm.errors.name" />
                        </div>
                    </form>

                    <div class="max-h-60 divide-y divide-hairline overflow-y-auto border-t border-hairline pt-2">
                        <div v-for="cat in categories" :key="cat.id" class="flex items-center justify-between py-2.5 text-xs">
                            <span class="font-medium text-ink">{{ cat.name }}</span>
                            <span class="rounded-full bg-canvas px-2.5 py-0.5 text-ink-muted">{{ cat.businesses_count ?? 0 }} UMKM</span>
                        </div>
                        <div v-if="categories.length === 0" class="py-4 text-center text-xs text-ink-muted">Belum ada kategori usaha.</div>
                    </div>
                </section>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                    <div class="border-b border-hairline px-5 py-4">
                        <h3 class="text-base font-bold text-ink">Direktori Organisasi Mitra Industri</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-hairline text-xs">
                            <thead class="bg-canvas text-ink-muted">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold uppercase">Organisasi</th>
                                    <th class="px-4 py-2.5 text-left font-semibold uppercase">Akun PIC</th>
                                    <th class="px-4 py-2.5 text-left font-semibold uppercase">Kontak</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-card">
                                <template v-if="partners.length > 0">
                                    <tr v-for="partner in partners" :key="partner.id" class="hover:bg-muted/40">
                                        <td class="px-4 py-2.5 font-semibold text-ink">{{ partner.organization_name }}</td>
                                        <td class="px-4 py-2.5 text-ink-muted">{{ partner.user?.name || '-' }} ({{ partner.user?.email || '-' }})</td>
                                        <td class="px-4 py-2.5 text-ink-muted">{{ partner.contact_phone || '-' }}</td>
                                    </tr>
                                </template>
                                <tr v-else>
                                    <td colspan="3" class="px-4 py-6 text-center text-ink-muted">Belum ada profil organisasi Mitra yang terdaftar.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                    <div class="flex items-center justify-between border-b border-hairline px-5 py-4">
                        <h3 class="text-base font-bold text-ink">Jejak Audit Terbaru</h3>
                        <Link :href="route('admin.audit_logs.index')" class="text-xs font-semibold text-brand-ink hover:underline">
                            Lihat Semua ({{ metrics.audit_logs_total ?? 0 }})
                        </Link>
                    </div>
                    <div class="divide-y divide-hairline px-5 py-2 text-xs">
                        <template v-if="recentAudits.length > 0">
                            <div v-for="audit in recentAudits" :key="audit.id" class="py-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold uppercase text-brand-ink">{{ audit.module }} • {{ audit.action }}</span>
                                    <span class="text-ink-muted">{{ audit.actor?.name || 'Sistem' }} ({{ audit.actor_role || '-' }})</span>
                                </div>
                                <div class="mt-0.5 text-ink">{{ audit.description }}</div>
                            </div>
                        </template>
                        <div v-else class="py-6 text-center text-ink-muted">Belum ada catatan aktivitas audit.</div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
