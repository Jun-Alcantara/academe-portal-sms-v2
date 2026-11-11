import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { SpotIllustration, WizardProgress, WizardStepList, type WizardStep } from '@/components/ui';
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
 * The frame every step of setup is drawn inside. On a wide screen, every step
 * runs down the left, each with its picture and what it asks for, so the whole
 * job reads at a glance; this step's form fills the right. On a narrow one,
 * a strip of steps across the top and this step's heading come first instead.
 *
 * The surrounding chrome is the same one every other school screen uses, so
 * finishing setup does not feel like being moved to a different system.
 */
export function SetupShell({
    step,
    steps,
    logoutUrl,
    aside,
    children,
}: WizardProps & {
    /** The step's own picture of what is being filled in, such as a sample ID, drawn beside the form. */
    aside?: ReactNode;
    children: ReactNode;
}) {
    const school = usePage().props.school;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title={`${step.label} · setting up ${school?.name ?? 'your school'}`} />

            {/* On a wide screen the step list down the left says the same. */}
            <div className="lg:hidden">
                <WizardProgress steps={steps} />
            </div>

            <div className="mx-auto mt-8 grid max-w-6xl items-start gap-8 lg:mt-2 lg:grid-cols-[18rem_1fr]">
                <div className="hidden lg:block">
                    <WizardStepList steps={steps} title="School setup" />
                </div>
                <div className="min-w-0">
                    {/* The step list already names and describes this step on a wide screen. */}
                    <div className="lg:sr-only">
                        <StepIntro step={step} />
                    </div>
                    <div className={`mt-6 grid items-start gap-6 lg:mt-0 ${aside ? 'xl:grid-cols-[1fr_17rem]' : ''}`}>
                        <div className="min-w-0">{children}</div>
                        {aside}
                    </div>
                </div>
            </div>
        </SchoolShell>
    );
}

/**
 * The top of the right-hand column: the step's name, what it asks for, and how
 * long it takes. Its picture only shows on a narrow screen, where the step
 * list, which carries every picture, is not shown.
 */
function StepIntro({ step }: { step: WizardProps['step'] }) {
    return (
        <div className="flex items-center gap-4">
            <span className="lg:hidden">
                <SpotIllustration src={step.illustration} size="sm" />
            </span>
            <div className="min-w-0">
                <h1 className="text-foreground text-xl font-semibold">{step.label}</h1>
                <p className="text-muted-foreground mt-1 text-sm">{step.description}</p>
                <StepMinutes minutes={step.minutes} />
            </div>
        </div>
    );
}

function StepMinutes({ minutes }: { minutes: number }) {
    return (
        <p className="text-muted-foreground-1 mt-1 text-xs">
            About {minutes} {minutes === 1 ? 'minute' : 'minutes'}
        </p>
    );
}
