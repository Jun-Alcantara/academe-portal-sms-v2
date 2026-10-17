import type { ReactNode } from 'react';

interface TopbarProps {
    /** The name or logo at the far left. */
    brand: ReactNode;
    /** The far right of the bar — usually the account menu. */
    right?: ReactNode;
    /** Leave out when there is no side menu for the bar to drive. */
    onToggleMenu?: () => void;
    menuExpanded?: boolean;
}

/** The bar across the top of every signed-in screen, edge to edge. */
export function Topbar({ brand, right, onToggleMenu, menuExpanded = true }: TopbarProps) {
    return (
        <header className="bg-card border-border flex h-14 w-full shrink-0 items-center gap-3 border-b px-4">
            {onToggleMenu && (
                <button
                    type="button"
                    onClick={onToggleMenu}
                    aria-controls="app-side-menu"
                    aria-expanded={menuExpanded}
                    aria-label={menuExpanded ? 'Narrow the menu' : 'Widen the menu'}
                    className="text-muted-foreground hover:bg-muted-hover hover:text-foreground -ml-1 shrink-0 rounded-lg p-2 transition-colors"
                >
                    <svg
                        className="size-5"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        aria-hidden="true"
                    >
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            )}

            <div className="text-foreground min-w-0 truncate text-sm font-semibold">{brand}</div>

            <div className="ml-auto flex shrink-0 items-center gap-2">{right}</div>
        </header>
    );
}
