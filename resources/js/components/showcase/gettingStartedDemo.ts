import type { GettingStartedData, GettingStartedStep, StepKey } from '@/pages/School/GettingStarted/types';

/** Every link in the demos stays on the showcase. */
export const DEMO_HREF = '#getting-started';

/* The words as the server writes them, in app/Dashboard/GettingStarted.php,
   so the demos read exactly like the real dashboard. */
const COPY: Record<StepKey, { title: string; description: string; parts: string[] }> = {
    staff: {
        title: 'Invite your staff',
        description:
            'Check the roles first: Registrar, Cashier and Teacher are ready to use, and you can add your own. Then invite each person and give them their roles.',
        parts: ['Roles checked', 'Staff invited'],
    },
    fees: {
        title: 'Set up your fees',
        description: 'What you charge, how parents can pay, and the price list for each grade level.',
        parts: ['Fee items', 'Payment plans and their due dates', 'Schedule of fees for every grade level'],
    },
    discounts: {
        title: 'Set up discount types',
        description: 'The discounts your school gives, such as sibling or scholarship discounts.',
        parts: [],
    },
    payment: {
        title: 'Choose how you take payment',
        description: 'Pick the Academe Portal payment page, or write your own payment instructions.',
        parts: [],
    },
    admission: {
        title: 'Get admission ready',
        description: 'Check the admission form, write your privacy text, then open admission.',
        parts: ['Admission form saved', 'Privacy text written', 'Admission open for a school year'],
    },
    sections: {
        title: 'Add sections and pick advisers',
        description: 'You skipped sections during setup. Add them for this school year and give each one an adviser.',
        parts: ['Sections added', 'Every section has an adviser'],
    },
};

/** One step: done or not as a whole, or one tick per part for a step in parts. */
export function demoStep(key: StepKey, ticks: boolean | boolean[]): GettingStartedStep {
    const copy = COPY[key];
    const parts = copy.parts.map((label, index) => ({
        label,
        done: Array.isArray(ticks) ? (ticks[index] ?? false) : ticks,
        url: DEMO_HREF,
    }));
    const done = parts.length > 0 ? parts.every((part) => part.done) : ticks === true;

    return { key, title: copy.title, description: copy.description, url: DEMO_HREF, done, parts };
}

function demo(steps: GettingStartedStep[]): GettingStartedData {
    return {
        hidden: false,
        hideUrl: DEMO_HREF,
        showUrl: DEMO_HREF,
        doneCount: steps.filter((step) => step.done).length,
        total: steps.length,
        steps,
    };
}

/** Holy Child Learning Center, the day its setup finished: five steps, none done. */
export const DEMO_FRESH = demo([
    demoStep('staff', false),
    demoStep('fees', false),
    demoStep('discounts', false),
    demoStep('payment', false),
    demoStep('admission', false),
]);

/**
 * San Isidro Elementary School skipped sections during setup, so it has six
 * steps. Discounts and payment are done, out of order, and fees is started.
 */
export const DEMO_PARTWAY = demo([
    demoStep('staff', false),
    demoStep('fees', [true, false, false]),
    demoStep('discounts', true),
    demoStep('payment', true),
    demoStep('admission', [false, true, false]),
    demoStep('sections', false),
]);

/** Colegio de Santa Rosa, with all five steps done. */
export const DEMO_READY = demo([
    demoStep('staff', true),
    demoStep('fees', true),
    demoStep('discounts', true),
    demoStep('payment', true),
    demoStep('admission', true),
]);
