import { CountRoll, IconTile, PillButton, StairMeter, StepParts } from '@/components/ui';
import { StepIcon } from '@/pages/School/GettingStarted/stepIcons';
import { ChecklistRowSpecimen } from './ChecklistRowSpecimen';
import { StepPiecesSpecimens } from './StepPiecesSpecimens';
import { demoStep } from './gettingStartedDemo';
import { Row, Specimen } from './Section';

/**
 * The shared components the "Getting started" card is built from, each in
 * every state. With `playing`, the ones that move are given something to
 * move from; without, each shows its finished look, as reduced motion does.
 */
export function GettingStartedPieces({ playing }: { playing: boolean }) {
    const from = (count: number, before: number) => (playing ? before : count);

    return (
        <>
            <Specimen
                name="StairMeter"
                note="one bar per step, a notch taller each time, for the hidden-card pill and the setup wizard: none done, two of six (the second growing in), all five; then size sm"
            >
                <Row>
                    <span id="demo-meter-label" className="text-foreground text-xs font-semibold">
                        Getting started
                    </span>
                    <StairMeter done={0} total={5} labelledBy="demo-meter-label" />
                    <StairMeter done={2} total={6} previous={from(2, 1)} />
                    <StairMeter done={5} total={5} previous={from(5, 3)} />
                    <StairMeter done={0} total={5} size="sm" />
                    <StairMeter done={2} total={6} size="sm" />
                    <StairMeter done={5} total={5} size="sm" />
                </Row>
            </Specimen>

            <Specimen
                name="CountRoll"
                note="a count rolling up from what it was, like an odometer; then one that has not changed"
            >
                <Row>
                    <CountSample value={3} previous={from(3, 2)} total={5} />
                    <CountSample value={4} total={6} />
                </Row>
            </Specimen>

            <Specimen
                name="IconTile"
                note="tone: quiet | next | done, at size md then sm; a green tick, and a tick that pops in. Used on the opening-day badges"
            >
                <Row>
                    <IconTile icon={<StepIcon step="staff" />} />
                    <IconTile icon={<StepIcon step="fees" />} tone="next" />
                    <IconTile icon={<StepIcon step="discounts" />} tone="done" tick />
                    <IconTile
                        icon={<StepIcon step="payment" />}
                        tone="done"
                        tick={playing ? { popAt: 0.4 } : true}
                    />
                    <IconTile icon={<StepIcon step="admission" />} size="sm" />
                    <IconTile icon={<StepIcon step="sections" />} tone="done" size="sm" tick />
                </Row>
            </Specimen>

            <StepPiecesSpecimens playing={playing} />

            <ChecklistRowSpecimen playing={playing} />

            <Specimen
                name="StepParts"
                note="a step's parts, each a link to its own screen: one of three done, then none done"
            >
                <div className="flex flex-col gap-4">
                    <StepParts parts={demoStep('fees', [true, false, false]).parts} />
                    <StepParts parts={demoStep('admission', false).parts} />
                </div>
            </Specimen>

            <Specimen name="PillButton" note="stands in for a hidden panel: its gist, and one press to bring it back">
                <PillButton
                    leading={<StairMeter done={2} total={5} size="sm" />}
                    label="Getting started"
                    detail="2 of 5 done"
                    actionLabel="Show"
                    onClick={() => {}}
                />
            </Specimen>
        </>
    );
}

/** A count in a sentence, the way the card's header shows it. */
function CountSample({ value, previous, total }: { value: number; previous?: number; total: number }) {
    return (
        <span className="text-foreground text-sm font-bold">
            <CountRoll value={value} previous={previous} /> of {total} done
        </span>
    );
}
