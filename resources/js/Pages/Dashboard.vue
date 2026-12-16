<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    role: { type: String, default: '' },
    pendingVipInvitationsCount: { type: Number, default: 0 },
    mitra: { type: Object, default: null },
    admin: { type: Object, default: null },
});

const proposalStatus = {
    pending: { label: 'Menunggu', tone: 'warning' },
    accepted: { label: 'Diterima', tone: 'info' },
    rejected: { label: 'Ditolak', tone: 'danger' },
    ongoing: { label: 'Berjalan', tone: 'primary' },
    completed: { label: 'Selesai', tone: 'success' },
    terminated: { label: 'Dihentikan', tone: 'neutral' },
};

const adminKpis = computed(() => {
    const st = props.admin?.stats;
    if (!st) return [];
    return [
        { label: 'Total Akun', value: st.users_total, delta: `${st.users_disabled} nonaktif · ${st.pemda_total} petugas Pemda`, tone: 'primary', href: route('admin.users.index') },
        { label: 'UMKM Terdaftar', value: st.businesses_total, delta: `${st.businesses_published} terpublikasi`, tone: 'secondary', href: route('admin.supervision.index') },
        { label: 'Antrean Verifikasi', value: st.verifications_pending, delta: 'menunggu keputusan Pemda', tone: 'warning', href: route('admin.supervision.index') },
        { label: 'Kemitraan Aktif', value: st.partnerships_active, delta: `${st.programs_published} program tayang`, tone: 'success', href: route('partnerships.index') },
    ];
});

const mitraKpis = computed(() => {
    const st = props.mitra?.stats;
    if (!st) return [];
    return [
        { label: 'Menunggu Respons Anda', value: st.awaiting_response, delta: `${st.total} total proposal`, tone: 'warning', href: route('proposals.index') },
        { label: 'Kemitraan Berjalan', value: st.ongoing, delta: `${st.completed} selesai`, tone: 'primary', href: route('partnerships.index') },
        { label: 'Solusi Digital Tayang', value: st.offerings_published, delta: `${st.offerings_draft} draf`, tone: 'secondary', href: route('mitra.offerings.index') },
        { label: 'Program Diikuti', value: st.programs_joined, delta: 'diterima / terkonfirmasi', tone: 'success', href: route('program-applications.index') },
    ];
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? { name: 'Pengguna', role: props.role });
const activeRole = computed(() => props.role || user.value.role || 'mitra');
const firstName = computed(() => (user.value.name || 'Pengguna').split(' ')[0]);

const quickActions = computed(() => {
    if (activeRole.value === 'mitra') {
        return [
            { label: 'Cari Peluang UMKM', desc: 'Temukan UMKM sesuai kebutuhan kolaborasi.', href: route('businesses.index'), tone: 'primary' },
            { label: 'Solusi Digital Saya', desc: 'Publikasikan penawaran layanan digital.', href: route('mitra.offerings.index'), tone: 'secondary' },
            { label: 'Proposal & Kemitraan', desc: 'Pantau proposal, kesepakatan, dan hasil.', href: route('proposals.index'), tone: 'success' },
            { label: 'Program Pemerintah', desc: 'Ikuti kurasi dan event Pemda.', href: route('programs.index'), tone: 'info' },
        ];
    }
    if (activeRole.value === 'pemda') {
        return [
            { label: 'Program & Peserta', desc: 'Kelola kuota seleksi dan daftar hadir.', href: route('pemda.programs.index'), tone: 'primary' },
            { label: 'Fasilitasi & Mediasi', desc: 'Tindak lanjuti kendala kerja sama.', href: route('pemda.mediation.index'), tone: 'warning' },
            { label: 'Rekap Hasil Kemitraan', desc: 'Evaluasi pencapaian target kolaborasi.', href: route('pemda.partnership-results.index'), tone: 'success' },
            { label: 'Status Kemitraan', desc: 'Pantau kemitraan antar UMKM & Mitra.', href: route('partnerships.index'), tone: 'info' },
        ];
    }
    return [
        { label: 'Manajemen Pengguna', desc: 'Kelola akun pengguna dan petugas Pemda.', href: route('admin.users.index'), tone: 'primary' },
        { label: 'Panel Supervisi', desc: 'Supervisi entitas dan kategori usaha.', href: route('admin.supervision.index'), tone: 'secondary' },
        { label: 'Audit Log Sistem', desc: 'Telusuri aktivitas penting lintas modul.', href: route('admin.audit_logs.index'), tone: 'info' },
        { label: 'Direktori Publik', desc: 'Lihat etalase UMKM terpublikasi.', href: route('businesses.index'), tone: 'success' },
    ];
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout title="Dashboard">
        <div class="space-y-6">
            <PageHeader
                :title="`Halo, ${firstName}!`"
                description="Ringkasan ruang kerja dan akses cepat sesuai peran Anda di KONEKSA."
            />

            <div
                v-if="pendingVipInvitationsCount > 0"
                role="status"
                class="flex flex-col gap-3 rounded-2xl border border-primary/25 bg-lightprimary p-5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p class="text-sm font-semibold text-ink">
                        Anda memiliki {{ pendingVipInvitationsCount }} undangan khusus (VIP) program Pemerintah Daerah.
                    </p>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Segera tinjau dan konfirmasi kehadiran Anda sebelum kuota kegiatan penuh.
                    </p>
                </div>
                <Link
                    :href="route('program-invitations.index')"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground shadow-sm hover:bg-primary-emphasis"
                >
                    Lihat Undangan VIP →
                </Link>
            </div>

            <template v-if="mitra">
                <div
                    v-if="!mitra.has_profile"
                    role="status"
                    class="flex flex-col gap-3 rounded-2xl border border-warning/30 bg-lightwarning p-5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p class="text-sm font-semibold text-warning-emphasis">
                        Profil organisasi belum dilengkapi. Lengkapi agar UMKM dapat mengenal Anda.
                    </p>
                    <Link :href="route('mitra.profile.edit')" class="inline-flex h-10 shrink-0 items-center rounded-full bg-primary px-5 text-xs font-semibold text-primary-foreground hover:bg-primary-emphasis">
                        Lengkapi Profil →
                    </Link>
                </div>

                <section aria-label="Ringkasan Mitra" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard v-for="k in mitraKpis" :key="k.label" :label="k.label" :value="k.value" :delta="k.delta" :tone="k.tone" :href="k.href" />
                </section>

                <div class="grid gap-6 lg:grid-cols-12">
                    <section class="min-w-0 rounded-2xl border border-hairline bg-card p-5 shadow-card lg:col-span-7">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-base font-semibold text-ink">Proposal Terbaru</h2>
                                <p class="mt-0.5 text-xs text-ink-muted">Lima proposal kolaborasi terakhir yang melibatkan organisasi Anda.</p>
                            </div>
                            <Link :href="route('proposals.index')" class="text-xs font-semibold text-brand-ink hover:underline">Semua →</Link>
                        </div>
                        <ul v-if="mitra.recent_proposals.length" class="mt-4 divide-y divide-hairline">
                            <li v-for="p in mitra.recent_proposals" :key="p.id" class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-ink">{{ p.title }}</p>
                                    <p class="text-xs text-ink-muted">
                                        {{ p.incoming ? 'Dari' : 'Untuk' }} {{ p.business ?? 'UMKM' }} · {{ p.created_at }}
                                    </p>
                                </div>
                                <StatusBadge :tone="proposalStatus[p.status]?.tone ?? 'neutral'" size="sm">
                                    {{ proposalStatus[p.status]?.label ?? p.status }}
                                </StatusBadge>
                            </li>
                        </ul>
                        <div v-else class="mt-4">
                            <EmptyState title="Belum ada proposal" description="Cari peluang UMKM atau publikasikan solusi digital agar UMKM mengajukan kerja sama." />
                        </div>
                    </section>

                    <section class="min-w-0 rounded-2xl border border-hairline bg-card p-5 shadow-card lg:col-span-5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-base font-semibold text-ink">Program Pemda Dibuka</h2>
                                <p class="mt-0.5 text-xs text-ink-muted">Program yang menerima pendaftaran Mitra saat ini.</p>
                            </div>
                            <Link :href="route('programs.index')" class="text-xs font-semibold text-brand-ink hover:underline">Katalog →</Link>
                        </div>
                        <ul v-if="mitra.open_programs.length" class="mt-4 divide-y divide-hairline">
                            <li v-for="pr in mitra.open_programs" :key="pr.id" class="py-3">
                                <Link :href="route('programs.show', pr.id)" class="text-sm font-medium text-ink hover:text-brand-ink">{{ pr.title }}</Link>
                                <p class="text-xs text-ink-muted">Pendaftaran ditutup {{ pr.closes_at }}</p>
                            </li>
                        </ul>
                        <div v-else class="mt-4">
                            <EmptyState title="Tidak ada program terbuka" description="Program baru akan tampil di sini saat pendaftaran dibuka." />
                        </div>
                    </section>
                </div>

                <h2 class="text-sm font-semibold text-ink-muted">Akses cepat</h2>
            </template>

            <template v-if="admin">
                <section aria-label="Ringkasan Sistem" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard v-for="k in adminKpis" :key="k.label" :label="k.label" :value="k.value" :delta="k.delta" :tone="k.tone" :href="k.href" />
                </section>

                <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ink">Aktivitas Sistem Terbaru</h2>
                            <p class="mt-0.5 text-xs text-ink-muted">Enam entri audit trail terakhir lintas modul.</p>
                        </div>
                        <Link :href="route('admin.audit_logs.index')" class="text-xs font-semibold text-brand-ink hover:underline">Semua →</Link>
                    </div>
                    <ul v-if="admin.recent_audits.length" class="mt-4 divide-y divide-hairline">
                        <li v-for="a in admin.recent_audits" :key="a.id" class="flex flex-col gap-0.5 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                            <p class="line-clamp-2 min-w-0 break-words text-sm text-ink">{{ a.description }}</p>
                            <p class="shrink-0 text-xs text-ink-muted">{{ a.actor }} · {{ a.created_at }}</p>
                        </li>
                    </ul>
                    <div v-else class="mt-4">
                        <EmptyState title="Belum ada aktivitas" description="Aktivitas penting sistem akan tercatat di sini." />
                    </div>
                </section>

                <h2 class="text-sm font-semibold text-ink-muted">Akses cepat</h2>
            </template>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    v-for="card in quickActions"
                    :key="card.label"
                    :label="card.desc"
                    :value="card.label"
                    :tone="card.tone"
                    :href="card.href"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
