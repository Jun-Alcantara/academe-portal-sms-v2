import type { ReactNode } from 'react';
import { SideMenu, type SideMenuGroup } from './SideMenu';
import { Topbar } from './Topbar';
import { useSidebarState } from './useSidebarState';

interface AppShellProps {
    groups: SideMenuGroup[];
    /** The href of the menu item the page belongs to. */
    current?: string;
    /** Left out, the menu items behave as ordinary links. */
    onSelect?: (href: string) => void;
    /** The far right of the top bar, usually the account menu. */
    account?: ReactNode;
    brand?: ReactNode;
    /** A thin line above the top bar, such as a WarningStrip. */
    notice?: ReactNode;
    children: ReactNode;
}

/**
 * The frame every signed-in screen sits in: a bar across the top, the menu
 * down the left, and the page itself in what is left.
 *
 * The menu narrows to a rail of icons and remembers that choice. On a screen
 * too narrow to hold both it is hidden instead, and opens over the page.
 *
 * With no groups there is no menu at all: no column, and no button in the
 * bar to open one. An empty rail is dead space, and a button that opens
 * nothing is worse than no button. It is also what the setup wizard wants: a
 * school being set up has nowhere else to go, and should not be shown a frame
 * that suggests otherwise.
 *
 * Height comes from the page, not the viewport, so the bar and the menu stay
 * put while only the page scrolls.
 *
 * The page is its own positioning box. Without that, anything absolutely
 * placed inside it (a screen-reader-only label, say) is placed against the
 * frame instead, escapes the page's scrolling, and stretches the window, so
 * the bar and the menu scroll away and leave white space below.
 */
export function AppShell({
    groups,
    current,
    onSelect,
    account,
    brand = 'SMS v2',
    notice,
    children,
}: AppShellProps) {
    const { collapsed, toggle } = useSidebarState();
    const hasMenu = groups.length > 0;

    return (
        <div className="bg-background text-foreground flex h-full flex-col">
            {notice}

            <Topbar
                brand={brand}
                right={account}
                onToggleMenu={hasMenu ? toggle : undefined}
                menuExpanded={!collapsed}
            />

            <div className="relative flex min-h-0 grow">
                {/* On a narrow screen the open menu covers the page, so the
                    cover itself is what closes it again. */}
                {hasMenu && !collapsed && (
                    <button
                        type="button"
                        onClick={toggle}
                        aria-label="Close the menu"
                        className="bg-foreground/30 absolute inset-0 z-20 md:hidden"
                    />
                )}

                {hasMenu && (
                    <aside
                        id="app-side-menu"
                        className={[
                            'bg-card border-border scrollbar-slim z-20 shrink-0 overflow-y-auto border-r p-2 transition-[width] duration-200',
                            'max-md:absolute max-md:inset-y-0 max-md:left-0',
                            collapsed ? 'w-16 max-md:hidden' : 'w-60',
                        ].join(' ')}
                    >
                        <SideMenu
                            groups={groups}
                            current={current}
                            onSelect={onSelect}
                            collapsed={collapsed}
                        />
                    </aside>
                )}

                <main className="relative min-w-0 grow overflow-y-auto px-4 py-6 md:px-6">
                    {/* Capped and centred, so lines and tables stay readable
                        on a wide screen instead of stretching edge to edge. */}
                    <div className="mx-auto w-full max-w-7xl">{children}</div>
                </main>
            </div>
        </div>
    );
}
