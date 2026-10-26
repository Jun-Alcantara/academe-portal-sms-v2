import { playAt, sunAt } from './geometry';

/** Stars, shown only at night: x, y and radius. */
const STARS: [number, number, number][] = [
    [22, 34, 1.1],
    [72, 20, 0.9],
    [48, -52, 1.2],
    [104, -64, 0.9],
    [246, -58, 1.1],
    [318, -40, 0.8],
    [430, -62, 1],
    [470, -20, 0.8],
    [196, -12, 0.9],
    [118, 44, 1.2],
    [160, 16, 0.8],
    [214, 30, 1],
    [262, 14, 1.2],
    [282, 56, 0.8],
    [34, 96, 0.8],
    [196, 104, 0.9],
];

/** Clouds: x, y and size. */
const CLOUDS: [number, number, number][] = [
    [172, -30, 1.05],
    [222, 40, 0.8],
    [20, -54, 0.7],
    [400, -46, 0.75],
];

const BACK_PALM_FRONDS = [
    'q-12 -6 -24 3',
    'q12 -7 25 1',
    'q-7 -11 -17 -12',
    'q6 -11 16 -13',
    'q-14 2 -20 13',
    'q13 2 19 12',
];

interface SceneBackdropProps {
    done: number;
    total: number;
    /** The count last seen. When lower, the sun climbs from where it was. */
    previous: number;
}

/**
 * The sky behind the climb: the sun, clouds, the far hills and a palm
 * behind the school. At night (dark mode) the sun becomes a crescent moon
 * among stars.
 *
 * The sun climbs a notch along its arc for every step built, so the time of
 * day is progress too: dawn at none, high noon when the school is ready.
 */
export function SceneBackdrop({ done, total, previous }: SceneBackdropProps) {
    return (
        <>
            <rect y="-80" width="480" height="400" className="fill-primary-50 dark:fill-primary-950" />
            <g className="hidden fill-primary-200 opacity-75 dark:inline">
                {STARS.map(([x, y, radius]) => (
                    <circle key={`${x},${y}`} cx={x} cy={y} r={radius} />
                ))}
            </g>
            <Sun done={done} total={total} previous={previous} />
            {CLOUDS.map(([x, y, size]) => (
                <g
                    key={`${x},${y}`}
                    transform={`translate(${x} ${y}) scale(${size})`}
                    className="fill-card dark:fill-primary-900"
                >
                    <circle cx="10" cy="10" r="7" />
                    <circle cx="21" cy="6" r="9" />
                    <circle cx="32" cy="10" r="7" />
                    <rect x="10" y="9" width="22" height="8" />
                </g>
            ))}
            <path
                d="M0 238 Q34 206 74 226 T156 214 T236 222 T318 196 T400 206 T480 192 V320 H0Z"
                className="fill-primary-100 dark:fill-primary-900"
            />
            <g fill="none" strokeLinecap="round" className="stroke-primary-300 dark:stroke-primary-700">
                <path d="M458 124 Q452 84 450 40" strokeWidth="3.6" />
                <g strokeWidth="3.2">
                    {BACK_PALM_FRONDS.map((frond) => (
                        <path key={frond} d={`M450 40 ${frond}`} />
                    ))}
                </g>
            </g>
        </>
    );
}

/*
 * Amber rather than a scheme colour: the sun is yellow in every scheme. At
 * night it pales to moonlight, and a disc of night sky over one side cuts
 * it to a crescent.
 */
function Sun({ done, total, previous }: SceneBackdropProps) {
    const here = sunAt(done, total);
    const from = sunAt(previous, total);
    const rising = done > previous;

    return (
        <g transform={`translate(${here.x} ${here.y})`}>
            <g
                className={rising ? 'motion-safe:animate-sky-rise' : undefined}
                style={
                    rising
                        ? playAt(0.3, { '--sky-x': `${from.x - here.x}px`, '--sky-y': `${from.y - here.y}px` })
                        : undefined
                }
            >
                <circle r="27" className="fill-amber-200 opacity-40 dark:fill-amber-100" />
                <circle r="17" className="fill-amber-300 dark:fill-amber-100" />
                <circle cx="7" cy="-5" r="14" className="hidden fill-primary-950 dark:inline" />
            </g>
        </g>
    );
}
