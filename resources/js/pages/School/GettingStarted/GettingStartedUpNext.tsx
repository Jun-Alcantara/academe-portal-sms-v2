import { ButtonLink, StepParts, UpNextPanel } from '@/components/ui';
import { ArrowIcon, StepIcon } from './stepIcons';
import { stepAction, stepPicture } from './steps';
import type { GettingStartedStep } from './types';

/**
 * The step to do now, with its picture, what it is, its parts if it has
 * them, and the card's one filled button. Keyed by step, so a missing
 * picture for one step does not carry over to the next.
 */
export function GettingStartedUpNext({ step }: { step: GettingStartedStep }) {
    const { label, url } = stepAction(step);

    return (
        <UpNextPanel
            key={step.key}
            illustration={stepPicture(step.key)}
            fallbackIcon={<StepIcon step={step.key} />}
            title={step.title}
            description={step.description}
            action={
                <ButtonLink href={url}>
                    {label}
                    <ArrowIcon />
                </ButtonLink>
            }
        >
            {step.parts.length > 0 && <StepParts parts={step.parts} />}
        </UpNextPanel>
    );
}
