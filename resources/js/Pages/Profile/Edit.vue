<script setup>
import { ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: { type: Boolean, default: false },
    status: { type: String, default: '' },
});

const page = usePage();
const activeTab = ref(page.props.auth.user?.must_change_password ? 'security' : 'profile');
</script>

<template>
    <Head title="Pengaturan Profil" />

    <AuthenticatedLayout title="Pengaturan Akun">
        <div class="space-y-6">
            <PageHeader
                title="Pengaturan Profil &amp; Keamanan"
                description="Kelola informasi dasar akun dan perbarui kata sandi Anda."
            />

            <div
                v-if="$page.props.auth.user?.must_change_password || status === 'must-change-password'"
                role="alert"
                class="rounded-2xl border border-warning/30 bg-lightwarning p-4 text-sm font-medium text-warning-emphasis"
            >
                Akun Anda menggunakan kata sandi sementara. Perbarui kata sandi pada tab <strong>Ganti Kata Sandi</strong> agar seluruh fitur sesuai role dapat digunakan.
            </div>

            <div class="inline-flex rounded-full border border-hairline bg-muted p-1.5">
                <button
                    type="button"
                    class="rounded-full px-4 py-2 text-sm font-medium transition"
                    :class="activeTab === 'profile' ? 'bg-primary text-primary-foreground shadow-card' : 'text-ink-muted hover:text-ink'"
                    @click="activeTab = 'profile'"
                >
                    Informasi Profil
                </button>
                <button
                    type="button"
                    class="rounded-full px-4 py-2 text-sm font-medium transition"
                    :class="activeTab === 'security' ? 'bg-primary text-primary-foreground shadow-card' : 'text-ink-muted hover:text-ink'"
                    @click="activeTab = 'security'"
                >
                    Ganti Kata Sandi
                </button>
                <button
                    type="button"
                    class="rounded-full px-4 py-2 text-sm font-medium transition"
                    :class="activeTab === 'danger' ? 'bg-error text-pop-ink shadow-card' : 'text-ink-muted hover:text-ink'"
                    @click="activeTab = 'danger'"
                >
                    Hapus Akun
                </button>
            </div>

            <div v-if="activeTab === 'profile'" class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" class="max-w-xl" />
            </div>

            <div v-else-if="activeTab === 'security'" class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div v-else class="rounded-2xl border border-hairline bg-card p-6 shadow-card">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
