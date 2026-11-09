import { Input, MasterDetailPane } from '@/components/ui';
import { FeeItemGroup } from './FeeItemGroup';
import type { FeeItemRow } from './types';

/** A group heading and the items under it, as the list draws them. */
export interface Grouping {
    key: string;
    title: string;
    categoryId: number | null;
    rows: FeeItemRow[];
}

/**
 * The left-hand half of the fee items screen: everything the school
 * charges for, grouped, with a box to search it.
 *
 * Grouped and searchable because the list is long. A school's fee items
 * run to tens or hundreds (tuition, a dozen miscellaneous fees, then
 * everything optional), and a flat list of that length is not something
 * anyone reads, they scroll it hoping. Within a group they are simply A
 * to Z; at that length a hand-picked order helps nobody.
 *
 * Only the list scrolls. The search box stays above it, and the buttons
 * that add to the list live above the card entirely. A hundred items
 * would otherwise push "Add a fee item" off the bottom of the screen, and
 * an action you have to go looking for is one most people decide they did
 * not want.
 */
export function FeeItemList({
    groups,
    query,
    total,
    shown,
    selectedKey,
    isDirty,
    hasError,
    onQueryChange,
    onSelect,
}: {
    groups: Grouping[];
    query: string;
    /** How many items the school has, and how many the search left. */
    total: number;
    shown: number;
    selectedKey: string | null;
    isDirty: (row: FeeItemRow) => boolean;
    hasError: (row: FeeItemRow) => boolean;
    onQueryChange: (query: string) => void;
    onSelect: (key: string) => void;
}) {
    const searching = query.trim() !== '';

    return (
        <MasterDetailPane title="What you charge for">
            <Input
                type="search"
                value={query}
                placeholder="Search fee items"
                aria-label="Search fee items"
                onChange={(event) => onQueryChange(event.target.value)}
            />


            <p className="text-muted-foreground mt-2 mb-2 text-xs">
                {searching
                    ? `${shown} of ${total} ${total === 1 ? 'item' : 'items'}`
                    : `${total} ${total === 1 ? 'item' : 'items'}`}
            </p>

            {groups.length === 0 ? (
                <p className="text-muted-foreground py-2 text-sm">
                    {searching ? 'Nothing matches that.' : 'Nothing here yet.'}
                </p>
            ) : (
                /* Only the list scrolls. The search and the buttons above it
                   stay put, so they are reachable at any length. */
                <div className="divide-card-divider -me-2 max-h-[min(60vh,34rem)] divide-y overflow-y-auto pe-2 scrollbar-slim">
                    {groups.map((group) => (
                        <FeeItemGroup
                            key={group.key}
                            title={group.title}
                            rows={group.rows}
                            selectedKey={selectedKey}
                            isDirty={isDirty}
                            hasError={hasError}
                            onSelect={onSelect}
                        />
                    ))}
                </div>
            )}
        </MasterDetailPane>
    );
}
