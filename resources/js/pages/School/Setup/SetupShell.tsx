import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { SpotIllustration, WizardProgress, type WizardStep } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';

export interface WizardProps {
    step: {
        value: string;
        label: string;
        description: string;
        /** Roughly how long the step takes. */
        minutes: number;
        /** The step's picture, as a public path. */
        illustration: string;
        number: number;
        total: number;
    };
    steps: WizardStep[];
    logoutUrl: string;
}

/**
 * The frame every step of setup is drawn inside: how far along the admin is,
 * what this step is asking for, roughly how long it takes, and a picture so
 * each step feels like a place of its own.
 *
 * The surrounding chrome is the same one every other school screen uses, so
 * finishing setup does not feel like being moved to a different system.
 */
export function SetupShell({
    step,
    steps,
    logoutUrl,
    children,
}: WizardProps & { children: ReactNode }) {
    const school = usePage().props.school;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title={`${step.label} · setting up ${school?.name ?? 'your school'}`} />

            {/* The progress bar spans the whole page while the step itself
                stays in a readable column. It is the one thing on the screen
                that is about the whole job rather than this part of it, so it
                should not be boxed in with the form. */}
            <WizardProgress steps={steps} />

            <div className="mx-auto mt-8 max-w-3xl">
                <div className="flex items-center gap-4">
                    <SpotIllustration src={step.illustration} />
                    <div className="min-w-0">
                        <h1 className="text-foreground text-xl font-semibold">{step.label}</h1>
                        <p className="text-muted-foreground mt-1 text-sm">{step.description}</p>
                        <p className="text-muted-foreground-1 mt-1 text-xs">
                            About {step.minutes} {step.minutes === 1 ? 'minute' : 'minutes'}
                        </p>
                    </div>
                </div>

                <div className="mt-6">{children}</div>
            </div>
        </SchoolShell>
    );
}
