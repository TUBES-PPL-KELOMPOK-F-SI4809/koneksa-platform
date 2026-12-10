<script setup>
defineProps({
    message: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div v-show="message">
        <p role="alert" class="text-xs font-medium text-error-emphasis">
            {{ message }}
        </p>
    </div>
</template>
