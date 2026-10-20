import type { ReactNode } from 'react';

/**
 * The sheet behind a modal or drawer. Preline builds this element itself, so
 * the classes are handed to it rather than written in the markup. A blur plus a
 * dark wash pushes the page back without hiding it.
 */
const BACKDROP =
    'hs-overlay-backdrop fixed inset-0 bg-slate-950/40 backdrop-blur-sm transition-opacity duration-300 ease-out';

/** How much room the panel is allowed. Wide is for looking at something. */
type ModalWidth = 'default' | 'wide' | 'widest';

const widths: Record<ModalWidth, string> = {
    default: 'max-w-lg',
    wide: 'max-w-4xl',
    // For something read across rather than down: several columns set
    // side by side so they can be compared.
    widest: 'max-w-7xl',
};

interface ModalProps {
    /** Must be unique on the page. The trigger points at it. */
    id: string;
    title: string;
    description?: ReactNode;
    /**
     * Wide when the content is the point, such as a picture or a long table.
     * Widest when it is several columns being compared. A question still
     * belongs in the default width, where it can be read in one go.
     */
    width?: ModalWidth;
    /** Buttons for the footer. Give the cancel button `data-hs-overlay` to close. */
    footer?: ReactNode;
    children?: ReactNode;
}

/**
 * A box asking you to confirm something.
 *
 * Driven by Preline's overlay plugin: anything with `data-hs-overlay="#the-id"`
 * opens or closes it, so the trigger does not have to be a sibling.
 */
export function Modal({
    id,
    title,
    description,
    width = 'default',
    footer,
    children,
}: ModalProps) {
    return (
        <div
            id={id}
            className="hs-overlay pointer-events-none fixed start-0 top-0 z-80 hidden size-full overflow-y-auto"
            role="dialog"
            tabIndex={-1}
            aria-labelledby={`${id}-title`}
            data-hs-overlay-options={JSON.stringify({ backdropClasses: BACKDROP })}
        >
            {/* Centres the panel in the viewport whatever its height, and lets
                it scroll as one piece when it is taller than the screen. */}
            <div className="flex min-h-full items-center justify-center p-4">
                {/* A short fade and a small lift. Anything longer or further
                    starts to feel like waiting rather than responding. */}
                <div
                    className={`hs-overlay-open:translate-y-0 hs-overlay-open:opacity-100 w-full translate-y-2 opacity-0 transition duration-200 ease-out motion-reduce:transition-none ${widths[width]}`}
                >
                    <div className="bg-overlay ring-overlay-line pointer-events-auto flex flex-col rounded-xl shadow-lg ring-1">
                        <div className="border-overlay-divider flex items-start justify-between gap-4 border-b px-4 py-3">
                            <div>
                                <h3
                                    id={`${id}-title`}
                                    className="text-foreground text-sm font-semibold"
                                >
                                    {title}
                                </h3>
                                {description && (
                                    <p className="text-muted-foreground mt-0.5 text-sm">
                                        {description}
                                    </p>
                                )}
                            </div>
                            <CloseButton target={id} />
                        </div>

                        {children && (
                            <div className="text-foreground px-4 py-4 text-sm">{children}</div>
                        )}

                        {footer && (
                            <div className="border-overlay-divider flex justify-end gap-2 border-t px-4 py-3">
                                {footer}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

interface DrawerProps {
    id: string;
    title: string;
    children: ReactNode;
    footer?: ReactNode;
}

/** A side panel that slides in from the edge. Same plugin as the modal, different motion. */
export function Drawer({ id, title, children, footer }: DrawerProps) {
    return (
        <div
            id={id}
            className="hs-overlay hs-overlay-open:translate-x-0 bg-overlay border-overlay-line fixed end-0 top-0 z-80 hidden h-full w-full max-w-sm translate-x-full border-s shadow-2xl transition-transform duration-300 ease-out motion-reduce:transition-none"
            role="dialog"
            tabIndex={-1}
            aria-labelledby={`${id}-title`}
            data-hs-overlay-options={JSON.stringify({ backdropClasses: BACKDROP })}
        >
            <div className="flex h-full flex-col">
                <div className="border-overlay-divider flex items-center justify-between border-b px-4 py-3">
                    <h3 id={`${id}-title`} className="text-foreground text-sm font-semibold">
                        {title}
                    </h3>
                    <CloseButton target={id} />
                </div>

                <div className="text-foreground grow overflow-y-auto px-4 py-4 text-sm">
                    {children}
                </div>

                {footer && (
                    <div className="border-overlay-divider flex justify-end gap-2 border-t px-4 py-3">
                        {footer}
                    </div>
                )}
            </div>
        </div>
    );
}

function CloseButton({ target }: { target: string }) {
    return (
        <button
            type="button"
            className="text-muted-foreground hover:bg-muted-hover hover:text-foreground inline-flex size-7 shrink-0 items-center justify-center rounded-lg transition-colors"
            aria-label="Close"
            data-hs-overlay={`#${target}`}
        >
            <svg
                className="size-4"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                aria-hidden="true"
            >
                <path d="M18 6 6 18M6 6l12 12" />
            </svg>
        </button>
    );
}
