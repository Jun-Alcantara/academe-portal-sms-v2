import { Link } from '@inertiajs/react';
import { Button, ButtonLink, formatPeso } from '@/components/ui';
import { PAYMENT_HISTORY_MODAL } from './PaymentHistoryModal';

/**
 * Who is at the counter: the student's name and number, the payment plan
 * they are on, and what they owe in all. The student's own page and their
 * payment history sit at the right.
 */
export function StudentHeader({
    student,
    plan,
    balance,
}: {
    student: { name: string; number: string | null; url: string | null };
    /** "Quarterly · SY 2026-2027", for the latest year with something owed. */
    plan: string | null;
    /** What the student owes across every year, in centavos. */
    balance: number;
}) {
    return (
        <div className="mt-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 className="text-foreground text-xl font-semibold">{student.name}</h1>
                <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                    {student.number ?? 'No student number yet'}
                </p>
                {plan && <p className="text-muted-foreground text-sm">{plan}</p>}
                <p className="text-foreground mt-2 text-base font-semibold tabular-nums">
                    Total balance {formatPeso(balance)}
                </p>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                {student.url && (
                    <ButtonLink href={student.url} variant="ghost">
                        Student page
                    </ButtonLink>
                )}
                <Button variant="secondary" data-hs-overlay={`#${PAYMENT_HISTORY_MODAL}`}>
                    Payment history
                </Button>
            </div>
        </div>
    );
}
