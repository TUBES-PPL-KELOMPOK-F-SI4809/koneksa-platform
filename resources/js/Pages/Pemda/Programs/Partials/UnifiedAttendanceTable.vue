<script setup>
import { computed, ref } from 'vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    roster: {
        type: Array,
        default: () => [],
    },
    quota: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(['inspect-all']);

const query = ref('');
const entryFilter = ref('all');
const participantFilter = ref('all');

const filteredRoster = computed(() => {
    const q = query.value.trim().toLowerCase();

    return props.roster.filter((item) => {
        if (entryFilter.value !== 'all' && item.entry_type !== entryFilter.value) return false;
        if (participantFilter.value !== 'all' && item.participant_type !== participantFilter.value) return false;
        if (q !== '') {
            const haystack = [
                item.organization_name,
                item.contact_name,
                item.contact_email,
                item.sector_or_industry,
                item.location_or_website,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return haystack.includes(q);
        }
        return true;
    });
});

const acceptedCount = computed(() => props.roster.filter((item) => item.status === 'accepted').length);
const confirmedCount = computed(() => props.roster.filter((item) => item.status === 'confirmed').length);

function formatWibShort(iso) {
    if (!iso) return '-';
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
    <div class="divide-y divide-hairline">
        <div class="flex flex-col gap-4 p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ink">Daftar Hadir Gabungan Peserta</h2>
                    <p class="mt-1 text-xs text-ink-muted">
                        Menyatukan peserta yang <strong class="text-ink">Diterima</strong> dari pendaftaran umum dan peserta yang <strong class="text-ink">Terkonfirmasi Hadir</strong> melalui undangan VIP.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <StatusBadge tone="success" size="md">{{ acceptedCount }} Diterima (Umum)</StatusBadge>
                    <StatusBadge tone="secondary" size="md">{{ confirmedCount }} Terkonfirmasi (VIP)</StatusBadge>
                    <StatusBadge tone="primary" size="md">Total Siap Hadir: {{ roster.length }} / {{ quota }}</StatusBadge>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <label class="min-w-0 flex-1 sm:max-w-xs">
                    <span class="sr-only">Cari peserta pada daftar hadir gabungan</span>
                    <input
                        v-model="query"
                        type="search"
                        placeholder="Cari nama usaha, mitra, PIC, atau lokasi…"
                        class="h-10 w-full rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                    />
                </label>

                <label>
                    <span class="sr-only">Filter jalur peserta hadir</span>
                    <select
                        v-model="entryFilter"
                        class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                        <option value="all">Semua jalur hadir</option>
                        <option value="application">Pendaftaran Umum</option>
                        <option value="vip_invitation">Undangan VIP</option>
                    </select>
                </label>

                <label>
                    <span class="sr-only">Filter jenis peserta hadir</span>
                    <select
                        v-model="participantFilter"
                        class="h-10 rounded-full border border-hairline bg-canvas px-4 text-xs text-ink focus:border-primary focus:ring-primary"
                    >
                        <option value="all">Semua jenis peserta</option>
                        <option value="umkm">UMKM</option>
                        <option value="mitra">Mitra Industri</option>
                    </select>
                </label>
            </div>
        </div>

        <div v-if="!filteredRoster.length" class="p-10 text-center">
            <h3 class="text-base font-semibold text-ink">
                {{ roster.length ? 'Tidak ada peserta hadir yang cocok dengan filter' : 'Belum ada peserta yang siap hadir' }}
            </h3>
            <p class="mx-auto mt-2 max-w-md text-xs text-ink-muted">
                {{
                    roster.length
                        ? 'Ubah kata kunci pencarian atau pilih filter jalur masuk lainnya.'
                        : 'Peserta berstatus Diterima maupun undangan VIP yang Terkonfirmasi Hadir akan otomatis tercatat di daftar hadir ini.'
                }}
            </p>
            <SecondaryButton v-if="!roster.length" type="button" class="mt-5" @click="emit('inspect-all')">
                Buka Tab Seleksi Pendaftar
            </SecondaryButton>
        </div>

        <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-hairline text-left text-sm">
                <thead class="bg-canvas text-xs font-semibold uppercase tracking-wide text-ink-muted">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">#</th>
                        <th scope="col" class="px-5 py-3.5">Peserta / Usaha</th>
                        <th scope="col" class="px-5 py-3.5">Jenis</th>
                        <th scope="col" class="px-5 py-3.5">Jalur Masuk</th>
                        <th scope="col" class="px-5 py-3.5">Penanggung Jawab &amp; Kontak</th>
                        <th scope="col" class="px-5 py-3.5">Status Kehadiran</th>
                        <th scope="col" class="px-5 py-3.5">Ditetapkan / Konfirmasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline bg-card">
                    <tr v-for="(item, index) in filteredRoster" :key="item.id" class="transition hover:bg-muted/40">
                        <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-ink-muted tabular-nums">
                            {{ index + 1 }}
                        </td>
                        <td class="px-5 py-4">
                            <p class="line-clamp-2 break-words font-semibold text-ink">{{ item.organization_name }}</p>
                            <p class="text-xs text-ink-muted">
                                {{ item.sector_or_industry }}
                                <span v-if="item.location_or_website"> · {{ item.location_or_website }}</span>
                            </p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <StatusBadge :tone="item.participant_type === 'umkm' ? 'primary' : 'secondary'">
                                {{ item.participant_type_label }}
                            </StatusBadge>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <StatusBadge :tone="item.entry_type === 'vip_invitation' ? 'info' : 'neutral'">
                                {{ item.entry_type_label }}
                            </StatusBadge>
                        </td>
                        <td class="px-5 py-4 text-xs text-ink-muted">
                            <p class="font-medium text-ink">{{ item.contact_name || '-' }}</p>
                            <p>{{ item.contact_email || '-' }}</p>
                            <p v-if="item.contact_phone">{{ item.contact_phone }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <StatusBadge :tone="item.status === 'confirmed' ? 'secondary' : 'success'" dot size="md">
                                {{ item.attendance_label }}
                            </StatusBadge>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-xs text-ink-muted">
                            {{ formatWibShort(item.reviewed_at || item.created_at) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
