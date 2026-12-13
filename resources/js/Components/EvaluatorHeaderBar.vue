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
    if (switchingRole.value) return;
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
        class="sticky top-0 z-50 border-b border-hairline bg-card/95 text-ink backdrop-blur-md"
        role="region"
        aria-label="Kontrol Mode Evaluator"
    >
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-2 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-lightprimary px-2.5 py-0.5 font-mono text-[11px] font-semibold text-brand-ink">
                    <span class="size-1.5 rounded-full bg-primary" aria-hidden="true" />
                    EVALUATOR
                </span>
                <span class="text-xs text-ink-muted">
                    Aktif: <strong class="font-semibold text-ink">{{ activeLabel }}</strong>
                </span>
                <span v-if="evaluatorError" role="alert" class="text-xs font-medium text-error-emphasis">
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
                        class="inline-flex h-7 items-center rounded-full px-3 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:opacity-60"
                        :class="
                            currentRole === item.key
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'text-ink-muted hover:bg-muted hover:text-ink'
                        "
                        @click="switchRole(item.key)"
                    >
                        {{ switchingRole === item.key ? `${item.label}…` : item.label }}
                    </button>
                </nav>

                <span class="mx-1 hidden h-4 w-px bg-hairline sm:inline-block" aria-hidden="true" />

                <nav class="flex items-center gap-1" aria-label="Tautan Cepat Evaluator">
                    <Link
                        :href="route('landing')"
                        class="inline-flex h-7 items-center rounded-full border border-hairline bg-canvas px-3 text-xs font-medium text-ink-muted transition hover:border-primary hover:text-brand-ink"
                    >
                        Landing
                    </Link>
                    <Link
                        v-if="currentRole === 'guest'"
                        :href="route('login')"
                        class="inline-flex h-7 items-center rounded-full border border-hairline bg-canvas px-3 text-xs font-medium text-ink-muted transition hover:border-primary hover:text-brand-ink"
                    >
                        Login
                    </Link>
                </nav>
            </div>
        </div>
    </div>
</template>
