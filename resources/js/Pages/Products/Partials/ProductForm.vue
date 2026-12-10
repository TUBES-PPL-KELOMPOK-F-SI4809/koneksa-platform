<script setup>
import { computed, nextTick, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    product: { type: Object, default: null },
});

const emit = defineEmits(['saved', 'cancel', 'processing']);
const variantDefaults = () => ({
    id: null,
    variant_key: 'default',
    selling_price: '',
    sku: '',
    size: '',
    color: '',
    low_stock_threshold: 0,
});

const form = useForm({
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    unit: props.product?.unit ?? 'pcs',
    variants: props.product
        ? props.product.variants.map((variant) => ({
              ...variantDefaults(),
              ...Object.fromEntries(
                  ['id', 'variant_key', 'selling_price', 'sku', 'size', 'color', 'low_stock_threshold'].map((key) => [
                      key,
                      variant[key] ?? '',
                  ]),
              ),
          }))
        : [variantDefaults()],
});

const errorSummary = ref(null);
const errors = computed(() => Object.entries(form.errors));
const optionalFields = [
    { key: 'sku', label: 'SKU', max: 100 },
    { key: 'size', label: 'Ukuran', max: 50 },
    { key: 'color', label: 'Warna', max: 50 },
];
const idFor = (key) => `product-${key.replaceAll('.', '-')}`;

function focusError(key) {
    const target = document.getElementById(idFor(key));
    target?.closest('details')?.setAttribute('open', '');
    (target ?? errorSummary.value)?.focus();
}

function addVariant() {
    form.variants.push({ ...variantDefaults(), variant_key: '' });
    nextTick(() => document.getElementById(idFor(`variants.${form.variants.length - 1}.variant_key`))?.focus());
}

function submit() {
    const options = {
        preserveScroll: true,
        onStart: () => emit('processing', true),
        onFinish: () => emit('processing', false),
        onSuccess: () => {
            emit('processing', false);
            emit('saved');
        },
        onError: async () => {
            await nextTick();
            errorSummary.value?.focus();
        },
    };
    props.product
        ? form.put(route('umkm.products.update', props.product.id), options)
        : form.post(route('umkm.products.store'), options);
}
</script>

<template>
    <form class="flex flex-col gap-5" @submit.prevent="submit">
        <div>
            <h2 class="text-xl font-bold text-ink">{{ product ? 'Edit Produk' : 'Tambah Produk' }}</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Lengkapi nama, satuan, dan varian harga. Stok baru dimulai dari nol; catat barang masuk melalui Persediaan.
            </p>
        </div>

        <div
            v-if="errors.length"
            ref="errorSummary"
            tabindex="-1"
            role="alert"
            class="rounded-xl border border-error/30 bg-lighterror p-4 text-sm text-error-emphasis"
        >
            <p class="font-semibold">Periksa isian sebelum menyimpan</p>
            <ul class="mt-2 list-inside list-disc text-xs">
                <li v-for="[key, message] in errors" :key="key">
                    <button type="button" class="underline" @click="focusError(key)">{{ message }}</button>
                </li>
            </ul>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <InputLabel for="product-name" value="Nama produk (wajib)" />
                <TextInput id="product-name" v-model="form.name" autofocus required maxlength="150" class="mt-1.5" :disabled="form.processing" />
                <InputError :message="form.errors.name" class="mt-1" />
            </div>
            <div>
                <InputLabel for="product-unit" value="Satuan (wajib)" />
                <TextInput id="product-unit" v-model="form.unit" required maxlength="50" placeholder="Contoh: bungkus" class="mt-1.5" :disabled="form.processing" />
                <InputError :message="form.errors.unit" class="mt-1" />
            </div>
        </div>

        <div>
            <InputLabel for="product-description" value="Deskripsi produk" />
            <textarea
                id="product-description"
                v-model="form.description"
                rows="3"
                maxlength="10000"
                class="mt-1.5 w-full rounded-lg border border-input bg-card p-3 text-sm text-ink outline-none focus:border-primary"
                :disabled="form.processing"
            />
            <InputError :message="form.errors.description" class="mt-1" />
        </div>

        <fieldset class="flex flex-col gap-4 rounded-xl border border-hairline p-4">
            <legend class="px-2 text-sm font-semibold text-ink">Varian dan Harga</legend>
            <InputError :message="form.errors.variants" />

            <section
                v-for="(variant, index) in form.variants"
                :key="variant.id ?? `new-${index}`"
                class="flex flex-col gap-3 rounded-xl border border-hairline bg-canvas p-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-ink">Varian {{ index + 1 }}</h3>
                    <button
                        v-if="!variant.id && form.variants.length > 1"
                        type="button"
                        class="text-xs font-semibold text-error-emphasis hover:underline"
                        @click="form.variants.splice(index, 1); form.clearErrors()"
                    >
                        Hapus
                    </button>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <InputLabel :for="idFor(`variants.${index}.variant_key`)" value="Nama varian (wajib)" />
                        <TextInput
                            :id="idFor(`variants.${index}.variant_key`)"
                            v-model="variant.variant_key"
                            required
                            maxlength="100"
                            class="mt-1.5"
                            :readonly="!!variant.id"
                            :disabled="form.processing"
                        />
                        <InputError :message="form.errors[`variants.${index}.variant_key`]" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel :for="idFor(`variants.${index}.selling_price`)" value="Harga jual (IDR)" />
                        <TextInput
                            :id="idFor(`variants.${index}.selling_price`)"
                            v-model="variant.selling_price"
                            type="number"
                            min="0"
                            step="100"
                            required
                            class="mt-1.5"
                            :disabled="form.processing"
                        />
                        <InputError :message="form.errors[`variants.${index}.selling_price`]" class="mt-1" />
                    </div>
                </div>

                <details class="rounded-lg bg-card p-3">
                    <summary class="cursor-pointer text-xs font-semibold text-ink-muted">
                        Atribut tambahan (SKU, ukuran, warna, batas stok rendah)
                    </summary>
                    <div class="mt-3 grid gap-3 sm:grid-cols-4">
                        <div v-for="field in optionalFields" :key="field.key">
                            <InputLabel :for="idFor(`variants.${index}.${field.key}`)" :value="field.label" />
                            <TextInput
                                :id="idFor(`variants.${index}.${field.key}`)"
                                v-model="variant[field.key]"
                                :maxlength="field.max"
                                class="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel :for="idFor(`variants.${index}.low_stock_threshold`)" value="Batas stok rendah" />
                            <TextInput
                                :id="idFor(`variants.${index}.low_stock_threshold`)"
                                v-model="variant.low_stock_threshold"
                                type="number"
                                min="0"
                                class="mt-1"
                            />
                        </div>
                    </div>
                </details>
            </section>

            <SecondaryButton type="button" class="self-start" @click="addVariant">
                + Tambah Varian
            </SecondaryButton>
        </fieldset>

        <div class="flex justify-end gap-2 border-t border-hairline pt-4">
            <SecondaryButton @click="emit('cancel')">Batal</SecondaryButton>
            <PrimaryButton type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Produk' }}
            </PrimaryButton>
        </div>
    </form>
</template>
