import { GettingStartedCard } from '@/pages/School/GettingStarted/GettingStartedCard';
import { GettingStartedPill } from '@/pages/School/GettingStarted/GettingStartedPill';
import { DEMO_FRESH, DEMO_PARTWAY, DEMO_READY } from './gettingStartedDemo';
import { Specimen } from './Section';

const ignore = () => {};

/**
 * The whole "Getting started" card as a School Admin meets it, in each of its
 * states. With `playing`, each card is shown as if progress rose since the
 * last visit, so its climb plays; without, as on a return visit, still.
 */
export function GettingStartedCards({ playing }: { playing: boolean }) {
    return (
        <>
            <Specimen
                name="GettingStarted"
                note="nothing done yet at Holy Child Learning Center: five steps drawn as outlines, the student waiting at the foot, no motion"
            >
                <GettingStartedCard data={DEMO_FRESH} previous={0} justDone={[]} onHide={ignore} />
            </Specimen>

            <Specimen
                name="GettingStarted"
                note="two of six at San Isidro Elementary School, which skipped sections in setup. Payment settings were just saved: the step rises, the sun climbs, the student hops, the count rolls and the rows below move up"
            >
                <GettingStartedCard
                    data={DEMO_PARTWAY}
                    previous={playing ? 1 : 2}
                    justDone={playing ? ['payment'] : []}
                    onHide={ignore}
                />
            </Specimen>

            <Specimen
                name="GettingStarted"
                note="all five done at Colegio de Santa Rosa: the doors open, the bell rings, the flag goes up, banderitas drop in and a jeepney parks. Everything is still within five seconds"
            >
                <GettingStartedCard
                    data={DEMO_READY}
                    previous={playing ? 4 : 5}
                    justDone={playing ? ['admission'] : []}
                    onHide={ignore}
                />
            </Specimen>

            <Specimen
                name="GettingStarted"
                note="hidden, with steps still to do: a pill beside the welcome keeps the count and brings the card back. Hidden with all done, nothing shows"
            >
                <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                    <p className="text-foreground text-xl font-semibold">Welcome, Teresita.</p>
                    <GettingStartedPill doneCount={2} total={5} onShow={ignore} />
                </div>
            </Specimen>
        </>
    );
}
