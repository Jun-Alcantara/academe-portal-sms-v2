import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { buttonBase, buttonSizes, buttonVariants, type ButtonSize, type ButtonVariant } from './buttonLooks';

interface ButtonProps extends Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'className'> {
    variant?: ButtonVariant;
    size?: ButtonSize;
    loading?: boolean;
    /** Renders a square button with no label. `children` is the icon; pass `aria-label`. */
    iconOnly?: boolean;
    children: ReactNode;
    /** Lets a button carry Preline's hooks, e.g. `data-hs-overlay="#confirm"`. */
    [attribute: `data-${string}`]: unknown;
}

const iconSizes: Record<ButtonSize, string> = {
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
                buttonBase,
                'disabled:pointer-events-none disabled:opacity-50',
                iconOnly ? iconSizes[size] : buttonSizes[size],
                buttonVariants[variant],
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
         * light one a dark hairline, so the divider stays visible whatever
         * the variant and whichever theme is on. A fixed colour here vanished
         * against the button it sat on.
         */
        <div className="inline-flex rounded-lg shadow-sm [&>button:first-child]:rounded-s-lg [&>button:last-child]:rounded-e-lg [&>button:not(:first-child)]:border-s [&>button:not(:first-child)]:border-current/30 [&>button]:rounded-none">
            {children}
        </div>
    );
}
