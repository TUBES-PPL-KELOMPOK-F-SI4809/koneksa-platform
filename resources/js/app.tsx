import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { AppProviders } from '@/lib/providers';

const appName = import.meta.env.VITE_APP_NAME || 'KONEKSA';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : `${appName} — Kemitraan UMKM yang tercatat sampai hasilnya`),
    resolve: (name) =>
        resolvePageComponent(`./Pages/${name}.tsx`, import.meta.glob('./Pages/**/*.tsx')),
    setup({ el, App, props }) {
        createRoot(el).render(
            <AppProviders>
                <App {...props} />
            </AppProviders>,
        );
    },
    progress: { color: '#00a1ff' },
});
