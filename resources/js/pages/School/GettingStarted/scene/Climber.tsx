import { playAt } from './geometry';

type ArmPose = 'down' | 'up' | 'waving';

/*
 * The right arm, resting down, raised in a wave, or raised and waving. The
 * raised pose is written as a whole transform rather than with Tailwind's
 * rotate utility, which sets a separate property that the wave's keyframes
 * would add to instead of replace.
 */
const arms: Record<ArmPose, string> = {
    down: '',
    up: '[transform:rotate(-150deg)]',
    waving: '[transform:rotate(-150deg)] motion-safe:animate-arm-wave',
};

/** The arm goes up as the student lands on the top step, then waves. */
const WAVE_AT = { animationDelay: '1.75s, 2.05s' };

interface ClimberProps {
    /** Where the student's feet are. */
    x: number;
    y: number;
    /** Where the hop starts from, relative to the feet. Leave out to stand still. */
    from?: { x: number; y: number };
    arm: ArmPose;
}

/*
 * A uniform in every scheme: a white polo (pale at night), dark trousers,
 * shoes, short dark hair, a rose backpack and warm brown skin. Skin and the
 * backpack are fixed colours, a shade lighter at night so they do not sink
 * into the dark sky. Hair and shoes go a fixed near-black at night, because
 * the scheme's darkest shade is the night sky itself and they would vanish
 * into it; the shadow underfoot goes black for the same reason.
 */
const SHIRT = 'fill-card stroke-primary-300 dark:fill-primary-50 dark:stroke-primary-200';
const PANTS = 'fill-primary-900 dark:fill-primary-700';
const HAIR = 'fill-primary-950 dark:fill-gray-950';
const SKIN = 'fill-amber-700 dark:fill-amber-600';

/**
 * The student climbing to the school, standing on the highest step built.
 *
 * When steps were finished since the last visit, they crouch, leap in an arc
 * from where they stood and land with a squash. On the top step, on opening
 * day, they raise an arm and wave.
 */
export function Climber({ x, y, from, arm }: ClimberProps) {
    return (
        <g transform={`translate(${x.toFixed(2)} ${y.toFixed(2)})`}>
            <g
                className={from ? 'origin-bottom [transform-box:fill-box] motion-safe:animate-climber-hop' : undefined}
                style={from ? playAt(1, { '--hop-x': `${from.x}px`, '--hop-y': `${from.y}px` }) : undefined}
            >
                <Student arm={arm} />
            </g>
        </g>
    );
}

/** The student drawn standing at the origin, feet on the line. */
function Student({ arm }: { arm: ArmPose }) {
    return (
        <g transform="scale(1.22)">
            <ellipse cy="0.6" rx="8.5" ry="1.8" className="fill-primary-950 opacity-[0.18] dark:fill-black" />
            <rect x="-4.6" y="-10" width="3.6" height="10" rx="1.4" className={PANTS} />
            <rect x="1" y="-10" width="3.6" height="10" rx="1.4" className={PANTS} />
            <rect x="-5" y="-2" width="5" height="2.4" rx="1.1" className={HAIR} />
            <rect x="0.7" y="-2" width="5" height="2.4" rx="1.1" className={HAIR} />
            <rect x="-10.8" y="-22" width="7" height="12" rx="2.5" className="fill-rose-500 dark:fill-rose-400" />
            <rect x="-6.2" y="-22.5" width="12.4" height="13.5" rx="4" strokeWidth="0.9" className={SHIRT} />
            <path d="M-2.4 -22.3 L0 -19.4 L2.4 -22.3" fill="none" strokeWidth="0.9" className={SHIRT} />
            <path
                d="M-5 -21.4 C-3.8 -17 -3.6 -14 -4.6 -10.8"
                fill="none"
                strokeWidth="1.6"
                strokeLinecap="round"
                className="stroke-rose-700 dark:stroke-rose-600"
            />
            <Arm pose={arm} />
            <circle cx="0.4" cy="-28" r="5.6" className={SKIN} />
            <path
                d="M-5.4 -28.6a5.8 5.8 0 0 1 11.4 -1.2c-2.8 -.6 -5.2 .2 -7 1.8c-1.2 1 -2.6 1.2 -4.4 -.6z"
                className={HAIR}
            />
            <circle cx="3.3" cy="-28.2" r="0.8" className={HAIR} />
        </g>
    );
}

/** The right arm, turning at the shoulder. */
function Arm({ pose }: { pose: ArmPose }) {
    return (
        <g
            className={`[transform-box:fill-box] [transform-origin:50%_8%] ${arms[pose]}`}
            style={pose === 'waving' ? WAVE_AT : undefined}
        >
            <rect x="3.6" y="-21" width="3.2" height="9.5" rx="1.6" strokeWidth="0.9" className={SHIRT} />
            <circle cx="5.2" cy="-11.2" r="1.7" className={SKIN} />
        </g>
    );
}
