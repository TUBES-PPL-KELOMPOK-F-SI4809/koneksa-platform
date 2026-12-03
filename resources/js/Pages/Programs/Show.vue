<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    program: {
        type: Object,
        required: true,
    },
    myApplication: {
        type: Object,
        default: null,
    },
    eligibility: {
        type: Object,
        required: true,
    },
    status: {
        type: String,
        default: null,
    },
});

const feedbackVisible = ref(true);

const form = useForm({
    application_note: '',
});

const targetLabel = computed(() => {
    if (props.program.target_participant === 'mitra') {
        return 'Mitra Industri';
    }
    if (props.program.target_participant === 'both') {
        return 'UMKM & Mitra Industri';
    }

    return 'UMKM';
});

const programStatusBadge = computed(() => {
    if (props.program.status === 'closed') {
        return { label: 'Pendaftaran Ditutup', tone: 'danger' };
    }
    if (props.program.is_registration_open) {
        return { label: 'Pendaftaran Dibuka', tone: 'success' };
    }

    return { label: 'Terjadwal', tone: 'info' };
});

function applicationBadge(appStatus) {
    const map = {
        pending: { label: 'Menunggu Review Pemda', tone: 'warning' },
        accepted: { label: 'Diterima', tone: 'success' },
        confirmed: { label: 'Terkonfirmasi Hadir', tone: 'success' },
        rejected: { label: 'Ditolak', tone: 'danger' },
    };

    return map[appStatus] ?? { label: appStatus, tone: 'neutral' };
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

const quotaPercent = computed(() => {
    if (!props.program.quota || props.program.quota <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((props.program.accepted_count / props.program.quota) * 100));
});

function submitApplication() {
    form.post(route('programs.apply', props.program.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
}

watch(
    () => props.status,
    () => {
        feedbackVisible.value = true;
    },
);
</script>

<template>
    <div class="min-h-screen bg-canvas font-sans text-ink antialiased">
        <Head :title="`${program.title} — Program Pemerintah`" />
        <EvaluatorHeaderBar />

        <header class="sticky top-0 z-40 border-b border-hairline bg-white/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center gap-4">
                    <Link
                        href="/"
                        class="flex items-center gap-2 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        <KoneksaLogo class="h-8 w-auto" />
                    </Link>
                    <nav class="hidden items-center gap-3 text-xs font-medium text-ink-secondary md:flex" aria-label="Breadcrumb">
                        <Link href="/" class="transition hover:text-ink">Beranda</Link>
                        <span class="text-hairline">/</span>
                        <Link :href="route('programs.index')" class="transition hover:text-ink">Program Pemerintah</Link>
                        <span class="text-hairline">/</span>
                        <span class="max-w-xs truncate font-semibold text-ink">{{ program.title }}</span>
                    </nav>
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <Link
                        :href="route('programs.index')"
                        class="inline-flex h-9 items-center rounded-xl border border-hairline bg-white px-3.5 font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
                    >
                        ← Kembali ke Katalog
                    </Link>
                    <Link
                        v-if="$page.props.auth?.user && ['umkm', 'mitra'].includes($page.props.auth.user.role)"
                        :href="route('program-applications.index')"
                        class="inline-flex h-9 items-center rounded-xl bg-primary-50 px-3.5 font-semibold text-primary-700 hover:bg-primary-100"
                    >
                        Pendaftaran Saya
                    </Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="status && feedbackVisible"
                role="status"
                class="mb-6 flex items-start justify-between gap-3 rounded-2xl border border-success/25 bg-success-light p-4 text-sm text-success-dark"
            >
                <p class="py-1 font-medium">{{ status }}</p>
                <button
                    type="button"
                    class="min-h-9 rounded-lg px-3 font-semibold hover:bg-white/70"
                    @click="feedbackVisible = false"
                >
                    Tutup
                </button>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Column: Detail Informasi Program -->
                <div class="space-y-6 lg:col-span-8">
                    <section class="rounded-2xl border border-hairline bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge tone="primary" size="md">{{ program.category || 'Umum' }}</StatusBadge>
                            <StatusBadge tone="secondary" size="md">Sasaran: {{ targetLabel }}</StatusBadge>
                            <StatusBadge :tone="programStatusBadge.tone" dot size="md">
                                {{ programStatusBadge.label }}
                            </StatusBadge>
                        </div>

                        <h1 class="mt-4 text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                            {{ program.title }}
                        </h1>

                        <p class="mt-2 text-xs text-ink-muted">
                            Diselenggarakan oleh <strong class="text-ink-secondary">{{ program.creator_name || 'Pemerintah Daerah' }}</strong>
                        </p>

                        <div class="mt-5 border-t border-hairline pt-5">
                            <h2 class="text-sm font-semibold text-ink">Deskripsi Program</h2>
                            <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-secondary">
                                {{ program.description }}
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-hairline bg-white p-6 shadow-xs">
                        <h2 class="text-base font-semibold text-ink">Persyaratan Peserta</h2>
                        <p class="mt-3 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-secondary">
                            {{ program.requirements || 'Tidak ada persyaratan khusus yang dicantumkan.' }}
                        </p>
                    </section>

                    <section class="rounded-2xl border border-hairline bg-white p-6 shadow-xs">
                        <h2 class="text-base font-semibold text-ink">Jadwal &amp; Lokasi Kegiatan</h2>
                        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <div class="rounded-xl border border-hairline bg-canvas p-4">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Buka Pendaftaran</dt>
                                <dd class="mt-1 font-medium text-ink">{{ formatWib(program.registration_opens_at) }}</dd>
                            </div>
                            <div class="rounded-xl border border-hairline bg-canvas p-4">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Tutup Pendaftaran</dt>
                                <dd class="mt-1 font-medium text-ink">{{ formatWib(program.registration_closes_at) }}</dd>
                            </div>
                            <div class="rounded-xl border border-hairline bg-canvas p-4">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Mulai Kegiatan</dt>
                                <dd class="mt-1 font-medium text-ink">{{ formatWib(program.starts_at) }}</dd>
                            </div>
                            <div class="rounded-xl border border-hairline bg-canvas p-4">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Selesai Kegiatan</dt>
                                <dd class="mt-1 font-medium text-ink">{{ formatWib(program.ends_at) }}</dd>
                            </div>
                            <div class="rounded-xl border border-hairline bg-canvas p-4 sm:col-span-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Lokasi / Media</dt>
                                <dd class="mt-1 break-words font-medium text-ink">{{ program.location || 'Akan diinformasikan lebih lanjut' }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <!-- Right Column: Kuota & Aksi Pendaftaran -->
                <aside class="space-y-6 lg:col-span-4">
                    <section class="rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                        <h2 class="text-base font-semibold text-ink">Kapasitas &amp; Kuota</h2>
                        <div class="mt-3 flex items-baseline justify-between">
                            <span class="text-2xl font-bold text-ink tabular-nums">
                                {{ program.remaining_quota }}
                                <span class="text-sm font-normal text-ink-muted">kursi tersisa</span>
                            </span>
                            <span class="font-mono text-xs text-ink-secondary">
                                {{ program.accepted_count }} / {{ program.quota }}
                            </span>
                        </div>
                        <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-hairline">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-success to-secondary-500"
                                :style="{ width: `${quotaPercent}%` }"
                            ></div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-hairline bg-white p-5 shadow-xs">
                        <h2 class="text-base font-semibold text-ink">Status Pendaftaran</h2>

                        <!-- Sudah Terdaftar -->
                        <div v-if="myApplication" class="mt-4 space-y-4">
                            <div class="rounded-xl border border-hairline bg-canvas p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-ink-muted">Status saat ini</span>
                                    <StatusBadge :tone="applicationBadge(myApplication.status).tone" dot size="md">
                                        {{ applicationBadge(myApplication.status).label }}
                                    </StatusBadge>
                                </div>
                                <p class="mt-2 text-xs text-ink-secondary">
                                    Jalur: <strong>{{ myApplication.entry_type === 'vip_invitation' ? 'Undangan Khusus (VIP)' : 'Pendaftaran Umum' }}</strong>
                                </p>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Dikirim pada {{ formatWib(myApplication.created_at) }}
                                </p>
                                <p v-if="myApplication.application_note" class="mt-3 border-t border-hairline pt-2 text-xs text-ink-secondary">
                                    <strong class="block text-ink">Catatan Anda:</strong>
                                    {{ myApplication.application_note }}
                                </p>
                                <p v-if="myApplication.review_note" class="mt-2 border-t border-hairline pt-2 text-xs text-ink-secondary">
                                    <strong class="block text-ink">Catatan Peninjau Pemda:</strong>
                                    {{ myApplication.review_note }}
                                </p>
                            </div>

                            <Link
                                v-if="myApplication.entry_type === 'vip_invitation'"
                                :href="route('program-invitations.index')"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-500"
                            >
                                {{ myApplication.status === 'pending' ? 'Konfirmasi / Tolak Undangan VIP' : 'Lihat di Undangan VIP' }}
                            </Link>
                            <Link
                                :href="route('program-applications.index')"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-hairline bg-canvas px-4 text-sm font-semibold text-primary-700 hover:bg-primary-50"
                            >
                                Pantau di Riwayat Pendaftaran
                            </Link>
                        </div>

                        <!-- Memenuhi Syarat & Bisa Mendaftar -->
                        <form v-else-if="eligibility.eligible" class="mt-4 space-y-4" @submit.prevent="submitApplication">
                            <p class="text-xs leading-relaxed text-ink-secondary">
                                Organisasi Anda memenuhi syarat untuk mendaftar. Tambahkan catatan singkat atau kesiapan mengikuti program bila diperlukan.
                            </p>

                            <div>
                                <InputLabel for="application_note" value="Catatan pendaftaran (opsional)" />
                                <textarea
                                    id="application_note"
                                    v-model="form.application_note"
                                    rows="3"
                                    maxlength="5000"
                                    placeholder="Contoh: Kami siap mengirimkan penanggung jawab usaha pada seluruh sesi pelatihan."
                                    class="mt-1.5 block w-full rounded-xl border-hairline text-sm focus:border-primary-500 focus:ring-primary-500"
                                    :disabled="form.processing"
                                />
                                <InputError :message="form.errors.application_note || form.errors.program" class="mt-1.5" />
                            </div>

                            <PrimaryButton
                                type="submit"
                                class="min-h-11 w-full justify-center rounded-xl bg-primary-600 hover:bg-primary-500 disabled:opacity-50"
                                :disabled="form.processing"
                            >
                                {{ form.processing ? 'Mengirim Pendaftaran…' : 'Daftar Program Sekarang' }}
                            </PrimaryButton>
                        </form>

                        <!-- Tidak Memenuhi Syarat / Belum Login -->
                        <div v-else class="mt-4 space-y-4">
                            <div class="rounded-xl border border-hairline bg-canvas p-4 text-sm text-ink-secondary">
                                {{ eligibility.reason }}
                            </div>

                            <div v-if="eligibility.code === 'unauthenticated'" class="flex flex-col gap-2">
                                <Link
                                    :href="route('login')"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-500"
                                >
                                    Masuk untuk Mendaftar
                                </Link>
                                <Link
                                    :href="route('register')"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-hairline bg-white px-4 text-sm font-semibold text-ink hover:bg-canvas"
                                >
                                    Daftar Akun UMKM / Mitra
                                </Link>
                            </div>

                            <Link
                                v-else-if="eligibility.profile_route"
                                :href="route(eligibility.profile_route)"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-500"
                            >
                                Lengkapi Profil Terlebih Dahulu
                            </Link>
                        </div>
                    </section>
                </aside>
            </div>
        </main>
    </div>
</template>
