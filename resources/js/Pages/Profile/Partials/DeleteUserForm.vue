<script setup>
import { nextTick, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);
const form = useForm({ password: '' });

function confirmUserDeletion() {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
}

function deleteUser() {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
}

function closeModal() {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
}
</script>

<template>
    <section class="space-y-4">
        <header>
            <h2 class="text-lg font-semibold text-ink">Hapus Akun</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Setelah akun dihapus, seluruh data terkait akun ini akan dihapus secara permanen.
            </p>
        </header>

        <DangerButton @click="confirmUserDeletion">Hapus Akun</DangerButton>

        <Modal :show="confirmingUserDeletion" max-width="md" @close="closeModal">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">Yakin ingin menghapus akun?</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun secara permanen.
                </p>

                <div class="mt-4">
                    <InputLabel for="delete-password" value="Password" class="sr-only" />
                    <TextInput
                        id="delete-password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        placeholder="Password"
                        @keyup.enter="deleteUser"
                    />
                    <InputError :message="form.errors.password" class="mt-1.5" />
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="closeModal">Batal</SecondaryButton>
                    <DangerButton :disabled="form.processing" @click="deleteUser">Hapus Akun</DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
