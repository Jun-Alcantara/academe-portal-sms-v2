import type { ReactNode } from 'react';

type TileTone = 'quiet' | 'next' | 'done';
type TileSize = 'md' | 'sm';

/*
 * The tile's tint says where a thing stands at a glance: grey for not yet,
 * a stronger tint for the one to do now, a soft one for done. The tick
 * badge is what actually says "done", so the colour is never the only sign.
 */
const tones: Record<TileTone, string> = {
    quiet: 'bg-muted-hover text-muted-foreground-1',
    next: 'bg-primary-100 text-primary-700 dark:bg-primary-900 dark:text-primary-300',
    done: 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300',
};

const sizes: Record<TileSize, string> = {
    md: 'size-10 rounded-[10px] [&>svg]:size-5',
    sm: 'size-[34px] rounded-[9px] [&>svg]:size-[18px]',
};

interface IconTileProps {
    /** A 24-unit outline icon. It takes the tile's colour. */
    icon: ReactNode;
    tone?: TileTone;
    size?: TileSize;
    /**
     * A tick badge on the corner: `true` for a tick that is simply there, or
     * `{ popAt }` for one that pops in after that many seconds.
     */
    tick?: boolean | { popAt: number };
}

/**
 * An icon on a soft square tile, with a tick badge on its corner once the
 * thing it stands for is done.
 *
 * A checklist reads faster when each line has a picture, and the tick sits
 * on the picture rather than beside it, so the tick and what it ticks can
 * never drift apart.
 */
export function IconTile({ icon, tone = 'quiet', size = 'md', tick = false }: IconTileProps) {
    return (
        <span className={`relative grid shrink-0 place-items-center ${sizes[size]} ${tones[tone]}`}>
            {icon}
            {tick !== false && <TickBadge popAt={tick === true ? undefined : tick.popAt} />}
        </span>
    );
}

function TickBadge({ popAt }: { popAt?: number }) {
    const pops = popAt !== undefined;

    return (
        <span
            className={`bg-emerald-500 text-white ring-card absolute dark:bg-emerald-400 dark:text-emerald-950 -right-1.5 -bottom-1.5 grid size-[18px] place-items-center rounded-full ring-2 ${pops ? 'motion-safe:animate-tick-pop' : ''}`}
            style={pops ? { animationDelay: `${popAt}s` } : undefined}
        >
            <svg
                className="size-[11px]"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="3"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
            >
                <path d="M5 12.5l4.3 4.3L19 7.2" />
            </svg>
        </span>
    );
}
