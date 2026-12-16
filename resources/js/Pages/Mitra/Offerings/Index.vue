<script setup>
import { nextTick, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    offerings: { type: Object, required: true },
    counts: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '', status: 'all' }) },
    hasPartnerProfile: { type: Boolean, default: false },
    partnerProfile: { type: Object, default: null },
    status: { type: String, default: '' },
});

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? 'all');
const showFormModal = ref(false);
const editingOffering = ref(null);
const archivingOffering = ref(null);
const feedbackVisible = ref(true);

const form = useForm({ title: '', description: '', publish_now: true });
const actionForm = useForm({});

watch(() => props.status, () => {
    feedbackVisible.value = true;
});

function applyFilters() {
    router.get(
        route('mitra.offerings.index'),
        {
            search: search.value.trim() || undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

async function openFormModal(offering = null) {
    editingOffering.value = offering;
    form.clearErrors();
    form.title = offering?.title ?? '';
    form.description = offering?.description ?? '';
    form.publish_now = offering ? offering.status === 'published' : true;
    showFormModal.value = true;
    await nextTick();
    document.getElementById('offering-title')?.focus();
}

function submitOffering() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showFormModal.value = false;
            editingOffering.value = null;
            form.reset();
        },
    };
    if (editingOffering.value?.id) {
        form.put(route('mitra.offerings.update', editingOffering.value.id), options);
        return;
    }
    form.post(route('mitra.offerings.store'), options);
}

function togglePublish(offering) {
    actionForm.post(route('mitra.offerings.publish', offering.id), { preserveScroll: true });
}

function submitArchive() {
    if (!archivingOffering.value) return;
    actionForm.post(route('mitra.offerings.archive', archivingOffering.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            archivingOffering.value = null;
        },
    });
}
</script>

<template>
    <MitraLayout title="Solusi Digital Mitra" subtitle="Publikasikan penawaran layanan digital atau pendampingan untuk UMKM.">
        <Head title="Solusi Digital Mitra" />

        <template #header-actions>
            <PrimaryButton :disabled="!hasPartnerProfile" @click="openFormModal(null)">
                + Tambah Penawaran
            </PrimaryButton>
        </template>

        <div class="space-y-6">
            <div v-if="status && feedbackVisible" role="status" class="flex items-center justify-between rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis">
                <p>{{ status }}</p>
                <button type="button" class="text-xs underline" @click="feedbackVisible = false">Tutup</button>
            </div>

            <div v-if="!hasPartnerProfile" class="rounded-2xl border border-warning/30 bg-lightwarning p-6 text-center">
                <p class="text-sm font-semibold text-ink">Lengkapi Profil Organisasi Mitra terlebih dahulu untuk mempublikasikan solusi digital.</p>
                <Link :href="route('mitra.profile.edit')" class="mt-3 inline-flex h-10 items-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground">
                    Lengkapi Profil Mitra →
                </Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard label="Total Penawaran" :value="(counts.published ?? 0) + (counts.draft ?? 0) + (counts.archived ?? 0)" tone="primary" />
                <StatCard label="Dipublikasikan" :value="counts.published ?? 0" tone="success" />
                <StatCard label="Draft / Arsip" :value="(counts.draft ?? 0) + (counts.archived ?? 0)" tone="warning" />
            </div>

            <section class="rounded-2xl border border-hairline bg-card p-4 shadow-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex rounded-full border border-hairline bg-muted p-1">
                        <button
                            v-for="tab in [
                                { key: 'all', label: 'Semua' },
                                { key: 'published', label: 'Publik' },
                                { key: 'draft', label: 'Draft' },
                                { key: 'archived', label: 'Arsip' },
                            ]"
                            :key="tab.key"
                            type="button"
                            class="rounded-full px-3.5 py-1.5 text-xs font-semibold"
                            :class="statusFilter === tab.key ? 'bg-primary text-primary-foreground' : 'text-ink-muted'"
                            @click="statusFilter = tab.key; applyFilters()"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                    <div class="flex gap-2">
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari penawaran..."
                            class="h-10 rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary"
                            @keydown.enter="applyFilters"
                        />
                        <SecondaryButton @click="applyFilters">Cari</SecondaryButton>
                    </div>
                </div>
            </section>

            <div v-if="offerings.data?.length" class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="item in offerings.data"
                    :key="item.id"
                    class="flex flex-col justify-between rounded-2xl border border-hairline bg-card p-5 shadow-card"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <StatusBadge :tone="item.status === 'published' ? 'success' : item.status === 'draft' ? 'warning' : 'neutral'">
                                {{ item.status === 'published' ? 'Dipublikasikan' : item.status === 'draft' ? 'Draft' : 'Diarsipkan' }}
                            </StatusBadge>
                        </div>
                        <h3 class="mt-3 line-clamp-2 break-words text-base font-bold text-ink">{{ item.title }}</h3>
                        <p class="mt-1.5 text-sm text-ink-muted whitespace-pre-line">{{ item.description }}</p>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-hairline pt-3">
                        <SecondaryButton class="h-8 px-3 text-xs" @click="openFormModal(item)">Edit</SecondaryButton>
                        <SecondaryButton v-if="item.status !== 'archived'" class="h-8 px-3 text-xs" @click="togglePublish(item)">
                            {{ item.status === 'published' ? 'Jadikan Draft' : 'Publikasikan' }}
                        </SecondaryButton>
                        <button
                            v-if="item.status !== 'archived'"
                            type="button"
                            class="inline-flex h-8 items-center rounded-full bg-lighterror px-3 text-xs font-semibold text-error-emphasis"
                            @click="archivingOffering = item"
                        >
                            Arsipkan
                        </button>
                    </div>
                </article>
            </div>
            <EmptyState v-else title="Belum ada penawaran solusi digital" description="Buat penawaran pertama Anda untuk membantu UMKM bertransformasi." />
        </div>

        <Modal :show="showFormModal" max-width="lg" @close="showFormModal = false">
            <form class="space-y-4 p-6" @submit.prevent="submitOffering">
                <h3 class="text-lg font-bold text-ink">{{ editingOffering ? 'Edit Solusi Digital' : 'Tambah Solusi Digital' }}</h3>
                <div>
                    <InputLabel for="offering-title" value="Judul Penawaran" />
                    <TextInput id="offering-title" v-model="form.title" required class="mt-1.5" />
                    <InputError :message="form.errors.title" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="offering-desc" value="Deskripsi &amp; Cakupan Solusi" />
                    <textarea
                        id="offering-desc"
                        v-model="form.description"
                        rows="4"
                        class="mt-1.5 w-full rounded-lg border border-input bg-card p-3.5 text-sm text-ink outline-none focus:border-primary"
                        required
                    />
                    <InputError :message="form.errors.description" class="mt-1" />
                </div>
                <label class="flex items-center gap-2 text-sm text-ink">
                    <input v-model="form.publish_now" type="checkbox" class="size-4 rounded border-input text-brand-ink" />
                    <span>Publikasikan langsung ke katalog UMKM</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <SecondaryButton @click="showFormModal = false">Batal</SecondaryButton>
                    <PrimaryButton type="submit" :disabled="form.processing">Simpan</PrimaryButton>
                </div>
            </form>
        </Modal>

        <Modal :show="Boolean(archivingOffering)" max-width="md" @close="archivingOffering = null">
            <div class="p-6">
                <h3 class="text-lg font-bold text-ink">Arsipkan {{ archivingOffering?.title }}?</h3>
                <p class="mt-2 text-sm text-ink-muted">Penawaran yang diarsipkan tidak akan tampil di katalog UMKM.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="archivingOffering = null">Batal</SecondaryButton>
                    <DangerButton :disabled="actionForm.processing" @click="submitArchive">Arsipkan</DangerButton>
                </div>
            </div>
        </Modal>
    </MitraLayout>
</template>
