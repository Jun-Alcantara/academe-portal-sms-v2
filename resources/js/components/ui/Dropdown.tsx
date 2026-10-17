import type { ReactNode } from 'react';

export interface DropdownItem {
    label: string;
    /** Drawn in the dangerous colour, for things like delete. */
    destructive?: boolean;
    onSelect?: () => void;
}

interface DropdownProps {
    /** The button that opens the menu. */
    trigger: ReactNode;
    items: DropdownItem[];
    align?: 'start' | 'end';
}

/** A menu that drops down from a button. Driven by Preline's dropdown plugin. */
export function Dropdown({ trigger, items, align = 'start' }: DropdownProps) {
    return (
        <div className="hs-dropdown relative inline-flex">
            <button
                type="button"
                className="hs-dropdown-toggle inline-flex"
                aria-haspopup="menu"
                aria-expanded="false"
            >
                {trigger}
            </button>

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
