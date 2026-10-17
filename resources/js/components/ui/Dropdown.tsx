import { cloneElement, isValidElement } from 'react';
import type { ReactElement, ReactNode } from 'react';

export interface DropdownItem {
    label: string;
    /** Drawn in the dangerous colour, for things like delete. */
    destructive?: boolean;
    onSelect?: () => void;
}

interface DropdownProps {
    /** The button that opens the menu. It becomes the toggle itself. */
    trigger: ReactNode;
    items: DropdownItem[];
    align?: 'start' | 'end';
}

/*
 * The trigger is used as the toggle rather than wrapped in a button of our
 * own. Callers pass a <Button>, which is already a <button>, and a button
 * inside a button is invalid HTML: React warns about it and the browser
 * un-nests the markup, which breaks hydration. Preline does not need the
 * wrapper — when it finds no `.hs-dropdown-toggle` it falls back to the first
 * child of `.hs-dropdown`, which is the trigger. The aria attributes are added
 * here so every caller gets them; Preline flips `aria-expanded` as the menu
 * opens and closes, but only on an element that already carries it.
 */
function asToggle(trigger: ReactNode): ReactNode {
    if (!isValidElement(trigger)) {
        return trigger;
    }

    return cloneElement(trigger as ReactElement<Record<string, unknown>>, {
        'aria-haspopup': 'menu',
        'aria-expanded': false,
    });
}

/** A menu that drops down from a button. Driven by Preline's dropdown plugin. */
export function Dropdown({ trigger, items, align = 'start' }: DropdownProps) {
    return (
        <div className="hs-dropdown relative inline-flex">
            {asToggle(trigger)}

            <div
                className={[
                    'hs-dropdown-menu hs-dropdown-open:opacity-100 bg-dropdown ring-dropdown-line',
                    'z-20 hidden min-w-48 rounded-lg p-1 opacity-0 shadow-lg ring-1 transition-opacity duration-150',
                    align === 'end' ? 'end-0' : 'start-0',
                ].join(' ')}
                role="menu"
                aria-orientation="vertical"
            >
                {items.map((item) => (
                    <button
                        key={item.label}
                        type="button"
                        role="menuitem"
                        onClick={item.onSelect}
                        className={[
                            'block w-full rounded-md px-3 py-2 text-start text-sm transition-colors',
                            item.destructive
                                ? 'text-destructive hover:bg-destructive hover:text-destructive-foreground'
                                : 'text-dropdown-item-foreground hover:bg-dropdown-item-hover',
                        ].join(' ')}
                    >
                        {item.label}
                    </button>
                ))}
            </div>
        </div>
    );
}
