import type { Page } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Alert, Button } from '@/components/ui';

/**
 * The offer to fill this school year from the year before it. Used by the
 * payment plans screen, for due dates, and by the schedule of fees.
 *
 * An offer and not a default, in both places. Anything that filled itself
 * in looks checked when nobody has checked it, and nobody re-reads a field
 * that is already filled. So the school presses this, and what lands is
 * still the school's to read.
 *
 * Shown only when there is a year behind this one with something to take,
 * which the server decides. A school's first year never sees it.
 *
 * The wording is the screen's, because what is being copied is the screen's
 * business: a date moved on a year is not the same promise as a price
 * carried across unchanged.
 */
export function CopyPreviousYear({
    previousYearName,
    schoolYearId,
    copyUrl,
    title,
    onCopied,
    blocked,
    children,
}: {
    previousYearName: string;
    schoolYearId: number;
    copyUrl: string;
    title: string;
    /**
     * For a screen that holds its own working copy of what was copied into.
     * A post keeps the page's state, so such a screen would otherwise go on
     * showing the old values under a message saying they were replaced.
     */
    onCopied?: (page: Page) => void;
    /**
     * Why it cannot be pressed right now, said beside the button. For a
     * screen with unsaved edits the copy would land under, or wipe.
     */
    blocked?: string;
    /** What the copy will do, said plainly, in the screen's own words. */
    children: ReactNode;
}) {
    return (
        <Alert tone="info" title={title}>
            <div className="mt-1.5 flex flex-wrap items-center gap-3">
                <span>{children}</span>

                <Button
                    variant="secondary"
                    size="sm"
                    disabled={blocked !== undefined}
                    onClick={() =>
                        router.post(
                            copyUrl,
                            { school_year_id: schoolYearId },
                            { preserveScroll: true, onSuccess: onCopied },
                        )
                    }
                >
                    Copy from {previousYearName}
                </Button>

                {blocked && <span className="text-xs">{blocked}</span>}
            </div>
        </Alert>
    );
}
