<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import KoneksaLogo from '@/Components/KoneksaLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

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
    if (props.program.target_participant === 'mitra') return 'Mitra Industri';
    if (props.program.target_participant === 'both') return 'UMKM & Mitra Industri';
    return 'UMKM';
});

const programStatusBadge = computed(() => {
    if (props.program.status === 'closed') return { label: 'Pendaftaran Ditutup', tone: 'danger' };
    if (props.program.is_registration_open) return { label: 'Pendaftaran Dibuka', tone: 'success' };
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

const quotaPercent = computed(() => {
    if (!props.program.quota || props.program.quota <= 0) return 0;
    return Math.min(100, Math.round((props.program.accepted_count / props.program.quota) * 100));
});

function submitApplication() {
    form.post(route('programs.apply', props.program.id), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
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
    <div class="public-surface min-h-screen bg-canvas font-sans text-ink antialiased">
        <Head :title="`${program.title} — Program Pemerintah`" />
        <EvaluatorHeaderBar />

        <header class="sticky top-0 z-40 border-b border-hairline bg-card/90 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center gap-4">
                    <Link href="/" class="flex items-center gap-2">
                        <KoneksaLogo />
                    </Link>
                    <nav class="hidden items-center gap-3 text-xs font-medium text-ink-muted md:flex" aria-label="Breadcrumb">
                        <Link href="/" class="transition hover:text-ink">Beranda</Link>
                        <span class="text-hairline">/</span>
                        <Link :href="route('programs.index')" class="transition hover:text-ink">Program Pemerintah</Link>
                        <span class="text-hairline">/</span>
                        <span class="max-w-xs truncate font-semibold text-ink">{{ program.title }}</span>
                    </nav>
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <ThemeToggle />
                    <Link :href="route('programs.index')">
                        <SecondaryButton class="h-9 px-3.5 text-xs">← Katalog Program</SecondaryButton>
                    </Link>
                    <Link v-if="$page.props.auth?.user && ['umkm', 'mitra'].includes($page.props.auth.user.role)" :href="route('program-applications.index')" class="hidden sm:block">
                        <PrimaryButton class="h-9 px-3.5 text-xs">Pendaftaran Saya</PrimaryButton>
                    </Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="status && feedbackVisible"
                role="status"
                class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
            >
                <span>{{ status }}</span>
                <button type="button" class="rounded-full px-3 py-1 text-xs font-semibold hover:bg-card/60" @click="feedbackVisible = false">
                    Tutup
                </button>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge tone="primary" size="md">{{ program.category || 'Umum' }}</StatusBadge>
                            <StatusBadge tone="secondary" size="md">Sasaran: {{ targetLabel }}</StatusBadge>
                            <StatusBadge :tone="programStatusBadge.tone" dot size="md">
                                {{ programStatusBadge.label }}
                            </StatusBadge>
                        </div>

                        <h1 class="mt-4 text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ program.title }}</h1>

                        <p class="mt-2 text-xs text-ink-muted">
                            Diselenggarakan oleh <strong class="text-ink">{{ program.creator_name || 'Pemerintah Daerah' }}</strong>
                        </p>

                        <div class="mt-5 border-t border-hairline pt-5">
                            <h2 class="text-sm font-bold text-ink">Deskripsi Program</h2>
                            <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-muted">
                                {{ program.description }}
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <h2 class="text-base font-bold text-ink">Persyaratan Peserta</h2>
                        <p class="mt-3 whitespace-pre-wrap break-words text-sm leading-relaxed text-ink-muted">
                            {{ program.requirements || 'Tidak ada persyaratan khusus yang dicantumkan.' }}
                        </p>
                    </section>

                    <section class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                        <h2 class="text-base font-bold text-ink">Jadwal &amp; Lokasi Kegiatan</h2>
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

                <aside class="space-y-6 lg:col-span-4">
                    <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                        <h2 class="text-base font-bold text-ink">Kapasitas &amp; Kuota</h2>
                        <div class="mt-3 flex items-baseline justify-between">
                            <span class="text-2xl font-bold text-ink tabular-nums">
                                {{ program.remaining_quota }}
                                <span class="text-sm font-normal text-ink-muted">kursi tersisa</span>
                            </span>
                            <span class="font-mono text-xs text-ink-muted">
                                {{ program.accepted_count }} / {{ program.quota }}
                            </span>
                        </div>
                        <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-hairline">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-success to-primary"
                                :style="{ width: `${quotaPercent}%` }"
                            ></div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                        <h2 class="text-base font-bold text-ink">Status Pendaftaran</h2>

                        <div v-if="myApplication" class="mt-4 space-y-4">
                            <div class="rounded-xl border border-hairline bg-canvas p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-ink-muted">Status saat ini</span>
                                    <StatusBadge :tone="applicationBadge(myApplication.status).tone" dot size="md">
                                        {{ applicationBadge(myApplication.status).label }}
                                    </StatusBadge>
                                </div>
                                <p class="mt-2 text-xs text-ink-muted">
                                    Jalur: <strong class="text-ink">{{ myApplication.entry_type === 'vip_invitation' ? 'Undangan Khusus (VIP)' : 'Pendaftaran Umum' }}</strong>
                                </p>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Dikirim pada {{ formatWib(myApplication.created_at) }}
                                </p>
                                <p v-if="myApplication.application_note" class="mt-3 border-t border-hairline pt-2 text-xs text-ink-muted">
                                    <strong class="block text-ink">Catatan Anda:</strong>
                                    {{ myApplication.application_note }}
                                </p>
                                <p v-if="myApplication.review_note" class="mt-2 border-t border-hairline pt-2 text-xs text-ink-muted">
                                    <strong class="block text-ink">Catatan Peninjau Pemda:</strong>
                                    {{ myApplication.review_note }}
                                </p>
                            </div>

                            <Link v-if="myApplication.entry_type === 'vip_invitation'" :href="route('program-invitations.index')" class="block">
                                <PrimaryButton type="button" class="w-full justify-center">
                                    {{ myApplication.status === 'pending' ? 'Konfirmasi / Tolak Undangan VIP' : 'Lihat di Undangan VIP' }}
                                </PrimaryButton>
                            </Link>
                            <Link :href="route('program-applications.index')" class="block">
                                <SecondaryButton type="button" class="w-full justify-center">
                                    Pantau di Riwayat Pendaftaran
                                </SecondaryButton>
                            </Link>
                        </div>

                        <form v-else-if="eligibility.eligible" class="mt-4 space-y-4" @submit.prevent="submitApplication">
                            <p class="text-xs leading-relaxed text-ink-muted">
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
                                    class="mt-1.5 block w-full rounded-xl border border-hairline bg-canvas p-3 text-sm text-ink focus:border-primary focus:ring-primary"
                                    :disabled="form.processing"
                                />
                                <InputError :message="form.errors.application_note || form.errors.program" class="mt-1.5" />
                            </div>

                            <PrimaryButton type="submit" class="w-full justify-center" :disabled="form.processing">
                                {{ form.processing ? 'Mengirim Pendaftaran…' : 'Daftar Program Sekarang' }}
                            </PrimaryButton>
                        </form>

                        <div v-else class="mt-4 space-y-4">
                            <div class="rounded-xl border border-hairline bg-canvas p-4 text-sm text-ink-muted">
                                {{ eligibility.reason }}
                            </div>

                            <div v-if="eligibility.code === 'unauthenticated'" class="flex flex-col gap-2">
                                <Link :href="route('login')" class="block">
                                    <PrimaryButton type="button" class="w-full justify-center">Masuk untuk Mendaftar</PrimaryButton>
                                </Link>
                                <Link :href="route('register')" class="block">
                                    <SecondaryButton type="button" class="w-full justify-center">Daftar Akun UMKM / Mitra</SecondaryButton>
                                </Link>
                            </div>

                            <Link v-else-if="eligibility.profile_route" :href="route(eligibility.profile_route)" class="block">
                                <PrimaryButton type="button" class="w-full justify-center">Lengkapi Profil Terlebih Dahulu</PrimaryButton>
                            </Link>
                        </div>
                    </section>
                </aside>
            </div>
        </main>
    </div>
</template>
