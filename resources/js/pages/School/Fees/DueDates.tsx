import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Alert, Button, Card, Divider } from '@/components/ui';
import { replaceRow } from '../rows';
import { SchoolShell } from '../SchoolShell';
import { CopyPreviousYear } from './CopyPreviousYear';
import { DueDatesForPlan } from './DueDatesForPlan';
import { FeesActions } from './FeesActions';
import { SchoolYearPicker, type SchoolYearOption } from './SchoolYearPicker';
import {
    missingDueDates,
    toDueDatePlanRows,
    toDueDatesPayload,
    type DueDatePlanProp,
    type DueDatePlanRow,
} from './types';
import { useUnsavedChangesGuard } from './useUnsavedChangesGuard';

interface Props {
    plans: DueDatePlanProp[];
    /** The year on screen, or null at a school with no school year yet. */
    schoolYear: SchoolYearOption | null;
    schoolYears: SchoolYearOption[];
    /** The year Copy would take from, or null when there is nothing to copy. */
    copyFrom: { name: string } | null;
    saveUrl: string;
    copyUrl: string;
    plansUrl: string;
    logoutUrl: string;
}

/**
 * When every payment falls due, for one school year.
 *
 * A screen of its own because it is a different job done at a different
 * time. A payment plan is written once and reused; these dates are the
 * only part of it rewritten every June, and the year they belong to is
 * the first thing this screen has to establish.
 *
 * Nothing fills them in by itself. A new year starts blank and says so;
 * Copy from previous year is there for the school to press, and what it
 * writes is still the school's to check.
 */
export default function DueDates({
    plans,
    schoolYear,
    schoolYears,
    copyFrom,
    saveUrl,
    copyUrl,
    plansUrl,
    logoutUrl,
}: Props) {
    const status = usePage().props.flash.status;
    const saved = useMemo(() => toDueDatePlanRows(plans), [plans]);
    const [rows, setRows] = useState<DueDatePlanRow[]>(saved);
    const [processing, setProcessing] = useState(false);

    const changed = JSON.stringify(rows) !== JSON.stringify(saved);
    useUnsavedChangesGuard(changed ? 1 : 0, 'change to these dates');

    const unfinished = rows.reduce((total, plan) => total + missingDueDates(plan), 0);
    const datable = rows.reduce((total, plan) => total + plan.payments.length, 0);

    const save = () => {
        if (schoolYear === null) {
            return;
        }

        setProcessing(true);
        router.post(
            saveUrl,
            { school_year_id: schoolYear.id, due_dates: toDueDatesPayload(rows) },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => setRows(toDueDatePlanRows(page.props.plans as DueDatePlanProp[])),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Due dates" />

            <div>
                <h1 className="text-foreground text-xl font-semibold">Due dates</h1>
                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                    When each payment falls, for one school year. The only part of a payment plan
                    that changes from one year to the next.
                </p>
            </div>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            <FeesActions>
                {changed && (
                    <>
                        <Button
                            variant="ghost-destructive"
                            onClick={() => setRows(saved)}
                            disabled={processing}
                        >
                            Discard
                        </Button>

                        <Button onClick={save} disabled={processing}>
                            {processing ? 'Saving…' : 'Save due dates'}
                        </Button>
                    </>
                )}

                {/* Last, so it stays put when Save and Discard appear. */}
                <Button variant="secondary" onClick={() => router.visit(plansUrl)}>
                    Back to payment plans
                </Button>
            </FeesActions>

            <div>
                {schoolYear === null ? (
                    <Card title="Due dates">
                        <Alert tone="info" title="No school year yet">
                            Due dates belong to a school year. Once one is set up, this is where
                            you say when each payment falls.
                        </Alert>
                    </Card>
                ) : (
                    <Card
                        title={schoolYear.name}
                        description={
                            datable === 0
                                ? 'Nothing to date yet.'
                                : unfinished === 0
                                  ? 'Every payment has a date.'
                                  : `${unfinished} ${unfinished === 1 ? 'payment has' : 'payments have'} no date yet. This year is unfinished.`
                        }
                        actions={<SchoolYearPicker current={schoolYear} years={schoolYears} />}
                    >
                        {copyFrom && (
                            <div className="mb-4">
                                <CopyPreviousYear
                                    previousYearName={copyFrom.name}
                                    schoolYearId={schoolYear.id}
                                    copyUrl={copyUrl}
                                    title={`Copy the dates from ${copyFrom.name}?`}
                                >
                                    Every date becomes last year&rsquo;s, moved on a year. It
                                    replaces whatever is here now, and each one is still worth
                                    checking.
                                </CopyPreviousYear>
                            </div>
                        )}

                        {rows.length === 0 ? (
                            <p className="text-muted-foreground text-sm">
                                Add a payment plan first, and its payments will show up here for
                                dating.
                            </p>
                        ) : (
                            <div className="space-y-5">
                                {rows.map((plan, index) => (
                                    <div key={plan.key}>
                                        {index > 0 && <Divider />}
                                        <div className={index > 0 ? 'pt-5' : ''}>
                                            <DueDatesForPlan
                                                plan={plan}
                                                onChange={(next) =>
                                                    setRows(replaceRow(rows, next))
                                                }
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                )}
            </div>
        </SchoolShell>
    );
}
