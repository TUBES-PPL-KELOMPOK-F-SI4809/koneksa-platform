<script setup>
import { computed } from 'vue';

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

const quota = computed(() => Math.max(0, Number(props.summary.quota ?? props.program?.quota ?? 0)));
const acceptedOnly = computed(() => Math.max(0, Number(props.summary.accepted_only ?? props.summary.accepted_only_count ?? 0)));
const confirmed = computed(() => Math.max(0, Number(props.summary.confirmed ?? props.summary.confirmed_count ?? 0)));
const occupied = computed(() => {
    if (props.summary.occupied_quota !== undefined && props.summary.occupied_quota !== null) {
        return Math.max(0, Number(props.summary.occupied_quota));
    }

    return Math.max(0, Number(props.summary.accepted ?? acceptedOnly.value + confirmed.value));
});
const registered = computed(() => Math.max(0, Number(props.summary.registered ?? props.summary.total ?? 0)));
const remaining = computed(() => Math.max(0, Number(props.summary.remaining_quota ?? quota.value - occupied.value)));
const pending = computed(() => Math.max(0, Number(props.summary.pending ?? 0)));
const rejected = computed(() => Math.max(0, Number(props.summary.rejected ?? 0)));
const isFull = computed(() => quota.value > 0 && occupied.value >= quota.value);

const acceptedWidthPercent = computed(() => {
    if (quota.value <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((acceptedOnly.value / quota.value) * 100));
});

const confirmedWidthPercent = computed(() => {
    if (quota.value <= 0) {
        return 0;
    }

    return Math.min(100 - acceptedWidthPercent.value, Math.round((confirmed.value / quota.value) * 100));
});

const occupancyPercent = computed(() => {
    if (quota.value <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((occupied.value / quota.value) * 100));
});

function formatStartsAt(iso) {
    if (!iso) {
        return '-';
    }

    return `${new Date(iso).toLocaleString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })} WIB`;
}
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
            <span class="font-mono font-semibold text-ink tabular-nums">
                {{ occupied }} / {{ quota }} ({{ occupancyPercent }}%)
            </span>
        </div>

        <!-- Segmented Progress Bar: Diterima (Seleksi) + Terkonfirmasi (VIP) -->
        <div
            class="flex w-full overflow-hidden rounded-full ring-1 ring-inset ring-hairline"
            :class="compact ? 'h-2 bg-canvas' : 'h-3 bg-white'"
            role="progressbar"
            :aria-valuenow="occupied"
            aria-valuemin="0"
            :aria-valuemax="quota"
            :aria-label="`Kuota terisi ${occupied} dari ${quota}`"
        >
            <div
                v-if="acceptedWidthPercent > 0"
                class="h-full transition-all"
                :class="isFull ? 'bg-danger' : 'bg-success'"
                :style="{ width: `${acceptedWidthPercent}%` }"
                :title="`Diterima (Seleksi): ${acceptedOnly}`"
            ></div>
            <div
                v-if="confirmedWidthPercent > 0"
                class="h-full transition-all"
                :class="isFull ? 'bg-danger/75' : 'bg-secondary-500'"
                :style="{ width: `${confirmedWidthPercent}%` }"
                :title="`Terkonfirmasi (VIP): ${confirmed}`"
            ></div>
        </div>

        <p v-if="compact" class="text-xs text-ink-muted">
            Tersisa {{ remaining }} kursi · {{ registered }} terdaftar
            <span v-if="confirmed > 0"> · {{ confirmed }} VIP</span>
        </p>

        <template v-else>
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-ink-secondary">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-success" aria-hidden="true"></span>
                    Diterima: <strong class="font-mono text-ink tabular-nums">{{ acceptedOnly }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-secondary-500" aria-hidden="true"></span>
                    Terkonfirmasi VIP: <strong class="font-mono text-ink tabular-nums">{{ confirmed }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-hairline" aria-hidden="true"></span>
                    Sisa: <strong class="font-mono text-ink tabular-nums">{{ remaining }}</strong>
                </span>
            </div>

            <div class="mt-3 grid grid-cols-3 gap-2 border-t border-hairline/80 pt-3 text-center text-xs">
                <div class="rounded-lg bg-white px-2 py-1.5">
                    <p class="text-[11px] text-ink-muted">Terdaftar</p>
                    <p class="font-mono font-semibold text-ink tabular-nums">{{ registered }}</p>
                </div>
                <div class="rounded-lg bg-white px-2 py-1.5">
                    <p class="text-[11px] text-ink-muted">Menunggu</p>
                    <p class="font-mono font-semibold text-warning-dark tabular-nums">{{ pending }}</p>
                </div>
                <div class="rounded-lg bg-white px-2 py-1.5">
                    <p class="text-[11px] text-ink-muted">Ditolak</p>
                    <p class="font-mono font-semibold text-danger-dark tabular-nums">{{ rejected }}</p>
                </div>
            </div>

            <p v-if="program?.starts_at" class="mt-2.5 text-xs text-ink-muted">
                Pelaksanaan: {{ formatStartsAt(program.starts_at) }}
            </p>
        </template>
    </div>
</template>
