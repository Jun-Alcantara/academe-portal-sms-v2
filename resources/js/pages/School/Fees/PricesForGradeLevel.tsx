import { useState, type ReactNode } from 'react';
import {
    Button,
    MasterDetailPane,
    Modal,
    PriceCards,
    PriceGrid,
    SearchableSelect,
    usePrelineInit,
    type PriceGridColumn,
    type PriceGridRow,
} from '@/components/ui';
import { ArchivedPriceList } from './ArchivedPriceList';
import {
    describeAddableItem,
    describeScheduleRow,
    type AddableItem,
    type AddableRow,
    type FeeGroupProp,
    type GradeLevelProp,
    type PlanProp,
} from './types';

/** The overlay that shows the finished price list the way a family sees it. */
const PREVIEW_MODAL = 'schedule-of-fees-preview';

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
    onAdd: (item: AddableItem) => void;
    onRemove: (rowKey: string) => void;
    /** Filling this list from another grade level's, when there is one to copy. */
    copyAction?: ReactNode;
}) {
    /*
     * Preline wires the overlay to the element it finds at the time. The
     * panel is rebuilt whenever another grade level is picked, so without
     * this the button would open nothing after the first one.
     */
    usePrelineInit();

    /*
     * Cleared the moment something is picked, so the box reads "Add what
     * this level pays for" again rather than holding the last answer,
     * which looks like a filter, not an action.
     */
    const [picked, setPicked] = useState('');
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
    const shown: PriceGridRow[] = rows.map((row) => ({
        key: row.key,
        label: row.name,
        option: row.optionName ?? undefined,
        /* Rows of one fee item merge their name cell, so a Uniform in
           three sizes reads as one uniform rather than three. */
        groupKey: String(row.feeItemId),
        note: describeScheduleRow(row, nameOf),
        /* Paid in full at enrollment, so it is part of the total and no
           part of a monthly payment. Set per grade level; see the note
           on FeeScheduleItem. */
        splitAcrossPayments: ! isUpfront(row.key),
    }));

    const columns: PriceGridColumn[] = plans.map((plan) => ({
        key: String(plan.id),
        label: plan.name,
        payments: plan.payments.map((payment) => ({
            key: String(payment.id),
            label: payment.name,
            dueOn: payment.dueOn,
        })),
    }));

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
                    {copyAction}

                    {/* Named for where it goes, not for finishing
                        anything. Nothing is written until the one Save
                        above the card is pressed, and a button saying
                        Done would suggest otherwise. */}
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        data-hs-overlay={`#${PREVIEW_MODAL}`}
                    >
                        See what it looks like
                    </Button>

                    <span className="block w-52">
                        <SearchableSelect
                            value={picked}
                            options={addable.map((item) => ({
                                value: String(item.feeItemId),
                                label: item.name,
                                hint: describeAddableItem(item, nameOf),
                            }))}
                            placeholder="Add what this level pays for"
                            searchPlaceholder="Search fee items…"
                            emptyMessage={
                                addable.length === 0 && rows.length > 0
                                    ? 'Everything you charge for is already on this list.'
                                    : 'Nothing to add. Write down your fee items first.'
                            }
                            onChange={(key) => {
                                const item = addable.find(
                                    (candidate) => String(candidate.feeItemId) === key,
                                );

                                if (item) {
                                    onAdd(item);
                                    setPicked('');
                                }
                            }}
                        />
                    </span>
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

            <Modal
                id={PREVIEW_MODAL}
                width="widest"
                title={`Here are your payment plans for ${level.name}`}
                description="Unsaved prices are included, so this is what you are about to save."
                footer={
                    <Button variant="secondary" data-hs-overlay={`#${PREVIEW_MODAL}`}>
                        Close
                    </Button>
                }
            >
                <PriceCards
                    rows={shown}
                    columns={columns}
                    priceAt={(rowKey, planKey) => priceAt(rowKey, Number(planKey))}
                    empty={`${level.name} pays for nothing yet.`}
                />
            </Modal>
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
                {level.name} pays for nothing yet. Add what it does pay for, above. Only the
                things you add will be charged.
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
                onChange={(rowKey, planKey, centavos) => onChange(rowKey, Number(planKey), centavos)}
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
