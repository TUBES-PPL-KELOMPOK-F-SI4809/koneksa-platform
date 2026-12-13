<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import Dropdown from '@/Components/Dropdown.vue';
import Modal from '@/Components/Modal.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import ProgramQuotaProgressWidget from '@/Components/ProgramQuotaProgressWidget.vue';
import ProgramForm from './Partials/ProgramForm.vue';

const props = defineProps({
    programs: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
    targetOptions: {
        type: Array,
        required: true,
    },
    status: {
        type: String,
        default: null,
    },
});

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? 'all');
const targetFilter = ref(props.filters.target ?? 'all');
const categoryFilter = ref(props.filters.category ?? 'all');
const searchInput = ref(null);

const showForm = ref(false);
const selectedProgram = ref(null);
const deleteCandidate = ref(null);
const expandedId = ref(null);
const processing = ref(false);
const feedbackVisible = ref(true);
const addButton = ref(null);
const deleteCancel = ref(null);

const statusForm = useForm({ status: 'published' });
const deleteForm = useForm({});

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        statusFilter.value !== 'all' ||
        targetFilter.value !== 'all' ||
        categoryFilter.value !== 'all',
);

const targetLabel = (value) => {
    const match = props.targetOptions.find((item) => item.value === value);
    return match ? match.label : 'UMKM';
};

function statusBadgeInfo(program) {
    if (program.status === 'draft') return { label: 'Draft', tone: 'neutral' };
    if (program.status === 'closed') return { label: 'Pendaftaran Ditutup', tone: 'danger' };
    if (program.is_registration_open) return { label: 'Dipublikasikan · Dibuka', tone: 'success' };
    return { label: 'Dipublikasikan · Terjadwal', tone: 'info' };
}

function formatWib(iso) {
    if (!iso) return '-';
    return `${new Date(iso).toLocaleString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })} WIB`;
}

function formatDateShort(iso) {
    if (!iso) return '-';
    return new Date(iso).toLocaleDateString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function applyFilters() {
    router.get(
        route('pemda.programs.index'),
        {
            search: search.value || undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
            target: targetFilter.value !== 'all' ? targetFilter.value : undefined,
            category: categoryFilter.value !== 'all' ? categoryFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    search.value = '';
    statusFilter.value = 'all';
    targetFilter.value = 'all';
    categoryFilter.value = 'all';
    router.get(route('pemda.programs.index'), {}, { preserveScroll: true });
}

function toggleDetail(id) {
    expandedId.value = expandedId.value === id ? null : id;
}

async function openForm(program = null) {
    selectedProgram.value = program;
    showForm.value = true;
    await nextTick();
    document.getElementById('program-title')?.focus();
}

function closeForm() {
    if (processing.value) return;
    showForm.value = false;
}

function restoreFocus() {
    if (document.activeElement === document.body) {
        addButton.value?.$el?.focus();
    }
}

function changeStatus(program, nextStatus) {
    statusForm.status = nextStatus;
    statusForm.patch(route('pemda.programs.status', program.id), {
        preserveScroll: true,
    });
}

async function confirmDelete(program) {
    deleteForm.clearErrors();
    deleteCandidate.value = program;
    await nextTick();
    deleteCancel.value?.$el?.focus();
}

function destroyProgram() {
    deleteForm.delete(route('pemda.programs.destroy', deleteCandidate.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteCandidate.value = null;
        },
    });
}

function shortcut(event) {
    if (
        event.key === '/' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.target.matches('input, textarea, select, [contenteditable="true"]') &&
        !showForm.value &&
        !deleteCandidate.value
    ) {
        event.preventDefault();
        searchInput.value?.focus();
    }
}

watch(
    () => props.status,
    () => {
        feedbackVisible.value = true;
    },
);

watch(
    () => props.filters,
    (value) => {
        search.value = value.search ?? '';
        statusFilter.value = value.status ?? 'all';
        targetFilter.value = value.target ?? 'all';
        categoryFilter.value = value.category ?? 'all';
    },
);

onMounted(() => document.addEventListener('keydown', shortcut));
onUnmounted(() => document.removeEventListener('keydown', shortcut));
</script>

<template>
    <div>
        <Head title="Kelola Program & Event" />

        <PemdaLayout
            title="Program & Event Pemberdayaan"
            subtitle="Buat, ubah, publikasikan program pemerintah daerah, serta buka atau tutup pendaftaran sesuai kuota dan jadwal."
        >
            <template #header-actions>
                <PrimaryButton ref="addButton" type="button" @click="openForm()">
                    + Buat Program
                </PrimaryButton>
            </template>

            <div class="space-y-6">
                <div
                    v-if="status && feedbackVisible"
                    role="status"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
                >
                    <span>{{ status }}</span>
                    <button
                        type="button"
                        aria-label="Tutup pemberitahuan"
                        class="rounded-full px-3 py-1 text-xs font-semibold hover:bg-card/60"
                        @click="feedbackVisible = false"
                    >
                        Tutup
                    </button>
                </div>

                <section aria-label="Ringkasan program pemerintah" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard label="Total program" :value="summary.total" badge="Terdaftar" delta="Seluruh program & event daerah" tone="primary" />
                    <StatCard label="Dipublikasikan" :value="summary.published" badge="Tampil publik" delta="Dapat dilihat oleh calon peserta" tone="success" />
                    <StatCard label="Pendaftaran dibuka" :value="summary.open_registration" badge="Aktif" delta="Sedang dalam jadwal pendaftaran" tone="secondary" />
                    <StatCard
                        label="Ditutup & Draft"
                        :value="summary.closed + summary.draft"
                        :badge="`${summary.draft} Draft · ${summary.closed} Tutup`"
                        delta="Belum dibuka atau pendaftaran selesai"
                        tone="warning"
                    />
                </section>

                <section aria-labelledby="programs-heading" class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                    <div class="flex flex-col gap-4 border-b border-hairline p-5">
                        <div>
                            <h2 id="programs-heading" class="text-base font-bold text-ink">Daftar Program &amp; Event</h2>
                            <p class="mt-1 text-xs text-ink-muted">
                                Atur publikasi dan status pendaftaran langsung, atau buka Rincian untuk melihat persyaratan dan jadwal lengkap.
                            </p>
                        </div>

                        <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="applyFilters">
                            <label class="min-w-0 flex-1 sm:max-w-xs">
                                <span class="sr-only">Cari judul, kategori, atau lokasi program</span>
                                <input
                                    ref="searchInput"
                                    v-model="search"
                                    type="search"
                                    maxlength="150"
                                    placeholder="Cari judul atau lokasi… (/)"
                                    class="h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                                />
                            </label>

                            <label>
                                <span class="sr-only">Filter status program</span>
                                <select
                                    v-model="statusFilter"
                                    class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                                    @change="applyFilters"
                                >
                                    <option value="all">Semua status</option>
                                    <option value="published">Dipublikasikan</option>
                                    <option value="closed">Pendaftaran ditutup</option>
                                    <option value="draft">Draft</option>
                                </select>
                            </label>

                            <label>
                                <span class="sr-only">Filter sasaran peserta</span>
                                <select
                                    v-model="targetFilter"
                                    class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                                    @change="applyFilters"
                                >
                                    <option value="all">Semua sasaran</option>
                                    <option v-for="opt in targetOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </label>

                            <label>
                                <span class="sr-only">Filter kategori</span>
                                <select
                                    v-model="categoryFilter"
                                    class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                                    @change="applyFilters"
                                >
                                    <option value="all">Semua kategori</option>
                                    <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                                </select>
                            </label>

                            <SecondaryButton type="submit">Terapkan</SecondaryButton>
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="rounded-full px-3 py-2 text-xs font-semibold text-brand-ink hover:bg-lightprimary"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                        </form>
                    </div>

                    <div v-if="!programs.data.length" class="p-10 text-center">
                        <h3 class="text-base font-semibold text-ink">
                            {{ summary.total ? 'Program tidak ditemukan' : 'Belum ada program atau event' }}
                        </h3>
                        <p class="mx-auto mt-2 max-w-md text-xs text-ink-muted">
                            {{
                                summary.total
                                    ? 'Coba ubah kata kunci pencarian atau reset filter yang aktif.'
                                    : 'Buat program pemberdayaan pertama untuk UMKM dan Mitra Industri di daerah Anda.'
                            }}
                        </p>
                        <div class="mt-5 flex justify-center gap-3">
                            <SecondaryButton v-if="hasActiveFilters" @click="resetFilters">Reset filter</SecondaryButton>
                            <PrimaryButton v-if="!summary.total" type="button" @click="openForm()">+ Buat Program Pertama</PrimaryButton>
                        </div>
                    </div>

                    <div v-else class="divide-y divide-hairline px-5">
                        <article v-for="program in programs.data" :key="program.id" class="py-5">
                            <div class="grid items-start gap-4 lg:grid-cols-12">
                                <div class="min-w-0 lg:col-span-4">
                                    <h3 class="line-clamp-2 break-words text-sm font-bold text-ink">{{ program.title }}</h3>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <StatusBadge tone="primary">{{ program.category || 'Umum' }}</StatusBadge>
                                        <StatusBadge tone="secondary">Sasaran: {{ targetLabel(program.target_participant) }}</StatusBadge>
                                    </div>
                                </div>

                                <div class="text-xs text-ink-muted lg:col-span-3">
                                    <p>
                                        <span class="font-semibold text-ink">Pendaftaran:</span>
                                        {{ formatDateShort(program.registration_opens_at) }} – {{ formatDateShort(program.registration_closes_at) }}
                                    </p>
                                    <p class="mt-1">
                                        <span class="font-semibold text-ink">Pelaksanaan:</span>
                                        {{ formatDateShort(program.starts_at) }} – {{ formatDateShort(program.ends_at) }}
                                    </p>
                                </div>

                                <div class="lg:col-span-2">
                                    <ProgramQuotaProgressWidget
                                        :summary="program.quota_summary ?? {
                                            quota: program.quota,
                                            accepted: program.accepted_count,
                                            accepted_only: program.accepted_only_count ?? program.accepted_count,
                                            confirmed: program.confirmed_count ?? 0,
                                            registered: program.applications_count,
                                            remaining_quota: program.remaining_quota,
                                        }"
                                        compact
                                    />
                                </div>

                                <div class="flex flex-col items-start gap-2 lg:col-span-3 lg:items-end">
                                    <StatusBadge :tone="statusBadgeInfo(program).tone" dot size="md">
                                        {{ statusBadgeInfo(program).label }}
                                    </StatusBadge>

                                    <div class="flex items-center gap-2">
                                        <Link
                                            :href="route('pemda.programs.applicants.index', program.id)"
                                            class="inline-flex h-9 items-center rounded-full border border-primary/30 bg-lightprimary px-3.5 text-xs font-semibold text-brand-ink transition hover:opacity-90"
                                        >
                                            Peserta &amp; Seleksi ({{ program.applications_count }})
                                        </Link>
                                        <Dropdown align="right" width="56">
                                            <template #trigger>
                                                <button
                                                    type="button"
                                                    class="inline-flex size-9 items-center justify-center rounded-full border border-hairline text-ink-muted transition hover:border-primary hover:text-brand-ink"
                                                    :aria-label="`Aksi lain untuk ${program.title}`"
                                                    aria-haspopup="menu"
                                                >
                                                    <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true">
                                                        <circle cx="5" cy="12" r="1.6" /><circle cx="12" cy="12" r="1.6" /><circle cx="19" cy="12" r="1.6" />
                                                    </svg>
                                                </button>
                                            </template>
                                            <template #content>
                                                <div role="menu" class="flex flex-col text-sm">
                                                    <button
                                                        v-if="program.status !== 'published'"
                                                        type="button"
                                                        role="menuitem"
                                                        class="rounded-lg px-3 py-2 text-left font-semibold text-brand-ink hover:bg-muted"
                                                        :disabled="statusForm.processing"
                                                        @click="changeStatus(program, 'published')"
                                                    >
                                                        {{ program.status === 'draft' ? 'Publikasikan & buka pendaftaran' : 'Buka pendaftaran' }}
                                                    </button>
                                                    <button
                                                        v-if="program.status === 'published'"
                                                        type="button"
                                                        role="menuitem"
                                                        class="rounded-lg px-3 py-2 text-left font-semibold text-error-emphasis hover:bg-muted"
                                                        :disabled="statusForm.processing"
                                                        @click="changeStatus(program, 'closed')"
                                                    >
                                                        Tutup pendaftaran
                                                    </button>
                                                    <button type="button" role="menuitem" class="rounded-lg px-3 py-2 text-left text-ink hover:bg-muted" @click="toggleDetail(program.id)">
                                                        {{ expandedId === program.id ? 'Sembunyikan rincian' : 'Lihat rincian' }}
                                                    </button>
                                                    <button type="button" role="menuitem" class="rounded-lg px-3 py-2 text-left text-ink hover:bg-muted" @click="openForm(program)">
                                                        Edit program
                                                    </button>
                                                    <button
                                                        v-if="program.status !== 'draft'"
                                                        type="button"
                                                        role="menuitem"
                                                        class="rounded-lg px-3 py-2 text-left text-ink hover:bg-muted"
                                                        :disabled="statusForm.processing"
                                                        @click="changeStatus(program, 'draft')"
                                                    >
                                                        Jadikan draft
                                                    </button>
                                                    <button
                                                        v-if="program.applications_count === 0"
                                                        type="button"
                                                        role="menuitem"
                                                        class="rounded-lg px-3 py-2 text-left text-error-emphasis hover:bg-muted"
                                                        @click="confirmDelete(program)"
                                                    >
                                                        Hapus program
                                                    </button>
                                                </div>
                                            </template>
                                        </Dropdown>
                                    </div>
                                </div>
                            </div>

                            <div v-if="expandedId === program.id" class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-sm">
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <h4 class="font-semibold text-ink">Deskripsi kegiatan</h4>
                                        <p class="mt-1 whitespace-pre-wrap break-words leading-relaxed text-ink-muted">
                                            {{ program.description }}
                                        </p>
                                    </div>
                                    <div>
                                        <h4 class="font-semibold text-ink">Persyaratan peserta</h4>
                                        <p class="mt-1 whitespace-pre-wrap break-words leading-relaxed text-ink-muted">
                                            {{ program.requirements || 'Tidak ada persyaratan khusus yang dicantumkan.' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-4 grid gap-3 border-t border-hairline pt-4 text-xs text-ink-muted sm:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <span class="block font-semibold text-ink">Lokasi</span>
                                        <span class="mt-0.5 block break-words">{{ program.location || 'Belum ditentukan' }}</span>
                                    </div>
                                    <div>
                                        <span class="block font-semibold text-ink">Jadwal pendaftaran</span>
                                        <span class="mt-0.5 block">{{ formatWib(program.registration_opens_at) }}</span>
                                        <span class="block">s.d. {{ formatWib(program.registration_closes_at) }}</span>
                                    </div>
                                    <div>
                                        <span class="block font-semibold text-ink">Jadwal pelaksanaan</span>
                                        <span class="mt-0.5 block">{{ formatWib(program.starts_at) }}</span>
                                        <span class="block">s.d. {{ formatWib(program.ends_at) }}</span>
                                    </div>
                                    <div>
                                        <span class="block font-semibold text-ink">Dibuat oleh</span>
                                        <span class="mt-0.5 block">{{ program.creator_name || 'Petugas Pemda' }}</span>
                                    </div>
                                </div>

                                <p v-if="program.applications_count > 0" class="mt-4 border-t border-hairline pt-3 text-xs text-ink-muted">
                                    Program sudah memiliki {{ program.applications_count }} pendaftar sehingga tidak dapat dihapus.
                                </p>
                            </div>
                        </article>
                    </div>

                    <nav
                        v-if="programs.last_page > 1"
                        aria-label="Halaman daftar program"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline p-5 text-xs"
                    >
                        <Link
                            v-if="programs.prev_page_url"
                            :href="programs.prev_page_url"
                            class="rounded-full px-3 py-2 font-semibold text-brand-ink hover:bg-lightprimary"
                        >
                            ← Sebelumnya
                        </Link>
                        <span v-else class="px-3 py-2 text-ink-muted">← Sebelumnya</span>

                        <p class="text-ink-muted">Halaman {{ programs.current_page }} dari {{ programs.last_page }}</p>

                        <Link
                            v-if="programs.next_page_url"
                            :href="programs.next_page_url"
                            class="rounded-full px-3 py-2 font-semibold text-brand-ink hover:bg-lightprimary"
                        >
                            Berikutnya →
                        </Link>
                        <span v-else class="px-3 py-2 text-ink-muted">Berikutnya →</span>
                    </nav>
                </section>
            </div>
        </PemdaLayout>

        <Modal :show="showForm" :closeable="!processing" max-width="2xl" @close="closeForm" @closed="restoreFocus">
            <div class="p-6">
                <ProgramForm
                    :program="selectedProgram"
                    :categories="categories"
                    :target-options="targetOptions"
                    @cancel="closeForm"
                    @saved="closeForm"
                    @processing="processing = $event"
                />
            </div>
        </Modal>

        <Modal
            :show="!!deleteCandidate"
            :closeable="!deleteForm.processing"
            max-width="md"
            aria-labelledby="delete-program-title"
            aria-describedby="delete-program-description"
            @close="deleteCandidate = null"
            @closed="restoreFocus"
        >
            <div class="p-6">
                <h2 id="delete-program-title" class="text-xl font-bold text-ink">Hapus program?</h2>
                <p id="delete-program-description" class="mt-3 break-words text-sm leading-relaxed text-ink-muted">
                    Program <strong class="text-ink">{{ deleteCandidate?.title }}</strong> akan dihapus permanen karena belum memiliki pendaftar.
                </p>
                <p v-if="deleteForm.errors.program" role="alert" class="mt-3 text-sm text-error-emphasis">
                    {{ deleteForm.errors.program }}
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton ref="deleteCancel" type="button" :disabled="deleteForm.processing" @click="deleteCandidate = null">
                        Batal
                    </SecondaryButton>
                    <DangerButton type="button" :disabled="deleteForm.processing" @click="destroyProgram">
                        {{ deleteForm.processing ? 'Menghapus…' : 'Ya, Hapus Program' }}
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </div>
</template>
