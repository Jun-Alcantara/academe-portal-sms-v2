import type { StepPart } from '@/components/ui';

/** The steps the server can send, in the order it sends them. */
export type StepKey = 'staff' | 'fees' | 'discounts' | 'payment' | 'admission' | 'sections';

/**
 * One step, worked out from the school's own records on every visit, so it
 * ticks and unticks itself. See app/Dashboard/GettingStarted.php.
 */
export interface GettingStartedStep {
    key: StepKey;
    title: string;
    description: string;
    url: string;
    done: boolean;
    /** Empty for a step done in one go. A step with parts is done when every part is. */
    parts: StepPart[];
}

/**
 * The School Admin's "Getting started" list, as the dashboard receives it.
 * Everyone else gets null in its place.
 */
export interface GettingStartedData {
    /** This person put the card away. Their own choice, kept on their account. */
    hidden: boolean;
    hideUrl: string;
    showUrl: string;
    doneCount: number;
    /** Five, or six for a school that skipped sections during setup. */
    total: number;
    steps: GettingStartedStep[];
}
