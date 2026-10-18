import { router } from '@inertiajs/react';
import { Alert, Button } from '@/components/ui';

/**
 * The offer to fill this year's due dates from the year before, each moved
 * on a year.
 *
 * An offer and not a default. A date that filled itself in looks checked
 * when nobody has checked it, and nobody re-reads a field that is already
 * filled. So the school presses this, and the wording says plainly that
 * what lands still has to be read.
 *
 * Shown only when there is a year behind this one with dates to take, which
 * the server decides — a school's first year never sees it.
 */
export function CopyPreviousYear({
    previousYearName,
    schoolYearId,
    copyUrl,
}: {
    previousYearName: string;
    schoolYearId: number;
    copyUrl: string;
}) {
    return (
        <Alert tone="info" title={`Copy the dates from ${previousYearName}?`}>
            <div className="mt-1.5 flex flex-wrap items-center gap-3">
                <span>
                    Every date becomes last year&rsquo;s, moved on a year. It replaces whatever is
                    here now, and each one is still worth checking.
                </span>

                <Button
                    variant="secondary"
                    size="sm"
                    onClick={() =>
                        router.post(
                            copyUrl,
                            { school_year_id: schoolYearId },
                            { preserveScroll: true },
                        )
                    }
                >
                    Copy from {previousYearName}
                </Button>
            </div>
        </Alert>
    );
}
