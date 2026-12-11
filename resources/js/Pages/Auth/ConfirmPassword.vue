<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const form = useForm({ password: '' });

function submit() {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Konfirmasi Password" />

        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Konfirmasi Password</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Area ini dilindungi. Konfirmasikan password Anda sebelum melanjutkan.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="password" value="Password" />
                <TextInput id="password" v-model="form.password" type="password" class="mt-1.5" required autofocus autocomplete="current-password" />
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <PrimaryButton type="submit" class="w-full h-11" :disabled="form.processing">
                Konfirmasi
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>
