import { useState } from 'react';
import { ActivityList, Card, openOverlay } from '@/components/ui';
import { CHANGES_MODAL, ChangesModal } from './ChangesModal';
import type { HistoryEntry } from './types';

/**
 * The back and forth between the family and the school, newest first: who
 * did what, when, and the note that went with it. What a family changed
 * opens in a box, so the timeline stays short. Staff only; the family never
 * sees it.
 */
export function HistoryCard({ history }: { history: HistoryEntry[] }) {
    const [shown, setShown] = useState<HistoryEntry | null>(null);

    const open = (entry: HistoryEntry) => {
        setShown(entry);
        openOverlay(CHANGES_MODAL);
    };

    return (
        <Card title="History">
            <ActivityList
                items={history.map((entry) => ({
                    id: entry.id,
                    title: entry.title,
                    actor: entry.actor,
                    at: entry.at,
                    body: <Detail entry={entry} onOpen={() => open(entry)} />,
                }))}
                empty="Nothing has happened to this application yet."
            />

            <ChangesModal at={shown?.at ?? null} changes={shown?.changes ?? []} />
        </Card>
    );
}

/** The note, or for a family's changes, how many answers changed and a way to read them. */
function Detail({ entry, onOpen }: { entry: HistoryEntry; onOpen: () => void }) {
    if (entry.kind === 'changed') {
        if (entry.changes === null) {
            return <>Which answers changed was not recorded.</>;
        }

        if (entry.changes.length === 0) {
            return <>Sent again with no answers changed.</>;
        }

        const count = entry.changes.length;

        return (
            <button type="button" onClick={onOpen} className="text-primary font-medium hover:underline">
                See {count} {count === 1 ? 'change' : 'changes'}
            </button>
        );
    }

    if (entry.note === null) {
        return null;
    }

    return (
        <span className="mt-1 block">
            <span className="sr-only">{entry.noteLabel}: </span>
            <span className="text-foreground border-border block border-s-2 ps-2.5 whitespace-pre-line">
                {entry.note}
            </span>
        </span>
    );
}
