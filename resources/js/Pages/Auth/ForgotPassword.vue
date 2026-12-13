<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    status: { type: String, default: '' },
});

const form = useForm({ email: '' });

function submit() {
    form.post(route('password.email'));
}
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Password" />

        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Lupa Password</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Masukkan email terdaftar Anda, dan kami akan mengirimkan tautan pengaturan ulang password.
            </p>
        </div>

        <div v-if="status" class="mb-4 rounded-xl bg-lightsuccess px-4 py-3 text-xs font-medium text-success-emphasis">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" v-model="form.email" type="email" class="mt-1.5" required autofocus autocomplete="username" />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <PrimaryButton type="submit" class="w-full h-11" :disabled="form.processing">
                Kirim Tautan Reset Password
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-ink-muted">
            <Link :href="route('login')" class="font-semibold text-brand-ink hover:underline">
                ← Kembali ke halaman masuk
            </Link>
        </p>
    </GuestLayout>
</template>
