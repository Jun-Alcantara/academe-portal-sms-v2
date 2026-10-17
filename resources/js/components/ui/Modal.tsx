import type { ReactNode } from 'react';

interface ModalProps {
    /** Must be unique on the page. The trigger points at it. */
    id: string;
    title: string;
    description?: ReactNode;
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
export function Modal({ id, title, description, footer, children }: ModalProps) {
    return (
        <div
            id={id}
            className="hs-overlay pointer-events-none fixed start-0 top-0 z-80 hidden size-full overflow-y-auto"
            role="dialog"
            tabIndex={-1}
            aria-labelledby={`${id}-title`}
        >
            <div className="hs-overlay-open:opacity-100 hs-overlay-open:mt-6 m-3 mt-0 opacity-0 transition-all duration-200 sm:mx-auto sm:w-full sm:max-w-lg">
                <div className="bg-overlay ring-overlay-line pointer-events-auto flex flex-col rounded-xl shadow-lg ring-1">
                    <div className="border-overlay-divider flex items-start justify-between gap-4 border-b px-4 py-3">
                        <div>
                            <h3 id={`${id}-title`} className="text-foreground text-sm font-semibold">
                                {title}
                            </h3>
                            {description && (
                                <p className="text-muted-foreground mt-0.5 text-sm">{description}</p>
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
            className="hs-overlay hs-overlay-open:translate-x-0 bg-overlay border-overlay-line fixed end-0 top-0 z-80 hidden h-full w-full max-w-sm translate-x-full border-s transition-transform duration-300"
            role="dialog"
            tabIndex={-1}
            aria-labelledby={`${id}-title`}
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
