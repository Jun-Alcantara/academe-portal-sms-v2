import type { ReactNode } from 'react';

export interface Tab {
    id: string;
    label: string;
    content: ReactNode;
}

/**
 * Switches between sections of one screen. Driven by Preline's tabs plugin.
 *
 * Opens on the first tab, or on `selected` when it names one. The page
 * decides that from its address, so a save made on the second tab can come
 * back to the second tab rather than the first.
 */
export function Tabs({ id, tabs, selected }: { id: string; tabs: Tab[]; selected?: string }) {
    const opened = tabs.some((tab) => tab.id === selected) ? selected : tabs[0]?.id;

    return (
        <div>
            <nav
                className="border-border flex gap-x-1 overflow-x-auto border-b"
                aria-label="Tabs"
                role="tablist"
                aria-orientation="horizontal"
            >
                {tabs.map((tab) => (
                    <button
                        key={tab.id}
                        type="button"
                        id={`${id}-tab-${tab.id}`}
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
