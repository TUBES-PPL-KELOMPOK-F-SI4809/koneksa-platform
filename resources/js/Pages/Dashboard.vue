<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';

const props = defineProps({
    role: { type: String, default: '' },
    pendingVipInvitationsCount: { type: Number, default: 0 },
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

    <AuthenticatedLayout>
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
