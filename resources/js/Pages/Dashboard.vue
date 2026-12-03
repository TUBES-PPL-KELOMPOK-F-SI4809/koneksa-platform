<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    role: {
        type: String,
        default: '',
    },
    pendingVipInvitationsCount: {
        type: Number,
        default: 0,
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-gray-800"
            >
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <div
                    v-if="pendingVipInvitationsCount > 0"
                    role="status"
                    class="flex flex-col gap-3 rounded-xl border border-indigo-200 bg-indigo-50 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="text-sm text-indigo-950">
                        <p class="font-semibold">
                            Anda memiliki {{ pendingVipInvitationsCount }} undangan khusus (VIP) program Pemerintah Daerah.
                        </p>
                        <p class="mt-0.5 text-xs text-indigo-800">
                            Segera tinjau dan konfirmasi kehadiran Anda sebelum kuota kegiatan penuh.
                        </p>
                    </div>
                    <Link
                        :href="route('program-invitations.index')"
                        class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-4 text-xs font-semibold text-white hover:bg-indigo-500"
                    >
                        Lihat Undangan VIP →
                    </Link>
                </div>

                <div
                    class="overflow-hidden bg-white shadow-sm sm:rounded-lg"
                >
                    <div class="p-6 text-gray-900">
                        You're logged in!
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
