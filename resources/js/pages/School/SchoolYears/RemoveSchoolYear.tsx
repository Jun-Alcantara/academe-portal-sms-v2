import { router } from '@inertiajs/react';
import { Button, Modal, usePrelineInit } from '@/components/ui';

/**
 * Removing a school year that has not started yet.
 *
 * Only an upcoming year can go: an active one is what the school is running
 * on, and a closed one is settled for good. Whatever was set up against it
 * goes with it, so the warning says what that is and how many before anything
 * happens.
 */
export function RemoveSchoolYear({
    id,
    name,
    sectionCount,
    dueDateCount,
    url,
}: {
    id: string;
    name: string;
    sectionCount: number;
    dueDateCount: number;
    url: string;
}) {
    usePrelineInit();

    return (
        <>
            <Button
                type="button"
                variant="ghost-destructive"
                size="sm"
                data-hs-overlay={`#${id}`}
            >
                Remove
            </Button>

            <Modal
                id={id}
                title={`Remove ${name}?`}
                description={
                    <Consequence sectionCount={sectionCount} dueDateCount={dueDateCount} />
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
                            Remove {name}
                        </Button>
                    </>
                }
            />
        </>
    );
}

/** What the school is about to lose, in its own words. */
function Consequence({
    sectionCount,
    dueDateCount,
}: {
    sectionCount: number;
    dueDateCount: number;
}) {
    const relied = [
        sectionCount > 0 ? `${sectionCount} ${sectionCount === 1 ? 'section' : 'sections'}` : null,
        dueDateCount > 0 ? `${dueDateCount} ${dueDateCount === 1 ? 'due date' : 'due dates'}` : null,
    ].filter((entry): entry is string => entry !== null);

    if (relied.length === 0) {
        return <>Nothing has been set up against it yet, so it will be removed for good.</>;
    }

    return (
        <>
            <span className="block">Set up against it so far:</span>
            <ul className="mt-1.5 list-disc space-y-0.5 ps-5">
                {relied.map((entry) => (
                    <li key={entry}>{entry}</li>
                ))}
            </ul>
            <span className="mt-2 block">All of it is removed with the school year.</span>
        </>
    );
}
