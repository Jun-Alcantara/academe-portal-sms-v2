import { Link } from '@inertiajs/react';
import type { ButtonHTMLAttributes, ReactNode } from 'react';

type Variant =
    'primary' | 'secondary' | 'destructive' | 'ghost' | 'ghost-primary' | 'ghost-destructive';
type Size = 'sm' | 'md' | 'lg';

interface ButtonProps extends Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'className'> {
    variant?: Variant;
    size?: Size;
    loading?: boolean;
    /** Renders a square button with no label. `children` is the icon; pass `aria-label`. */
    iconOnly?: boolean;
    children: ReactNode;
    /** Lets a button carry Preline's hooks, e.g. `data-hs-overlay="#confirm"`. */
    [attribute: `data-${string}`]: unknown;
}

/*
 * Weight lives here rather than in the shared classes, so a variant can be
 * heavier than the rest. Two utilities for the same property in one string
 * resolve by stylesheet order, not by the order they are written, which is
 * a quiet way to have a button ignore you.
 */
const variants: Record<Variant, string> = {
    primary:
        'bg-primary text-primary-foreground font-medium hover:bg-primary-hover focus-visible:outline-primary',
    secondary:
        'bg-secondary text-secondary-foreground font-medium ring-1 ring-secondary-line ring-inset hover:bg-secondary-hover focus-visible:outline-primary',
    destructive:
        'bg-destructive text-destructive-foreground font-medium hover:bg-destructive-hover focus-visible:outline-destructive',
    ghost: 'text-foreground font-medium hover:bg-muted-hover focus-visible:outline-primary',

    /*
     * The two quiet ones, for actions that repeat down a list. A filled
     * button on every row shouts over the rows themselves; colour alone is
     * enough to say "add" and "remove" once the glyph is there too.
     */
    'ghost-primary': 'text-primary font-semibold hover:bg-primary/10 focus-visible:outline-primary',
    'ghost-destructive':
        'text-destructive font-medium hover:bg-destructive hover:text-destructive-foreground focus-visible:outline-destructive',
};

const sizes: Record<Size, string> = {
    sm: 'px-2.5 py-1.5 text-xs gap-x-1.5',
    md: 'px-3 py-2 text-sm gap-x-2',
    lg: 'px-4 py-2.5 text-sm gap-x-2',
};

const iconSizes: Record<Size, string> = {
    sm: 'size-7',
    md: 'size-9',
    lg: 'size-11',
};

export function Button({
    variant = 'primary',
    size = 'md',
    loading = false,
    iconOnly = false,
    disabled,
    children,
    ...rest
}: ButtonProps) {
    return (
        <button
            type="button"
            disabled={disabled || loading}
            className={buttonClasses(variant, size, iconOnly)}
            {...rest}
        >
            {loading && <Spinner />}
            {children}
        </button>
    );
}

interface ButtonLinkProps {
    href: string;
    variant?: Variant;
    size?: Size;
    children: ReactNode;
}

/**
 * A link that looks like a button, for an action that opens another page,
 * such as "View application". A link and not a button, so it can be opened
 * in a new tab like any other link.
 */
export function ButtonLink({
    href,
    variant = 'secondary',
    size = 'md',
    children,
}: ButtonLinkProps) {
    return (
        <Link href={href} className={buttonClasses(variant, size, false)}>
            {children}
        </Link>
    );
}

function buttonClasses(variant: Variant, size: Size, iconOnly: boolean): string {
    return [
        'inline-flex items-center justify-center rounded-lg whitespace-nowrap transition-colors',
        'focus-visible:outline-2 focus-visible:outline-offset-2',
        'disabled:pointer-events-none disabled:opacity-50',
        iconOnly ? iconSizes[size] : sizes[size],
        variants[variant],
    ].join(' ');
}

function Spinner() {
    return (
        <span
            className="size-4 animate-spin rounded-full border-2 border-current border-t-transparent"
            role="status"
            aria-label="Loading"
        />
    );
}

/** Buttons joined into one control, e.g. a view switcher. */
export function ButtonGroup({ children }: { children: ReactNode }) {
    return (
        /*
         * The seams are drawn with `border-current`, which takes each button's
         * own text colour. On a dark button that gives a light hairline, on a
         * light one a dark hairline, so the divider stays visible whatever
         * the variant and whichever theme is on. A fixed colour here vanished
         * against the button it sat on.
         */
        <div className="inline-flex rounded-lg shadow-sm [&>button:first-child]:rounded-s-lg [&>button:last-child]:rounded-e-lg [&>button:not(:first-child)]:border-s [&>button:not(:first-child)]:border-current/30 [&>button]:rounded-none">
            {children}
        </div>
    );
}
