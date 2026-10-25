import { CapizWindow } from './CapizWindow';
import { playAt } from './geometry';
import { BRASS, ROOF, ROOF_DARK, WALL, WINDOW, WINDOW_LINE } from './paint';
import { SchoolBell } from './SchoolBell';

const WINDOWS = [330, 352, 414, 436];

interface SchoolhouseProps {
    /** Every step is done: the doors stand open. */
    ready: boolean;
    /** Play the opening: the bell rings and the doors swing open. Only on the visit it happened. */
    animate: boolean;
}

/**
 * The school at the top of the climb, drawn after the Gabaldon schoolhouses
 * of Philippine public schools: a long hip roof with tile lines, capiz
 * windows, and a central bay with its own gable, a round window and arched
 * double doors under a bell cupola.
 *
 * Shut until every step is done; then its doors stand open onto warm light.
 */
export function Schoolhouse({ ready, animate }: SchoolhouseProps) {
    return (
        <>
            <rect x="316" y="120" width="148" height="4" rx="1" className={ROOF_DARK} />
            <rect x="322" y="72" width="136" height="49" className={WALL} />
            {WINDOWS.map((x) => (
                <CapizWindow key={x} x={x} />
            ))}
            <path d="M314 74 L340 50 H440 L466 74Z" className={ROOF} />
            <path
                d="M331 58h118M323 66h134"
                strokeWidth="1"
                opacity="0.45"
                className="stroke-primary-800 dark:stroke-primary-700"
            />
            <rect x="312" y="72" width="156" height="4" rx="1.5" className={ROOF_DARK} />
            <SchoolBell ringing={animate} />
            <rect x="372" y="62" width="36" height="59" className={WALL} />
            <path d="M366 64 390 46 414 64z" className={ROOF_DARK} />
            <circle cx="390" cy="78" r="5" className={WINDOW} />
            <path d="M390 73v10M385 78h10" strokeWidth="0.8" className={WINDOW_LINE} />
            <Doors open={ready} animate={animate} />
        </>
    );
}

/*
 * Lamplight behind the doors is amber in every scheme: it is the warm glow
 * of an open school, not a brand colour. The doors swing open by narrowing
 * towards their hinges.
 */
function Doors({ open, animate }: { open: boolean; animate: boolean }) {
    const swing = open
        ? `[transform-box:fill-box] [transform:scaleX(0.18)] ${animate ? 'motion-safe:animate-door-open' : ''}`
        : '';
    const timing = open && animate ? playAt(2.3) : undefined;
    const leaf = 'fill-primary-800 dark:fill-primary-950';

    return (
        <>
            <path d="M381 121V105a9 9 0 0 1 18 0v16z" className="fill-amber-200 dark:fill-amber-300" />
            <path d="M381 121V105a9 9 0 0 1 9-9v25z" className={`origin-left ${leaf} ${swing}`} style={timing} />
            <path
                d="M390 96a9 9 0 0 1 9 9v16h-9z"
                strokeWidth="0.6"
                className={`origin-right stroke-primary-800 dark:stroke-primary-700 ${leaf} ${swing}`}
                style={timing}
            />
            <circle cx="388" cy="112" r="1" className={BRASS} />
            <circle cx="392" cy="112" r="1" className={BRASS} />
        </>
    );
}
