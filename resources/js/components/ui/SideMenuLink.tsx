import type { SideMenuItem } from './SideMenu';

/**
 * One row of the side menu. Its own file because both the menu and a folder
 * inside it draw rows; a rail row and a full-width row differ enough inside
 * that the choice between them does not belong in the middle of either list.
 */
export function SideMenuLink({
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
                        {/* No icon given, so the first letter stands in. It is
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
