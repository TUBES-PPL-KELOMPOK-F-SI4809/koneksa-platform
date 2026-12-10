<script setup>
import { Head } from '@inertiajs/vue3';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import LandingNavbar from './Landing/Partials/LandingNavbar.vue';
import LandingHero from './Landing/Partials/LandingHero.vue';
import LandingEcosystemAndDirectory from './Landing/Partials/LandingEcosystemAndDirectory.vue';
import LandingFaqAndFooter from './Landing/Partials/LandingFaqAndFooter.vue';

defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
    stats: {
        type: Object,
        default: () => ({ businesses_count: 0, categories_count: 0 }),
    },
    featured_businesses: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div data-landing class="public-surface min-h-dvh bg-canvas text-ink antialiased">
        <Head title="KONEKSA — Kemitraan UMKM yang tercatat sampai hasilnya" />
        <EvaluatorHeaderBar />
        <LandingNavbar :can-login="canLogin" :can-register="canRegister" />
        <main>
            <LandingHero :stats="stats" :can-register="canRegister" />
            <LandingEcosystemAndDirectory
                :featured-businesses="featured_businesses"
                :can-register="canRegister"
                :can-login="canLogin"
            />
        </main>
        <LandingFaqAndFooter />
    </div>
</template>
