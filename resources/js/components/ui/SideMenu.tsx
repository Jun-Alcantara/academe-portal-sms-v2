import type { ReactNode } from 'react';
import { SideMenuFolder as FolderRow } from './SideMenuFolder';
import { SideMenuLink } from './SideMenuLink';

export interface SideMenuItem {
    label: string;
    href: string;
    /** A count shown on the right, e.g. how many applicants are waiting. */
    count?: number;
    /** Stands in for the label once the menu is narrowed to a rail. */
    icon?: ReactNode;
}

/** A row that opens to show the pages under it. */
export interface SideMenuFolder {
    label: string;
    icon?: ReactNode;
    items: SideMenuItem[];
}

export interface SideMenuGroup {
    label: string;
    items: (SideMenuItem | SideMenuFolder)[];
}

interface SideMenuProps {
    groups: SideMenuGroup[];
    /** The href of the item to draw as the current one. */
    current?: string;
    onSelect?: (href: string) => void;
    /** Narrows the menu to a rail of icons. The labels stay for screen readers. */
    collapsed?: boolean;
}

/** Whether a menu entry is a folder of pages rather than a page. */
export function isSideMenuFolder(entry: SideMenuItem | SideMenuFolder): entry is SideMenuFolder {
    return 'items' in entry;
}

/** Every page in a group, the ones inside folders included. */
export function sideMenuPages(group: SideMenuGroup): SideMenuItem[] {
    return group.items.flatMap((entry) => (isSideMenuFolder(entry) ? entry.items : [entry]));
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
                        {/* On the rail a folder has no words to fold, so its pages stand as icons of their own. */}
                        {(collapsed ? sideMenuPages(group) : group.items).map((entry) => (
                            <li key={isSideMenuFolder(entry) ? `folder:${entry.label}` : entry.href}>
                                {isSideMenuFolder(entry) ? (
                                    <FolderRow folder={entry} current={current} onSelect={onSelect} />
                                ) : (
                                    <SideMenuLink
                                        item={entry}
                                        isCurrent={entry.href === current}
                                        collapsed={collapsed}
                                        onSelect={onSelect}
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </nav>
    );
}
