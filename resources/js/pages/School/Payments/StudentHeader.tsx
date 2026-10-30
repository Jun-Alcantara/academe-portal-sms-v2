import { Button, ButtonLink } from '@/components/ui';
import { PAYMENT_HISTORY_MODAL } from './PaymentHistoryModal';
import { HistoryIcon, StudentIcon } from './paymentIcons';

/**
 * Who is at the counter: the student's name and number, and the payment
 * plan they are on. The student's own page and their payment history sit at
 * the right.
 */
export function StudentHeader({
    student,
    plan,
}: {
    student: { name: string; number: string | null; url: string | null };
    /** "Quarterly · SY 2026-2027", for the latest year with something owed. */
    plan: string | null;
}) {
    return (
        <div className="mt-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 className="text-foreground text-xl font-semibold">{student.name}</h1>
                <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                    {student.number ?? 'No student number yet'}
                </p>
                {plan && <p className="text-muted-foreground text-sm">{plan}</p>}
            </div>

            <div className="flex flex-wrap items-center gap-2">
                {student.url && (
                    <ButtonLink href={student.url} variant="ghost">
                        <StudentIcon />
                        Student page
                    </ButtonLink>
                )}
                <Button variant="secondary" data-hs-overlay={`#${PAYMENT_HISTORY_MODAL}`}>
                    <HistoryIcon />
                    Payment history
                </Button>
            </div>
        </div>
    );
}
