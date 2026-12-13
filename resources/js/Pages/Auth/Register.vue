<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const showPassword = ref(false);
const form = useForm({
    name: '',
    email: '',
    role: 'umkm',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Daftar Akun" />

        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Buat Akun KONEKSA</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Pilih peran UMKM atau Mitra Industri untuk mulai berkolaborasi.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel value="Daftar Sebagai" />
                <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                    <button
                        v-for="opt in [
                            { value: 'umkm', label: 'Pelaku UMKM' },
                            { value: 'mitra', label: 'Mitra Industri' },
                        ]"
                        :key="opt.value"
                        type="button"
                        class="h-11 rounded-xl border text-sm font-semibold transition"
                        :class="
                            form.role === opt.value
                                ? 'border-primary bg-lightprimary text-brand-ink'
                                : 'border-input bg-card text-ink-muted hover:text-ink'
                        "
                        @click="form.role = opt.value"
                    >
                        {{ opt.label }}
                    </button>
                </div>
                <select id="role" v-model="form.role" class="sr-only" aria-hidden="true">
                    <option value="umkm">Pelaku UMKM</option>
                    <option value="mitra">Mitra Industri</option>
                </select>
                <InputError class="mt-1.5" :message="form.errors.role" />
            </div>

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
                <InputLabel for="password" value="Password" />
                <div class="relative mt-1.5">
                    <TextInput
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        class="pr-11"
                        required
                        autocomplete="new-password"
                    />
                    <button
                        type="button"
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        class="absolute top-1/2 right-2 flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-ink-subtle hover:bg-lightprimary hover:text-brand-ink"
                        @click="showPassword = !showPassword"
                    >
                        {{ showPassword ? '🙈' : '👁' }}
                    </button>
                </div>
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Konfirmasi Password" />
                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    :type="showPassword ? 'text' : 'password'"
                    class="mt-1.5"
                    required
                    autocomplete="new-password"
                />
                <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
            </div>

            <PrimaryButton type="submit" class="w-full h-11" :disabled="form.processing">
                {{ form.processing ? 'Mendaftarkan...' : 'Daftar Sekarang' }}
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-ink-muted">
            Sudah punya akun?
            <Link :href="route('login')" class="font-semibold text-brand-ink hover:underline">
                Masuk
            </Link>
        </p>
    </GuestLayout>
</template>
