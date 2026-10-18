import type { ReactNode } from 'react';

/**
 * The row of buttons that act on the card below it.
 *
 * Right above the card, so it reads as belonging to what it acts on
 * rather than to the heading above.
 *
 * Two sides, and the split is what each kind of button is for. On the
 * left, the ones that add to the list — reached for constantly, and found
 * in the same place whatever else is on screen. On the right, the ones
 * that finish or leave: Save, Discard, and whatever navigates away.
 *
 * Order on the right matters. Anything always on screen — Manage due
 * dates, Back — goes LAST, so it keeps its spot whether or not Save and
 * Discard are showing. A button that moves every time something else
 * appears is a button you have to look for twice.
 *
 * Every button in here is the same size on purpose. A small Discard
 * beside a full-size Save makes the row grow the moment Save appears,
 * and the whole card below it jumps down — which is exactly when
 * somebody is reading it.
 *
 * The row keeps its spacing when one side is empty, so nothing below it
 * shifts when a Save button turns up.
 */
export function FeesActions({ left, children }: { left?: ReactNode; children?: ReactNode }) {
    return (
        <div className="mt-5 mb-2 flex flex-wrap items-center justify-between gap-2">
            <div className="flex flex-wrap items-center gap-1.5">{left}</div>
            <div className="flex flex-wrap items-center gap-2">{children}</div>
        </div>
    );
}
