export type AvatarPlaceholderKind = 'male' | 'female';

/*
 * One colour family per figure, each with its dark values, from Tailwind's
 * own palette the same way Avatar's initials tones are. The hair is the
 * darkest shade, so the figure still reads as a person at the smallest size.
 */
const looks: Record<AvatarPlaceholderKind, { background: string; figure: string; hair: string }> = {
    male: {
        background: 'bg-sky-100 dark:bg-sky-950',
        figure: 'fill-sky-400 dark:fill-sky-500',
        hair: 'fill-sky-700 dark:fill-sky-300',
    },
    female: {
        background: 'bg-rose-100 dark:bg-rose-950',
        figure: 'fill-rose-400 dark:fill-rose-500',
        hair: 'fill-rose-700 dark:fill-rose-300',
    },
};

/**
 * The picture a person without a photo gets when their gender is known: a
 * figure with short hair, or one with long hair, each in its own colour.
 *
 * Drawn rather than loaded, so it is crisp at every size, never a broken
 * image, and flips with dark mode like everything else. Sized and clipped
 * by the circle it is put in (see Avatar).
 */
export function AvatarPlaceholder({ kind }: { kind: AvatarPlaceholderKind }) {
    const look = looks[kind];

    return (
        <span className={`${look.background} block size-full`}>
            <svg viewBox="0 0 64 64" className="size-full" aria-hidden="true">
                {kind === 'female' && (
                    // Long hair, behind the head and down to the shoulders.
                    <path
                        className={look.hair}
                        d="M18 29c0-9 6.3-16 14-16s14 7 14 16v14c-3 1.5-6 2-9 2H27c-3 0-6-.5-9-2z"
                    />
                )}
                <path className={look.figure} d="M8 64c0-13.3 10.7-22 24-22s24 8.7 24 22z" />
                <circle className={look.figure} cx="32" cy="27" r="11" />
                <path
                    className={look.hair}
                    d={
                        kind === 'female'
                            ? 'M21 25c1-7 5.5-11.5 11-11.5S42 18 43 25c-3-2.8-7-4.2-11-4.2S24 22.2 21 25z'
                            : 'M21 26c0-7.5 4.9-12.5 11-12.5S43 18.5 43 26c-2.5-3.6-6.5-5.4-11-5.4S23.5 22.4 21 26z'
                    }
                />
            </svg>
        </span>
    );
}
