import type { ReactNode } from 'react';
import {
    ButtonGroup,
    MasterDetailPane,
    PriceGrid,
    usePrelineInit,
    type PriceGridColumn,
    type PriceGridRow,
} from '@/components/ui';
import { AddToGradeLevel } from './AddToGradeLevel';
import { ArchivedPriceList } from './ArchivedPriceList';
import { toGridColumns, toGridRows } from './gridShape';
import { PreviewButton, PricePreview } from './PricePreview';
import {
    groupAddableByItem,
    type AddableItem,
    type AddableRow,
    type FeeGroupProp,
    type GradeLevelProp,
    type PlanProp,
} from './types';

/**
 * One grade level's price list: what it pays for, and what each of those
 * costs on each way of paying.
 *
 * The table is the screen, because this is reached to fill something in
 * far more often than to read it back. Reading it back is a modal,
 * "See what it looks like", laid out the way a family will be shown it
 * on the admission form, which is a different job and a different shape.
 *
 * The school builds the list. Nursery pays no PE Uniform, so Nursery has
 * no PE Uniform row, not an empty one. Adding a fee item that comes in
 * sizes adds a row per size, each already carrying the price the fee
 * items screen gave it.
 *
 * Every price is typed. Cash costing less than monthly is a thing schools
 * do, and nothing here works one price out from another.
 */
export function PricesForGradeLevel({
    level,
    rows,
    addable,
    plans,
    categories,
    priceAt,
    isUpfront,
    onChange,
    onMarkUpfront,
    onAdd,
    onRemove,
    applyAction,
    copyAction,
}: {
    level: GradeLevelProp;
    /** What this grade level pays for, as the screen currently has it. */
    rows: AddableRow[];
    /** What it could still be given, as whole fee items. */
    addable: AddableItem[];
    plans: PlanProp[];
    categories: FeeGroupProp[];
    priceAt: (rowKey: string, planId: number) => number | null;
    /** Whether this grade level takes the row in full at enrollment. */
    isUpfront: (rowKey: string) => boolean;
    onChange: (rowKey: string, planId: number, centavos: number | null) => void;
    onMarkUpfront: (rowKeys: string[], paidUpfront: boolean) => void;
    onAdd: (items: AddableItem[]) => void;
    /** One row, or every size of a fee item at once. */
    onRemove: (rowKeys: string | string[]) => void;
    /** Giving this list to other grade levels, once it has something on it. */
    applyAction?: ReactNode;
    /** Filling this list from another grade level's. */
    copyAction?: ReactNode;
}) {
    /*
     * Preline wires the overlay to the element it finds at the time. The
     * panel is rebuilt whenever another grade level is picked, so without
     * this the button would open nothing after the first one.
     */
    usePrelineInit();

    const nameOf = (id: number | null) =>
        categories.find((category) => category.id === id)?.name ?? 'Not grouped';

    if (plans.length === 0) {
        return (
            <MasterDetailPane>
                <p className="text-muted-foreground py-2 text-sm">
                    No payment plans yet. The ways your school can be paid become the columns of
                    this table.
                </p>
            </MasterDetailPane>
        );
    }

    /*
     * Both layouts are handed the same rows and the same prices, so what
     * is previewed is exactly what is being edited, drafts and all.
     */
    const shown = toGridRows(rows, nameOf, isUpfront);
    const columns = toGridColumns(plans);

    if (level.archived) {
        return (
            <MasterDetailPane title={level.name}>
                <ArchivedPriceList
                    levelName={level.name}
                    rows={shown}
                    columns={columns}
                    priceAt={priceAt}
                />
            </MasterDetailPane>
        );
    }

    return (
        <MasterDetailPane
            title={level.name}
            actions={
                <>
                    {/* Nothing is written until the one Save above the
                        card is pressed, and a button saying Done would
                        suggest otherwise. */}
                    <PreviewButton />

                    {/* Apply and Copy are one group: both move a whole
                        list between levels, one outward, one inward. It
                        sits just before Add, which fills it item by item.
                        Apply waits until this level has something to give. */}
                    <ButtonGroup>
                        {rows.length > 0 && applyAction}
                        {copyAction}
                    </ButtonGroup>

                    <AddToGradeLevel
                        levelName={level.name}
                        addable={addable}
                        added={groupAddableByItem(rows)}
                        nameOf={nameOf}
                        onAdd={onAdd}
                        onRemove={(item) => onRemove(item.rows.map((row) => row.key))}
                    />
                </>
            }
        >
            <Editing
                level={level}
                rows={shown}
                columns={columns}
                priceAt={priceAt}
                onChange={onChange}
                onMarkUpfront={onMarkUpfront}
                onRemove={onRemove}
            />

            <PricePreview levelName={level.name} rows={shown} columns={columns} priceAt={priceAt} />
        </MasterDetailPane>
    );
}

/** The list with its boxes open, and the note saying what a blank means. */
function Editing({
    level,
    rows,
    columns,
    priceAt,
    onChange,
    onMarkUpfront,
    onRemove,
}: {
    level: GradeLevelProp;
    rows: PriceGridRow[];
    columns: PriceGridColumn[];
    priceAt: (rowKey: string, planId: number) => number | null;
    onChange: (rowKey: string, planId: number, centavos: number | null) => void;
    onMarkUpfront: (rowKeys: string[], paidUpfront: boolean) => void;
    onRemove: (rowKey: string) => void;
}) {
    if (rows.length === 0) {
        return (
            <p className="text-muted-foreground py-2 text-sm">
                {level.name} pays for nothing yet. Add what it does pay for, above. Only the things
                you add will be charged.
            </p>
        );
    }

    return (
        <>
            <PriceGrid
                rowHeader="Pays for"
                rows={rows}
                columns={columns}
                priceAt={(rowKey, planKey) => priceAt(rowKey, Number(planKey))}
                onChange={(rowKey, planKey, centavos) =>
                    onChange(rowKey, Number(planKey), centavos)
                }
                onRemoveRow={onRemove}
                onSplitChange={(rowKeys, split) => onMarkUpfront(rowKeys, ! split)}
            />

            <p className="text-muted-foreground mt-2 text-xs">
                An empty box means {level.name} is not charged for that on that plan, and it stays
                out of the total. Type 0 for something charged at no cost. To stop charging it
                altogether, take the row off the list.
            </p>
        </>
    );
}
