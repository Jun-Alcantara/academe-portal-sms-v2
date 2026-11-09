import type { ReactNode } from 'react';
import { SpotIllustration } from './SpotIllustration';

interface PictureChoiceProps {
    id: string;
    /** Shared by every card in the group, so only one can be picked. */
    name: string;
    title: string;
    description?: ReactNode;
    /** A picture for the card, as a public path. */
    illustration?: string;
    /** A short tag beside the title, such as "Recommended". */
    badge?: string;
    checked: boolean;
    onChange: () => void;
    /** Anything else worth seeing before choosing, under the description. */
    children?: ReactNode;
}

/**
 * One of a few big either-or choices, drawn as a card you click anywhere on.
 *
 * For a choice that sets the course of what follows, where a small round
 * button beside a line of text undersells it. Underneath it is still a real
 * radio button, so arrow keys move between the cards and screen readers hear
 * a group of options.
 */
export function PictureChoice({
    id,
    name,
    title,
    description,
    illustration,
    badge,
    checked,
    onChange,
    children,
}: PictureChoiceProps) {
    return (
        <label
            htmlFor={id}
            className={`bg-card flex cursor-pointer gap-4 rounded-2xl p-5 shadow-xs ring-1 transition-shadow has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary ${
                checked ? 'ring-primary ring-2' : 'ring-card-line hover:ring-primary-200 dark:hover:ring-primary-800'
            }`}
        >
            <input
                id={id}
                type="radio"
                name={name}
                checked={checked}
                onChange={onChange}
                className="accent-primary mt-1 size-4 shrink-0"
            />

            <span className="min-w-0 grow">
                <span className="flex flex-wrap items-center gap-2">
                    <span className="text-foreground text-[0.9375rem] font-semibold">{title}</span>
                    {badge && (
                        <span className="bg-primary-50 text-primary-700 ring-primary-200 rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 ring-inset dark:bg-primary-950/60 dark:text-primary-300 dark:ring-primary-800">
                            {badge}
                        </span>
                    )}
                </span>
                {description && (
                    <span className="text-muted-foreground mt-1 block text-sm">{description}</span>
                )}
                {children && <span className="mt-3 block">{children}</span>}
            </span>

            {illustration && (
                <span className="hidden sm:block">
                    <SpotIllustration src={illustration} size="md" />
                </span>
            )}
        </label>
    );
}
