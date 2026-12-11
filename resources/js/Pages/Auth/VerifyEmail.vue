<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    status: { type: String, default: '' },
});

const form = useForm({});
const verificationLinkSent = computed(() => props.status === 'verification-link-sent');

function submit() {
    form.post(route('verification.send'));
}
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />

        <div class="mb-5">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Verifikasi Email</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                Terima kasih telah mendaftar! Klik tautan verifikasi yang telah kami kirimkan ke email Anda sebelum melanjutkan.
            </p>
        </div>

        <div v-if="verificationLinkSent" class="mb-4 rounded-xl bg-lightsuccess px-4 py-3 text-xs font-medium text-success-emphasis">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>

        <form class="flex flex-wrap items-center justify-between gap-3" @submit.prevent="submit">
            <PrimaryButton type="submit" :disabled="form.processing">
                Kirim Ulang Email Verifikasi
            </PrimaryButton>

            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="text-sm font-medium text-ink-muted underline hover:text-ink"
            >
                Keluar
            </Link>
        </form>
    </GuestLayout>
</template>
