import { useState } from 'react';
import { Button, DateEntry, Input, ReorderableList } from '@/components/ui';
import { PlusIcon, TrashIcon } from '../icons';
import { removeRow, replaceRow } from '../rows';
import { newPaymentRow, type PaymentRow } from './types';

/**
 * A plan's payments, in the order they are collected, each with the day it
 * falls due beside it.
 *
 * The date is for the school year picked at the top of the plan. A school
 * with no school year yet has nothing to date against, so the dates are
 * left out and the rows are names only.
 *
 * Flat rows, like NameRows: they sit inside a panel that is already a
 * surface. Side by side when there is room; on a phone the date drops
 * under its name.
 */
export function PaymentRows({
    planKey,
    rows,
    dated,
    opensOn,
    onChange,
    error,
    errorFor,
}: {
    /** Keeps the field ids unique when the panel switches plans. */
    planKey: string;
    rows: PaymentRow[];
    /** Whether there is a school year to put dates against. */
    dated: boolean;
    /** The school year's first day, where an empty due date's calendar opens. */
    opensOn?: string;
    onChange: (rows: PaymentRow[]) => void;
    /** Shown when the list as a whole is the problem, e.g. it is empty. */
    error?: string;
    /** Whatever the server said about one payment, its name or its date. */
    errorFor: (index: number) => string | undefined;
}) {
    const set = (row: PaymentRow) => onChange(replaceRow(rows, row));
    /* What was wrong with a typed due date, by row, said before the server's complaint. */
    const [typed, setTyped] = useState<Record<string, string>>({});
    /* The payment just added with the button, whose name takes the cursor so typing lands in it. */
    const [addedKey, setAddedKey] = useState<string | null>(null);

    const addPayment = () => {
        const row = newPaymentRow();
        setAddedKey(row.key);
        onChange([...rows, row]);
    };

    return (
        <div>
            <ReorderableList items={rows} itemKey={(row) => row.key} onReorder={onChange} label="Payments" tone="flat">
                {(row, index) => {
                    const id = `payment-${planKey}-${row.key}`;
                    const said = typed[row.key] || errorFor(index);

                    return (
                        <div className="grow">
                            <div className="flex items-center gap-1">
                                <div className="grid min-w-0 grow gap-1.5 sm:grid-cols-[minmax(0,1fr)_12rem]">
                                    <Input
                                        value={row.name}
                                        placeholder="Payment name"
                                        aria-label="Payment name"
                                        autoFocus={row.key === addedKey}
                                        hasError={Boolean(said)}
                                        onChange={(event) => set({ ...row, name: event.target.value })}
                                    />

                                    {dated && (
                                        <div>
                                            <label htmlFor={`${id}-due`} className="sr-only">
                                                Due date for {named(row)}
                                            </label>
                                            <DateEntry
                                                id={`${id}-due`}
                                                value={row.dueOn ?? ''}
                                                opensOn={opensOn}
                                                placeholder="Due date"
                                                hasError={Boolean(typed[row.key])}
                                                onChange={(dueOn, problem) => {
                                                    setTyped({ ...typed, [row.key]: problem ?? '' });
                                                    set({ ...row, dueOn: dueOn === '' ? null : dueOn });
                                                }}
                                            />
                                        </div>
                                    )}
                                </div>

                                {/* Wrapped because the fields beside it are
                                    full-width and would squeeze it thin. */}
                                <span className="shrink-0">
                                    <Button
                                        type="button"
                                        variant="ghost-destructive"
                                        size="sm"
                                        iconOnly
                                        aria-label={`Remove ${named(row)}`}
                                        onClick={() => onChange(removeRow(rows, row.key))}
                                    >
                                        <TrashIcon />
                                    </Button>
                                </span>
                            </div>

                            {said && <p className="text-destructive mt-1 text-xs">{said}</p>}
                        </div>
                    );
                }}
            </ReorderableList>

            {error && <p className="text-destructive mt-2 text-xs">{error}</p>}

            <div className="mt-1.5">
                <Button type="button" variant="ghost-primary" size="sm" onClick={addPayment}>
                    <PlusIcon />
                    Add a payment
                </Button>
            </div>
        </div>
    );
}

/** A payment as a screen reader says it, even before it has a name. */
function named(row: PaymentRow): string {
    return row.name.trim() === '' ? 'this payment' : row.name;
}
