import { Head, Link, usePage } from '@inertiajs/react';
import { Alert, Breadcrumb } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import type { YearRecord } from './types';
import { YearPanel } from './YearPanel';

interface ShowProps {
    student: { name: string; number: string; birthdate: string; gender: string };
    /** The application the student came from, for staff who can read it. */
    applicationUrl: string | null;
    /** Newest school year first. */
    years: YearRecord[];
    can: { giveDiscounts: boolean };
    listUrl: string;
    logoutUrl: string;
}

/** Refusals that belong to the student rather than to one box on a form. */
const PAGE_ERRORS = ['enrollment', 'fees', 'discount_type_id'] as const;

/**
 * One student: each school year they take part in, with where they are
 * placed, what they owe and when, their discounts and the history.
 */
export default function Show(props: ShowProps) {
    const errors = usePage().props.errors as Record<string, string | undefined>;
    const refusals = PAGE_ERRORS.map((key) => errors[key]).filter(Boolean);

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={props.student.name} />

            <Breadcrumb
                crumbs={[{ label: 'Students', href: props.listUrl }, { label: props.student.name }]}
            />

            <h1 className="text-foreground mt-4 text-xl font-semibold">{props.student.name}</h1>
            <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                {props.student.number} &middot; {props.student.gender} &middot; Born{' '}
                {props.student.birthdate}
                {props.applicationUrl && (
                    <>
                        {' '}
                        &middot;{' '}
                        <Link href={props.applicationUrl} className="text-primary hover:underline">
                            View application
                        </Link>
                    </>
                )}
            </p>

            {refusals.map((message) => (
                <div key={message} className="mt-6">
                    <Alert tone="error" title="That could not be done">
                        {message}
                    </Alert>
                </div>
            ))}

            <div className="mt-6 space-y-10">
                {props.years.map((record) => (
                    <YearPanel
                        key={record.id}
                        record={record}
                        studentName={props.student.name}
                        canGiveDiscounts={props.can.giveDiscounts}
                    />
                ))}
            </div>
        </SchoolShell>
    );
}
