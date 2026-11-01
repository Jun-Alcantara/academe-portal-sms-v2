import { Head, usePage } from '@inertiajs/react';
import { Alert, Breadcrumb, Card, DetailList, formatPeso } from '@/components/ui';
import { SchoolShell } from '../../SchoolShell';
import { AddStudents } from './AddStudents';
import { ChargedStudents } from './ChargedStudents';
import type { BulkChargeStudent } from './types';

interface ShowProps {
    bulkCharge: {
        id: number;
        label: string;
        schoolYear: string;
        amount: number;
        dueOn: string;
        target: string;
        createdBy: string;
        createdOn: string;
    };
    /** Everyone enrolled in the target now, plus anyone charged by it. Charged first, then A to Z. */
    students: BulkChargeStudent[];
    /** Null once the school year has closed. */
    addUrl: string | null;
    indexUrl: string;
    logoutUrl: string;
}

/**
 * One bulk charge: what it is, who has it, and who in its grade levels or
 * sections does not have it yet, to add. Nobody can be charged by it twice.
 */
export default function Show({ bulkCharge, students, addUrl, indexUrl, logoutUrl }: ShowProps) {
    const reached = students.filter((student) => student.state !== 'not_charged');
    const notCharged = students.filter((student) => student.state === 'not_charged');
    // A refusal on the whole charge, such as its year closing while the page was open. The
    // list it came from is gone by then, so the page says it.
    const refused = usePage().props.errors.charge;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title={`Bulk charge: ${bulkCharge.label}`} />

            <Breadcrumb
                crumbs={[{ label: 'Bulk charges', href: indexUrl }, { label: bulkCharge.label }]}
            />

            <h1 className="text-foreground mt-4 text-xl font-semibold">{bulkCharge.label}</h1>
            <p className="text-muted-foreground mt-1 text-sm">
                To take it off one student, open their name and remove their share there.
            </p>

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-6">
                    {refused && <Alert tone="error" title={refused} />}
                    <ChargedStudents students={reached} />

                    {addUrl && notCharged.length > 0 && (
                        <AddStudents students={notCharged} addUrl={addUrl} />
                    )}
                </div>

                <div className="order-first lg:order-none">
                    <Card title="The charge">
                        <DetailList
                            items={[
                                { key: 'year', label: 'School year', value: bulkCharge.schoolYear },
                                {
                                    key: 'amount',
                                    label: 'Amount',
                                    value: formatPeso(bulkCharge.amount),
                                },
                                { key: 'due', label: 'Due', value: bulkCharge.dueOn },
                                { key: 'target', label: 'Charged to', value: bulkCharge.target },
                                {
                                    key: 'added',
                                    label: 'Added',
                                    value: `${bulkCharge.createdBy}, ${bulkCharge.createdOn}`,
                                },
                            ]}
                        />
                        {!addUrl && (
                            <p className="text-muted-foreground mt-4 text-xs">
                                This school year has closed, so no more students can be added.
                            </p>
                        )}
                    </Card>
                </div>
            </div>
        </SchoolShell>
    );
}
