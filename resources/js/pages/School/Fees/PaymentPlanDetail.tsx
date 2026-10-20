import { Button, Field, Input, MasterDetailPane } from '@/components/ui';
import { NameRows } from '../NameRows';
import { RemoveWithDependants } from './RemoveWithDependants';
import type { PageAnswer, PaymentPlanRow } from './types';

/**
 * The right-hand half of the payment plans screen: the plan being worked
 * on, and the payments it splits into.
 *
 * Names only. When each payment falls due belongs to a school year and is
 * filled in on its own screen, which is why a plan written once lasts
 * every year.
 */
export function PaymentPlanDetail({
    row,
    errors,
    autoFocusName,
    onChange,
    onDrop,
    onRemovedOnServer,
}: {
    row: PaymentPlanRow;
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
                <Field
                    label="Name"
                    htmlFor={`payment-plan-${row.key}`}
                    required
                    error={errors.name}
                    help="What your school calls this way of paying, such as Cash, Quarterly or Monthly."
                >
                    <Input
                        id={`payment-plan-${row.key}`}
                        value={row.name}
                        autoFocus={autoFocusName}
                        hasError={Boolean(errors.name)}
                        onChange={(event) => onChange({ ...row, name: event.target.value })}
                    />
                </Field>

                <div>
                    <p className="text-foreground text-sm font-medium">Payments</p>
                    <p className="text-muted-foreground mt-1.5 mb-2 text-xs">
                        In the order they are collected. No dates here: those belong to a school
                        year, and you set them on Manage due dates.
                    </p>
                    <NameRows
                        rows={row.payments}
                        onChange={(payments) => onChange({ ...row, payments })}
                        label="Payments"
                        placeholder="Upon enrollment"
                        addLabel="Add a payment"
                        error={errors.payments}
                        /* Without this a payment left blank is refused by
                           the server and the screen says nothing at all,
                           because the complaint arrives against the payment,
                           not against the plan. */
                        errorFor={(index) => errors[`payments.${index}.name`]}
                    />
                </div>
            </div>
        </MasterDetailPane>
    );
}
