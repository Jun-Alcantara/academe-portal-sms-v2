import type { ReactNode } from 'react';

export interface SideMenuItem {
    label: string;
    href: string;
    /** A count shown on the right, e.g. how many applicants are waiting. */
    count?: number;
    /** Stands in for the label once the menu is narrowed to a rail. */
    icon?: ReactNode;
}

export interface SideMenuGroup {
    label: string;
    items: SideMenuItem[];
}

interface SideMenuProps {
    groups: SideMenuGroup[];
    /** The href of the item to draw as the current one. */
    current?: string;
    onSelect?: (href: string) => void;
    /** Narrows the menu to a rail of icons. The labels stay for screen readers. */
    collapsed?: boolean;
}

/** The menu down the side of a screen, grouped into sections. */
export function SideMenu({ groups, current, onSelect, collapsed = false }: SideMenuProps) {
    return (
        <nav className="bg-sidebar ring-sidebar-line rounded-xl p-2 ring-1" aria-label="Sections">
            {groups.map((group, index) => (
                <div key={group.label} className="mb-2 last:mb-0">
                    {collapsed ? (
                        /* With the words gone there is nothing left to head a
                           group with, so a line keeps them apart instead. */
                        index > 0 && <div className="border-sidebar-line mx-2 mb-2 border-t" />
                    ) : (
                        <p className="text-muted-foreground px-3 py-1.5 text-xs font-semibold tracking-wide uppercase">
                            {group.label}
                        </p>
                    )}

                    <ul>
                        {group.items.map((item) => (
                            <li key={item.href}>
                                <SideMenuLink
                                    item={item}
                                    isCurrent={item.href === current}
                                    collapsed={collapsed}
                                    onSelect={onSelect}
                                />
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </nav>
    );
}

/**
 * One row of the menu. Private to this file: a rail row and a full-width row
 * differ enough inside that the choice between them does not belong in the
 * middle of the list above.
 */
function SideMenuLink({
    item,
    isCurrent,
    collapsed,
    onSelect,
}: {
    item: SideMenuItem;
    isCurrent: boolean;
    collapsed: boolean;
    onSelect?: (href: string) => void;
}) {
    // The rail has no room for the count, so the hover text carries it.
    const hoverText = item.count === undefined ? item.label : `${item.label} (${item.count})`;

    return (
        <a
            href={item.href}
            aria-current={isCurrent ? 'page' : undefined}
            title={collapsed ? hoverText : undefined}
            onClick={
                onSelect
                    ? (event) => {
                          event.preventDefault();
                          onSelect(item.href);
                      }
                    : undefined
            }
            className={[
                'flex items-center rounded-lg text-sm transition-colors',
                collapsed ? 'justify-center px-2 py-2' : 'justify-between gap-2 px-3 py-1.5',
                isCurrent
                    ? 'bg-sidebar-nav-active text-foreground font-medium'
                    : 'text-sidebar-nav-foreground hover:bg-sidebar-nav-hover',
            ].join(' ')}
        >
            <span className="flex min-w-0 items-center gap-2">
                {(item.icon || collapsed) && (
                    <span
                        className="flex size-5 shrink-0 items-center justify-center"
                        aria-hidden="true"
                    >
                        {/* No icon given, so the first letter stands in — it is
                            still something to aim at and recognise. */}
                        {item.icon ?? (
                            <span className="text-xs font-semibold">{item.label.charAt(0)}</span>
                        )}
                    </span>
                )}
                <span className={collapsed ? 'sr-only' : 'truncate'}>{item.label}</span>
            </span>

            {!collapsed && item.count !== undefined && (
                <span className="bg-muted text-muted-foreground rounded-full px-1.5 py-0.5 text-xs tabular-nums">
                    {item.count}
                </span>
            )}
        </a>
    );
}
