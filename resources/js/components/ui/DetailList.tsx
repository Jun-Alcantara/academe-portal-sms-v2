import type { ReactNode } from 'react';

export interface DetailItem {
    /** Unique within the list. */
    key: string;
    label: ReactNode;
    /** Null or empty reads as "Not given", so a blank answer never looks like a missing row. */
    value: ReactNode;
}

interface DetailListProps {
    items: DetailItem[];
    /** What a blank value reads as. */
    blank?: string;
}

/**
 * Questions and their answers, or any labels and values, read down a page.
 *
 * Label beside value when the list has room, label above value when it
 * does not. Measured on the list's own width, not the screen's, so it
 * reads right in a narrow side column too. One hairline between rows, so
 * a long list stays easy to follow across.
 */
export function DetailList({ items, blank = 'Not given' }: DetailListProps) {
    return (
        <dl className="divide-card-divider @container -my-2.5 divide-y">
            {items.map((item) => (
                <div
                    key={item.key}
                    className="grid gap-x-6 gap-y-0.5 py-2.5 @lg:grid-cols-[minmax(0,13rem)_minmax(0,1fr)]"
                >
                    <dt className="text-muted-foreground text-sm">{item.label}</dt>
                    <dd className="text-foreground text-sm break-words">
                        {isBlank(item.value) ? (
                            <span className="text-muted-foreground italic">{blank}</span>
                        ) : (
                            item.value
                        )}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

function isBlank(value: ReactNode): boolean {
    return value === null || value === undefined || value === '';
}
