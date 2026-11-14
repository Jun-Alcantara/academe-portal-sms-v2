import { CircleAlert } from 'lucide-react';
import { useEffect, useRef, type ReactNode } from 'react';
import { Button } from './Button';

const NUDGE = 'unsaved-changes:nudge';

/**
 * Points at the unsaved-changes bar, if one is on screen, by shaking it.
 *
 * Returns whether a bar was there to shake, so a page leaving with work
 * unsaved can stop and let the bar do the talking, and fall back to the
 * browser's own question only on a screen that has no bar.
 */
export function nudgeUnsavedChangesBar(): boolean {
    return ! window.dispatchEvent(new Event(NUDGE, { cancelable: true }));
}

const shake: Keyframe[] = [
    { transform: 'translateX(0)' },
    { transform: 'translateX(-10px)' },
    { transform: 'translateX(10px)' },
    { transform: 'translateX(-8px)' },
    { transform: 'translateX(8px)' },
    { transform: 'translateX(-4px)' },
    { transform: 'translateX(0)' },
];

/**
 * A bar that slides up at the bottom of the screen while a page holds
 * changes nobody has saved yet: a coloured icon, a line saying so, and
 * Discard and Save.
 *
 * Fixed to the screen rather than placed on the page, so the Save button
 * is never a long scroll away on a tall list, and it cannot be missed on
 * the way out of the page: trying to leave shakes it instead of asking
 * in a pop-up. Nothing changed means no bar at all.
 *
 * The amber colours are Tailwind's own with dark values, as in Alert's
 * warning, since the token set has no warning colour.
 */
export function UnsavedChangesBar({
    saveLabel = 'Save',
    hint = 'Save them, or discard them to go back.',
    processing = false,
    onSave,
    onDiscard,
    children,
}: {
    /** What Save says, such as "Save 2 new, 3 changes". */
    saveLabel?: string;
    /** The small line under "You have unsaved changes". */
    hint?: string;
    processing?: boolean;
    onSave: () => void;
    onDiscard: () => void;
    /** Any other way to keep the changes, such as Save as draft, drawn before Save. */
    children?: ReactNode;
}) {
    const shaker = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const onNudge = (event: Event) => {
            event.preventDefault();

            if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                shaker.current?.animate(shake, { duration: 450, easing: 'ease-in-out' });
            }
        };

        window.addEventListener(NUDGE, onNudge);

        return () => window.removeEventListener(NUDGE, onNudge);
    }, []);

    return (
        <>
            {/* Room at the end of the page, so its last lines can scroll out
            from under the bar instead of hiding behind it. */}
            <div className="h-24" aria-hidden="true" />

            <div className="pointer-events-none fixed inset-x-0 bottom-6 z-50 flex justify-center px-4">
                <div ref={shaker} className="w-full max-w-3xl">
                    <div
                        role="status"
                        className="bg-card ring-card-line motion-safe:animate-slide-up pointer-events-auto flex w-full flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl px-4 py-3 shadow-xl ring-1"
                    >
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-300">
                            <CircleAlert className="size-5" aria-hidden="true" />
                        </span>

                        <div className="min-w-0 grow">
                            <p className="text-foreground text-sm font-semibold">
                                You have unsaved changes
                            </p>
                            <p className="text-muted-foreground text-xs">{hint}</p>
                        </div>

                        <div className="flex shrink-0 items-center gap-2">
                            <Button
                                variant="ghost-destructive"
                                onClick={onDiscard}
                                disabled={processing}
                            >
                                Discard
                            </Button>
                            {children}
                            <Button onClick={onSave} disabled={processing}>
                                {processing ? 'Saving…' : saveLabel}
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
