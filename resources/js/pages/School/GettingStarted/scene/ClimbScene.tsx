import { useId } from 'react';
import { Banderitas } from './Banderitas';
import { Climber } from './Climber';
import { FlagPole } from './FlagPole';
import { GROUND, stairsFor, VIEW_BOX } from './geometry';
import { Jeepney } from './Jeepney';
import { SceneBackdrop } from './SceneBackdrop';
import { SceneHill } from './SceneHill';
import { Schoolhouse } from './Schoolhouse';
import { StairPencil } from './StairPencil';
import { Staircase } from './Staircase';

interface ClimbSceneProps {
    done: number;
    total: number;
    /** The count this person saw last time. Lower than `done`, and the climb plays from there. */
    previous: number;
}

/**
 * The climb to opening day: stairs up a hill to the school, one per step of
 * the list, with a student standing on the highest one built.
 *
 * Each visit after progress rose, the new steps rise out of the ground, the
 * sun climbs and the student hops up. When the last step is done the doors
 * open, the bell rings, the flag goes up, banderitas drop in and the first
 * jeepney pulls up. All of it plays once and is still within five seconds.
 *
 * Pure decoration for sighted people, so it is hidden from screen readers:
 * the caption beside it says the same thing in words. It fills its box,
 * keeping the ground in view and losing sky first when the box is shallow.
 */
export function ClimbScene({ done, total, previous }: ClimbSceneProps) {
    // React's ids carry characters that a url(#...) reference cannot.
    const clipId = `climb-${useId().replace(/[^a-zA-Z0-9_-]/g, '')}`;
    const stairs = stairsFor(total);
    const from = Math.min(previous, done);
    // Where the student leaps from: the step they stood on last time.
    const hopFrom =
        done > from
            ? { x: stairs.standX(from) - stairs.standX(done), y: stairs.topOf(from) - stairs.topOf(done) }
            : undefined;
    const ready = done >= total;
    const opening = ready && from < total;

    return (
        <svg
            viewBox={VIEW_BOX}
            preserveAspectRatio="xMidYMax slice"
            aria-hidden="true"
            focusable="false"
            className="block size-full"
        >
            <defs>
                <clipPath id={clipId}>
                    <rect y="-80" width="480" height={GROUND + 80} />
                </clipPath>
            </defs>
            <SceneBackdrop done={done} total={total} previous={from} />
            <SceneHill />
            <FlagPole raised={ready} animate={opening} />
            <Schoolhouse ready={ready} animate={opening} />
            {ready && <Banderitas animate={opening} />}
            <Staircase stairs={stairs} done={done} previous={from} clipId={clipId} />
            <StairPencil />
            <Climber
                x={stairs.standX(done)}
                y={stairs.topOf(done)}
                from={hopFrom}
                arm={armFor(ready, opening)}
            />
            {ready && <Jeepney animate={opening} />}
        </svg>
    );
}

/** Down while climbing; raised on opening day, and waving on the visit it happened. */
function armFor(ready: boolean, opening: boolean): 'down' | 'up' | 'waving' {
    if (!ready) {
        return 'down';
    }

    return opening ? 'waving' : 'up';
}
