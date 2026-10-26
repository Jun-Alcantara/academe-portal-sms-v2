import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { buttonBase, buttonSizes, buttonVariants, type ButtonSize, type ButtonVariant } from './buttonLooks';

interface ButtonLinkProps {
    href: string;
    variant?: ButtonVariant;
    size?: ButtonSize;
    children: ReactNode;
}

/**
 * A link to another screen, dressed as a Button.
 *
 * Going somewhere is a link's job, not a button's: it can be opened in a
 * new tab, and a screen reader announces it as a link. But a "Set up fees"
 * that leads to the fees screen is still the thing to press on its card, so
 * it borrows the button's look, from the same variants and sizes.
 */
export function ButtonLink({ href, variant = 'primary', size = 'md', children }: ButtonLinkProps) {
    return (
        <Link href={href} className={`${buttonBase} ${buttonSizes[size]} ${buttonVariants[variant]}`}>
            {children}
        </Link>
    );
}
