import { useId, type Ref } from 'react';
import type { StepBarState } from '@/components/ui';
import { ClimbAnnouncer } from './ClimbAnnouncer';
import { GettingStartedDone } from './GettingStartedDone';
import { GettingStartedHeader } from './GettingStartedHeader';
import { GettingStartedList } from './GettingStartedList';
import { GettingStartedUpNext } from './GettingStartedUpNext';
import { nextStep, STEP_WORDS } from './steps';
import type { GettingStartedData, GettingStartedStep, StepKey } from './types';

interface GettingStartedCardProps {
    data: GettingStartedData;
    /** The count this person saw last time. Lower than now, and the count rolls up from there. */
    previous: number;
    /** The steps finished since then. */
    justDone: StepKey[];
    onHide: () => void;
    /** The heading, so focus can be put on it when the card is brought back. */
    headingRef?: Ref<HTMLHeadingElement>;
}

/**
 * The "Getting started" card at the top of a School Admin's dashboard.
 *
 * The header keeps the count and a bar with one piece per step. Below it,
 * the step to do now gets a panel of its own, with a picture and the card's
 * one filled button, beside the numbered list of every step.
 *
 * Once every step is done the card gives way to the opening-day banner.
 *
 * Built on the same surface as Card rather than with it, because the card is
 * a landmark of its own: a section named by its heading. Laid out by its own
 * width, not the window's: side by side when there is room, otherwise the
 * panel sits above the list.
 */
export function GettingStartedCard({ data, previous, justDone, onHide, headingRef }: GettingStartedCardProps) {
    const headingId = useId();
    const done = data.doneCount;
    const next = nextStep(data.steps);
    const message = announcement(justDone, done, data.total);

    if (!next) {
        return (
            <>
                <GettingStartedDone steps={data.steps} onHide={onHide} />
                <ClimbAnnouncer message={message} />
            </>
        );
    }

    return (
        <section
            aria-labelledby={headingId}
            className="bg-card ring-card-line @container overflow-hidden rounded-2xl shadow-xs ring-1"
        >
            <GettingStartedHeader
                headingId={headingId}
                headingRef={headingRef}
                done={done}
                total={data.total}
                from={Math.min(previous, done)}
                bar={barOf(data.steps, next)}
                onHide={onHide}
            />

            <div className="grid gap-6 px-5 pb-5 @xl:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] @xl:items-start">
                <GettingStartedUpNext step={next} />
                <div className="@container min-w-0">
                    <GettingStartedList steps={data.steps} justDone={justDone} />
                </div>
            </div>

            <ClimbAnnouncer message={message} />
        </section>
    );
}

function barOf(steps: GettingStartedStep[], next: GettingStartedStep): StepBarState[] {
    return steps.map((step) => {
        if (step.done) {
            return 'done';
        }

        return step.key === next.key ? 'now' : 'later';
    });
}

/** "Payment settings saved. 3 of 5 done.", or nothing when nothing changed. */
function announcement(justDone: StepKey[], done: number, total: number): string {
    if (justDone.length === 0) {
        return '';
    }

    const finished = justDone.map((key) => `${STEP_WORDS[key].done}.`).join(' ');
    const ready = done >= total ? ' Your school is ready to open.' : '';

    return `${finished} ${done} of ${total} done.${ready}`;
}
