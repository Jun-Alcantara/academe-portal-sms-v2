import type { FocusEvent, ReactNode } from 'react';

/**
 * A short note that appears when you hover or focus the thing it wraps.
 *
 * Preline only listens for focus on its own wrapper, which is never the
 * thing that takes focus (a button or a box inside it), so focus is passed
 * on to it from here. `block` stretches it to the width of the row, for a
 * note on a form box rather than on a button.
 */
export function Tooltip({
    content,
    children,
    block = false,
}: {
    content: string;
    children: ReactNode;
    block?: boolean;
}) {
    const shape = block ? 'flex w-full' : 'inline-flex';

    return (
        <div
            className={`hs-tooltip ${shape}`}
            onFocus={(event) => toggle(event, true)}
            onBlur={(event) => toggle(event, false)}
        >
            <span className={`hs-tooltip-toggle ${shape}`}>{children}</span>
            <span
                className="hs-tooltip-content hs-tooltip-shown:visible hs-tooltip-shown:opacity-100 bg-tooltip text-tooltip-foreground invisible absolute z-20 inline-block rounded-md px-2 py-1 text-xs opacity-0 shadow-sm transition-opacity"
                role="tooltip"
            >
                {content}
            </span>
        </div>
    );
}

function toggle(event: FocusEvent<HTMLDivElement>, shown: boolean) {
    const tooltip = window.$hsTooltipCollection?.find((item) => item.element.el === event.currentTarget);

    if (shown) {
        tooltip?.element.show();
    } else {
        tooltip?.element.hide();
    }
}
