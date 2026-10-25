import type { ReactNode } from 'react';

export interface Fact {
    /** Unique within the grid. */
    key: string;
    label: ReactNode;
    /** Null or empty reads as the blank text, so a missing fact never looks like a missing box. */
    value: ReactNode;
}

/**
 * A few short facts side by side, each label above its value: the top of a
 * record, read across at a glance rather than down a list.
 *
 * Two to a row on a phone, more as the space allows. For a long list of
 * questions and answers, read down a page, use DetailList instead.
 */
export function FactGrid({ facts, blank = 'Not yet' }: { facts: Fact[]; blank?: string }) {
    return (
        <dl className="grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-3 lg:grid-cols-6">
            {facts.map((fact) => (
                <div key={fact.key} className="min-w-0">
                    <dt className="text-muted-foreground text-xs">{fact.label}</dt>
                    <dd className="text-foreground mt-0.5 text-sm break-words">
                        {fact.value === null || fact.value === undefined || fact.value === '' ? (
                            <span className="text-muted-foreground italic">{blank}</span>
                        ) : (
                            fact.value
                        )}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
