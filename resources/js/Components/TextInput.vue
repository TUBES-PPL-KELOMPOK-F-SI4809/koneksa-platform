<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: [String, Number],
    default: '',
});

const input = ref(null);

onMounted(() => {
    if (input.value?.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <input
        ref="input"
        v-model="model"
        class="h-11 w-full rounded-lg border border-input bg-card px-3.5 text-sm text-ink transition-[color,box-shadow,border-color] outline-none placeholder:text-ink-subtle hover:border-ink-subtle/60 focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/15 disabled:cursor-not-allowed disabled:opacity-60"
    />
</template>
