import { playAt } from './geometry';
import { BRASS, ROOF_DARK } from './paint';
import { PhilippineFlag } from './PhilippineFlag';

/** The flag goes up just after the student lands, and is quick about it. */
const RAISED_AT = 1.5;

/** It waves only once it has reached the top: the raise itself takes 1.2s. */
const WAVES_AT = RAISED_AT + 1.2;

interface FlagPoleProps {
    /** Every step is done: the flag flies at the top of the pole. */
    raised: boolean;
    /** Play the raising, on the visit it happened. */
    animate: boolean;
}

/**
 * The school's flagpole, with its rope and a brass finial. The flag only
 * appears on opening day, when every step is done, and then always at the
 * very top.
 *
 * Raised briskly, so it is never seen resting partway up (half-mast is for
 * mourning), and it waves twice at most before hanging still.
 */
export function FlagPole({ raised, animate }: FlagPoleProps) {
    return (
        <>
            <rect x="300" y="120" width="12" height="4" rx="1" className={ROOF_DARK} />
            <g strokeLinecap="round" className="stroke-muted-foreground">
                <line x1="306" y1="121" x2="306" y2="18" strokeWidth="2.2" />
                <line x1="307.7" y1="20" x2="307.7" y2="118" strokeWidth="0.7" opacity="0.7" />
            </g>
            <circle cx="306" cy="16" r="2.6" className={BRASS} />
            {raised && (
                <g transform="translate(308.4 21)">
                    <RaisedFlag animate={animate} />
                </g>
            )}
        </>
    );
}

/** The flag at the top of the pole: hauled up from the bottom, then waving from its hoist. */
function RaisedFlag({ animate }: { animate: boolean }) {
    return (
        <g
            className={animate ? 'motion-safe:animate-flag-raise' : undefined}
            style={animate ? playAt(RAISED_AT) : undefined}
        >
            <g
                className={`origin-left [transform-box:fill-box] ${animate ? 'motion-safe:animate-flag-wave' : ''}`}
                style={animate ? playAt(WAVES_AT) : undefined}
            >
                <PhilippineFlag />
            </g>
        </g>
    );
}
