import type { Stairs } from './geometry';
import { playAt } from './geometry';

/*
 * New steps rise one after another, a beat apart, from RISE_AT. However
 * many there are, the last starts within RISE_SPREAD seconds, so it is up
 * (about 1.45s in) before the student lands on it (about 1.6s in).
 */
const RISE_AT = 0.3;
const RISE_GAP = 0.2;
const RISE_SPREAD = 0.6;

interface StaircaseProps {
    stairs: Stairs;
    done: number;
    /** The count last seen. Steps built since rise out of the ground. */
    previous: number;
    /** A clip path cut at the ground line, so a rising step appears to come up out of it. */
    clipId: string;
}

/**
 * The stairs up to the school, one per step of the list.
 *
 * The stairs count, they do not match: step two is built once any two
 * things are done, whichever two. A step not built yet is a dashed outline,
 * like a plan of what is still to come, and a newly built one rises up into
 * its outline, with a little sparkle where the student will land.
 */
export function Staircase({ stairs, done, previous, clipId }: StaircaseProps) {
    const all = Array.from({ length: stairs.count }, (_, index) => index + 1);
    const before = Math.min(previous, done);

    return (
        <>
            {all
                .filter((step) => step > before)
                .map((step) => (
                    <Outline key={step} stairs={stairs} step={step} />
                ))}
            {all
                .filter((step) => step <= done)
                .map((step) =>
                    step > before ? (
                        <g key={step} clipPath={`url(#${clipId})`}>
                            <g
                                className="motion-safe:animate-step-rise"
                                style={playAt(riseAt(step - before - 1, done - before), {
                                    '--rise': `${stairs.height * step + 6}px`,
                                })}
                            >
                                <Block stairs={stairs} step={step} />
                            </g>
                        </g>
                    ) : (
                        <Block key={step} stairs={stairs} step={step} />
                    ),
                )}
            {done > before && <Sparkle x={stairs.standX(done)} y={stairs.topOf(done) - 4} />}
        </>
    );
}

/** When the `order`th of `count` new steps starts to rise, counting from 0. */
function riseAt(order: number, count: number): number {
    const gap = count > 1 ? Math.min(RISE_GAP, RISE_SPREAD / (count - 1)) : 0;

    return RISE_AT + order * gap;
}

/** A built step: solid, with a lighter nosing along its tread and a darker seam at its edge. */
function Block({ stairs, step }: { stairs: Stairs; step: number }) {
    const x = stairs.leftOf(step);
    const y = stairs.topOf(step);
    const height = stairs.height * step;

    return (
        <>
            <rect x={x} y={y} width={stairs.width} height={height} className="fill-primary-600 dark:fill-primary-500" />
            <rect x={x} y={y} width={stairs.width} height="5" className="fill-primary-400 dark:fill-primary-300" />
            <rect x={x} y={y} width="1.5" height={height} className="fill-primary-700 dark:fill-primary-600" />
        </>
    );
}

function Outline({ stairs, step }: { stairs: Stairs; step: number }) {
    return (
        <rect
            x={stairs.leftOf(step) + 0.75}
            y={stairs.topOf(step) + 0.75}
            width={stairs.width - 1.5}
            height={stairs.height * step - 0.75}
            rx="1.5"
            strokeWidth="1.5"
            strokeDasharray="4 3"
            className="fill-card stroke-primary-300 dark:fill-primary-950 dark:stroke-primary-700"
        />
    );
}

/* Amber dashes, the same in every scheme: a sparkle is a flash of light. */
function Sparkle({ x, y }: { x: number; y: number }) {
    return (
        <g
            strokeWidth="2"
            strokeLinecap="round"
            className="origin-bottom stroke-amber-500 opacity-0 [transform-box:fill-box] motion-safe:animate-sparkle dark:stroke-amber-300"
            style={playAt(0.95)}
        >
            <path d={`M${x - 12} ${y - 2}l-6 -4M${x} ${y - 8}v-7M${x + 12} ${y - 2}l6 -4`} />
        </g>
    );
}
