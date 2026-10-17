import type { ReactNode } from 'react';

interface CardProps {
    /** Shown in the card's header strip. Without it the card has no header. */
    title?: ReactNode;
    description?: ReactNode;
    /** Buttons or links shown on the right of the header. */
    actions?: ReactNode;
    footer?: ReactNode;
    children: ReactNode;
}

export function Card({ title, description, actions, footer, children }: CardProps) {
    return (
        <div className="bg-card ring-card-line overflow-hidden rounded-xl shadow-sm ring-1">
            {(title || actions) && (
                <div className="border-card-divider bg-card-header flex items-start justify-between gap-4 border-b px-4 py-3">
                    <div>
                        {title && <h3 className="text-foreground text-sm font-semibold">{title}</h3>}
                        {description && (
                            <p className="text-muted-foreground mt-0.5 text-sm">{description}</p>
                        )}
                    </div>
                    {actions && <div className="flex shrink-0 items-center gap-2">{actions}</div>}
                </div>
            )}

            <div className="text-foreground px-4 py-4 text-sm">{children}</div>

            {footer && (
                <div className="border-card-divider bg-card-footer border-t px-4 py-3">{footer}</div>
            )}
        </div>
    );
}

/** A labelled horizontal rule for splitting a long form or page into parts. */
export function Divider({ label }: { label?: ReactNode }) {
    if (!label) {
        return <hr className="border-border my-6" />;
    }

    return (
        <div className="my-6 flex items-center gap-3">
            <hr className="border-border grow" />
            <span className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                {label}
            </span>
            <hr className="border-border grow" />
        </div>
    );
}
