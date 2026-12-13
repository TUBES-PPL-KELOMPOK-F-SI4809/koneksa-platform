<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    summary: {
        type: Object,
        default: () => ({ total: 0, enabled: 0, disabled: 0, pemda: 0 }),
    },
    status: {
        type: String,
        default: '',
    },
});

const currentUser = usePage().props.auth.user;
const showPemdaForm = ref(false);

const filterForm = reactive({
    search: props.filters.search || '',
    role: props.filters.role || '',
    account_status: props.filters.account_status || '',
});

const pemdaForm = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function applyFilters() {
    router.get(
        route('admin.users.index'),
        {
            search: filterForm.search || undefined,
            role: filterForm.role || undefined,
            account_status: filterForm.account_status || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters() {
    filterForm.search = '';
    filterForm.role = '';
    filterForm.account_status = '';
    router.get(route('admin.users.index'));
}

function submitPemdaForm() {
    pemdaForm.post(route('admin.users.pemda.store'), {
        onSuccess: () => {
            pemdaForm.reset();
            showPemdaForm.value = false;
        },
    });
}

function toggleUserStatus(user) {
    const nextStatus = user.account_status === 'enabled' ? 'disabled' : 'enabled';
    router.patch(
        route('admin.users.status', user.id),
        { account_status: nextStatus },
        { preserveScroll: true },
    );
}

function deleteUser(user) {
    if (!window.confirm(`Apakah Anda yakin ingin menghapus akun ${user.name}?`)) return;
    router.delete(route('admin.users.destroy', user.id), { preserveScroll: true });
}

function formatRoleLabel(role) {
    switch (role) {
        case 'admin':
            return 'Superadmin';
        case 'pemda':
            return 'Pemda';
        case 'mitra':
            return 'Mitra Industri';
        default:
            return 'Pelaku UMKM';
    }
}

function roleTone(role) {
    switch (role) {
        case 'admin':
            return 'secondary';
        case 'pemda':
            return 'primary';
        case 'mitra':
            return 'info';
        default:
            return 'success';
    }
}
</script>

<template>
    <AuthenticatedLayout title="Manajemen Pengguna">
        <Head title="Manajemen Pengguna & Pemda" />

        <div class="space-y-6">
            <PageHeader
                badge="KSA-38 · Administrasi Akun"
                title="Manajemen Pengguna & Akun Pemda"
                subtitle="Kelola status aktif/nonaktif akun pengguna dan sediakan akun resmi Pemerintah Daerah."
            >
                <template #actions>
                    <PrimaryButton type="button" @click="showPemdaForm = !showPemdaForm">
                        {{ showPemdaForm ? 'Tutup Form Pemda' : '+ Buat Akun Petugas Pemda' }}
                    </PrimaryButton>
                </template>
            </PageHeader>

            <div
                v-if="status"
                role="status"
                class="rounded-2xl border border-success/30 bg-lightsuccess p-4 text-sm font-medium text-success-emphasis"
            >
                <span v-if="status === 'pemda-user-created'">
                    Akun Petugas Pemerintah Daerah berhasil dibuat dan wajib mengganti kata sandi saat login pertama.
                </span>
                <span v-else-if="status === 'user-status-updated'">
                    Status akun pengguna berhasil diperbarui dan dicatat pada Audit Trail.
                </span>
                <span v-else-if="status === 'user-deleted'">
                    Akun pengguna berhasil dinonaktifkan/dihapus (soft delete).
                </span>
                <span v-else>{{ status }}</span>
            </div>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Total Pengguna" :value="summary.total ?? 0" badge="Terdaftar" tone="primary" delta="Semua peran" />
                <StatCard label="Akun Aktif (Enabled)" :value="summary.enabled ?? 0" badge="Aktif" tone="success" delta="Dapat login" />
                <StatCard label="Akun Nonaktif" :value="summary.disabled ?? 0" badge="Disabled" tone="danger" delta="Akses ditangguhkan" />
                <StatCard label="Petugas Pemda" :value="summary.pemda ?? 0" badge="Resmi" tone="secondary" delta="Akun instansi daerah" />
            </section>

            <section v-if="showPemdaForm" class="rounded-2xl border border-primary/30 bg-card p-6 shadow-card">
                <div class="mb-5 border-b border-hairline pb-4">
                    <h3 class="text-base font-bold text-ink">Penyediaan Akun Resmi Pemerintah Daerah (Pemda)</h3>
                    <p class="mt-1 text-xs text-ink-muted">
                        Akun Pemda otomatis memiliki peran <strong class="text-brand-ink">pemda</strong> dan berstatus
                        <strong class="text-warning-emphasis">Wajib Ganti Password</strong> saat pertama kali masuk.
                    </p>
                </div>

                <form class="grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="submitPemdaForm">
                    <div>
                        <InputLabel for="pemda_name" value="Nama Instansi / Petugas Pemda" />
                        <TextInput id="pemda_name" v-model="pemdaForm.name" type="text" class="mt-1 block w-full" placeholder="Dinas Koperasi & UKM Kota Bandung" required />
                        <InputError class="mt-1" :message="pemdaForm.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="pemda_email" value="Email Kedinasan" />
                        <TextInput id="pemda_email" v-model="pemdaForm.email" type="email" class="mt-1 block w-full" placeholder="petugas@pemda.go.id" required />
                        <InputError class="mt-1" :message="pemdaForm.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="pemda_phone" value="Nomor Telepon / Kontak Resmi" />
                        <TextInput id="pemda_phone" v-model="pemdaForm.phone" type="text" class="mt-1 block w-full" placeholder="081234567890" />
                        <InputError class="mt-1" :message="pemdaForm.errors.phone" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="pemda_password" value="Password Awal Sementara" />
                            <TextInput id="pemda_password" v-model="pemdaForm.password" type="password" class="mt-1 block w-full" required />
                            <InputError class="mt-1" :message="pemdaForm.errors.password" />
                        </div>
                        <div>
                            <InputLabel for="pemda_password_confirmation" value="Konfirmasi Password" />
                            <TextInput id="pemda_password_confirmation" v-model="pemdaForm.password_confirmation" type="password" class="mt-1 block w-full" required />
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-2 sm:col-span-2">
                        <SecondaryButton type="button" @click="showPemdaForm = false">Batal</SecondaryButton>
                        <PrimaryButton type="submit" :disabled="pemdaForm.processing">Simpan &amp; Buat Akun Pemda</PrimaryButton>
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-hairline bg-card p-5 shadow-card">
                <form class="grid grid-cols-1 gap-4 sm:grid-cols-4" @submit.prevent="applyFilters">
                    <div class="sm:col-span-2">
                        <InputLabel for="search" value="Cari Nama / Email / Telepon" />
                        <TextInput id="search" v-model="filterForm.search" type="text" class="mt-1 block w-full text-sm" placeholder="Ketik nama atau alamat email..." />
                    </div>

                    <div>
                        <InputLabel for="role" value="Filter Peran" />
                        <select
                            id="role"
                            v-model="filterForm.role"
                            class="mt-1 h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                        >
                            <option value="">Semua Peran</option>
                            <option value="umkm">Pelaku UMKM</option>
                            <option value="mitra">Mitra Industri</option>
                            <option value="pemda">Pemerintah Daerah (Pemda)</option>
                            <option value="admin">Superadmin</option>
                        </select>
                    </div>

                    <div>
                        <InputLabel for="account_status" value="Filter Status Akun" />
                        <select
                            id="account_status"
                            v-model="filterForm.account_status"
                            class="mt-1 h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                        >
                            <option value="">Semua Status</option>
                            <option value="enabled">Aktif (Enabled)</option>
                            <option value="disabled">Nonaktif (Disabled)</option>
                        </select>
                    </div>

                    <div class="flex justify-end gap-3 sm:col-span-4">
                        <SecondaryButton type="button" @click="resetFilters">Reset</SecondaryButton>
                        <PrimaryButton type="submit">Terapkan Filter</PrimaryButton>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-2xl border border-hairline bg-card shadow-card">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-hairline">
                        <thead class="bg-canvas text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Pengguna</th>
                                <th class="px-5 py-3.5 text-left">Peran (Role)</th>
                                <th class="px-5 py-3.5 text-left">Status Akun</th>
                                <th class="px-5 py-3.5 text-left">Kontak Telepon</th>
                                <th class="px-5 py-3.5 text-right">Tindakan Administratif</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-card text-sm">
                            <template v-if="users.data && users.data.length > 0">
                                <tr v-for="u in users.data" :key="u.id" class="transition hover:bg-muted/40">
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-ink">{{ u.name }}</div>
                                        <div class="text-xs text-ink-muted">{{ u.email }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                                        <StatusBadge :tone="roleTone(u.role)" size="sm">{{ formatRoleLabel(u.role) }}</StatusBadge>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <StatusBadge :tone="u.account_status === 'enabled' ? 'success' : 'danger'" dot size="sm">
                                                {{ u.account_status === 'enabled' ? 'Aktif' : 'Nonaktif' }}
                                            </StatusBadge>
                                            <StatusBadge v-if="u.must_change_password" tone="warning" size="sm">
                                                Wajib Ganti Sandi
                                            </StatusBadge>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-xs text-ink-muted">{{ u.phone || '-' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right text-xs">
                                        <template v-if="u.id !== currentUser?.id">
                                            <button
                                                type="button"
                                                class="me-3 font-semibold underline"
                                                :class="u.account_status === 'enabled' ? 'text-warning-emphasis' : 'text-success-emphasis'"
                                                @click="toggleUserStatus(u)"
                                            >
                                                {{ u.account_status === 'enabled' ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                            <button type="button" class="font-semibold text-error-emphasis underline" @click="deleteUser(u)">
                                                Hapus
                                            </button>
                                        </template>
                                        <span v-else class="italic text-ink-muted">Akun Anda (Superadmin)</span>
                                    </td>
                                </tr>
                            </template>
                            <tr v-else>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-ink-muted">
                                    Tidak ada pengguna yang ditemukan sesuai kriteria pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="users.links && users.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline bg-canvas/50 px-5 py-3.5 text-xs"
                >
                    <div class="text-ink-muted">
                        Menampilkan {{ users.from ?? 0 }} sampai {{ users.to ?? 0 }} dari {{ users.total ?? 0 }} pengguna
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template v-for="(link, idx) in users.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-full border px-3 py-1 font-medium transition"
                                :class="link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-hairline bg-card text-ink-muted hover:bg-muted'"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
