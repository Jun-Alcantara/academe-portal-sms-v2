import { playAt } from './geometry';

type Point = [number, number];

/** The two strings, each a gentle curve: where it starts, the pull of its sag, where it ends. */
const STRINGS: [Point, Point, Point][] = [
    [[307, 58], [342, 70], [380, 40]],
    [[400, 40], [440, 64], [478, 56]],
];

const PER_STRING = 7;

/*
 * Fiesta colours, in turn. Rose and amber are fixed (banderitas are
 * bright whatever the scheme), each a shade lighter at night so they still
 * show against the dark sky; the others are the scheme's own.
 */
const COLOURS = [
    'fill-rose-400 dark:fill-rose-300',
    'fill-amber-300 dark:fill-amber-200',
    'fill-chart-3',
    'fill-primary',
    'fill-chart-6',
];

/**
 * Two strings of banderitas, the little triangular pennants strung up for a
 * fiesta, from the flagpole to the cupola and on to the palm. They appear on
 * opening day, dropping into place one after another.
 */
export function Banderitas({ animate }: { animate: boolean }) {
    return (
        <>
            {STRINGS.map((curve, string) => (
                <g key={string}>
                    <path
                        d={`M${curve[0].join(' ')} Q${curve[1].join(' ')} ${curve[2].join(' ')}`}
                        fill="none"
                        strokeWidth="0.7"
                        className="stroke-muted-foreground"
                    />
                    {Array.from({ length: PER_STRING }, (_, place) => (
                        <Pennant
                            key={place}
                            at={pointOn(curve, 0.09 + place * 0.135)}
                            order={string * PER_STRING + place}
                            animate={animate}
                        />
                    ))}
                </g>
            ))}
        </>
    );
}

/** One pennant, hanging from its point on the string. They drop in one after another, in `order`. */
function Pennant({ at: [x, y], order, animate }: { at: Point; order: number; animate: boolean }) {
    return (
        <g transform={`translate(${x.toFixed(1)} ${y.toFixed(1)})`}>
            <path
                d="M-3.6 0H3.6L0 9Z"
                className={`[transform-box:fill-box] [transform-origin:50%_0] ${COLOURS[order % COLOURS.length]} ${animate ? 'motion-safe:animate-bunting-drop' : ''}`}
                style={animate ? playAt(2.5 + order * 0.07) : undefined}
            />
        </g>
    );
}

/** The point a share `t` of the way along a quadratic curve. */
function pointOn([start, pull, end]: [Point, Point, Point], t: number): Point {
    const u = 1 - t;

    return [
        u * u * start[0] + 2 * u * t * pull[0] + t * t * end[0],
        u * u * start[1] + 2 * u * t * pull[1] + t * t * end[1],
    ];
}
