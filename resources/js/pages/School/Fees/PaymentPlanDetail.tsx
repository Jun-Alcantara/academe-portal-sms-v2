import type { ReactNode } from 'react';
import { Button, Field, Input, MasterDetailPane } from '@/components/ui';
import { PaymentRows } from './PaymentRows';
import { RemoveWithDependants } from './RemoveWithDependants';
import type { PageAnswer, PaymentPlanRow } from './types';

/** The school year the plan's dates are for, and what goes with choosing it. */
export interface PlanYear {
    name: string;
    /** The year's first day, where an empty due date's calendar opens. */
    startsOn: string;
    /** Switches the year. The whole screen follows, not just this plan. */
    picker: (id: string) => ReactNode;
    /** The offer to copy last year's dates, when there is one. */
    copyOffer: ReactNode;
}

/**
 * The right-hand half of the payment plans screen: the plan being worked
 * on, the payments it splits into, and when each falls due.
 *
 * The name lasts every year; the dates are for the school year picked
 * beside it. A school with no school year yet sees names only, with a
 * line saying where the dates will come from.
 */
export function PaymentPlanDetail({
    row,
    year,
    errors,
    autoFocusName,
    onChange,
    onDrop,
    onRemovedOnServer,
}: {
    row: PaymentPlanRow;
    /** Null at a school with no school year yet. */
    year: PlanYear | null;
    errors: Record<string, string>;
    /** Set for a plan just added, so the cursor lands in the name. */
    autoFocusName: boolean;
    onChange: (row: PaymentPlanRow) => void;
    /** Drops a plan that was never saved. Nothing can rely on it. */
    onDrop: () => void;
    onRemovedOnServer: (page: PageAnswer) => void;
}) {
    return (
        <MasterDetailPane
            title={row.name.trim() === '' ? 'New payment plan' : row.name}
            actions={
                row.removeUrl === null ? (
                    <Button type="button" variant="ghost-destructive" size="sm" onClick={onDrop}>
                        Remove this payment plan
                    </Button>
                ) : (
                    <RemoveWithDependants
                        id="remove-payment-plan"
                        what="payment plan"
                        name={row.name}
                        dependants={row.dependants}
                        url={row.removeUrl}
                        onRemoved={onRemovedOnServer}
                    />
                )
            }
        >
            <div className="space-y-6">
                <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_12rem]">
                    <Field
                        label="Name"
                        htmlFor={`payment-plan-${row.key}`}
                        required
                        error={errors.name}
                        help="Such as Cash, Quarterly or Monthly."
                    >
                        <Input
                            id={`payment-plan-${row.key}`}
                            value={row.name}
                            autoFocus={autoFocusName}
                            hasError={Boolean(errors.name)}
                            onChange={(event) => onChange({ ...row, name: event.target.value })}
                        />
                    </Field>

                    {year && (
                        <Field label="School year" htmlFor="payment-plan-year" help="For the due dates.">
                            {year.picker('payment-plan-year')}
                        </Field>
                    )}
                </div>

                {year?.copyOffer}

                <div>
                    <p className="text-foreground text-sm font-medium">Payments</p>
                    <p className="text-muted-foreground mt-1.5 mb-2 text-xs">
                        {year
                            ? `In the order they are collected, each with a name, such as Upon enrollment, and its due date in ${year.name}.`
                            : 'In the order they are collected, each with a name, such as Upon enrollment. Due dates come once a school year is set up.'}
                    </p>
                    <PaymentRows
                        planKey={row.key}
                        rows={row.payments}
                        dated={year !== null}
                        opensOn={year?.startsOn}
                        onChange={(payments) => onChange({ ...row, payments })}
                        error={errors.payments}
                        /* Without this a refused payment says nothing at all,
                           because the complaint arrives against the payment,
                           not against the plan. */
                        errorFor={(index) =>
                            errors[`payments.${index}.name`] ?? errors[`payments.${index}.due_on`]
                        }
                    />
                </div>
            </div>
        </MasterDetailPane>
    );
}
