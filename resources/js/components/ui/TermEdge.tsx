import { useRef } from 'react';

/** Which side of its line a handle sits on: an end inside its term on the left, a start on the right. */
const sides = {
    end: '-translate-x-full justify-end',
    start: 'justify-start',
};

/**
 * A handle on the line where a term starts or ends, to drag it to another
 * school day. Where two terms meet, the end of one and the start of the next
 * sit side by side on the same line, each half of it grabbable on its own.
 *
 * It works in "gaps": gap 0 is before the first school day, gap N after the
 * last, and a term runs from one gap to the next. Arrow keys move it one
 * school day at a time.
 */
export function TermEdge({
    gap,
    side,
    dayCount,
    lowest,
    highest,
    label,
    onMove,
}: {
    gap: number;
    side: keyof typeof sides;
    dayCount: number;
    /** How far it may go either way, so no term shrinks below one day or leaves the year. */
    lowest: number;
    highest: number;
    label: string;
    onMove: (gap: number) => void;
}) {
    const dragging = useRef(false);
    const clamp = (value: number) => Math.min(Math.max(value, lowest), highest);

    const gapAt = (event: React.PointerEvent<HTMLSpanElement>) => {
        const track = event.currentTarget.closest('[data-track]')?.getBoundingClientRect();

        return track ? Math.round(((event.clientX - track.left) / track.width) * dayCount) : gap;
    };

    const move = (next: number) => {
        const clamped = clamp(next);

        if (clamped !== gap) {
            onMove(clamped);
        }
    };

    return (
        <span
            role="slider"
            tabIndex={0}
            aria-label={label}
            aria-valuemin={lowest}
            aria-valuemax={highest}
            aria-valuenow={gap}
            className={`group absolute inset-y-0 z-10 flex w-2 cursor-ew-resize touch-none outline-none ${sides[side]}`}
            style={{ left: `${(gap / dayCount) * 100}%` }}
            onPointerDown={(event) => {
                dragging.current = true;
                event.currentTarget.setPointerCapture(event.pointerId);
            }}
            onPointerMove={(event) => dragging.current && move(gapAt(event))}
            onPointerUp={() => (dragging.current = false)}
            onPointerCancel={() => (dragging.current = false)}
            onKeyDown={(event) => {
                const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];

                if (step) {
                    event.preventDefault();
                    move(gap + step);
                }
            }}
        >
            <span className="bg-foreground/0 group-hover:bg-foreground/70 group-focus-visible:bg-ring my-0.5 w-1 rounded-full transition-colors" />
        </span>
    );
}
