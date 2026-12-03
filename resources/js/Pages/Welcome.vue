<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import LandingNavbar from '@/Pages/Landing/Partials/LandingNavbar.vue';
import LandingHero from '@/Pages/Landing/Partials/LandingHero.vue';
import LandingBenefitsAndFeatures from '@/Pages/Landing/Partials/LandingBenefitsAndFeatures.vue';
import LandingEcosystemAndDirectory from '@/Pages/Landing/Partials/LandingEcosystemAndDirectory.vue';
import LandingFaqAndFooter from '@/Pages/Landing/Partials/LandingFaqAndFooter.vue';

gsap.registerPlugin(ScrollTrigger);

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    stats: {
        type: Object,
        default: () => ({
            businesses_count: 0,
            categories_count: 0,
        }),
    },
    featured_businesses: {
        type: Array,
        default: () => [],
    },
});

const landingRoot = ref(null);
const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const userName = computed(() => page.props.auth?.user?.name ?? '');

let gsapMatchMedia = null;

function initLandingAnimations() {
    if (!landingRoot.value) {
        return;
    }

    gsapMatchMedia = gsap.matchMedia();

    gsapMatchMedia.add('(prefers-reduced-motion: no-preference)', () => {
        // 1. Hero above-the-fold staggered entrance
        const heroTimeline = gsap.timeline({ defaults: { ease: 'power3.out' } });
        heroTimeline
            .from('[data-gsap="hero-badge"]', { opacity: 0, y: 16, duration: 0.45, clearProps: 'transform,opacity' })
            .from('[data-gsap="hero-title"]', { opacity: 0, y: 24, duration: 0.55, clearProps: 'transform,opacity' }, '-=0.28')
            .from('[data-gsap="hero-subtitle"]', { opacity: 0, y: 18, duration: 0.45, clearProps: 'transform,opacity' }, '-=0.35')
            .from('[data-gsap="hero-ctas"]', { opacity: 0, y: 16, duration: 0.45, clearProps: 'transform,opacity' }, '-=0.32')
            .from('[data-gsap="hero-mockup"]', { opacity: 0, y: 32, duration: 0.65, clearProps: 'transform,opacity' }, '-=0.30')
            .from('[data-gsap="hero-callout"]', { opacity: 0, scale: 0.92, duration: 0.4, stagger: 0.1, clearProps: 'transform,opacity' }, '-=0.35')
            .from(
                '[data-gsap="hero-bar"]',
                { scaleY: 0, transformOrigin: 'bottom center', duration: 0.5, stagger: 0.05, ease: 'back.out(1.2)', clearProps: 'transform' },
                '-=0.35',
            );

        // Ambient float on workspace preview corner pills
        gsap.to('[data-gsap="hero-float-left"]', {
            y: -6,
            duration: 2.6,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut',
        });
        gsap.to('[data-gsap="hero-float-right"]', {
            y: 6,
            duration: 3.0,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut',
        });

        // 2. Section header scroll reveals
        gsap.utils.toArray('[data-gsap="section-header"]').forEach((headerEl) => {
            gsap.from(headerEl, {
                opacity: 0,
                y: 24,
                duration: 0.55,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: headerEl,
                    start: 'top 90%',
                    once: true,
                },
            });
        });

        // 3. Staggered card grids (Benefits, Bento row, Directory, FAQ)
        gsap.utils.toArray('[data-gsap="stagger-group"]').forEach((groupEl) => {
            const cards = groupEl.querySelectorAll('[data-gsap="stagger-card"]');
            if (!cards.length) {
                return;
            }

            gsap.from(cards, {
                opacity: 0,
                y: 26,
                duration: 0.55,
                stagger: 0.09,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: groupEl,
                    start: 'top 88%',
                    once: true,
                },
            });
        });

        // 4. Full-width feature/overview/CTA block reveals
        gsap.utils.toArray('[data-gsap="reveal-block"]').forEach((blockEl) => {
            gsap.from(blockEl, {
                opacity: 0,
                y: 28,
                duration: 0.6,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: blockEl,
                    start: 'top 88%',
                    once: true,
                },
            });
        });

        // 5. Hub-and-Spoke ecosystem entrance
        const hubEl = landingRoot.value.querySelector('[data-gsap="hub-diagram"]');
        if (hubEl) {
            const hubTimeline = gsap.timeline({
                scrollTrigger: {
                    trigger: hubEl,
                    start: 'top 88%',
                    once: true,
                },
            });
            hubTimeline
                .from('[data-gsap="hub-center"]', {
                    opacity: 0,
                    scale: 0.82,
                    duration: 0.5,
                    ease: 'back.out(1.6)',
                    clearProps: 'transform,opacity',
                })
                .from(
                    '[data-gsap="hub-tile"]',
                    {
                        opacity: 0,
                        scale: 0.86,
                        y: 12,
                        duration: 0.4,
                        stagger: 0.035,
                        ease: 'back.out(1.3)',
                        clearProps: 'transform,opacity',
                    },
                    '-=0.3',
                );
        }

        // 6. Animated Overview KPI Counter
        const counterEl = landingRoot.value.querySelector('[data-gsap="kpi-counter"]');
        if (counterEl) {
            const targetVal = Number.parseInt(counterEl.getAttribute('data-target') || '0', 10);
            if (targetVal > 0) {
                const counterState = { val: 0 };
                gsap.to(counterState, {
                    val: targetVal,
                    duration: 1.1,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: counterEl,
                        start: 'top 92%',
                        once: true,
                    },
                    onUpdate: () => {
                        counterEl.textContent = `${Math.round(counterState.val)}+`;
                    },
                });
            }
        }

        // 7. Oversized Footer Wordmark reveal scrub
        const wordmarkEl = landingRoot.value.querySelector('[data-gsap="footer-wordmark"]');
        if (wordmarkEl) {
            gsap.from(wordmarkEl, {
                yPercent: 28,
                opacity: 0.4,
                ease: 'none',
                scrollTrigger: {
                    trigger: wordmarkEl,
                    start: 'top bottom',
                    end: 'bottom bottom',
                    scrub: 0.6,
                },
            });
        }
    }, landingRoot.value);
}

onMounted(() => {
    initLandingAnimations();
});

onUnmounted(() => {
    gsapMatchMedia?.revert();
});

function getDirectoryUrl() {
    if (typeof route === 'function' && route().has('businesses.index')) {
        return route('businesses.index');
    }
    return '/businesses';
}

function getProgramsUrl() {
    if (typeof route === 'function' && route().has('programs.index')) {
        return route('programs.index');
    }
    return '/programs';
}

function getBusinessDetailUrl(businessId) {
    if (typeof route === 'function' && route().has('businesses.show')) {
        return route('businesses.show', businessId);
    }
    if (typeof route === 'function' && route().has('public.businesses.show')) {
        return route('public.businesses.show', businessId);
    }
    return `/businesses/${businessId}`;
}

const directoryUrl = computed(() => getDirectoryUrl());
const programsUrl = computed(() => getProgramsUrl());
</script>

<template>
    <div ref="landingRoot" class="landing-root min-h-screen bg-white text-ink antialiased [overflow-x:clip]">
        <Head title="KONEKSA — Platform Kolaborasi Terpadu UMKM Kota Bandung" />
        <EvaluatorHeaderBar />

        <LandingNavbar
            :can-login="canLogin"
            :can-register="canRegister"
            :directory-url="directoryUrl"
            :programs-url="programsUrl"
            :is-authenticated="isAuthenticated"
            :user-name="userName"
        />

        <main>
            <LandingHero
                :can-login="canLogin"
                :can-register="canRegister"
                :is-authenticated="isAuthenticated"
                :stats="stats"
                :directory-url="directoryUrl"
                :programs-url="programsUrl"
            />

            <LandingBenefitsAndFeatures
                :can-register="canRegister"
                :directory-url="directoryUrl"
                :programs-url="programsUrl"
            />

            <LandingEcosystemAndDirectory
                :stats="stats"
                :featured-businesses="featured_businesses"
                :directory-url="directoryUrl"
                :get-business-detail-url="getBusinessDetailUrl"
            />
        </main>

        <LandingFaqAndFooter
            :can-login="canLogin"
            :can-register="canRegister"
            :is-authenticated="isAuthenticated"
            :directory-url="directoryUrl"
            :programs-url="programsUrl"
        />
    </div>
</template>
