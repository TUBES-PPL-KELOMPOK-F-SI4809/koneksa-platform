<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import UmkmLayout from '@/Layouts/UmkmLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    business: {
        type: Object,
        default: null,
    },
    hasPending: {
        type: Boolean,
        default: false,
    },
    requests: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    nib: '',
    npwp: '',
    notes: '',
    attachment: null,
});

function submit() {
    form.post(route('umkm.verification.store'), {
        forceFormData: true,
        onSuccess: () => form.reset(),
    });
}

function statusBadge(status) {
    if (status === 'approved') {
        return { tone: 'success', label: 'Disetujui' };
    }
    if (status === 'rejected') {
        return { tone: 'danger', label: 'Ditolak' };
    }

    return { tone: 'warning', label: 'Menunggu Pemeriksaan' };
}
</script>

<template>
    <Head title="Verifikasi Administratif UMKM" />

    <UmkmLayout
        title="Verifikasi Administratif Usaha"
        subtitle="Ajukan pemeriksaan administratif kepada Pemerintah Daerah untuk mendapatkan status UMKM Terverifikasi."
    >
        <div class="space-y-6">
            <PageHeader
                title="Verifikasi Administratif UMKM"
                description="Status verifikasi merupakan hasil pemeriksaan administratif oleh Pemerintah Daerah dan bukan sertifikasi legal usaha."
                :crumbs="[
                    { label: 'Dashboard', href: route('umkm.dashboard') },
                    { label: 'Verifikasi Usaha' },
                ]"
            />

            <div
                v-if="!business"
                class="rounded-2xl border border-warning/30 bg-lightwarning p-5 text-xs text-warning-emphasis"
            >
                <p class="font-semibold">Profil usaha belum dilengkapi.</p>
                <p class="mt-1">
                    Anda harus melengkapi identitas usaha terlebih dahulu sebelum mengajukan verifikasi administratif.
                </p>
                <Link
                    :href="route('business-profile.edit')"
                    class="mt-3 inline-flex h-9 items-center rounded-full bg-primary px-4 font-semibold text-primary-foreground"
                >
                    Lengkapi Profil Usaha →
                </Link>
            </div>

            <template v-else>
                <div
                    v-if="business.is_verified"
                    role="status"
                    class="flex items-center justify-between rounded-2xl border border-success/30 bg-lightsuccess p-5 text-xs text-success-emphasis"
                >
                    <div>
                        <p class="text-sm font-semibold">Usaha Anda Telah Terverifikasi</p>
                        <p class="mt-0.5">Lencana UMKM Terverifikasi aktif pada profil publik {{ business.name }}.</p>
                    </div>
                    <StatusBadge tone="success">Terverifikasi</StatusBadge>
                </div>

                <!-- Form Pengajuan -->
                <section
                    v-if="!business.is_verified"
                    class="rounded-2xl border border-hairline bg-card p-6 shadow-card"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Formulir Pengajuan Verifikasi</h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Pastikan data NIB dan dokumen pendukung sesuai dengan profil usaha <strong>{{ business.name }}</strong>.
                            </p>
                        </div>
                        <StatusBadge v-if="hasPending" tone="warning">
                            Pengajuan Sedang Diproses
                        </StatusBadge>
                    </div>

                    <div
                        v-if="hasPending"
                        class="mt-4 rounded-xl border border-warning/30 bg-lightwarning p-4 text-xs text-warning-emphasis"
                    >
                        Anda masih memiliki pengajuan berstatus <strong>Menunggu Pemeriksaan</strong>. Pengajuan baru dapat dikirim setelah pemeriksaan selesai.
                    </div>

                    <form v-else class="mt-5 space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel for="nib" value="Nomor Induk Berusaha (NIB) *" />
                                <TextInput
                                    id="nib"
                                    v-model="form.nib"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Contoh: 1234567890123"
                                    required
                                />
                                <InputError :message="form.errors.nib" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="npwp" value="NPWP Usaha (Opsional)" />
                                <TextInput
                                    id="npwp"
                                    v-model="form.npwp"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Contoh: 01.234.567.8-901.000"
                                />
                                <InputError :message="form.errors.npwp" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="attachment" value="Lampiran Dokumen Pendukung (PDF/JPG/PNG, maks 2MB)" />
                            <input
                                id="attachment"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="mt-1 block w-full rounded-xl border border-hairline bg-canvas px-3 py-2 text-xs text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary-foreground"
                                @change="form.attachment = $event.target.files[0] ?? null"
                            >
                            <InputError :message="form.errors.attachment" class="mt-1" />
                        </div>

                        <div>
                            <InputLabel for="notes" value="Catatan Tambahan (Opsional)" />
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="3"
                                class="mt-1 block w-full rounded-xl border-hairline bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:ring-primary"
                                placeholder="Informasi tambahan untuk petugas pemeriksa Pemda..."
                            />
                            <InputError :message="form.errors.notes" class="mt-1" />
                        </div>

                        <InputError :message="form.errors.verification" />

                        <div class="flex justify-end">
                            <PrimaryButton :disabled="form.processing">
                                {{ form.processing ? 'Mengirim...' : 'Ajukan Verifikasi' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </section>

                <!-- Riwayat Pengajuan -->
                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                    <h2 class="text-base font-semibold text-ink">Riwayat Pengajuan Verifikasi</h2>
                    <div v-if="requests.length > 0" class="mt-4 space-y-3">
                        <div
                            v-for="item in requests"
                            :key="item.id"
                            class="rounded-xl border border-hairline bg-canvas p-4 text-xs"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-ink">Pengajuan #{{ item.id }}</span>
                                    <span class="mx-2 text-ink-subtle">·</span>
                                    <span class="font-mono text-ink-muted">NIB: {{ item.submitted_data?.nib ?? '-' }}</span>
                                </div>
                                <StatusBadge :tone="statusBadge(item.status).tone" size="sm">
                                    {{ statusBadge(item.status).label }}
                                </StatusBadge>
                            </div>
                            <p class="mt-1.5 text-ink-muted">
                                Diajukan: {{ item.created_at }}
                                <span v-if="item.reviewed_at"> · Diperiksa: {{ item.reviewed_at }} oleh {{ item.reviewer_name ?? 'Pemda' }}</span>
                            </p>
                            <p v-if="item.review_note" class="mt-2 rounded-lg border border-hairline bg-card p-2.5 text-ink">
                                <strong>Catatan Pemeriksa:</strong> {{ item.review_note }}
                            </p>
                        </div>
                    </div>
                    <div v-else class="mt-4">
                        <EmptyState
                            title="Belum ada riwayat pengajuan"
                            description="Ajukan verifikasi administratif untuk menampilkan status pemeriksaan di sini."
                        />
                    </div>
                </section>
            </template>
        </div>
    </UmkmLayout>
</template>
