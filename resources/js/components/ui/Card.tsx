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

/*
 * One surface, not three. The heading and the footer used to sit on filled
 * grey bands, which squeezed the content between them and made every card look
 * heavier than what it held. Space does the separating now, and the only line
 * is the hairline above the footer, where a real boundary helps.
 */
export function Card({ title, description, actions, footer, children }: CardProps) {
    const hasHeader = Boolean(title || actions);

    return (
        <div className="bg-card ring-card-line overflow-hidden rounded-2xl shadow-xs ring-1">
            {hasHeader && (
                <div className="flex items-start justify-between gap-4 px-5 pt-5 pb-4">
                    <div className="min-w-0">
                        {title && (
                            <h3 className="text-foreground text-[0.9375rem] leading-6 font-semibold">
                                {title}
                            </h3>
                        )}
                        {description && (
                            <p className="text-muted-foreground mt-0.5 text-sm">{description}</p>
                        )}
                    </div>
                    {actions && (
                        <div className="flex shrink-0 items-center gap-1.5">{actions}</div>
                    )}
                </div>
            )}

            {/* Takes its own top padding only when there is no heading above it. */}
            <div className={`text-foreground px-5 pb-5 text-sm ${hasHeader ? '' : 'pt-5'}`}>
                {children}
            </div>

            {footer && (
                <div className="border-card-divider text-muted-foreground border-t px-5 py-3.5 text-sm">
                    {footer}
                </div>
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
