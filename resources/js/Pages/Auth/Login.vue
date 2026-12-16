<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    canResetPassword: { type: Boolean, default: true },
    status: { type: String, default: '' },
});

const showPassword = ref(false);
const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Masuk ke KONEKSA</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Masuk dengan akun UMKM, Mitra Industri, Pemda, atau Superadmin.
            </p>
        </div>

        <div v-if="status" class="mb-4 rounded-xl bg-lightsuccess px-4 py-3 text-xs font-medium text-success-emphasis">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1.5"
                    placeholder="nama@usaha.id"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <InputLabel for="password" value="Password" />
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs font-medium text-brand-ink hover:underline"
                    >
                        Lupa password?
                    </Link>
                </div>
                <div class="relative mt-1.5">
                    <TextInput
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        class="pr-11"
                        required
                        autocomplete="current-password"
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

            <label class="flex items-center gap-2 text-sm text-ink-muted">
                <Checkbox v-model:checked="form.remember" name="remember" />
                <span>Ingat sesi saya</span>
            </label>

            <PrimaryButton type="submit" class="w-full h-11" :disabled="form.processing">
                {{ form.processing ? 'Memproses...' : 'Masuk' }}
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-ink-muted">
            Belum punya akun?
            <Link :href="route('register')" class="font-semibold text-brand-ink hover:underline">
                Daftar gratis
            </Link>
        </p>
    </GuestLayout>
</template>
