import { DatePicker } from '@/components/ui';
import { replaceRow } from '../rows';
import type { DueDatePlanRow, DueDateRow } from './types';

/**
 * One plan's payments, each with the day it falls due in the year on
 * screen.
 */
export function DueDatesForPlan({
    plan,
    onChange,
}: {
    plan: DueDatePlanRow;
    onChange: (plan: DueDatePlanRow) => void;
}) {
    const set = (payment: DueDateRow, dueOn: string) =>
        onChange({
            ...plan,
            payments: replaceRow(plan.payments, { ...payment, dueOn: dueOn === '' ? null : dueOn }),
        });

    return (
        <div>
            <p className="text-foreground text-sm font-medium">{plan.name}</p>

            <div className="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {plan.payments.map((payment) => (
                    <div key={payment.key}>
                        <label
                            htmlFor={`due-${payment.key}`}
                            className="text-muted-foreground mb-1 block truncate text-xs"
                        >
                            {payment.name}
                        </label>

                        <DatePicker
                            id={`due-${payment.key}`}
                            value={payment.dueOn ?? ''}
                            placeholder="Not set yet"
                            onChange={(dueOn) => set(payment, dueOn)}
                        />
                    </div>
                ))}
            </div>
        </div>
    );
}
