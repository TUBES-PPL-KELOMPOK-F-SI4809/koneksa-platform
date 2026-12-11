<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    email: { type: String, required: true },
    token: { type: String, required: true },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Atur Ulang Password" />

        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Atur Ulang Password</h1>
            <p class="mt-1 text-sm text-ink-muted">Buat password baru yang kuat untuk akun KONEKSA Anda.</p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" v-model="form.email" type="email" class="mt-1.5" required autofocus autocomplete="username" />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Password Baru" />
                <TextInput id="password" v-model="form.password" type="password" class="mt-1.5" required autocomplete="new-password" />
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Konfirmasi Password" />
                <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" class="mt-1.5" required autocomplete="new-password" />
                <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
            </div>

            <PrimaryButton type="submit" class="w-full h-11" :disabled="form.processing">
                Simpan Password Baru
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>
