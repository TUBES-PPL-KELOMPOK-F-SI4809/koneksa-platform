<script setup>
import { nextTick, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    proposalId: {
        type: [Number, String],
        required: true,
    },
    updates: {
        type: Array,
        default: () => [],
    },
    totalUpdatesCount: {
        type: Number,
        default: null,
    },
    latestProgress: {
        type: Number,
        default: 0,
    },
    canAddUpdate: {
        type: Boolean,
        default: false,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const showCreateModal = ref(false);
const localSuccess = ref('');

const form = useForm({
    activity_title: '',
    progress_percentage: props.latestProgress ?? 0,
    progress_note: '',
    attachment_path: '',
});

const displayedTotalCount = props.totalUpdatesCount ?? props.updates.length;

async function openCreateModal() {
    form.clearErrors();
    form.activity_title = '';
    form.progress_note = '';
    form.attachment_path = '';
    form.progress_percentage = props.latestProgress ?? 0;
    localSuccess.value = '';
    showCreateModal.value = true;

    await nextTick();
    document.getElementById(`update-title-${props.proposalId}`)?.focus();
}

function closeCreateModal() {
    if (form.processing) {
        return;
    }
    showCreateModal.value = false;
}

function submitUpdate() {
    form.post(route('partnerships.updates.store', props.proposalId), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            form.reset();
            localSuccess.value = 'Catatan perkembangan progres berhasil ditambahkan.';
        },
    });
}
</script>

<template>
    <div class="rounded-xl border border-hairline bg-canvas/50 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        Linimasa Progres Kemitraan
                    </h3>
                    <span class="rounded-full bg-white px-2.5 py-0.5 font-mono text-[11px] font-semibold text-primary-700 ring-1 ring-inset ring-hairline">
                        {{ latestProgress }}%
                    </span>
                </div>

                <!-- Progress Bar -->
                <div class="mt-2 flex items-center gap-3">
                    <div class="h-2 w-full max-w-xs overflow-hidden rounded-full bg-white ring-1 ring-inset ring-hairline">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-secondary-500 to-primary-600 transition-all"
                            :style="{ width: `${Math.min(100, Math.max(0, latestProgress))}%` }"
                        ></div>
                    </div>
                    <span class="text-[11px] text-ink-muted">
                        {{ totalUpdatesCount ?? updates.length }} pembaruan tercatat
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link
                    v-if="compact"
                    :href="route('partnerships.updates.index', proposalId)"
                    class="inline-flex min-h-9 items-center rounded-xl border border-hairline bg-white px-3 text-xs font-semibold text-ink-secondary transition hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Lihat Linimasa Lengkap
                </Link>
                <PrimaryButton
                    v-if="canAddUpdate"
                    type="button"
                    class="min-h-9 rounded-xl bg-secondary-600 px-3 text-xs hover:bg-secondary-700 focus:bg-secondary-700"
                    @click="openCreateModal"
                >
                    + Catat Progres
                </PrimaryButton>
            </div>
        </div>

        <div
            v-if="localSuccess"
            role="status"
            class="mt-3 rounded-xl border border-success/25 bg-success-light px-3 py-2 text-xs font-medium text-success-dark"
        >
            {{ localSuccess }}
        </div>

        <!-- Timeline Content -->
        <div v-if="updates.length" class="mt-4">
            <ol class="relative ml-2 space-y-4 border-l-2 border-hairline pl-5">
                <li
                    v-for="(item, idx) in updates"
                    :key="item.id"
                    class="relative rounded-xl border border-hairline bg-white p-3.5 shadow-xs"
                >
                    <span
                        aria-hidden="true"
                        class="absolute -left-[27px] top-4 h-3 w-3 rounded-full ring-4 ring-canvas"
                        :class="idx === 0 ? 'bg-primary-600' : 'bg-secondary-500'"
                    ></span>

                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-sm font-semibold text-ink">
                                {{ item.activity_title }}
                            </h4>
                            <p class="mt-0.5 text-[11px] text-ink-muted">
                                <span class="font-semibold text-ink-secondary">{{ item.author?.name }}</span>
                                <span class="mx-1">·</span>
                                <span class="rounded bg-canvas px-1.5 py-0.5 font-medium text-ink-secondary">
                                    {{ item.author?.role_label }}
                                </span>
                                <span class="mx-1">·</span>
                                <time :datetime="item.created_at">{{ item.created_at_formatted }}</time>
                            </p>
                        </div>

                        <span class="shrink-0 rounded-full bg-primary-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-primary-700">
                            {{ item.progress_percentage }}%
                        </span>
                    </div>

                    <p class="mt-2 whitespace-pre-line break-words text-xs leading-relaxed text-ink-secondary">
                        {{ item.progress_note }}
                    </p>

                    <p v-if="item.attachment_path" class="mt-2 text-[11px] text-ink-muted">
                        Lampiran/Referensi:
                        <span class="font-medium text-primary-700 break-all">{{ item.attachment_path }}</span>
                    </p>
                </li>
            </ol>

            <p v-if="compact && displayedTotalCount > updates.length" class="mt-3 text-center text-xs text-ink-muted">
                Menampilkan {{ updates.length }} pembaruan terbaru.
                <Link :href="route('partnerships.updates.index', proposalId)" class="font-semibold text-primary-700 underline">
                    Lihat semua {{ displayedTotalCount }} catatan
                </Link>
            </p>
        </div>

        <p v-else class="mt-3 rounded-xl border border-dashed border-hairline bg-white p-4 text-center text-xs text-ink-muted">
            Belum ada catatan perkembangan aktivitas untuk kemitraan ini.
        </p>

        <!-- Modal Tambah Catatan Perkembangan (FR-25.1) -->
        <Modal :show="showCreateModal" max-width="lg" @close="closeCreateModal">
            <form class="p-6" @submit.prevent="submitUpdate">
                <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-secondary-700">
                            Pembaruan Progres Kemitraan
                        </p>
                        <h2 class="mt-1 text-lg font-semibold text-ink">
                            Catat Aktivitas &amp; Perkembangan
                        </h2>
                    </div>
                    <button
                        type="button"
                        class="min-h-9 rounded-lg px-2.5 text-sm font-medium text-ink-muted hover:bg-canvas"
                        @click="closeCreateModal"
                    >
                        Tutup
                    </button>
                </div>

                <div
                    v-if="form.errors.collaboration_update"
                    role="alert"
                    class="mt-4 rounded-xl border border-danger/25 bg-danger-light p-3 text-xs font-medium text-danger-dark"
                >
                    {{ form.errors.collaboration_update }}
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <InputLabel :for="`update-title-${proposalId}`" value="Judul Aktivitas / Milestone" />
                        <TextInput
                            :id="`update-title-${proposalId}`"
                            v-model="form.activity_title"
                            type="text"
                            maxlength="200"
                            required
                            placeholder="Contoh: Instalasi perangkat POS & pelatihan kasir sesi 1"
                            class="mt-1.5 block w-full"
                        />
                        <InputError class="mt-1.5" :message="form.errors.activity_title" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <InputLabel :for="`update-progress-${proposalId}`" value="Persentase Progres (%)" />
                            <span class="font-mono text-sm font-bold text-primary-700">
                                {{ form.progress_percentage }}%
                            </span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-3">
                            <input
                                :id="`update-progress-${proposalId}`"
                                v-model.number="form.progress_percentage"
                                type="range"
                                min="0"
                                max="100"
                                step="5"
                                class="h-2 flex-1 cursor-pointer accent-primary-600"
                            />
                            <input
                                v-model.number="form.progress_percentage"
                                type="number"
                                min="0"
                                max="100"
                                aria-label="Nilai persentase progres"
                                class="h-10 w-20 rounded-xl border-hairline text-center font-mono text-sm focus:border-primary-500 focus:ring-primary-500"
                            />
                        </div>
                        <InputError class="mt-1.5" :message="form.errors.progress_percentage" />
                    </div>

                    <div>
                        <InputLabel :for="`update-note-${proposalId}`" value="Catatan Perkembangan" />
                        <textarea
                            :id="`update-note-${proposalId}`"
                            v-model="form.progress_note"
                            rows="4"
                            maxlength="5000"
                            required
                            placeholder="Jelaskan kegiatan yang telah dilakukan, kendala lapangan jika ada, serta langkah tindak lanjut berikutnya (min. 10 karakter)..."
                            class="mt-1.5 block w-full rounded-xl border-hairline bg-white text-sm shadow-xs focus:border-primary-500 focus:ring-primary-500"
                        ></textarea>
                        <InputError class="mt-1.5" :message="form.errors.progress_note" />
                    </div>

                    <div>
                        <InputLabel :for="`update-attachment-${proposalId}`" value="Referensi / Tautan Bukti (Opsional)" />
                        <TextInput
                            :id="`update-attachment-${proposalId}`"
                            v-model="form.attachment_path"
                            type="text"
                            maxlength="255"
                            placeholder="Contoh: https://drive.google.com/... atau Berita Acara #01"
                            class="mt-1.5 block w-full"
                        />
                        <InputError class="mt-1.5" :message="form.errors.attachment_path" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2.5 border-t border-hairline pt-4">
                    <SecondaryButton
                        type="button"
                        class="min-h-11"
                        :disabled="form.processing"
                        @click="closeCreateModal"
                    >
                        Batal
                    </SecondaryButton>
                    <PrimaryButton
                        type="submit"
                        class="min-h-11 rounded-xl bg-secondary-600 hover:bg-secondary-700"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Menyimpan…' : 'Simpan Catatan Progres' }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    </div>
</template>
