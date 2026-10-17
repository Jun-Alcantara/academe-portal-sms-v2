import type { ReactNode } from 'react';

/** A short note that appears when you hover or focus the thing it wraps. */
export function Tooltip({ content, children }: { content: string; children: ReactNode }) {
    return (
        <div className="hs-tooltip inline-flex">
            <span className="hs-tooltip-toggle inline-flex">{children}</span>
            <span
                className="hs-tooltip-content hs-tooltip-shown:visible hs-tooltip-shown:opacity-100 bg-tooltip text-tooltip-foreground invisible absolute z-20 inline-block rounded-md px-2 py-1 text-xs opacity-0 shadow-sm transition-opacity"
                role="tooltip"
            >
                {content}
            </span>
        </div>
    );
}
