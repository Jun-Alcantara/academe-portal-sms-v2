import { useEffect, useState } from 'react';
import { AvatarPlaceholder, type AvatarPlaceholderKind } from './AvatarPlaceholder';

export type AvatarSize = 'xs' | 'sm' | 'md' | 'lg' | 'xl';

interface AvatarProps {
    /** Whose face this is. Also what the initials are worked out from. */
    name: string;
    /** Their picture, or null when they have not been given one. */
    src?: string | null;
    size?: AvatarSize;
    /** Without a picture, draw this figure instead of the initials. Left off, initials. */
    placeholder?: AvatarPlaceholderKind | null;
}

const sizes: Record<AvatarSize, string> = {
    xs: 'size-6 text-[0.5rem]',
    sm: 'size-8 text-[0.6875rem]',
    md: 'size-10 text-sm',
    lg: 'size-16 text-xl',
    xl: 'size-24 text-3xl',
};

/*
 * Preline's token set has one accent colour, and every person wearing it
 * would make a staff list of initials unreadable. So these come from
 * Tailwind's own palette, each with its dark value, the same way Alert's
 * success and warning tones do. Every pairing is readable in both.
 */
const tones = [
    'bg-rose-100 text-rose-700 dark:bg-rose-900 dark:text-rose-100',
    'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100',
    'bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-100',
    'bg-teal-100 text-teal-700 dark:bg-teal-900 dark:text-teal-100',
    'bg-sky-100 text-sky-700 dark:bg-sky-900 dark:text-sky-100',
    'bg-indigo-100 text-indigo-700 dark:bg-indigo-900 dark:text-indigo-100',
    'bg-violet-100 text-violet-700 dark:bg-violet-900 dark:text-violet-100',
    'bg-fuchsia-100 text-fuchsia-700 dark:bg-fuchsia-900 dark:text-fuchsia-100',
];

/**
 * The round picture that stands for a person.
 *
 * Nobody has to upload one. Without a picture this draws their initials on a
 * colour picked from their name, so a list of staff is still scannable at a
 * glance and nothing ever shows an empty grey circle or a broken image. Given
 * a placeholder, it draws that figure instead, as a student's page does from
 * their gender.
 */
export function Avatar({ name, src = null, size = 'md', placeholder = null }: AvatarProps) {
    /* A path that 404s (a file deleted behind the record's back) falls back
       to the initials rather than leaving the browser's broken-image icon. */
    const [failed, setFailed] = useState(false);

    useEffect(() => setFailed(false), [src]);

    const shape = `${sizes[size]} shrink-0 overflow-hidden rounded-full`;

    if (src !== null && src !== '' && !failed) {
        return (
            <img
                src={src}
                alt={name}
                onError={() => setFailed(true)}
                className={`${shape} ring-surface-line object-cover ring-1 ring-inset`}
            />
        );
    }

    if (placeholder !== null) {
        return (
            <span aria-label={name} role="img" className={shape}>
                <AvatarPlaceholder kind={placeholder} />
            </span>
        );
    }

    return (
        <span
            aria-label={name}
            role="img"
            className={`${shape} ${toneFor(name)} grid place-items-center font-semibold select-none`}
        >
            {initialsOf(name)}
        </span>
    );
}

/**
 * The one or two letters that stand in for a name: "Juan Dela Cruz" is JC,
 * "Ana Reyes" is AR, "Madonna" is M.
 *
 * The first and last word, not the first two, because a middle name is the
 * part people leave out when they introduce themselves.
 */
export function initialsOf(name: string): string {
    const words = name.trim().split(/\s+/).filter(Boolean);

    if (words.length === 0) {
        return '?';
    }

    const first = words[0]!.charAt(0);
    const last = words.length > 1 ? words[words.length - 1]!.charAt(0) : '';

    return (first + last).toUpperCase();
}

/**
 * The same name always lands on the same colour, so someone's circle does not
 * change between the staff list and their own page, or between visits.
 */
function toneFor(name: string): string {
    let sum = 0;

    for (let i = 0; i < name.length; i++) {
        sum = (sum + name.charCodeAt(i)) % 1021;
    }

    return tones[sum % tones.length]!;
}
