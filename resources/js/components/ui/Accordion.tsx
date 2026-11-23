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
     * plain, so the items still to act on stand out on their grey line.
     */
    quiet?: boolean;
    /**
     * Picked for what is being done now, such as a payment term being
     * paid: outlined in the scheme's colour, on a very light wash of it,
     * so it stands out from the rest.
     */
    selected?: boolean;
    children?: ReactNode;
}

/** Clicks on these do their own job; anywhere else on the line opens or closes it. */
const OWN_CONTROLS = 'input, label, button, a, select, textarea';

/*
 * An item still to act on has a light grey line, so it stands out from the
 * card without competing with the Save and Record buttons, which are the
 * ones in the scheme's colour. A quiet one stays the colour of the card.
 */
const TINT = 'bg-muted text-foreground';

const looks = {
    item: {
        closed: 'border-border',
        open: 'border-border shadow-sm',
        quiet: 'border-border',
    },
    line: { closed: TINT, open: TINT, quiet: 'bg-card' },
    panel: { closed: 'border-border', open: 'border-border', quiet: 'border-border' },
    arrow: {
        closed: 'text-muted-foreground hover:text-foreground focus-visible:outline-primary',
        open: 'text-muted-foreground hover:text-foreground focus-visible:outline-primary',
        quiet: 'text-muted-foreground hover:text-foreground focus-visible:outline-primary',
    },
};

const clickable = {
    closed: 'cursor-pointer hover:bg-muted-hover',
    open: 'cursor-pointer hover:bg-muted-hover',
    quiet: 'cursor-pointer hover:bg-muted-hover/50',
};

/**
 * One item of an Accordion.
 *
 * Whether it is open is kept by the page, not here, so something else on the
 * page can open it too: ticking the item, say, or a problem found inside it.
 */
export function AccordionItem({
    id,
    header,
    open,
    onToggle,
    toggleLabel,
    quiet = false,
    selected = false,
    children,
}: AccordionItemProps) {
    const panelId = `${id}-panel`;
    const look = quiet ? 'quiet' : open ? 'open' : 'closed';
    const outline = selected ? 'border-primary ring-1 ring-primary' : looks.item[look];
    // Selected, the whole item takes the faintest wash of the scheme's colour.
    const line = selected ? 'bg-primary/5 text-foreground' : looks.line[look];
    const hover = selected ? 'cursor-pointer hover:bg-primary/10' : clickable[look];
    const panel = selected ? 'bg-primary/5 border-primary' : `bg-card ${looks.panel[look]}`;

    const clickLine = (event: MouseEvent<HTMLDivElement>) => {
        if (onToggle && !(event.target as HTMLElement).closest(OWN_CONTROLS)) {
            onToggle();
        }
    };

    return (
        <li className={`overflow-hidden rounded-xl border transition-colors ${outline}`}>
            <div
                className={`flex items-start gap-3 px-4 py-3 transition-colors ${line} ${onToggle ? hover : ''}`}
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
                <div id={panelId} className={`border-t px-4 py-1 ${panel}`}>
                    {children}
                </div>
            )}
        </li>
    );
}
