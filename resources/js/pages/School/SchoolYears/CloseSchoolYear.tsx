import { router } from '@inertiajs/react';
import { Button, Modal, usePrelineInit } from '@/components/ui';

/**
 * Closing the running school year, behind a warning that says what it means.
 *
 * Closing hands the school over in the same step — there is no separate
 * "start next year" — so the message names the year that is about to begin.
 * With nothing waiting there is nothing to hand over to, and the school
 * would be left with no running year, so closing is refused and the message
 * says what to do instead.
 *
 * The server refuses it too. The message here is a courtesy; the rule lives
 * in SchoolYearController::close.
 */
export function CloseSchoolYear({
    id,
    name,
    successorName,
    url,
}: {
    id: string;
    name: string;
    /** The year that would take over, or null if none is waiting. */
    successorName: string | null;
    url: string;
}) {
    usePrelineInit();

    return (
        <>
            <Button type="button" variant="secondary" size="sm" data-hs-overlay={`#${id}`}>
                Close this year
            </Button>

            {successorName === null ? (
                <Modal
                    id={id}
                    title={`Close ${name}?`}
                    description="Add next school year first. Closing hands your school straight over to it, and without one your school would be left with no year running."
                    footer={
                        <Button variant="secondary" data-hs-overlay={`#${id}`}>
                            Close this message
                        </Button>
                    }
                />
            ) : (
                <Modal
                    id={id}
                    title={`Close ${name}?`}
                    description={
                        <>
                            <span className="block">
                                Its records are settled for good, and it cannot be reopened.
                            </span>
                            <span className="mt-2 block">
                                <strong>{successorName}</strong> becomes your school year straight
                                away.
                            </span>
                        </>
                    }
                    footer={
                        <>
                            <Button variant="secondary" data-hs-overlay={`#${id}`}>
                                Cancel
                            </Button>
                            <Button
                                variant="destructive"
                                data-hs-overlay={`#${id}`}
                                onClick={() => router.post(url, {}, { preserveScroll: true })}
                            >
                                Close {name}
                            </Button>
                        </>
                    }
                />
            )}
        </>
    );
}
