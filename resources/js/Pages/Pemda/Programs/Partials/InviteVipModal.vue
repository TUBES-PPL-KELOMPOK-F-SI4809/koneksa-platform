<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    program: {
        type: Object,
        required: true,
    },
    candidates: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['sent', 'cancel']);

const defaultType = computed(() => (props.program.target_participant === 'mitra' ? 'mitra' : 'umkm'));
const candidateSearch = ref('');

const form = useForm({
    participant_type: defaultType.value,
    organization_id: '',
    invitation_note: '',
});

const allowedTypes = computed(() => {
    if (props.program.target_participant === 'umkm') {
        return [{ value: 'umkm', label: 'UMKM' }];
    }
    if (props.program.target_participant === 'mitra') {
        return [{ value: 'mitra', label: 'Mitra Industri' }];
    }

    return [
        { value: 'umkm', label: 'UMKM' },
        { value: 'mitra', label: 'Mitra Industri' },
    ];
});

const filteredCandidates = computed(() => {
    const list = props.candidates?.[form.participant_type] ?? [];
    const q = candidateSearch.value.trim().toLowerCase();
    if (!q) {
        return list;
    }

    return list.filter(
        (item) =>
            item.name.toLowerCase().includes(q) ||
            (item.subtitle && item.subtitle.toLowerCase().includes(q)),
    );
});

watch(
    () => form.participant_type,
    () => {
        form.organization_id = '';
        candidateSearch.value = '';
        form.clearErrors('organization_id');
    },
);

function submit() {
    form.post(route('pemda.programs.invitations.store', props.program.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('organization_id', 'invitation_note');
            emit('sent');
        },
    });
}
</script>

<template>
    <form class="flex flex-col gap-5" @submit.prevent="submit">
        <div>
            <h2 id="invite-vip-title" class="text-xl font-bold text-ink">
                Kirim Undangan Khusus (VIP)
            </h2>
            <p class="mt-1.5 text-sm text-ink-secondary">
                Pilih UMKM atau Mitra Industri yang sesuai sasaran program <strong>{{ program.title }}</strong>. Sisa kuota saat ini: <strong>{{ program.remaining_quota }}</strong> kursi.
            </p>
        </div>

        <div v-if="form.errors.program || form.errors.quota" role="alert" class="rounded-xl border border-danger/30 bg-danger-light p-3 text-sm text-danger-dark">
            {{ form.errors.program || form.errors.quota }}
        </div>

        <div>
            <InputLabel for="vip-participant-type" value="Jenis peserta sasaran" />
            <select
                id="vip-participant-type"
                v-model="form.participant_type"
                class="mt-1.5 h-11 w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                :disabled="form.processing"
            >
                <option v-for="opt in allowedTypes" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>
            <InputError :message="form.errors.participant_type" class="mt-1" />
        </div>

        <div>
            <InputLabel for="vip-candidate-search" value="Cari &amp; pilih organisasi target (wajib)" />
            <input
                id="vip-candidate-search"
                v-model="candidateSearch"
                type="search"
                placeholder="Filter nama usaha atau organisasi…"
                class="mt-1.5 h-10 w-full rounded-xl border-hairline bg-canvas px-3 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                :disabled="form.processing"
            />

            <select
                id="vip-organization-id"
                v-model="form.organization_id"
                required
                class="mt-2 h-11 w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                :disabled="form.processing || !filteredCandidates.length"
            >
                <option value="" disabled>
                    {{ filteredCandidates.length ? '-- Pilih penerima undangan VIP --' : 'Tidak ada kandidat tersedia / sudah terdaftar semua' }}
                </option>
                <option v-for="item in filteredCandidates" :key="item.id" :value="item.id">
                    {{ item.name }}{{ item.subtitle ? ` (${item.subtitle})` : '' }}{{ item.is_verified ? ' ✓ Terverifikasi' : '' }}
                </option>
            </select>
            <InputError :message="form.errors.organization_id" class="mt-1" />
        </div>

        <div>
            <InputLabel for="vip-invitation-note" value="Pesan / keterangan undangan VIP (opsional)" />
            <textarea
                id="vip-invitation-note"
                v-model="form.invitation_note"
                rows="3"
                maxlength="2000"
                placeholder="Contoh: Anda diundang sebagai perwakilan sektor kuliner unggulan Kota Bandung."
                class="mt-1.5 block w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                :disabled="form.processing"
            />
            <InputError :message="form.errors.invitation_note" class="mt-1" />
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-hairline pt-4">
            <SecondaryButton class="min-h-11" :disabled="form.processing" @click="emit('cancel')">
                Batal
            </SecondaryButton>
            <PrimaryButton
                type="submit"
                class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500 disabled:opacity-50"
                :disabled="form.processing || !form.organization_id"
            >
                {{ form.processing ? 'Mengirim…' : 'Kirim Undangan VIP' }}
            </PrimaryButton>
        </div>
    </form>
</template>
