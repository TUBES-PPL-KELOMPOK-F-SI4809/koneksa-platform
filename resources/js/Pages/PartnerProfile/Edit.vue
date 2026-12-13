<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import MitraLayout from '@/Layouts/MitraLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    partnerProfile: { type: Object, default: null },
    cooperationTypes: { type: Array, default: () => [] },
    entityCategories: { type: Array, default: () => [] },
    status: { type: String, default: '' },
});

const valuesFromProfile = () => ({
    organization_name: props.partnerProfile?.organization_name ?? '',
    industry: props.partnerProfile?.industry ?? '',
    description: props.partnerProfile?.description ?? '',
    address: props.partnerProfile?.address ?? '',
    contact_phone: props.partnerProfile?.contact_phone ?? '',
    website_url: props.partnerProfile?.website_url ?? '',
    cooperation_type_ids: Array.isArray(props.partnerProfile?.cooperation_type_ids)
        ? props.partnerProfile.cooperation_type_ids.map((id) => Number(id))
        : [],
});

const form = useForm(valuesFromProfile());
const errorSummary = ref(null);
const feedback = ref(props.status || '');
const showDeleteModal = ref(false);
const deleteProcessing = ref(false);

const categoryOptions = computed(() => {
    const base = [...props.entityCategories];
    const current = props.partnerProfile?.industry?.trim();
    if (current && !base.includes(current)) base.unshift(current);
    return base;
});

function submit() {
    feedback.value = '';
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults(valuesFromProfile());
            form.reset();
            feedback.value = 'Profil organisasi mitra berhasil disimpan.';
        },
        onError: async () => {
            await nextTick();
            errorSummary.value?.focus();
        },
    };
    if (props.partnerProfile?.id) {
        form.put(route('mitra.profile.update', props.partnerProfile.id), options);
        return;
    }
    form.post(route('mitra.profile.store'), options);
}

function confirmDelete() {
    if (!props.partnerProfile?.id) return;
    deleteProcessing.value = true;
    router.delete(route('mitra.profile.destroy', props.partnerProfile.id), {
        onFinish: () => {
            deleteProcessing.value = false;
            showDeleteModal.value = false;
        },
    });
}
</script>

<template>
    <MitraLayout
        title="Profil Organisasi Mitra"
        subtitle="Kelola identitas organisasi Mitra Industri dan preferensi dukungan bisnis."
    >
        <Head title="Profil Mitra" />

        <div class="max-w-3xl space-y-6">
            <div v-if="feedback" role="status" class="rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis">
                {{ feedback }}
            </div>

            <div v-if="form.hasErrors" ref="errorSummary" tabindex="-1" role="alert" class="rounded-2xl border border-error/30 bg-lighterror p-4 text-sm text-error-emphasis">
                <p class="font-semibold">Periksa kembali isian profil mitra</p>
            </div>

            <form class="space-y-6" @submit.prevent="submit">
                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card space-y-4">
                    <div class="flex items-center justify-between border-b border-hairline pb-4">
                        <h2 class="text-base font-semibold text-ink">Identitas Organisasi</h2>
                        <StatusBadge :tone="partnerProfile ? 'success' : 'warning'">
                            {{ partnerProfile ? 'Profil Aktif' : 'Belum Lengkap' }}
                        </StatusBadge>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="partner-organization_name" value="Nama Organisasi (Wajib)" />
                            <TextInput id="partner-organization_name" v-model="form.organization_name" required class="mt-1.5" />
                            <InputError :message="form.errors.organization_name" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="partner-industry" value="Sektor / Kategori Entitas" />
                            <select
                                id="partner-industry"
                                v-model="form.industry"
                                class="mt-1.5 h-11 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink outline-none focus:border-primary"
                                required
                            >
                                <option value="" disabled>Pilih kategori...</option>
                                <option v-for="cat in categoryOptions" :key="cat" :value="cat">{{ cat }}</option>
                            </select>
                            <InputError :message="form.errors.industry" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="partner-description" value="Deskripsi Organisasi &amp; Kapasitas" />
                        <textarea
                            id="partner-description"
                            v-model="form.description"
                            rows="4"
                            class="mt-1.5 w-full rounded-lg border border-input bg-card p-3.5 text-sm text-ink outline-none focus:border-primary"
                            required
                        />
                        <InputError :message="form.errors.description" class="mt-1" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="partner-contact_phone" value="Telepon Narahubung" />
                            <TextInput id="partner-contact_phone" v-model="form.contact_phone" class="mt-1.5" />
                            <InputError :message="form.errors.contact_phone" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="partner-website_url" value="Website (Opsional)" />
                            <TextInput id="partner-website_url" v-model="form.website_url" type="url" class="mt-1.5" placeholder="https://..." />
                            <InputError :message="form.errors.website_url" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="partner-address" value="Alamat Organisasi" />
                        <TextInput id="partner-address" v-model="form.address" class="mt-1.5" />
                        <InputError :message="form.errors.address" class="mt-1" />
                    </div>
                </section>

                <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card space-y-3">
                    <h2 class="text-base font-semibold text-ink">Preferensi Dukungan Bisnis</h2>
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <label
                            v-for="ctype in cooperationTypes"
                            :key="ctype.id"
                            class="flex items-center gap-2.5 rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink cursor-pointer"
                        >
                            <input
                                v-model="form.cooperation_type_ids"
                                type="checkbox"
                                :value="Number(ctype.id)"
                                class="size-4 rounded border-input text-brand-ink"
                            />
                            <span>{{ ctype.name }}</span>
                        </label>
                    </div>
                    <InputError :message="form.errors.cooperation_type_ids" />
                </section>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <DangerButton v-if="partnerProfile?.id" type="button" @click="showDeleteModal = true">
                        Hapus Profil
                    </DangerButton>
                    <PrimaryButton type="submit" class="ml-auto" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Profil Mitra' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>

        <Modal :show="showDeleteModal" max-width="md" @close="showDeleteModal = false">
            <div class="p-6">
                <h3 class="text-lg font-bold text-ink">Hapus Profil Mitra?</h3>
                <p class="mt-2 text-sm text-ink-muted">Tindakan ini akan menghapus profil organisasi Mitra Anda.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="showDeleteModal = false">Batal</SecondaryButton>
                    <DangerButton :disabled="deleteProcessing" @click="confirmDelete">Hapus</DangerButton>
                </div>
            </div>
        </Modal>
    </MitraLayout>
</template>
