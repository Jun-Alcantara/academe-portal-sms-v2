import { router } from '@inertiajs/react';
import { Button, Modal, usePrelineInit } from '@/components/ui';
import type { Dependant, PageAnswer } from './types';

/**
 * Removing a fee item or a payment plan, behind a warning that says what
 * relies on it.
 *
 * Nothing is ever removed silently, and what happens next depends on that
 * same count: nothing relies on it, so it goes for good; something does, so
 * it is hidden instead and every price list and student already pointing at
 * it is left exactly as it was.
 *
 * The server decides which of those two it is — this only says so. A warning
 * is not what keeps the rule.
 */
export function RemoveWithDependants({
    id,
    /** "fee item" or "payment plan", as it reads in a sentence. */
    what,
    name,
    dependants,
    url,
    onRemoved,
}: {
    id: string;
    what: string;
    name: string;
    dependants: Dependant[];
    url: string;
    onRemoved: (page: PageAnswer) => void;
}) {
    /*
     * The panel this sits in is keyed to the row being edited, so picking
     * another row — or saving, which renames the keys — gives React a brand
     * new modal element. Preline wired itself to the old one and would not
     * know about this one, leaving a button that does nothing at all.
     */
    usePrelineInit();

    const shown = name.trim() === '' ? `this ${what}` : name;

    return (
        <>
            <Button type="button" variant="ghost-destructive" size="sm" data-hs-overlay={`#${id}`}>
                Remove this {what}
            </Button>

            <Modal
                id={id}
                title={`Remove ${shown}?`}
                description={<Consequence what={what} dependants={dependants} />}
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay={`#${id}`}>
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            data-hs-overlay={`#${id}`}
                            onClick={() =>
                                router.post(url, {}, { preserveScroll: true, onSuccess: onRemoved })
                            }
                        >
                            Remove {what}
                        </Button>
                    </>
                }
            />
        </>
    );
}

/** What the school is about to disturb, in its own words. */
function Consequence({ what, dependants }: { what: string; dependants: Dependant[] }) {
    if (dependants.length === 0) {
        return <>Nothing uses it yet, so it will be removed for good.</>;
    }

    return (
        <>
            <span className="block">It is used by:</span>
            <ul className="mt-1.5 list-disc space-y-0.5 ps-5">
                {dependants.map((dependant) => (
                    <li key={dependant.label}>
                        {dependant.count} {dependant.label}
                    </li>
                ))}
            </ul>
            <span className="mt-2 block">
                All of those stay exactly as they are. The {what} simply stops being offered
                anywhere new.
            </span>
        </>
    );
}
