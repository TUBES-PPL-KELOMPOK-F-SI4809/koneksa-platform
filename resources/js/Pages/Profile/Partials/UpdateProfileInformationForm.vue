<script setup>
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    mustVerifyEmail: { type: Boolean, default: false },
    status: { type: String, default: '' },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone || '',
});

const roleLabel = computed(() => ({
    admin: 'Superadmin',
    pemda: 'Pemerintah Daerah',
    mitra: 'Mitra Industri',
    umkm: 'Pelaku UMKM',
}[user.role] ?? 'Pelaku UMKM'));
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-semibold text-ink">Informasi Profil Akun</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Perbarui nama, alamat email, dan nomor telepon kontak akun Anda.
            </p>
        </header>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-hairline bg-canvas p-4">
            <div>
                <p class="text-[11px] font-semibold tracking-wider text-ink-subtle uppercase">Peran Akun</p>
                <p class="mt-1 text-sm font-semibold text-ink">{{ roleLabel }}</p>
            </div>
            <StatusBadge :tone="user.email_verified_at ? 'success' : 'warning'">
                {{ user.email_verified_at ? 'Email terverifikasi' : 'Belum terverifikasi' }}
            </StatusBadge>
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="form.patch(route('profile.update'))">
            <div>
                <InputLabel for="name" value="Nama Lengkap" />
                <TextInput id="name" v-model="form.name" type="text" class="mt-1.5" required autofocus autocomplete="name" />
                <InputError class="mt-1.5" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" v-model="form.email" type="email" class="mt-1.5" required autocomplete="username" />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="phone" value="Nomor Telepon (Opsional)" />
                <TextInput id="phone" v-model="form.phone" type="text" class="mt-1.5" placeholder="08..." autocomplete="tel" />
                <InputError class="mt-1.5" :message="form.errors.phone" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="rounded-xl bg-lightwarning p-3.5 text-xs text-warning-emphasis">
                Email Anda belum diverifikasi.
                <Link :href="route('verification.send')" method="post" as="button" class="ml-1 font-semibold underline">
                    Kirim ulang tautan verifikasi
                </Link>
                <p v-if="status === 'verification-link-sent'" class="mt-1 font-semibold text-success-emphasis">
                    Tautan verifikasi baru telah dikirim.
                </p>
            </div>

            <div class="flex items-center gap-4 pt-2">
                <PrimaryButton :disabled="form.processing">Simpan Perubahan</PrimaryButton>
                <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0" leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                    <p v-if="form.recentlySuccessful" class="text-xs font-semibold text-success-emphasis">Tersimpan.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
