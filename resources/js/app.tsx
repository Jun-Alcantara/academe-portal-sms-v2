import '../css/app.css';
import 'preline';

import { createInertiaApp, router } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'SMS v2';

const pages = import.meta.glob('./pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: async (name) => {
        const page = pages[`./pages/${name}.tsx`];

        if (!page) {
            throw new Error(`Inertia page not found: ./pages/${name}.tsx`);
        }

        const module = (await page()) as { default: ResolvedComponent };

        return module.default;
    },
    setup({ el, App, props }) {
        if (!el) {
            throw new Error('Inertia root element is missing from the page.');
        }

        createRoot(el).render(<App {...props} />);
    },
    progress: {
        // Ocean's primary — cyan 600. The bar is drawn outside React, so it
        // cannot read the scheme's own token and has to be told the colour.
        color: '#0891b2',
    },
});

// Preline's dropdowns, modals and the rest are plain JavaScript, not React.
// Inertia swaps pages without a full reload, so Preline never sees the new
// markup and those components silently stop working after the first visit.
// Re-initialising on every navigation is what keeps them alive. The timeout
// gives React a tick to paint the new page before Preline scans the DOM.
router.on('navigate', () => {
    setTimeout(() => window.HSStaticMethods.autoInit(), 100);
});
