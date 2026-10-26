import type { CSSProperties, HTMLAttributes } from 'react';

type MeterSize = 'md' | 'sm';

/*
 * The shortest and tallest bar at each size, in pixels. Bars in between
 * climb evenly from one to the other, so a meter of five steps and one of
 * six are the same height and only their notches differ.
 */
const sizes: Record<MeterSize, { row: string; bar: string; low: number; high: number }> = {
    md: { row: 'h-[23px] gap-[3px]', bar: 'w-1.5 rounded-[2px]', low: 8, high: 23 },
    sm: { row: 'h-4 gap-0.5', bar: 'w-1 rounded-[1.5px]', low: 6, high: 16 },
};

interface StairMeterProps {
    done: number;
    total: number;
    /** The count shown last time. Bars after it, up to `done`, grow into place. */
    previous?: number;
    size?: MeterSize;
    /**
     * The id of the heading that names what is being measured. Given one, the
     * meter is announced as a progress bar; without one it is decoration, for
     * a place where the count is already written out beside it.
     */
    labelledBy?: string;
}

/**
 * Progress as a little staircase: one bar per step, each a notch taller than
 * the last, filled in as steps get done.
 *
 * A plain bar says "40%"; a staircase says "two of five things", which is
 * what a checklist actually is. Steps that were finished since the last
 * visit grow up from the bottom, after a beat, so the eye has time to land.
 */
export function StairMeter({ done, total, previous = done, size = 'md', labelledBy }: StairMeterProps) {
    const look = sizes[size];
    const steps = Array.from({ length: total }, (_, index) => index + 1);

    const meaning: HTMLAttributes<HTMLSpanElement> = labelledBy
        ? {
              role: 'progressbar',
              'aria-labelledby': labelledBy,
              'aria-valuemin': 0,
              'aria-valuemax': total,
              'aria-valuenow': done,
              'aria-valuetext': `${done} of ${total} done`,
          }
        : { 'aria-hidden': true };

    return (
        <span className={`inline-flex shrink-0 items-end ${look.row}`} {...meaning}>
            {steps.map((step) => (
                <span
                    key={step}
                    className={`bg-border relative overflow-hidden ${look.bar}`}
                    style={{ height: heightOf(step, total, look.low, look.high) }}
                >
                    {step <= done && <Fill fresh={step > previous} order={step - previous} />}
                </span>
            ))}
        </span>
    );
}

function Fill({ fresh, order }: { fresh: boolean; order: number }) {
    const growing: CSSProperties | undefined = fresh
        ? { animationDelay: `${0.95 + (order - 1) * 0.08}s` }
        : undefined;

    return (
        <span
            className={`bg-primary absolute inset-0 origin-bottom ${fresh ? 'motion-safe:animate-meter-fill' : ''}`}
            style={growing}
        />
    );
}

function heightOf(step: number, total: number, low: number, high: number): number {
    if (total <= 1) {
        return high;
    }

    return low + ((step - 1) * (high - low)) / (total - 1);
}
