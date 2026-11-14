import type { CSSProperties, ReactNode } from 'react';
import { SpotIllustration } from './SpotIllustration';

interface CelebrationProps {
    /** A few words above the title, such as "Opening day". */
    eyebrow: string;
    title: string;
    children?: ReactNode;
    illustration: string;
    /** The school's logo, shown beside the title. */
    logoUrl?: string;
    /** Buttons for what to do next. */
    actions?: ReactNode;
}

/**
 * A big moment, said with a picture: a school has just opened.
 *
 * Shown once, on the visit it happens, so it can afford to take the top of
 * the page. Each part fades up in turn; with reduced motion it is simply
 * there.
 */
export function Celebration({ eyebrow, title, children, illustration, logoUrl, actions }: CelebrationProps) {
    const fade = 'motion-safe:animate-fade-up';
    const after = (seconds: number): CSSProperties => ({ animationDelay: `${seconds}s` });

    return (
        <section
            aria-label={title}
            className="bg-card ring-card-line overflow-hidden rounded-2xl shadow-xs ring-1"
        >
            <div className="bg-primary-50 flex justify-center px-5 pt-6 dark:bg-primary-950/40">
                <SpotIllustration src={illustration} size="lg" />
            </div>

            <div className="px-6 pt-5 pb-6 text-center">
                <p
                    style={after(0.15)}
                    className={`text-primary-700 text-[11px] font-bold tracking-[0.08em] uppercase dark:text-primary-300 ${fade}`}
                >
                    {eyebrow}
                </p>
                <div style={after(0.25)} className={`mt-2 flex items-center justify-center gap-3 ${fade}`}>
                    {logoUrl && (
                        <img src={logoUrl} alt="" className="size-10 shrink-0 rounded-full object-contain" />
                    )}
                    <h2 className="text-foreground text-2xl leading-tight font-bold tracking-[-0.01em]">{title}</h2>
                </div>
                {children && (
                    <div
                        style={after(0.35)}
                        className={`text-muted-foreground-1 mx-auto mt-2 max-w-md text-sm ${fade}`}
                    >
                        {children}
                    </div>
                )}
                {actions && (
                    <div style={after(0.5)} className={`mt-5 flex flex-wrap justify-center gap-3 ${fade}`}>
                        {actions}
                    </div>
                )}
            </div>
        </section>
    );
}
