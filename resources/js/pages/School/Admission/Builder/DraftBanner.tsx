import { Alert, Button } from '@/components/ui';

export interface DraftInfo {
    savedAt: string;
    savedBy: string | null;
    previewUrl: string;
}

/**
 * Says the builder is showing a draft rather than the live form, with its
 * preview link and a way to throw it away.
 */
export function DraftBanner({
    draft,
    processing,
    onPublish,
    onDiscard,
}: {
    draft: DraftInfo;
    processing: boolean;
    /** Puts the draft on the form parents see, with any edits still on screen. */
    onPublish: () => void;
    onDiscard: () => void;
}) {
    const when = new Date(draft.savedAt).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    return (
        <Alert tone="info" title="You are editing a draft">
            <p>
                Saved {when}
                {draft.savedBy ? ` by ${draft.savedBy}` : ''}. Parents still see the form as it was
                until you make it live.
            </p>
            <div className="mt-2 flex flex-wrap items-center gap-3">
                <Button type="button" size="sm" loading={processing} onClick={onPublish}>
                    Make it live
                </Button>
                <a
                    href={draft.previewUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="text-primary text-sm font-semibold hover:underline"
                >
                    Preview the draft
                </a>
                <Button
                    type="button"
                    variant="ghost-destructive"
                    size="sm"
                    disabled={processing}
                    onClick={onDiscard}
                >
                    Discard the draft
                </Button>
            </div>
        </Alert>
    );
}
