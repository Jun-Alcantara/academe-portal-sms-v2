import type { MouseEvent, ReactNode } from 'react';

/**
 * A stack of items that each open to show more underneath. Several can be
 * open at once.
 */
export function Accordion({ label, children }: { label?: string; children: ReactNode }) {
    return (
        <ul className="space-y-2" aria-label={label}>
            {children}
        </ul>
    );
}

interface AccordionItemProps {
    /** Must be unique on the page: the toggle points at the panel by it. */
    id: string;
    /**
     * The line that always shows. It may hold controls of its own, such as a
     * tick box, so the arrow is the toggle rather than the whole line.
     */
    header: ReactNode;
    open: boolean;
    /** Left out for an item with nothing to open, such as one already settled. */
    onToggle?: () => void;
    /** What the arrow does, for screen readers: "Show the fee items in 1st Payment". */
    toggleLabel?: string;
    children?: ReactNode;
}

/** Clicks on these do their own job; anywhere else on the line opens or closes it. */
const OWN_CONTROLS = 'input, label, button, a, select, textarea';

/**
 * One item of an Accordion.
 *
 * Whether it is open is kept by the page, not here, so something else on the
 * page can open it too: ticking the item, say, or a problem found inside it.
 */
export function AccordionItem({ id, header, open, onToggle, toggleLabel, children }: AccordionItemProps) {
    const panelId = `${id}-panel`;

    const clickLine = (event: MouseEvent<HTMLDivElement>) => {
        if (onToggle && !(event.target as HTMLElement).closest(OWN_CONTROLS)) {
            onToggle();
        }
    };

    return (
        <li className="bg-card border-border overflow-hidden rounded-xl border">
            <div
                className={`flex items-start gap-3 px-4 py-3 ${onToggle ? 'hover:bg-muted-hover/50 cursor-pointer' : ''}`}
                onClick={clickLine}
            >
                <div className="min-w-0 flex-1">{header}</div>
                {onToggle && (
                    <button
                        type="button"
                        onClick={onToggle}
                        aria-expanded={open}
                        aria-controls={panelId}
                        aria-label={toggleLabel}
                        className="text-muted-foreground hover:text-foreground focus-visible:outline-primary -m-1 shrink-0 rounded-md p-1 focus-visible:outline-2"
                    >
                        <svg
                            className={`size-4 transition-transform ${open ? 'rotate-180' : ''}`}
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" />
                        </svg>
                    </button>
                )}
            </div>

            {open && children && (
                <div id={panelId} className="border-border border-t px-4 py-1">
                    {children}
                </div>
            )}
        </li>
    );
}
