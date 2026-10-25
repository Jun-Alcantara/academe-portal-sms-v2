import { router } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode, type Ref, type RefObject } from 'react';
import { GettingStartedCard } from './GettingStartedCard';
import { GettingStartedPill } from './GettingStartedPill';
import type { GettingStartedData } from './types';
import { useClimbProgress } from './useClimbProgress';

type View = 'card' | 'pill' | 'nothing';

interface GettingStartedProps {
    data: GettingStartedData;
    /** Names this school and this person, for remembering what they last saw. */
    storageKey: string;
    /** The page's welcome heading. The pill sits beside it while the card is hidden. */
    heading: ReactNode;
    /** That heading, able to take focus, for when hiding leaves nothing in the card's place. */
    headingRef: RefObject<HTMLHeadingElement | null>;
}

/**
 * Decides what a School Admin sees of "Getting started": the card under the
 * welcome; a small pill beside the welcome once they have hidden it; or,
 * hidden with everything done, nothing at all.
 *
 * Hiding is kept on their account, so it is the server's to change. Once
 * the page has changed, focus follows: to the pill that can bring the card
 * back, to the card's heading when it is back, or, when the card is put
 * away with everything done and nothing takes its place, to the welcome.
 * A keyboard user is never left on a button that has just disappeared.
 */
export function GettingStarted({ data, storageKey, heading, headingRef }: GettingStartedProps) {
    const pill = useRef<HTMLButtonElement>(null);
    const cardHeading = useRef<HTMLHeadingElement>(null);
    // The view that Hide or Show was pressed in. Focus moves once the view is another.
    const [leaving, setLeaving] = useState<View | null>(null);
    const view = viewOf(data);

    useEffect(() => {
        if (leaving === null || leaving === view) {
            return;
        }

        const landings: Record<View, RefObject<HTMLElement | null>> = {
            card: cardHeading,
            pill,
            nothing: headingRef,
        };

        landings[view].current?.focus();
        setLeaving(null);
    }, [leaving, view, headingRef]);

    const switchTo = (url: string) => {
        setLeaving(view);
        router.post(url, {}, { preserveScroll: true, preserveState: true });
    };

    return (
        <>
            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                {heading}
                {view === 'pill' && (
                    <GettingStartedPill
                        ref={pill}
                        doneCount={data.doneCount}
                        total={data.total}
                        onShow={() => switchTo(data.showUrl)}
                    />
                )}
            </div>

            {view === 'card' && (
                <div className="mt-6">
                    <TrackedCard
                        data={data}
                        storageKey={storageKey}
                        headingRef={cardHeading}
                        onHide={() => switchTo(data.hideUrl)}
                    />
                </div>
            )}
        </>
    );
}

function viewOf(data: GettingStartedData): View {
    if (!data.hidden) {
        return 'card';
    }

    return data.doneCount < data.total ? 'pill' : 'nothing';
}

/**
 * The card, with what this person saw last time worked out as it appears.
 * Its own component so that reading and saving that happens only while the
 * card is on screen: progress made while it was hidden still plays when it
 * is brought back.
 */
function TrackedCard({
    data,
    storageKey,
    headingRef,
    onHide,
}: {
    data: GettingStartedData;
    storageKey: string;
    headingRef: Ref<HTMLHeadingElement>;
    onHide: () => void;
}) {
    const { previous, justDone } = useClimbProgress(storageKey, data.steps);

    return (
        <GettingStartedCard
            data={data}
            previous={previous}
            justDone={justDone}
            onHide={onHide}
            headingRef={headingRef}
        />
    );
}
