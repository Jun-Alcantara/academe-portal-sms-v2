import { FOOT, GROUND, SLOPE } from './geometry';

/** Where the pencil starts (its eraser) and ends (its point), across the scene. */
const FROM = 40;
const TO = 296;

/** Its centre line runs this far below the inner corners of the steps. */
const BELOW = 5;

/**
 * A giant yellow pencil laid along the stairs, eraser at the bottom and
 * point up towards the school: the line the staircase was drawn from.
 *
 * It lies under the treads rather than standing above them as a handrail,
 * so it never cuts across the student, on any step, mid-hop or not. That
 * works for five steps or six, because the inner corners of the stairs
 * always fall on the same line.
 *
 * The pencil keeps a pencil's colours in every scheme (yellow body, pink
 * eraser and bare wood), a shade deeper at night to suit the sky. Its
 * point is the one exception: it takes the text colour, dark graphite by
 * day and pale at night, because a dark point would vanish into the hill
 * and sky behind it at night.
 */
export function StairPencil() {
    const startY = GROUND + BELOW - SLOPE * (FROM - FOOT);
    const length = (TO - FROM) * Math.hypot(1, SLOPE);
    const angle = (-Math.atan(SLOPE) * 180) / Math.PI;
    const body = length - 24;

    return (
        <g transform={`translate(${FROM} ${startY.toFixed(2)}) rotate(${angle.toFixed(2)})`}>
            <rect y="-3.5" width="10" height="7" rx="2" className="fill-rose-300 dark:fill-rose-400" />
            <rect x="9" y="-3.6" width="7" height="7.2" className="fill-primary-200 dark:fill-primary-300" />
            <path
                d="M11.3 -3.6v7.2M13.7 -3.6v7.2"
                strokeWidth="0.6"
                className="stroke-primary-300 dark:stroke-primary-700"
            />
            <rect x="16" y="-3.5" width={body - 16} height="7" className="fill-amber-300 dark:fill-amber-400" />
            <rect
                x="16"
                y="-0.6"
                width={body - 16}
                height="1.2"
                opacity="0.55"
                className="fill-amber-500 dark:fill-amber-600"
            />
            <path
                d={`M${body} -3.5 L${body + 17} -0.9 V0.9 L${body} 3.5Z`}
                className="fill-amber-100 dark:fill-amber-200"
            />
            <path d={`M${body + 17} -0.9 L${body + 24} 0 L${body + 17} 0.9Z`} className="fill-foreground" />
        </g>
    );
}
