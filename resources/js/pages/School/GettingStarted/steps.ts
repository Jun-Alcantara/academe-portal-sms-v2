import type { GettingStartedStep, StepKey } from './types';

/**
 * The words the card uses for each step where the server leaves them to it:
 * the button that leads to the step, the line it shrinks to once done, and
 * the short name on its badge when everything is done. Titles, descriptions
 * and part names come from the server.
 */
export const STEP_WORDS: Record<StepKey, { action: string; done: string; badge: string }> = {
    staff: { action: 'Invite staff', done: 'Staff invited', badge: 'Staff' },
    fees: { action: 'Set up fees', done: 'Fees set up', badge: 'Fees' },
    discounts: { action: 'Add discount types', done: 'Discount types set up', badge: 'Discount types' },
    payment: { action: 'Choose payment', done: 'Payment settings saved', badge: 'Payment settings' },
    admission: { action: 'Get admission ready', done: 'Admission is open', badge: 'Admission' },
    sections: { action: 'Add sections', done: 'Sections and advisers set', badge: 'Sections and advisers' },
};

/**
 * The file each step's picture is in. Most are vector; staff and fees only
 * came as raster pictures, with their white backdrop taken out.
 */
const STEP_PICTURES: Record<StepKey, string> = {
    staff: 'staff.webp',
    fees: 'fees.webp',
    discounts: 'discounts.svg',
    payment: 'payment.svg',
    admission: 'admission.svg',
    sections: 'sections.svg',
};

/** The step's picture, shown in the Up next panel while it is the one to do. */
export function stepPicture(key: StepKey): string {
    return `/images/getting-started/${STEP_PICTURES[key]}`;
}

/** What the button says on a step that is partly done. */
export const CONTINUE = 'Continue';

const NUMBERS = ['no', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];

/** "five", for counts a sentence reads better spelt out. Larger numbers stay as digits. */
export function inWords(count: number): string {
    return NUMBERS[count] ?? String(count);
}

/** "Five", for the start of a sentence. */
export function inWordsCapitalised(count: number): string {
    const words = inWords(count);

    return words.charAt(0).toUpperCase() + words.slice(1);
}

/**
 * The step to do now: the first one not done, in the order the server sends
 * them. No step waits on another, so the first undone one is always open.
 */
export function nextStep(steps: GettingStartedStep[]): GettingStartedStep | undefined {
    return steps.find((step) => !step.done);
}

/**
 * Where a step's button should lead, and what it says. Partly done, it
 * continues at the first part still to do rather than starting over.
 */
export function stepAction(step: GettingStartedStep): { label: string; url: string } {
    const started = step.parts.some((part) => part.done);

    if (!started) {
        return { label: STEP_WORDS[step.key].action, url: step.url };
    }

    return { label: CONTINUE, url: step.parts.find((part) => !part.done)?.url ?? step.url };
}
