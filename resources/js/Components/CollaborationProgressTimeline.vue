<script setup>
import { computed, nextTick, ref } from 'vue';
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

const displayedTotalCount = computed(() => props.totalUpdatesCount ?? props.updates.length);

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
    if (form.processing) return;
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
    <div class="rounded-xl border border-hairline bg-canvas p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-xs font-semibold tracking-wider text-ink-muted uppercase">
                        Linimasa Progres Kemitraan
                    </h3>
                    <span class="rounded-full bg-lightprimary px-2.5 py-0.5 font-mono text-xs font-semibold text-primary tabular-nums">
                        {{ latestProgress }}%
                    </span>
                </div>

                <div class="mt-2.5 flex items-center gap-3">
                    <div class="h-2 w-full max-w-xs overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full bg-primary transition-all duration-500"
                            :style="{ width: `${Math.min(100, Math.max(0, latestProgress))}%` }"
                        />
                    </div>
                    <span class="text-xs text-ink-muted">
                        {{ displayedTotalCount }} pembaruan tercatat
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link
                    v-if="compact"
                    :href="route('partnerships.updates.index', proposalId)"
                    class="inline-flex h-9 items-center rounded-full border border-hairline bg-card px-4 text-xs font-semibold text-ink transition hover:border-primary hover:text-primary"
                >
                    Lihat Linimasa Lengkap
                </Link>
                <PrimaryButton
                    v-if="canAddUpdate"
                    type="button"
                    class="h-9 px-4 text-xs"
                    @click="openCreateModal"
                >
                    + Catat Progres
                </PrimaryButton>
            </div>
        </div>

        <div
            v-if="localSuccess"
            role="status"
            class="mt-3 rounded-xl border border-success/25 bg-lightsuccess px-4 py-2.5 text-xs font-medium text-success-emphasis"
        >
            {{ localSuccess }}
        </div>

        <div v-if="updates.length" class="mt-5">
            <ol class="relative ml-2 space-y-4 border-l-2 border-hairline pl-6">
                <li
                    v-for="(item, idx) in updates"
                    :key="item.id"
                    class="relative rounded-xl border border-hairline bg-card p-4 shadow-card"
                >
                    <span
                        aria-hidden="true"
                        class="absolute top-4 -left-[33px] flex size-4 items-center justify-center rounded-full bg-card ring-2"
                        :class="idx === 0 ? 'ring-primary' : 'ring-secondary'"
                    >
                        <span
                            class="size-1.5 rounded-full"
                            :class="idx === 0 ? 'bg-primary' : 'bg-secondary'"
                        />
                    </span>

                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-sm font-semibold text-ink">
                                {{ item.activity_title }}
                            </h4>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                <span class="font-medium text-ink">{{ item.author?.name }}</span>
                                <span class="mx-1">·</span>
                                <span class="rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-ink-muted">
                                    {{ item.author?.role_label }}
                                </span>
                                <span class="mx-1">·</span>
                                <time :datetime="item.created_at">{{ item.created_at_formatted }}</time>
                            </p>
                        </div>

                        <span class="shrink-0 rounded-full bg-lightprimary px-2.5 py-0.5 font-mono text-xs font-semibold text-primary tabular-nums">
                            {{ item.progress_percentage }}%
                        </span>
                    </div>

                    <p class="mt-2.5 text-sm leading-relaxed whitespace-pre-line break-words text-ink-muted">
                        {{ item.progress_note }}
                    </p>

                    <p v-if="item.attachment_path" class="mt-2 text-xs text-ink-subtle">
                        Lampiran/Referensi:
                        <span class="font-medium break-all text-primary">{{ item.attachment_path }}</span>
                    </p>
                </li>
            </ol>

            <p v-if="compact && displayedTotalCount > updates.length" class="mt-3 text-center text-xs text-ink-muted">
                Menampilkan {{ updates.length }} pembaruan terbaru.
                <Link :href="route('partnerships.updates.index', proposalId)" class="font-semibold text-primary underline">
                    Lihat semua {{ displayedTotalCount }} catatan
                </Link>
            </p>
        </div>

        <p v-else class="mt-4 rounded-xl border border-dashed border-hairline bg-card p-4 text-center text-xs text-ink-muted">
            Belum ada catatan perkembangan aktivitas untuk kemitraan ini.
        </p>

        <Modal :show="showCreateModal" max-width="lg" @close="closeCreateModal">
            <form class="flex flex-col gap-4 p-6" @submit.prevent="submitUpdate">
                <div class="flex items-start justify-between gap-4 border-b border-hairline pb-4">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-primary uppercase">
                            Pembaruan Progres Kemitraan
                        </p>
                        <h2 class="mt-1 text-lg font-semibold text-ink">
                            Catat Aktivitas &amp; Perkembangan
                        </h2>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-1.5 text-ink-muted hover:bg-muted hover:text-ink"
                        @click="closeCreateModal"
                    >
                        ✕
                    </button>
                </div>

                <div>
                    <InputLabel :for="`update-title-${proposalId}`" value="Judul Aktivitas / Milestone" />
                    <TextInput
                        :id="`update-title-${proposalId}`"
                        v-model="form.activity_title"
                        type="text"
                        class="mt-1.5"
                        placeholder="Contoh: Pengiriman Batch Pertama ke Toko Ritel"
                        required
                    />
                    <InputError :message="form.errors.activity_title" class="mt-1" />
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <InputLabel :for="`update-pct-${proposalId}`" value="Persentase Progres (%)" />
                        <span class="font-mono text-xs font-semibold text-primary tabular-nums">{{ form.progress_percentage }}%</span>
                    </div>
                    <input
                        :id="`update-pct-${proposalId}`"
                        v-model.number="form.progress_percentage"
                        type="range"
                        min="0"
                        max="100"
                        step="5"
                        class="mt-2 w-full accent-primary"
                    />
                    <InputError :message="form.errors.progress_percentage" class="mt-1" />
                </div>

                <div>
                    <InputLabel :for="`update-note-${proposalId}`" value="Catatan Perkembangan" />
                    <textarea
                        :id="`update-note-${proposalId}`"
                        v-model="form.progress_note"
                        rows="3"
                        class="mt-1.5 w-full rounded-lg border border-input bg-card px-3.5 py-2.5 text-sm text-ink outline-none focus:border-primary focus:ring-[3px] focus:ring-primary/15"
                        placeholder="Jelaskan progres realisasi, kendala, atau hasil sementara..."
                        required
                    />
                    <InputError :message="form.errors.progress_note" class="mt-1" />
                </div>

                <div>
                    <InputLabel :for="`update-attach-${proposalId}`" value="Tautan / Referensi Lampiran (Opsional)" />
                    <TextInput
                        :id="`update-attach-${proposalId}`"
                        v-model="form.attachment_path"
                        type="text"
                        class="mt-1.5"
                        placeholder="https://... atau nama berkas bukti"
                    />
                    <InputError :message="form.errors.attachment_path" class="mt-1" />
                </div>

                <div class="flex justify-end gap-2 border-t border-hairline pt-4">
                    <SecondaryButton @click="closeCreateModal">Batal</SecondaryButton>
                    <PrimaryButton type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pembaruan' }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    </div>
</template>
