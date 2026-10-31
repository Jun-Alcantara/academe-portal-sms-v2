import { useId, useState } from 'react';
import type { SideMenuFolder as Folder } from './SideMenu';
import { SideMenuLink } from './SideMenuLink';

/**
 * A row of the side menu that opens to show the pages under it, such as
 * Extra charges holding Single student charge and Bulk charges. It starts
 * open when one of its pages is the one showing, so where you are is never
 * folded away.
 *
 * Only for the full-width menu. Narrowed to a rail, there are no words to
 * fold, so the menu lists the pages as icons of their own instead.
 */
export function SideMenuFolder({
    folder,
    current,
    onSelect,
}: {
    folder: Folder;
    current?: string;
    onSelect?: (href: string) => void;
}) {
    const holdsCurrent = folder.items.some((item) => item.href === current);
    const [open, setOpen] = useState(holdsCurrent);
    const listId = useId();

    return (
        <>
            <button
                type="button"
                aria-expanded={open}
                aria-controls={listId}
                onClick={() => setOpen(!open)}
                className="text-sidebar-nav-foreground hover:bg-sidebar-nav-hover flex w-full items-center justify-between gap-2 rounded-lg px-3 py-1.5 text-sm transition-colors"
            >
                <span className="flex min-w-0 items-center gap-2">
                    {folder.icon && (
                        <span className="flex size-5 shrink-0 items-center justify-center" aria-hidden="true">
                            {folder.icon}
                        </span>
                    )}
                    <span className="truncate">{folder.label}</span>
                </span>
                <ChevronIcon open={open} />
            </button>

            <ul id={listId} hidden={!open} className="border-sidebar-line ms-5 border-s ps-2">
                {folder.items.map((item) => (
                    <li key={item.href}>
                        <SideMenuLink
                            item={item}
                            isCurrent={item.href === current}
                            collapsed={false}
                            onSelect={onSelect}
                        />
                    </li>
                ))}
            </ul>
        </>
    );
}

function ChevronIcon({ open }: { open: boolean }) {
    return (
        <svg
            className={`text-muted-foreground size-4 shrink-0 transition-transform ${open ? 'rotate-180' : ''}`}
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="m6 9 6 6 6-6" />
        </svg>
    );
}
