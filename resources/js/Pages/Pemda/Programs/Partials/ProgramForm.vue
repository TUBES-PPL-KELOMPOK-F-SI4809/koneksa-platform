<script setup>
import { computed, nextTick, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    program: {
        type: Object,
        default: null,
    },
    categories: {
        type: Array,
        required: true,
    },
    targetOptions: {
        type: Array,
        required: true,
    },
});

const emit = defineEmits(['saved', 'cancel', 'processing']);

function toJakartaInput(iso) {
    if (!iso) {
        return '';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return '';
    }
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).formatToParts(date);

    const map = Object.fromEntries(parts.map((part) => [part.type, part.value]));
    const hour = map.hour === '24' ? '00' : map.hour;

    return `${map.year}-${map.month}-${map.day}T${hour}:${map.minute}`;
}

function toJakartaIso(localValue) {
    if (!localValue) {
        return '';
    }

    return /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(localValue) ? `${localValue}:00+07:00` : localValue;
}

const categoryChoices = computed(() => {
    const current = props.program?.category;
    if (current && !props.categories.includes(current)) {
        return [current, ...props.categories];
    }

    return props.categories;
});

const minQuota = computed(() => Math.max(1, props.program?.accepted_count ?? 0));

const form = useForm({
    title: props.program?.title ?? '',
    category: props.program?.category ?? props.categories[0] ?? 'Pelatihan',
    target_participant: props.program?.target_participant ?? 'umkm',
    quota: props.program?.quota ?? 30,
    location: props.program?.location ?? '',
    description: props.program?.description ?? '',
    requirements: props.program?.requirements ?? '',
    registration_opens_at: toJakartaInput(props.program?.registration_opens_at),
    registration_closes_at: toJakartaInput(props.program?.registration_closes_at),
    starts_at: toJakartaInput(props.program?.starts_at),
    ends_at: toJakartaInput(props.program?.ends_at),
    status: props.program?.status ?? 'draft',
});

const errorSummary = ref(null);
const errors = computed(() => Object.entries(form.errors));

function focusError(key) {
    document.getElementById(`program-${key}`)?.focus() ?? errorSummary.value?.focus();
}

function submit() {
    const options = {
        preserveScroll: true,
        onStart: () => emit('processing', true),
        onFinish: () => emit('processing', false),
        onSuccess: () => {
            emit('processing', false);
            emit('saved');
        },
        onError: async () => {
            await nextTick();
            errorSummary.value?.focus();
        },
    };

    form.transform((data) => ({
        ...data,
        registration_opens_at: toJakartaIso(data.registration_opens_at),
        registration_closes_at: toJakartaIso(data.registration_closes_at),
        starts_at: toJakartaIso(data.starts_at),
        ends_at: toJakartaIso(data.ends_at),
    }));

    if (props.program) {
        form.put(route('pemda.programs.update', props.program.id), options);
    } else {
        form.post(route('pemda.programs.store'), options);
    }
}
</script>

<template>
    <form class="flex flex-col gap-5" @submit.prevent="submit">
        <div>
            <h2 id="program-form-title" class="text-xl font-bold text-ink">
                {{ program ? 'Edit program atau event' : 'Buat program atau event baru' }}
            </h2>
            <p id="program-form-description" class="mt-1.5 text-sm text-ink-secondary">
                Lengkapi informasi program, kategori, sasaran peserta, persyaratan, kuota, dan jadwal dalam zona waktu WIB.
            </p>
        </div>

        <div
            v-if="errors.length"
            ref="errorSummary"
            tabindex="-1"
            role="alert"
            class="rounded-xl border border-danger/30 bg-danger-light p-4 text-sm text-danger-dark focus:outline-none focus:ring-2 focus:ring-danger"
        >
            <p class="font-semibold">Periksa kembali isian sebelum menyimpan</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                <li v-for="[key, message] in errors" :key="key">
                    <button type="button" class="text-left underline" @click="focusError(key)">
                        {{ message }}
                    </button>
                </li>
            </ul>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <InputLabel for="program-title" value="Judul program / event (wajib)" />
                <TextInput
                    id="program-title"
                    v-model="form.title"
                    required
                    maxlength="200"
                    placeholder="Contoh: Pelatihan Ekspor & Digital Marketing UMKM 2026"
                    class="mt-1.5 block w-full"
                    :disabled="form.processing"
                    :aria-invalid="!!form.errors.title"
                />
                <InputError :message="form.errors.title" class="mt-1" />
            </div>

            <div>
                <InputLabel for="program-category" value="Kategori kegiatan (wajib)" />
                <select
                    id="program-category"
                    v-model="form.category"
                    required
                    class="mt-1.5 h-11 w-full rounded-lg border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                    :disabled="form.processing"
                    :aria-invalid="!!form.errors.category"
                >
                    <option v-for="cat in categoryChoices" :key="cat" :value="cat">
                        {{ cat }}
                    </option>
                </select>
                <InputError :message="form.errors.category" class="mt-1" />
            </div>

            <div>
                <InputLabel for="program-target_participant" value="Sasaran peserta (wajib)" />
                <select
                    id="program-target_participant"
                    v-model="form.target_participant"
                    required
                    class="mt-1.5 h-11 w-full rounded-lg border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                    :disabled="form.processing"
                    :aria-invalid="!!form.errors.target_participant"
                >
                    <option v-for="opt in targetOptions" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                    </option>
                </select>
                <InputError :message="form.errors.target_participant" class="mt-1" />
            </div>

            <div>
                <InputLabel for="program-quota" value="Kuota peserta (wajib)" />
                <TextInput
                    id="program-quota"
                    v-model="form.quota"
                    type="number"
                    :min="minQuota"
                    max="2147483647"
                    step="1"
                    required
                    class="mt-1.5 block w-full"
                    :disabled="form.processing"
                    :aria-invalid="!!form.errors.quota"
                />
                <p v-if="program?.accepted_count > 0" class="mt-1 text-xs text-ink-muted">
                    Minimal {{ program.accepted_count }} (jumlah peserta diterima saat ini).
                </p>
                <InputError :message="form.errors.quota" class="mt-1" />
            </div>

            <div>
                <InputLabel for="program-location" value="Lokasi / media pelaksanaan" />
                <TextInput
                    id="program-location"
                    v-model="form.location"
                    maxlength="255"
                    placeholder="Contoh: Bandung Creative Hub atau Daring (Zoom)"
                    class="mt-1.5 block w-full"
                    :disabled="form.processing"
                    :aria-invalid="!!form.errors.location"
                />
                <InputError :message="form.errors.location" class="mt-1" />
            </div>
        </div>

        <div>
            <InputLabel for="program-description" value="Deskripsi program (wajib)" />
            <textarea
                id="program-description"
                v-model="form.description"
                rows="3"
                required
                maxlength="10000"
                placeholder="Jelaskan tujuan, manfaat, dan rangkaian kegiatan."
                class="mt-1.5 block w-full rounded-lg border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                :disabled="form.processing"
                :aria-invalid="!!form.errors.description"
            />
            <InputError :message="form.errors.description" class="mt-1" />
        </div>

        <div>
            <InputLabel for="program-requirements" value="Persyaratan peserta" />
            <textarea
                id="program-requirements"
                v-model="form.requirements"
                rows="3"
                maxlength="10000"
                placeholder="Contoh: 1. Usaha aktif di Kota Bandung. 2. Memiliki profil terverifikasi."
                class="mt-1.5 block w-full rounded-lg border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                :disabled="form.processing"
                :aria-invalid="!!form.errors.requirements"
            />
            <InputError :message="form.errors.requirements" class="mt-1" />
        </div>

        <fieldset class="rounded-xl border border-hairline bg-canvas/70 p-4">
            <legend class="px-1 text-sm font-semibold text-ink">Jadwal pendaftaran &amp; pelaksanaan (WIB)</legend>
            <div class="mt-2 grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="program-registration_opens_at" value="Buka pendaftaran (wajib)" />
                    <input
                        id="program-registration_opens_at"
                        v-model="form.registration_opens_at"
                        type="datetime-local"
                        required
                        class="mt-1.5 h-11 w-full rounded-lg border-hairline bg-white text-sm focus:border-primary-500 focus:ring-primary-500"
                        :disabled="form.processing"
                        :aria-invalid="!!form.errors.registration_opens_at"
                    />
                    <InputError :message="form.errors.registration_opens_at" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="program-registration_closes_at" value="Tutup pendaftaran (wajib)" />
                    <input
                        id="program-registration_closes_at"
                        v-model="form.registration_closes_at"
                        type="datetime-local"
                        required
                        class="mt-1.5 h-11 w-full rounded-lg border-hairline bg-white text-sm focus:border-primary-500 focus:ring-primary-500"
                        :disabled="form.processing"
                        :aria-invalid="!!form.errors.registration_closes_at"
                    />
                    <InputError :message="form.errors.registration_closes_at" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="program-starts_at" value="Mulai kegiatan (wajib)" />
                    <input
                        id="program-starts_at"
                        v-model="form.starts_at"
                        type="datetime-local"
                        required
                        class="mt-1.5 h-11 w-full rounded-lg border-hairline bg-white text-sm focus:border-primary-500 focus:ring-primary-500"
                        :disabled="form.processing"
                        :aria-invalid="!!form.errors.starts_at"
                    />
                    <InputError :message="form.errors.starts_at" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="program-ends_at" value="Selesai kegiatan (wajib)" />
                    <input
                        id="program-ends_at"
                        v-model="form.ends_at"
                        type="datetime-local"
                        required
                        class="mt-1.5 h-11 w-full rounded-lg border-hairline bg-white text-sm focus:border-primary-500 focus:ring-primary-500"
                        :disabled="form.processing"
                        :aria-invalid="!!form.errors.ends_at"
                    />
                    <InputError :message="form.errors.ends_at" class="mt-1" />
                </div>
            </div>
        </fieldset>

        <div>
            <InputLabel for="program-status" value="Status publikasi &amp; pendaftaran" />
            <select
                id="program-status"
                v-model="form.status"
                class="mt-1.5 h-11 w-full rounded-lg border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                :disabled="form.processing"
                :aria-invalid="!!form.errors.status"
            >
                <option value="draft">Draft (Disimpan internal, belum dipublikasikan)</option>
                <option value="published">Dipublikasikan (Tampil publik &amp; pendaftaran dibuka sesuai jadwal)</option>
                <option value="closed">Pendaftaran Ditutup</option>
            </select>
            <InputError :message="form.errors.status" class="mt-1" />
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-hairline pt-4">
            <SecondaryButton class="min-h-11" :disabled="form.processing" @click="emit('cancel')">
                Batal
            </SecondaryButton>
            <PrimaryButton
                class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500 focus:bg-primary-700 active:bg-primary-700 disabled:opacity-50"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Menyimpan…' : (program ? 'Simpan perubahan' : 'Simpan program') }}
            </PrimaryButton>
        </div>
    </form>
</template>
