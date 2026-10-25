import { playAt } from './geometry';

/** The jeepney sets off once the doors are opening, and is parked again inside two seconds. */
const ARRIVES_AT = 2.6;

/*
 * The body and roof are the scheme's own colours. The route sign is amber
 * and the stripe rose in every scheme, the way a jeepney is always painted
 * loud; each a shade lighter at night.
 */
const BODY = 'fill-primary-500 dark:fill-primary-400';
const ROOF = 'fill-primary-800 dark:fill-primary-700';
const GLASS = 'fill-primary-50 dark:fill-primary-950';
const SIGN = 'fill-amber-300 dark:fill-amber-200';
const CHROME = 'fill-border dark:fill-muted-foreground';

/**
 * A jeepney, the first ride of the school year: open side windows, a route
 * sign on the roof, a long hood with a chrome ornament, and a stripe along
 * its side. On opening day it drives in from the left, wheels spinning, and
 * parks on the road under the school.
 */
export function Jeepney({ animate }: { animate: boolean }) {
    return (
        <g transform="translate(356 286)">
            <g
                className={animate ? 'motion-safe:animate-jeepney-arrive' : undefined}
                style={animate ? playAt(ARRIVES_AT) : undefined}
            >
                <rect x="36" y="-4.5" width="15" height="4.8" rx="1" className={SIGN} />
                <rect x="9" width="46" height="3.6" rx="1.5" className={ROOF} />
                <rect x="7" y="3" width="49" height="15" rx="2" className={BODY} />
                {[0, 1, 2, 3, 4].map((pane) => (
                    <rect
                        key={pane}
                        x={11 + pane * 8.6}
                        y="5.5"
                        width="6.6"
                        height="6"
                        rx="1"
                        className={GLASS}
                    />
                ))}
                <path d="M56 3.4 L60.5 9 H56Z" className={GLASS} />
                <path d="M56 9h9a3 3 0 0 1 3 3v8H56z" className={BODY} />
                <path d="M62 9 l1.4 -3.2 1.4 3.2z" className={CHROME} />
                <rect x="7" y="15.4" width="61" height="1.8" className="fill-rose-500 dark:fill-rose-400" />
                <rect x="3" y="17.5" width="67" height="6.5" rx="2" className={ROOF} />
                <rect x="66.5" y="12.4" width="2.6" height="2.6" rx="0.8" className={SIGN} />
                <rect x="68" y="21" width="4.6" height="2.4" rx="1" className={CHROME} />
                <Wheel x={18} spinning={animate} />
                <Wheel x={57} spinning={animate} />
            </g>
        </g>
    );
}

function Wheel({ x, spinning }: { x: number; spinning: boolean }) {
    return (
        <g transform={`translate(${x} 24)`}>
            <g
                className={`origin-center [transform-box:fill-box] ${spinning ? 'motion-safe:animate-wheel-spin' : ''}`}
                style={spinning ? playAt(ARRIVES_AT) : undefined}
            >
                <circle r="5.2" className="fill-foreground dark:fill-primary-950" />
                <circle r="2" className={CHROME} />
                <path
                    d="M0 -3.6V3.6M-3.6 0H3.6"
                    strokeWidth="0.8"
                    className="stroke-border dark:stroke-muted-foreground"
                />
            </g>
        </g>
    );
}
