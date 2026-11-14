type IllustrationSize = 'xs' | 'sm' | 'md' | 'lg';

const sizes: Record<IllustrationSize, string> = {
    xs: 'size-10',
    sm: 'size-16',
    md: 'size-24',
    lg: 'h-48 w-full max-w-sm',
};

/**
 * A small picture that sets the mood of a screen, such as one per step of
 * setup.
 *
 * Always decoration: the words beside it carry the meaning, so it is hidden
 * from screen readers. The pictures are drawn on a see-through background in
 * mid-tone colours, so the same file reads on a light page and a dark one.
 */
export function SpotIllustration({ src, size = 'md' }: { src: string; size?: IllustrationSize }) {
    return (
        <img
            src={src}
            alt=""
            aria-hidden="true"
            draggable={false}
            className={`shrink-0 object-contain select-none ${sizes[size]}`}
        />
    );
}
