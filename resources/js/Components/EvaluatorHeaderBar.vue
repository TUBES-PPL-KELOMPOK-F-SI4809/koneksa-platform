<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const switchingRole = ref(null);

const evaluator = computed(() => page.props.evaluator ?? { enabled: false, current_role: 'guest' });
const currentRole = computed(() => evaluator.value.current_role || 'guest');
const evaluatorError = computed(() => page.props.errors?.evaluator || '');

const roles = [
    { key: 'guest', label: 'Publik' },
    { key: 'umkm', label: 'UMKM' },
    { key: 'mitra', label: 'Mitra' },
    { key: 'pemda', label: 'Pemda' },
    { key: 'admin', label: 'Admin' },
];

const activeLabel = computed(() => {
    const matched = roles.find((item) => item.key === currentRole.value);
    const roleLabel = matched ? matched.label : currentRole.value;
    if (currentRole.value === 'guest' || !evaluator.value.current_user_name) {
        return 'Publik (Guest)';
    }

    return `${roleLabel} · ${evaluator.value.current_user_name}`;
});

function switchRole(roleKey) {
    if (switchingRole.value) {
        return;
    }

    switchingRole.value = roleKey;
    router.post(
        route('evaluator.switch'),
        { role: roleKey },
        {
            preserveScroll: false,
            onFinish: () => {
                switchingRole.value = null;
            },
        },
    );
}
</script>

<template>
    <div
        v-if="evaluator.enabled"
        class="sticky top-0 z-50 border-b border-neutral-800 bg-neutral-900 text-neutral-100"
        role="region"
        aria-label="Kontrol Mode Evaluator"
    >
        <div class="mx-auto flex max-w-[1440px] flex-col gap-2 px-4 py-1.5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-500/40 bg-primary-900/60 px-2.5 py-0.5 font-mono text-[11px] font-medium text-primary-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-secondary-500" aria-hidden="true"></span>
                    MODE EVALUATOR
                </span>
                <span class="text-xs text-neutral-300">
                    Aktif: <strong class="font-semibold text-white">{{ activeLabel }}</strong>
                </span>
                <span v-if="evaluatorError" role="alert" class="text-xs font-medium text-rose-300">
                    {{ evaluatorError }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <nav class="flex flex-wrap items-center gap-1" aria-label="Pindah Role Evaluator">
                    <button
                        v-for="item in roles"
                        :key="item.key"
                        type="button"
                        :disabled="switchingRole !== null"
                        :aria-current="currentRole === item.key ? 'true' : undefined"
                        class="inline-flex min-h-[30px] items-center rounded-md px-2.5 py-1 text-xs font-medium transition duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60"
                        :class="
                            currentRole === item.key
                                ? 'bg-primary-600 text-white shadow-xs'
                                : 'text-neutral-300 hover:bg-neutral-800 hover:text-white'
                        "
                        @click="switchRole(item.key)"
                    >
                        {{ switchingRole === item.key ? `${item.label}…` : item.label }}
                    </button>
                </nav>

                <span class="mx-1 hidden h-4 w-px bg-neutral-800 sm:inline-block" aria-hidden="true"></span>

                <nav class="flex items-center gap-1" aria-label="Tautan Cepat Evaluator">
                    <Link
                        :href="route('landing')"
                        class="inline-flex min-h-[30px] items-center rounded-md border border-neutral-700 bg-neutral-800/80 px-2.5 py-1 text-xs font-medium text-neutral-300 transition hover:border-neutral-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Landing
                    </Link>
                    <Link
                        v-if="currentRole === 'guest'"
                        :href="route('login')"
                        class="inline-flex min-h-[30px] items-center rounded-md border border-neutral-700 bg-neutral-800/80 px-2.5 py-1 text-xs font-medium text-neutral-300 transition hover:border-neutral-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    >
                        Login
                    </Link>
                </nav>
            </div>
        </div>
    </div>
</template>
