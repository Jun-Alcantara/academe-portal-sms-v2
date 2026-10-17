export interface SideMenuItem {
    label: string;
    href: string;
    /** A count shown on the right, e.g. how many applicants are waiting. */
    count?: number;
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
}

/** The menu down the side of a screen, grouped into sections. */
export function SideMenu({ groups, current, onSelect }: SideMenuProps) {
    return (
        <nav className="bg-sidebar ring-sidebar-line rounded-xl p-2 ring-1" aria-label="Sections">
            {groups.map((group) => (
                <div key={group.label} className="mb-2 last:mb-0">
                    <p className="text-muted-foreground px-3 py-1.5 text-xs font-semibold tracking-wide uppercase">
                        {group.label}
                    </p>

                    <ul>
                        {group.items.map((item) => {
                            const isCurrent = item.href === current;

                            return (
                                <li key={item.href}>
                                    <a
                                        href={item.href}
                                        aria-current={isCurrent ? 'page' : undefined}
                                        onClick={
                                            onSelect
                                                ? (event) => {
                                                      event.preventDefault();
                                                      onSelect(item.href);
                                                  }
                                                : undefined
                                        }
                                        className={[
                                            'flex items-center justify-between gap-2 rounded-lg px-3 py-1.5 text-sm transition-colors',
                                            isCurrent
                                                ? 'bg-sidebar-nav-active text-foreground font-medium'
                                                : 'text-sidebar-nav-foreground hover:bg-sidebar-nav-hover',
                                        ].join(' ')}
                                    >
                                        <span>{item.label}</span>
                                        {item.count !== undefined && (
                                            <span className="bg-muted text-muted-foreground rounded-full px-1.5 py-0.5 text-xs tabular-nums">
                                                {item.count}
                                            </span>
                                        )}
                                    </a>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </nav>
    );
}
