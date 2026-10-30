import { useEffect, useRef, useState, type ReactNode } from 'react';

export interface Tab {
    id: string;
    label: string;
    content: ReactNode;
    /** Buttons at the right end of the tab row, shown only while this tab is open. */
    actions?: ReactNode;
}

/**
 * Switches between sections of one screen. Driven by Preline's tabs plugin.
 *
 * Opens on the first tab, or on `selected` when it names one. The page
 * decides that from its address, so a save made on the second tab can come
 * back to the second tab rather than the first.
 *
 * Preline does the switching; the row only listens for it, so the open
 * tab's own buttons can take the space at its right end.
 */
export function Tabs({ id, tabs, selected }: { id: string; tabs: Tab[]; selected?: string }) {
    const opened = tabs.some((tab) => tab.id === selected) ? selected : tabs[0]?.id;
    const [current, setCurrent] = useState(opened);
    const rowRef = useRef<HTMLDivElement>(null);
    const actions = tabs.find((tab) => tab.id === current)?.actions;

    useEffect(() => {
        const row = rowRef.current;
        const follow = (event: Event) => {
            const tabId = (event.target as HTMLElement).dataset.tabId;

            if (tabId) {
                setCurrent(tabId);
            }
        };

        row?.addEventListener('change.hs.tab', follow);

        return () => row?.removeEventListener('change.hs.tab', follow);
    }, []);

    return (
        <div>
            <div
                ref={rowRef}
                className="border-border flex flex-wrap items-end justify-between gap-x-4 border-b"
            >
                <nav
                    className="flex gap-x-1"
                    aria-label="Tabs"
                    role="tablist"
                    aria-orientation="horizontal"
                >
                    {tabs.map((tab) => (
                        <button
                            key={tab.id}
                            type="button"
                            id={`${id}-tab-${tab.id}`}
                            data-tab-id={tab.id}
                            data-hs-tab={`#${id}-panel-${tab.id}`}
                            aria-controls={`${id}-panel-${tab.id}`}
                            aria-selected={tab.id === opened}
                            role="tab"
                            className={[
                                'hs-tab-active:border-primary hs-tab-active:text-primary hs-tab-active:font-semibold',
                                'text-muted-foreground hover:text-foreground -mb-px border-b-2 border-transparent px-3 py-2 text-sm whitespace-nowrap transition-colors',
                                tab.id === opened ? 'active' : '',
                            ].join(' ')}
                        >
                            {tab.label}
                        </button>
                    ))}
                </nav>

                {actions && <div className="flex items-center gap-2 pb-2">{actions}</div>}
            </div>

            <div className="pt-4">
                {tabs.map((tab) => (
                    <div
                        key={tab.id}
                        id={`${id}-panel-${tab.id}`}
                        role="tabpanel"
                        aria-labelledby={`${id}-tab-${tab.id}`}
                        className={tab.id === opened ? '' : 'hidden'}
                    >
                        {tab.content}
                    </div>
                ))}
            </div>
        </div>
    );
}
