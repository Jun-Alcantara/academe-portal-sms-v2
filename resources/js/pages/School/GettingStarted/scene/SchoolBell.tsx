import { playAt } from './geometry';
import { BRASS, BRASS_DARK, BRASS_LINE, ROOF, ROOF_DARK, WALL } from './paint';

/** Sound arcs either side of the bell, inner pair then outer. */
const WAVES = ['M376.5 31q-3.5 6 0 12', 'M403.5 31q3.5 6 0 12', 'M371.5 28q-5.5 9 0 18', 'M408.5 28q5.5 9 0 18'];

/** When the bell starts to swing: just after the student lands on the top step. */
const RINGS_AT = 1.9;

/**
 * The cupola on the schoolhouse roof, with its brass bell in an arched
 * opening, a pointed roof and a finial. No cross: a public school is
 * secular.
 *
 * On opening day the bell swings three times, with sound arcs pulsing out
 * either side, and then hangs still.
 */
export function SchoolBell({ ringing }: { ringing: boolean }) {
    return (
        <>
            <rect x="380" y="24" width="20" height="34" className={WALL} />
            <path d="M384 48V36a6 6 0 0 1 12 0v12z" className={ROOF_DARK} />
            <line x1="390" y1="30.5" x2="390" y2="33.4" strokeWidth="1.2" className={BRASS_LINE} />
            <g
                className={`[transform-box:fill-box] [transform-origin:50%_0] ${ringing ? 'motion-safe:animate-bell-ring' : ''}`}
                style={ringing ? playAt(RINGS_AT) : undefined}
            >
                <path
                    d="M390 33c-3.6 0-5 3-5 6.6v2.4l-1.8 2.4h13.6l-1.8-2.4v-2.4c0-3.6-1.4-6.6-5-6.6z"
                    className={BRASS}
                />
                <circle cx="390" cy="45.8" r="1.5" className={BRASS_DARK} />
            </g>
            {ringing && (
                <g fill="none" strokeWidth="1.4" strokeLinecap="round" className={BRASS_LINE}>
                    {WAVES.map((wave) => (
                        <path
                            key={wave}
                            d={wave}
                            className="origin-center opacity-0 [transform-box:fill-box] motion-safe:animate-ring-wave"
                            style={playAt(RINGS_AT)}
                        />
                    ))}
                </g>
            )}
            <path d="M376 26 390 10 404 26z" className={ROOF} />
            <circle cx="390" cy="8.6" r="2.2" className={BRASS} />
        </>
    );
}
