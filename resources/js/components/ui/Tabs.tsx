import type { ReactNode } from 'react';

export interface Tab {
    id: string;
    label: string;
    content: ReactNode;
}

/** Switches between sections of one screen. Driven by Preline's tabs plugin. */
export function Tabs({ id, tabs }: { id: string; tabs: Tab[] }) {
    return (
        <div>
            <nav
                className="border-border flex gap-x-1 border-b"
                aria-label="Tabs"
                role="tablist"
                aria-orientation="horizontal"
            >
                {tabs.map((tab, index) => (
                    <button
                        key={tab.id}
                        type="button"
                        id={`${id}-tab-${tab.id}`}
                        data-hs-tab={`#${id}-panel-${tab.id}`}
                        aria-controls={`${id}-panel-${tab.id}`}
                        aria-selected={index === 0}
                        role="tab"
                        className={[
                            'hs-tab-active:border-primary hs-tab-active:text-primary hs-tab-active:font-semibold',
                            'text-muted-foreground hover:text-foreground -mb-px border-b-2 border-transparent px-3 py-2 text-sm transition-colors',
                            index === 0 ? 'active' : '',
                        ].join(' ')}
                    >
                        {tab.label}
                    </button>
                ))}
            </nav>

            <div className="pt-4">
                {tabs.map((tab, index) => (
                    <div
                        key={tab.id}
                        id={`${id}-panel-${tab.id}`}
                        role="tabpanel"
                        aria-labelledby={`${id}-tab-${tab.id}`}
                        className={index === 0 ? '' : 'hidden'}
                    >
                        {tab.content}
                    </div>
                ))}
            </div>
        </div>
    );
}
