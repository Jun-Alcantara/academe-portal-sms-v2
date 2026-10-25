import {
    Badge,
    MasterDetailPane,
    ReorderableList,
    basisPointsToPercent,
    formatPeso,
} from '@/components/ui';
import type { DiscountRow } from './discountTypes';

/**
 * The left-hand half of the discounts screen, in the order they apply.
 *
 * Arranged by hand, unlike fee items and payment plans, and the order is
 * not for looks: a student with two discounts has the top one taken off
 * first and the next one off what is left. The note above the list says
 * so, because nothing else on the screen would.
 */
export function DiscountList({
    rows,
    selectedKey,
    hasError,
    onSelect,
    onReorder,
}: {
    rows: DiscountRow[];
    selectedKey: string | null;
    hasError: (key: string) => boolean;
    onSelect: (key: string) => void;
    onReorder: (rows: DiscountRow[]) => void;
}) {
    return (
        <MasterDetailPane title="Discounts">
            {rows.length === 0 ? (
                <p className="text-muted-foreground py-2 text-sm">Nothing here yet.</p>
            ) : (
                <>
                    <p className="text-muted-foreground mb-3 text-xs">
                        Applied top to bottom. Each one comes off what the one above it left.
                    </p>
                    <ReorderableList
                        items={rows}
                        itemKey={(row) => row.key}
                        onReorder={onReorder}
                        label="Discounts, in the order they apply"
                        isSelected={(row) => row.key === selectedKey}
                        tone="flat"
                    >
                        {(row) => (
                            <button
                                type="button"
                                onClick={() => onSelect(row.key)}
                                className="block w-full py-0.5 text-start"
                            >
                                <span className="text-foreground block truncate text-sm">
                                    {row.name.trim() === '' ? 'New discount' : row.name}
                                </span>
                                <span className="text-muted-foreground block text-xs">
                                    {describeAmount(row)}
                                </span>
                                {hasError(row.key) && (
                                    <span className="mt-1 block">
                                        <Badge tone="error">Needs fixing</Badge>
                                    </span>
                                )}
                            </button>
                        )}
                    </ReorderableList>
                </>
            )}
        </MasterDetailPane>
    );
}

function describeAmount(row: DiscountRow): string {
    if (row.amount === null) {
        return 'No amount yet';
    }

    return row.kind === 'percentage'
        ? `${basisPointsToPercent(row.amount)}% off`
        : `${formatPeso(row.amount)} off`;
}
