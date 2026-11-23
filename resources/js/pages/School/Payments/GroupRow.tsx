import { useState } from 'react';
import { AccordionItem, Badge, Checkbox, formatPeso } from '@/components/ui';
import { GroupParts } from './GroupParts';
import { isPaid, type OwedGroup } from './owedGroups';
import type { LineDraft, OpenItem } from './types';

/**
 * One group as an accordion item: a payment of the plan, or a fee item.
 * Closed, it says what is left on it and what this payment puts on it.
 * Open, it shows what it is made of, each part with its own tick and amount.
 *
 * Its tick is ticked while every part still owed is. Ticking it ticks them
 * all and opens it, so the cashier sees what was filled; unticking it
 * unticks them all.
 *
 * A paid one is drawn plain with nothing to tick, but still opens to show
 * its parts struck through. One the server found a problem in opens by
 * itself, so the message is never hidden.
 */
export function GroupRow({
    idPrefix,
    group,
    owed,
    lines,
    onTick,
    onSet,
    errorFor,
}: {
    /** Keeps ids apart between the two views. */
    idPrefix: string;
    group: OwedGroup;
    /** Every item still owed, by id. */
    owed: Map<number, OpenItem>;
    lines: LineDraft[];
    onTick: (itemIds: number[], ticked: boolean) => void;
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    const [open, setOpen] = useState(false);
    const ids = group.parts.map((part) => part.id).filter((id) => owed.has(id));
    const own = ids.map((id) => lines.find((line) => line.id === id));
    const paying = own.reduce((sum, line) => sum + (line?.ticked ? line.amount : 0), 0);
    const ticked = own.length > 0 && own.every((line) => line?.ticked);
    const shown = open || ids.some((id) => errorFor(id));
    const id = `${idPrefix}-${group.key.replace(':', '-')}`;
    const paid = isPaid(group);

    const tick = (checked: boolean) => {
        onTick(ids, checked);

        if (checked) {
            setOpen(true);
        }
    };

    return (
        <AccordionItem
            id={id}
            open={shown}
            onToggle={() => setOpen(!shown)}
            toggleLabel={`${shown ? 'Hide' : 'Show'} what makes up ${group.name}`}
            quiet={paid}
            // Outlined while anything in it is ticked, the whole term or one item.
            selected={own.some((line) => line?.ticked)}
            header={
                paid ? (
                    <div className="flex items-start justify-between gap-3 ps-6.5">
                        <span>
                            <span className="text-foreground block">{group.name}</span>
                            {group.dueOn && <span className="text-muted-foreground block text-xs">Due {group.dueOn}</span>}
                        </span>
                        <Badge tone="success">Paid</Badge>
                    </div>
                ) : (
                    <div className="flex items-start gap-3">
                        <div className="min-w-0 flex-1">
                            <Checkbox
                                id={`${id}-tick`}
                                label={group.name}
                                help={<GroupNote group={group} />}
                                align="center"
                                checked={ticked}
                                onChange={(event) => tick(event.target.checked)}
                            />
                        </div>
                        <div className="text-end tabular-nums">
                            <span className="text-foreground block text-base font-bold">
                                {formatPeso(group.amount - group.paid)} left
                            </span>
                            {paying > 0 && <span className="text-primary block text-xs">Paying {formatPeso(paying)}</span>}
                        </div>
                    </div>
                )
            }
        >
            <GroupParts
                idPrefix={id}
                parts={group.parts}
                owed={owed}
                lines={lines}
                onSet={onSet}
                errorFor={errorFor}
            />
        </AccordionItem>
    );
}

function GroupNote({ group }: { group: OwedGroup }) {
    return (
        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
            {group.dueOn && <span>Due {group.dueOn}</span>}
            {group.paid > 0 && <Badge tone="warning">Partially paid</Badge>}
            {group.overdue && <Badge tone="error">Overdue</Badge>}
        </span>
    );
}
