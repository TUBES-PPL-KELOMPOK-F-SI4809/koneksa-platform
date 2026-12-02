<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PemdaLayout from '@/Layouts/PemdaLayout.vue';
import Modal from '@/Components/Modal.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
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
    if (program.status === 'draft') {
        return { label: 'Draft', tone: 'neutral' };
    }
    if (program.status === 'closed') {
        return { label: 'Pendaftaran Ditutup', tone: 'danger' };
    }
    if (program.is_registration_open) {
        return { label: 'Dipublikasikan · Dibuka', tone: 'success' };
    }

    return { label: 'Dipublikasikan · Terjadwal', tone: 'info' };
}

function formatWib(iso) {
    if (!iso) {
        return '-';
    }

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
    if (!iso) {
        return '-';
    }

    return new Date(iso).toLocaleDateString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function quotaProgress(program) {
    if (!program.quota || program.quota <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((program.accepted_count / program.quota) * 100));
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
    if (processing.value) {
        return;
    }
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
        <Head title="Kelola Program &amp; Event" />

        <PemdaLayout
            title="Program &amp; Event Pemberdayaan"
            subtitle="Buat, ubah, publikasikan program pemerintah daerah, serta buka atau tutup pendaftaran sesuai kuota dan jadwal."
        >
            <template #search>
                <span class="text-sm text-ink-secondary">Manajemen program daerah</span>
            </template>

            <template #header-actions>
                <PrimaryButton
                    ref="addButton"
                    class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500 focus:bg-primary-700 active:bg-primary-700"
                    @click="openForm()"
                >
                    + Buat Program
                </PrimaryButton>
            </template>

            <div
                v-if="status && feedbackVisible"
                role="status"
                class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-success/25 bg-success-light p-4 text-sm text-success-dark"
            >
                <p class="py-1 font-medium">{{ status }}</p>
                <button
                    type="button"
                    aria-label="Tutup pemberitahuan"
                    class="min-h-11 rounded-lg px-3 font-semibold hover:bg-white/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    @click="feedbackVisible = false"
                >
                    Tutup
                </button>
            </div>

            <!-- Row 1: 4 Bento KPI Cards -->
            <section aria-label="Ringkasan program pemerintah" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total program"
                    :value="String(summary.total)"
                    badge="Terdaftar"
                    delta="Seluruh program &amp; event daerah"
                    tone="primary"
                />
                <StatCard
                    label="Dipublikasikan"
                    :value="String(summary.published)"
                    badge="Tampil publik"
                    delta="Dapat dilihat oleh calon peserta"
                    tone="success"
                />
                <StatCard
                    label="Pendaftaran dibuka"
                    :value="String(summary.open_registration)"
                    badge="Aktif"
                    delta="Sedang dalam jadwal pendaftaran"
                    tone="secondary"
                />
                <StatCard
                    label="Ditutup &amp; Draft"
                    :value="String(summary.closed + summary.draft)"
                    :badge="`${summary.draft} Draft · ${summary.closed} Tutup`"
                    delta="Belum dibuka atau pendaftaran selesai"
                    tone="warning"
                />
            </section>

            <!-- Row 2: Main Program Management Card -->
            <section aria-labelledby="programs-heading" class="overflow-hidden rounded-2xl border border-hairline bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-hairline p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 id="programs-heading" class="text-base font-semibold text-ink">
                                Daftar Program &amp; Event
                            </h2>
                            <p class="mt-1 text-sm text-ink-secondary">
                                Atur publikasi dan status pendaftaran langsung, atau buka Rincian untuk melihat persyaratan dan jadwal lengkap.
                            </p>
                        </div>
                    </div>

                    <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="applyFilters">
                        <label class="min-w-0 flex-1 sm:max-w-xs">
                            <span class="sr-only">Cari judul, kategori, atau lokasi program</span>
                            <input
                                ref="searchInput"
                                v-model="search"
                                type="search"
                                maxlength="150"
                                placeholder="Cari judul atau lokasi… /"
                                class="h-11 w-full rounded-full border-hairline bg-canvas px-4 text-sm focus:border-primary-500 focus:bg-white focus:ring-primary-500"
                            />
                        </label>

                        <label>
                            <span class="sr-only">Filter status program</span>
                            <select
                                v-model="statusFilter"
                                class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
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
                                class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua sasaran</option>
                                <option v-for="opt in targetOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                        </label>

                        <label>
                            <span class="sr-only">Filter kategori</span>
                            <select
                                v-model="categoryFilter"
                                class="h-11 rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                                @change="applyFilters"
                            >
                                <option value="all">Semua kategori</option>
                                <option v-for="cat in categories" :key="cat" :value="cat">
                                    {{ cat }}
                                </option>
                            </select>
                        </label>

                        <SecondaryButton class="min-h-11" type="submit">Terapkan</SecondaryButton>
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="min-h-11 rounded-xl px-3 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <!-- Empty State -->
                <div v-if="!programs.data.length" class="p-10 text-center">
                    <h3 class="text-base font-semibold text-ink">
                        {{ summary.total ? 'Program tidak ditemukan' : 'Belum ada program atau event' }}
                    </h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-secondary">
                        {{
                            summary.total
                                ? 'Coba ubah kata kunci pencarian atau reset filter yang aktif.'
                                : 'Buat program pemberdayaan pertama untuk UMKM dan Mitra Industri di daerah Anda.'
                        }}
                    </p>
                    <div class="mt-5 flex justify-center gap-3">
                        <SecondaryButton v-if="hasActiveFilters" class="min-h-11" @click="resetFilters">
                            Reset filter
                        </SecondaryButton>
                        <PrimaryButton
                            v-if="!summary.total"
                            class="min-h-11 rounded-xl bg-primary-600 hover:bg-primary-500"
                            @click="openForm()"
                        >
                            + Buat Program Pertama
                        </PrimaryButton>
                    </div>
                </div>

                <!-- Program List with Progressive Disclosure -->
                <div v-else class="divide-y divide-hairline px-5">
                    <article v-for="program in programs.data" :key="program.id" class="py-5">
                        <div class="grid items-start gap-4 lg:grid-cols-12">
                            <!-- Col 1: Title, Category & Target -->
                            <div class="min-w-0 lg:col-span-4">
                                <h3 class="break-words text-sm font-semibold text-ink">
                                    {{ program.title }}
                                </h3>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <StatusBadge tone="primary">
                                        {{ program.category || 'Umum' }}
                                    </StatusBadge>
                                    <StatusBadge tone="secondary">
                                        Sasaran: {{ targetLabel(program.target_participant) }}
                                    </StatusBadge>
                                </div>
                            </div>

                            <!-- Col 2: Schedule Summary -->
                            <div class="text-xs text-ink-secondary lg:col-span-3">
                                <p>
                                    <span class="font-medium text-ink">Pendaftaran:</span>
                                    {{ formatDateShort(program.registration_opens_at) }} – {{ formatDateShort(program.registration_closes_at) }}
                                </p>
                                <p class="mt-1">
                                    <span class="font-medium text-ink">Pelaksanaan:</span>
                                    {{ formatDateShort(program.starts_at) }} – {{ formatDateShort(program.ends_at) }}
                                </p>
                            </div>

                            <!-- Col 3: Quota Bar -->
                            <div class="lg:col-span-2">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-ink-secondary">Kuota terisi</span>
                                    <span class="font-mono font-semibold text-ink tabular-nums">
                                        {{ program.accepted_count }} / {{ program.quota }}
                                    </span>
                                </div>
                                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-hairline">
                                    <div
                                        class="h-full rounded-full bg-gradient-to-r from-success to-secondary-500"
                                        :style="{ width: `${quotaProgress(program)}%` }"
                                    ></div>
                                </div>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Tersisa {{ program.remaining_quota }} kursi · {{ program.applications_count }} pendaftar
                                </p>
                            </div>

                            <!-- Col 4: Status Badge + 1-Click Publication & Registration Control -->
                            <div class="flex flex-col items-start gap-2 lg:col-span-3 lg:items-end">
                                <StatusBadge :tone="statusBadgeInfo(program).tone" dot size="md">
                                    {{ statusBadgeInfo(program).label }}
                                </StatusBadge>

                                <div class="flex flex-wrap items-center gap-2">
                                    <Link
                                        :href="route('pemda.programs.applicants.index', program.id)"
                                        class="inline-flex min-h-9 items-center rounded-xl border border-primary-200 bg-primary-50 px-3 text-xs font-semibold text-primary-700 transition hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    >
                                        Seleksi Pendaftar ({{ program.applications_count }})
                                    </Link>
                                    <button
                                        v-if="program.status !== 'published'"
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl bg-primary-600 px-3 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                                        :disabled="statusForm.processing"
                                        @click="changeStatus(program, 'published')"
                                    >
                                        {{ program.status === 'draft' ? 'Publikasikan &amp; Buka' : 'Buka Pendaftaran' }}
                                    </button>
                                    <button
                                        v-if="program.status === 'published'"
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl border border-danger/30 bg-white px-3 text-xs font-semibold text-danger-dark transition hover:bg-danger-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                                        :disabled="statusForm.processing"
                                        @click="changeStatus(program, 'closed')"
                                    >
                                        Tutup Pendaftaran
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl border border-hairline bg-canvas px-3 text-xs font-medium text-ink-secondary hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                        :aria-expanded="expandedId === program.id"
                                        @click="toggleDetail(program.id)"
                                    >
                                        {{ expandedId === program.id ? 'Tutup ▴' : 'Rincian ▾' }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Progressive Disclosure Details -->
                        <div
                            v-if="expandedId === program.id"
                            class="mt-4 rounded-xl border border-hairline bg-canvas p-4 text-sm"
                        >
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <h4 class="font-semibold text-ink">Deskripsi kegiatan</h4>
                                    <p class="mt-1 whitespace-pre-wrap break-words leading-relaxed text-ink-secondary">
                                        {{ program.description }}
                                    </p>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-ink">Persyaratan peserta</h4>
                                    <p class="mt-1 whitespace-pre-wrap break-words leading-relaxed text-ink-secondary">
                                        {{ program.requirements || 'Tidak ada persyaratan khusus yang dicantumkan.' }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 grid gap-3 border-t border-hairline pt-4 text-xs text-ink-secondary sm:grid-cols-2 lg:grid-cols-4">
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

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-hairline pt-4">
                                <div class="flex flex-wrap gap-2">
                                    <SecondaryButton class="min-h-11" @click="openForm(program)">
                                        Edit program
                                    </SecondaryButton>
                                    <button
                                        v-if="program.status !== 'draft'"
                                        type="button"
                                        class="min-h-11 rounded-xl border border-hairline bg-white px-4 text-sm font-medium text-ink-secondary hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                                        :disabled="statusForm.processing"
                                        @click="changeStatus(program, 'draft')"
                                    >
                                        Jadikan Draft
                                    </button>
                                </div>

                                <button
                                    v-if="program.applications_count === 0"
                                    type="button"
                                    class="min-h-11 rounded-xl border border-danger/25 bg-white px-4 text-sm font-semibold text-danger-dark hover:bg-danger-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    @click="confirmDelete(program)"
                                >
                                    Hapus program
                                </button>
                                <span v-else class="text-xs text-ink-muted">
                                    Program sudah memiliki {{ program.applications_count }} pendaftar sehingga tidak dapat dihapus.
                                </span>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Pagination -->
                <nav
                    v-if="programs.last_page > 1"
                    aria-label="Halaman daftar program"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline p-5 text-sm"
                >
                    <Link
                        v-if="programs.prev_page_url"
                        :href="programs.prev_page_url"
                        class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        ← Sebelumnya
                    </Link>
                    <span v-else class="px-3 py-2.5 text-ink-muted">← Sebelumnya</span>

                    <p class="py-2 text-ink-secondary">
                        Halaman {{ programs.current_page }} dari {{ programs.last_page }}
                    </p>

                    <Link
                        v-if="programs.next_page_url"
                        :href="programs.next_page_url"
                        class="min-h-11 rounded-lg px-3 py-2.5 text-primary-700 hover:bg-primary-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Berikutnya →
                    </Link>
                    <span v-else class="px-3 py-2.5 text-ink-muted">Berikutnya →</span>
                </nav>
            </section>
        </PemdaLayout>

        <!-- Create / Edit Program Modal -->
        <Modal
            :show="showForm"
            :closeable="!processing"
            max-width="2xl"
            aria-labelledby="program-form-title"
            aria-describedby="program-form-description"
            @close="closeForm"
            @closed="restoreFocus"
        >
            <div class="p-5 sm:p-6">
                <ProgramForm
                    v-if="showForm"
                    :program="selectedProgram"
                    :categories="categories"
                    :target-options="targetOptions"
                    @cancel="closeForm"
                    @saved="closeForm"
                    @processing="processing = $event"
                />
            </div>
        </Modal>

        <!-- Delete Confirmation Modal -->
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
                <h2 id="delete-program-title" class="text-xl font-bold text-ink">
                    Hapus program?
                </h2>
                <p id="delete-program-description" class="mt-3 break-words text-sm leading-relaxed text-ink-secondary">
                    Program <strong>{{ deleteCandidate?.title }}</strong> akan dihapus permanen karena belum memiliki pendaftar.
                </p>
                <p v-if="deleteForm.errors.program" role="alert" class="mt-3 text-sm text-danger-dark">
                    {{ deleteForm.errors.program }}
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton
                        ref="deleteCancel"
                        class="min-h-11"
                        :disabled="deleteForm.processing"
                        @click="deleteCandidate = null"
                    >
                        Batal
                    </SecondaryButton>
                    <button
                        type="button"
                        class="min-h-11 rounded-xl bg-danger px-4 text-sm font-semibold text-white hover:bg-danger-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50"
                        :disabled="deleteForm.processing"
                        @click="destroyProgram"
                    >
                        {{ deleteForm.processing ? 'Menghapus…' : 'Ya, hapus' }}
                    </button>
                </div>
            </div>
        </Modal>
    </div>
</template>
