import { ButtonLink, ChecklistRow, StepParts } from '@/components/ui';
import { ArrowIcon, StepIcon } from '@/pages/School/GettingStarted/stepIcons';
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
            note="status: next (the one filled button), todo, done, and just-done (dips, lifts, and floats away a +1 before settling as done)"
        >
            <div className="flex max-w-2xl flex-col gap-1">
                <ChecklistRow
                    icon={<StepIcon step="staff" />}
                    title="Invite your staff"
                    description="Send each person an invite and give them their roles."
                    status="next"
                    action={<DemoAction label="Invite staff" variant="primary" />}
                />
                <ChecklistRow
                    icon={<StepIcon step="fees" />}
                    title={FEES.title}
                    description={FEES.description}
                    status="todo"
                    action={<DemoAction label="Continue" variant="ghost-primary" />}
                >
                    <StepParts parts={FEES.parts} />
                </ChecklistRow>
                <ChecklistRow
                    icon={<StepIcon step="discounts" />}
                    title="Discount types set up"
                    status="done"
                    action={<DemoAction label="Open" variant="ghost" />}
                />
                <ChecklistRow
                    key={String(playing)}
                    icon={<StepIcon step="payment" />}
                    title="Payment settings saved"
                    status={playing ? 'just-done' : 'done'}
                    action={<DemoAction label="Open" variant="ghost" />}
                />
            </div>
        </Specimen>
    );
}

function DemoAction({ label, variant }: { label: string; variant: 'primary' | 'ghost-primary' | 'ghost' }) {
    return (
        <ButtonLink href={DEMO_HREF} variant={variant} size={variant === 'primary' ? 'md' : 'sm'}>
            {label}
            {variant !== 'ghost' && <ArrowIcon />}
        </ButtonLink>
    );
}
