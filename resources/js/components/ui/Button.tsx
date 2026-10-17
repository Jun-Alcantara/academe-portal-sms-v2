import type { ButtonHTMLAttributes, ReactNode } from 'react';

type Variant = 'primary' | 'secondary' | 'destructive' | 'ghost';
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

const variants: Record<Variant, string> = {
    primary:
        'bg-primary text-primary-foreground hover:bg-primary-hover focus-visible:outline-primary',
    secondary:
        'bg-secondary text-secondary-foreground ring-1 ring-secondary-line ring-inset hover:bg-secondary-hover focus-visible:outline-primary',
    destructive:
        'bg-destructive text-destructive-foreground hover:bg-destructive-hover focus-visible:outline-destructive',
    ghost: 'text-foreground hover:bg-muted-hover focus-visible:outline-primary',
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
            className={[
                'inline-flex items-center justify-center rounded-lg font-medium transition-colors',
                'focus-visible:outline-2 focus-visible:outline-offset-2',
                'disabled:pointer-events-none disabled:opacity-50',
                iconOnly ? iconSizes[size] : sizes[size],
                variants[variant],
            ].join(' ')}
            {...rest}
        >
            {loading && <Spinner />}
            {children}
        </button>
    );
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
         * light one a dark hairline — so the divider stays visible whatever
         * the variant and whichever theme is on. A fixed colour here vanished
         * against the button it sat on.
         */
        <div className="inline-flex rounded-lg shadow-sm [&>button:first-child]:rounded-s-lg [&>button:last-child]:rounded-e-lg [&>button:not(:first-child)]:border-s [&>button:not(:first-child)]:border-current/30 [&>button]:rounded-none">
            {children}
        </div>
    );
}
