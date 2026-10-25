import { GROUND } from './geometry';

const FRONT_PALM_FRONDS = [
    'q-15 -8 -30 4',
    'q15 -9 31 2',
    'q-9 -14 -21 -15',
    'q8 -14 20 -16',
    'q-17 3 -25 17',
    'q16 3 24 16',
];

/**
 * The ground of the scene: the hill the school stands on, a nearer mound
 * with a coconut palm, a few bushes, the strip of grass the stairs rise
 * from, and the road along the bottom where the jeepney parks.
 */
export function SceneHill() {
    return (
        <>
            <path
                d="M150 320 C196 298 248 214 272 152 C280 132 290 124 306 123 C372 120 430 121 480 128 V320Z"
                className="fill-primary-200 dark:fill-primary-800"
            />
            <path
                d="M296 320 C326 240 396 216 480 212 V320Z"
                className="fill-primary-300/45 dark:fill-primary-700/55"
            />
            <g fill="none" strokeLinecap="round" className="stroke-primary-400 dark:stroke-primary-600">
                <path d="M458 266 Q449 226 444 182" strokeWidth="4.6" />
                <g strokeWidth="4">
                    {FRONT_PALM_FRONDS.map((frond) => (
                        <path key={frond} d={`M444 182 ${frond}`} />
                    ))}
                </g>
            </g>
            {/* Coconuts are brown in every scheme; a shade lighter at night so they still show. */}
            <g className="fill-amber-700 dark:fill-amber-600">
                <circle cx="440.5" cy="186" r="2.6" />
                <circle cx="446.5" cy="187" r="2.6" />
            </g>
            <g className="fill-primary-300 dark:fill-primary-700">
                <circle cx="466" cy="121" r="6.5" />
                <circle cx="475" cy="118" r="7.5" />
                <circle cx="318" cy="121" r="4.5" />
            </g>
            <rect y={GROUND} width="480" height="8" className="fill-primary-200 dark:fill-primary-800" />
            <rect y="300" width="480" height="20" className="fill-border" />
            <path
                d="M0 310H480"
                strokeWidth="1.6"
                strokeDasharray="12 10"
                className="stroke-card dark:stroke-muted-foreground"
            />
        </>
    );
}
