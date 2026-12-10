<script setup>
import { computed } from 'vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    summary: {
        type: Object,
        required: true,
    },
    program: {
        type: Object,
        default: null,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const quota = computed(() => Math.max(0, Number(props.summary?.quota ?? props.program?.quota ?? 0)));
const acceptedOnly = computed(() => Math.max(0, Number(props.summary?.accepted_only ?? props.summary?.accepted_only_count ?? 0)));
const confirmed = computed(() => Math.max(0, Number(props.summary?.confirmed ?? props.summary?.confirmed_count ?? 0)));
const occupied = computed(() => {
    if (props.summary?.occupied_quota !== undefined && props.summary?.occupied_quota !== null) {
        return Math.max(0, Number(props.summary.occupied_quota));
    }
    return Math.max(0, Number(props.summary?.accepted ?? acceptedOnly.value + confirmed.value));
});
const registered = computed(() => Math.max(0, Number(props.summary?.registered ?? props.summary?.total ?? 0)));
const remaining = computed(() => Math.max(0, Number(props.summary?.remaining_quota ?? quota.value - occupied.value)));
const pending = computed(() => Math.max(0, Number(props.summary?.pending ?? 0)));
const rejected = computed(() => Math.max(0, Number(props.summary?.rejected ?? 0)));
const isFull = computed(() => quota.value > 0 && occupied.value >= quota.value);

const acceptedWidthPercent = computed(() =>
    quota.value > 0 ? Math.min(100, Math.round((acceptedOnly.value / quota.value) * 100)) : 0,
);
const confirmedWidthPercent = computed(() =>
    quota.value > 0 ? Math.min(100 - acceptedWidthPercent.value, Math.round((confirmed.value / quota.value) * 100)) : 0,
);
const occupancyPercent = computed(() =>
    quota.value > 0 ? Math.min(100, Math.round((occupied.value / quota.value) * 100)) : 0,
);
</script>

<template>
    <div
        :class="compact ? 'space-y-1.5' : 'rounded-xl border border-hairline bg-canvas p-4'"
        role="region"
        aria-label="Progress keterisian kuota peserta"
    >
        <div class="flex items-center justify-between gap-2 text-xs">
            <span class="font-semibold text-ink">
                {{ compact ? 'Kuota terisi' : 'Keterisian Kuota Kegiatan' }}
            </span>
            <div class="flex items-center gap-2">
                <StatusBadge v-if="isFull" tone="error" size="sm" :dot="false">Kuota penuh</StatusBadge>
                <span class="font-mono font-semibold text-ink tabular-nums">
                    {{ occupied }} / {{ quota }} ({{ occupancyPercent }}%)
                </span>
            </div>
        </div>

        <div
            class="flex w-full overflow-hidden rounded-full ring-1 ring-inset ring-hairline"
            :class="compact ? 'h-2 bg-muted' : 'h-3 bg-card'"
            role="progressbar"
            :aria-valuenow="occupied"
            aria-valuemin="0"
            :aria-valuemax="quota"
            :aria-label="`Kuota terisi ${occupied} dari ${quota}`"
        >
            <div
                v-if="acceptedWidthPercent > 0"
                class="h-full transition-all"
                :class="isFull ? 'bg-error' : 'bg-success'"
                :style="{ width: `${acceptedWidthPercent}%` }"
                :title="`Diterima (Seleksi): ${acceptedOnly}`"
            />
            <div
                v-if="confirmedWidthPercent > 0"
                class="h-full transition-all"
                :class="isFull ? 'bg-error/70' : 'bg-secondary'"
                :style="{ width: `${confirmedWidthPercent}%` }"
                :title="`Terkonfirmasi (VIP): ${confirmed}`"
            />
        </div>

        <p v-if="compact" class="text-xs text-ink-muted">
            Tersisa {{ remaining }} kursi · {{ registered }} terdaftar
            <span v-if="confirmed > 0"> · {{ confirmed }} VIP</span>
        </p>

        <div v-else class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-ink-muted">
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2.5 rounded-full bg-success" aria-hidden="true" />
                Diterima (Seleksi): <strong class="font-mono text-ink tabular-nums">{{ acceptedOnly }}</strong>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2.5 rounded-full bg-secondary" aria-hidden="true" />
                Terkonfirmasi (VIP): <strong class="font-mono text-ink tabular-nums">{{ confirmed }}</strong>
            </span>
            <span>Sisa kursi: <strong class="font-mono text-ink tabular-nums">{{ remaining }}</strong></span>
            <span>Menunggu: <strong class="font-mono text-ink tabular-nums">{{ pending }}</strong></span>
            <span>Ditolak: <strong class="font-mono text-ink tabular-nums">{{ rejected }}</strong></span>
        </div>
    </div>
</template>
