import { usePage } from '@inertiajs/react';
import { Alert, Button } from '@/components/ui';

/**
 * The top of a fee setup screen: what it is, and the one button that saves
 * it.
 *
 * Shared by both screens so they open the same way. The save button sits up
 * here rather than at the foot of a long list, where it would be out of
 * sight for most of the time the list is being worked on.
 */
export function FeesHeading({
    title,
    description,
    saveLabel,
    processing,
    onSave,
}: {
    title: string;
    description: string;
    saveLabel: string;
    processing: boolean;
    onSave: () => void;
}) {
    const status = usePage().props.flash.status;

    return (
        <>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">{title}</h1>
                    <p className="text-muted-foreground mt-1 max-w-2xl text-sm">{description}</p>
                </div>

                <Button onClick={onSave} disabled={processing}>
                    {processing ? 'Saving…' : saveLabel}
                </Button>
            </div>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}
        </>
    );
}
