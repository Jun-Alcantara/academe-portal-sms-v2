import { useId, type Ref } from 'react';
import { ClimbAnnouncer } from './ClimbAnnouncer';
import { ClimbCaption } from './ClimbCaption';
import { GettingStartedDone } from './GettingStartedDone';
import { GettingStartedHeader } from './GettingStartedHeader';
import { GettingStartedList } from './GettingStartedList';
import { ClimbScene } from './scene/ClimbScene';
import { STEP_WORDS } from './steps';
import type { GettingStartedData, StepKey } from './types';

interface GettingStartedCardProps {
    data: GettingStartedData;
    /** The count this person saw last time. Lower than now, and the climb plays from there. */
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
 * On one side the climb: stairs up to the school, one per step, with a
 * student on the highest built, and a sentence saying how far is left. On
 * the other, the steps themselves, or, once all are done, the celebration.
 * The header keeps the count, as a stair meter for the eye and a progress
 * bar for screen readers.
 *
 * Built on the same surface as Card rather than with it, because the card is
 * a landmark of its own: a section named by its heading.
 *
 * Laid out by its own width, not the window's: side by side when there is
 * room, otherwise the picture becomes a banner above the list.
 */
export function GettingStartedCard({ data, previous, justDone, onHide, headingRef }: GettingStartedCardProps) {
    const headingId = useId();
    const done = data.doneCount;
    const from = Math.min(previous, done);
    const ready = done >= data.total;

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
                from={from}
                onHide={ready ? undefined : onHide}
            />

            <div className="grid gap-6 px-5 pb-5 @xl:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] @xl:items-start">
                <Picture done={done} total={data.total} from={from} />
                <div className="@container min-w-0">
                    {ready ? (
                        <GettingStartedDone steps={data.steps} animate={from < done} onHide={onHide} />
                    ) : (
                        <GettingStartedList steps={data.steps} justDone={justDone} />
                    )}
                </div>
            </div>

            <ClimbAnnouncer message={announcement(justDone, done, data.total)} />
        </section>
    );
}

/**
 * The climb and its caption: its own column on a wide card, a banner above
 * the list on a narrow one.
 *
 * The banner's height follows its width rather than being fixed. The scene
 * is cut from the top to fit, so a fixed height would cut more the wider
 * the card got, taking the school and the flag with it. At 4:3 only the
 * empty sky above the cupola is ever lost, at any width.
 */
function Picture({ done, total, from }: { done: number; total: number; from: number }) {
    return (
        <div>
            <div className="ring-card-line aspect-[4/3] overflow-hidden rounded-[14px] ring-1 @xl:aspect-[6/5]">
                <ClimbScene done={done} total={total} previous={from} />
            </div>
            <ClimbCaption done={done} total={total} />
        </div>
    );
}

/** "Payment settings saved. 3 of 5 done.", or nothing when nothing rose. */
function announcement(justDone: StepKey[], done: number, total: number): string {
    if (justDone.length === 0) {
        return '';
    }

    const finished = justDone.map((key) => `${STEP_WORDS[key].done}.`).join(' ');
    const ready = done >= total ? ' Your school is ready to open.' : '';

    return `${finished} ${done} of ${total} done.${ready}`;
}
