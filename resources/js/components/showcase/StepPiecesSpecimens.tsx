import { ButtonLink, StepBar, StepNumber, StepParts, UpNextPanel } from '@/components/ui';
import { ArrowIcon, StepIcon } from '@/pages/School/GettingStarted/stepIcons';
import { stepPicture } from '@/pages/School/GettingStarted/steps';
import { DEMO_HREF, demoStep } from './gettingStartedDemo';
import { Row, Specimen } from './Section';

const FEES = demoStep('fees', [true, false, false]);
const STAFF = demoStep('staff', false);

/**
 * The pieces that make the "Getting started" list easy to follow: the bar
 * under its title, the number on each row, and the panel for the step to do
 * now. Blue by default, warm yellow only for "now", green only for "done".
 */
export function StepPiecesSpecimens({ playing }: { playing: boolean }) {
    return (
        <>
            <Specimen
                name="StepBar"
                note="one piece per step: green when done, yellow for the one to do now, pale blue for later. Nothing done, two of five, all five"
            >
                <div className="flex max-w-md flex-col gap-4">
                    <span id="demo-step-bar" className="text-foreground text-xs font-semibold">
                        Getting started
                    </span>
                    <StepBar steps={['now', 'later', 'later', 'later', 'later']} labelledBy="demo-step-bar" />
                    <StepBar steps={['done', 'done', 'now', 'later', 'later']} />
                    <StepBar steps={['done', 'done', 'done', 'done', 'done']} />
                </div>
            </Specimen>

            <Specimen name="StepNumber" note="status: todo, next, done, and just-done (its tick pops in)">
                <Row>
                    <StepNumber number={4} status="todo" />
                    <StepNumber number={2} status="next" />
                    <StepNumber number={1} status="done" />
                    <StepNumber
                        key={String(playing)}
                        number={3}
                        status={playing ? 'just-done' : 'done'}
                        popAt={0.4}
                    />
                </Row>
            </Specimen>

            <Specimen
                name="UpNextPanel"
                note="the step to do now: its picture, what it is, its parts if it has any, and the one filled button. When the picture file is missing, the step's icon stands in"
            >
                <div className="grid max-w-3xl gap-4 sm:grid-cols-2">
                    <UpNextPanel
                        illustration={stepPicture('fees')}
                        fallbackIcon={<StepIcon step="fees" />}
                        title={FEES.title}
                        description={FEES.description}
                        action={<DemoButton label="Continue" />}
                    >
                        <StepParts parts={FEES.parts} />
                    </UpNextPanel>
                    <UpNextPanel
                        illustration="/images/getting-started/no-such-picture.svg"
                        fallbackIcon={<StepIcon step="staff" />}
                        title={STAFF.title}
                        description={STAFF.description}
                        action={<DemoButton label="Invite staff" />}
                    />
                </div>
            </Specimen>
        </>
    );
}

function DemoButton({ label }: { label: string }) {
    return (
        <ButtonLink href={DEMO_HREF}>
            {label}
            <ArrowIcon />
        </ButtonLink>
    );
}
