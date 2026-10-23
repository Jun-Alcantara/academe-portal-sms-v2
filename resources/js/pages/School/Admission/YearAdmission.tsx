import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Switch } from '@/components/ui';
import type { AdmissionYear, Missing } from './types';

/**
 * One school year's admission switch, and what the year is still missing.
 *
 * The list means the same thing either way round. While admission is off
 * it is what stops it opening. Once it is on, it is what parents are not
 * offered until it is fixed.
 */
export function YearAdmission({ year }: { year: AdmissionYear }) {
    const [processing, setProcessing] = useState(false);

    const flip = (open: boolean) => {
        setProcessing(true);
        router.post(
            year.switchUrl,
            { open },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <div className="space-y-3 py-4 first:pt-0 last:pb-0">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <h3 className="text-foreground text-sm font-semibold">{year.name}</h3>
                    <Badge tone={year.statusLabel === 'Active' ? 'info' : 'neutral'}>
                        {year.statusLabel}
                    </Badge>
                </div>

                <Switch
                    id={`admission-${year.id}`}
                    label={year.open ? 'Taking applications' : 'Not taking applications'}
                    checked={year.open}
                    disabled={processing}
                    onChange={(event) => flip(event.target.checked)}
                />
            </div>

            {year.missing.length > 0 && (
                <Alert
                    tone="warning"
                    title={
                        year.open
                            ? 'Left off the form until fixed'
                            : 'Before admission can open, fix these'
                    }
                >
                    <MissingList missing={year.missing} />
                </Alert>
            )}
        </div>
    );
}

function MissingList({ missing }: { missing: Missing[] }) {
    return (
        <ul className="mt-1 list-disc space-y-0.5 ps-5">
            {missing.map((entry) => (
                <li key={entry.message}>
                    {entry.message}{' '}
                    <Link href={entry.url} className="font-medium underline underline-offset-2">
                        Fix it
                    </Link>
                </li>
            ))}
        </ul>
    );
}
