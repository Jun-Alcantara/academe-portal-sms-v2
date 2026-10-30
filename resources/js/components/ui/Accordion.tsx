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
    /**
     * For an item that is done with, such as a payment already made: drawn
     * plain, so the items still to act on stand out in the scheme's colour.
     */
    quiet?: boolean;
    children?: ReactNode;
}

/** Clicks on these do their own job; anywhere else on the line opens or closes it. */
const OWN_CONTROLS = 'input, label, button, a, select, textarea';

/*
 * An item still to act on has a solid line in the scheme's colour, so it
 * stands out from the card. Whatever colours its content asks for (a tick
 * box's label, a muted note, a figure in the scheme's colour) are redrawn
 * in the colour made to sit on it, and a tick box turns white, so nothing
 * on the line disappears into it. A quiet one stays the colour of the card.
 */
const SOLID = [
    'bg-primary text-primary-foreground',
    '[&_.text-foreground]:text-primary-foreground',
    '[&_.text-muted-foreground]:text-primary-foreground/80',
    '[&_.text-primary]:text-primary-foreground',
    '[&_input]:accent-primary-foreground',
].join(' ');

const looks = {
    item: {
        closed: 'border-primary',
        open: 'border-primary shadow-sm',
        quiet: 'border-border',
    },
    line: { closed: SOLID, open: SOLID, quiet: 'bg-card' },
    panel: { closed: 'border-primary', open: 'border-primary', quiet: 'border-border' },
    arrow: {
        closed: 'text-primary-foreground/80 hover:text-primary-foreground focus-visible:outline-primary-foreground',
        open: 'text-primary-foreground/80 hover:text-primary-foreground focus-visible:outline-primary-foreground',
        quiet: 'text-muted-foreground hover:text-foreground focus-visible:outline-primary',
    },
};

const clickable = {
    closed: 'cursor-pointer hover:bg-primary-hover',
    open: 'cursor-pointer hover:bg-primary-hover',
    quiet: 'cursor-pointer hover:bg-muted-hover/50',
};

/**
 * One item of an Accordion.
 *
 * Whether it is open is kept by the page, not here, so something else on the
 * page can open it too: ticking the item, say, or a problem found inside it.
 */
export function AccordionItem({ id, header, open, onToggle, toggleLabel, quiet = false, children }: AccordionItemProps) {
    const panelId = `${id}-panel`;
    const look = quiet ? 'quiet' : open ? 'open' : 'closed';

    const clickLine = (event: MouseEvent<HTMLDivElement>) => {
        if (onToggle && !(event.target as HTMLElement).closest(OWN_CONTROLS)) {
            onToggle();
        }
    };

    return (
        <li className={`overflow-hidden rounded-xl border transition-colors ${looks.item[look]}`}>
            <div
                className={`flex items-start gap-3 px-4 py-3 transition-colors ${looks.line[look]} ${onToggle ? clickable[look] : ''}`}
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
                        className={`-m-1 shrink-0 rounded-md p-1 focus-visible:outline-2 ${looks.arrow[look]}`}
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
                <div id={panelId} className={`bg-card border-t px-4 py-1 ${looks.panel[look]}`}>
                    {children}
                </div>
            )}
        </li>
    );
}
