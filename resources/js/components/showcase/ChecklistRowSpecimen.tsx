import { ButtonLink, CHECKLIST_TICK_AT, ChecklistRow, StepNumber, StepParts } from '@/components/ui';
import { ArrowIcon } from '@/pages/School/GettingStarted/stepIcons';
import { DEMO_HREF, demoStep } from './gettingStartedDemo';
import { Specimen } from './Section';

const FEES = demoStep('fees', [true, false, false]);

/**
 * ChecklistRow in each of its statuses, as the "Getting started" list uses
 * it. With `playing`, the just-done row plays its flourish; without, it
 * shows the finished look, as reduced motion does.
 */
export function ChecklistRowSpecimen({ playing }: { playing: boolean }) {
    return (
        <Specimen
            name="ChecklistRow"
            note="status: next (tinted, with an Up next tag; its button lives in the Up next panel), todo, done, and just-done (dips, lifts, and floats away a +1 before settling as done)"
        >
            <div className="flex max-w-2xl flex-col gap-1">
                <ChecklistRow marker={<StepNumber number={1} status="next" />} title="Invite your staff" status="next" />
                <ChecklistRow
                    marker={<StepNumber number={2} status="todo" />}
                    title={FEES.title}
                    description={FEES.description}
                    status="todo"
                    action={<DemoAction label="Continue" variant="ghost-primary" />}
                >
                    <StepParts parts={FEES.parts} />
                </ChecklistRow>
                <ChecklistRow
                    marker={<StepNumber number={3} status="done" />}
                    title="Discount types set up"
                    status="done"
                    action={<DemoAction label="Open" variant="ghost" />}
                />
                <ChecklistRow
                    key={String(playing)}
                    marker={
                        <StepNumber number={4} status={playing ? 'just-done' : 'done'} popAt={CHECKLIST_TICK_AT} />
                    }
                    title="Payment settings saved"
                    status={playing ? 'just-done' : 'done'}
                    action={<DemoAction label="Open" variant="ghost" />}
                />
            </div>
        </Specimen>
    );
}

function DemoAction({ label, variant }: { label: string; variant: 'ghost-primary' | 'ghost' }) {
    return (
        <ButtonLink href={DEMO_HREF} variant={variant} size="sm">
            {label}
            {variant !== 'ghost' && <ArrowIcon />}
        </ButtonLink>
    );
}
