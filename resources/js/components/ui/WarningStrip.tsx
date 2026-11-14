import type { ReactNode } from 'react';

/**
 * One thin line across the very top of the screen, above the top bar, for
 * something true of every page while it lasts: such as the Super Admin
 * being signed in as somebody else.
 *
 * Thin on purpose. It has to be seen on every page without pushing every
 * page down, so it is one line of small text with at most one action.
 *
 * Warning colours use Tailwind's own amber with dark values, the same as
 * Alert's warning, since the token set has no warning colour.
 */
export function WarningStrip({
    children,
    action,
}: {
    children: ReactNode;
    /** One small action at the end of the line, such as "Back to admin". */
    action?: { label: string; onClick: () => void };
}) {
    return (
        <div
            role="status"
            className="flex shrink-0 items-center justify-center gap-x-3 border-b border-amber-200 bg-amber-50 px-4 py-1 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100"
        >
            <span className="truncate">{children}</span>

            {action && (
                <button
                    type="button"
                    onClick={action.onClick}
                    className="shrink-0 rounded font-semibold underline underline-offset-2 hover:no-underline focus-visible:outline-2 focus-visible:outline-amber-700"
                >
                    {action.label}
                </button>
            )}
        </div>
    );
}
