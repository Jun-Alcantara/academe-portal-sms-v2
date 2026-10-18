import { Button } from '@/components/ui';
import { describeChanges } from './types';

/**
 * The one Save for the whole screen, and what it is about to write.
 *
 * It counts the work out — "Save 2 new, 3 changes" — because the list below
 * is searchable, and on a screen that searches, most of what a Save touches
 * is off the screen at the time. A button that said only "Save" would be
 * writing things out of sight without ever having mentioned them.
 *
 * Both buttons stay out of the way until there is something to save.
 * Nothing changed means nothing to press.
 */
export function FeesSaveBar({
    added,
    updated,
    label,
    processing,
    onSave,
    onDiscard,
}: {
    added: number;
    updated: number;
    /**
     * What the button says, where "new" and "changes" are the wrong words
     * for it. The schedule of fees counts prices and clearings, which
     * neither of those describes. Left off, it counts the usual way.
     */
    label?: string;
    processing: boolean;
    onSave: () => void;
    onDiscard: () => void;
}) {
    const unsaved = added + updated;

    if (unsaved === 0) {
        return null;
    }

    return (
        <div className="flex shrink-0 items-center gap-2">
            <Button variant="ghost-destructive" onClick={onDiscard} disabled={processing}>
                Discard
            </Button>

            <Button onClick={onSave} disabled={processing}>
                {processing ? 'Saving…' : (label ?? describeChanges(added, updated))}
            </Button>
        </div>
    );
}
