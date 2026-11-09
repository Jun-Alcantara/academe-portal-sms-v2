import {
    Button,
    Modal,
    PriceCards,
    type PriceGridColumn,
    type PriceGridRow,
} from '@/components/ui';

/** The overlay that shows the finished price list the way a family sees it. */
export const PREVIEW_MODAL = 'schedule-of-fees-preview';

/** The button that opens the preview. Named for where it goes, not for finishing anything. */
export function PreviewButton() {
    return (
        <Button type="button" variant="ghost" size="sm" data-hs-overlay={`#${PREVIEW_MODAL}`}>
            See what it looks like
        </Button>
    );
}

/**
 * One grade level's price list laid out the way a family will be shown it
 * on the admission form. Handed the same rows and prices as the editor,
 * drafts and all, so what is previewed is what is about to be saved.
 */
export function PricePreview({
    levelName,
    rows,
    columns,
    priceAt,
}: {
    levelName: string;
    rows: PriceGridRow[];
    columns: PriceGridColumn[];
    priceAt: (rowKey: string, planId: number) => number | null;
}) {
    return (
        <Modal
            id={PREVIEW_MODAL}
            width="widest"
            title={`Here are your payment plans for ${levelName}`}
            description="Unsaved prices are included, so this is what you are about to save."
            footer={
                <Button variant="secondary" data-hs-overlay={`#${PREVIEW_MODAL}`}>
                    Close
                </Button>
            }
        >
            <PriceCards
                rows={rows}
                columns={columns}
                priceAt={(rowKey, planKey) => priceAt(rowKey, Number(planKey))}
                empty={`${levelName} pays for nothing yet.`}
            />
        </Modal>
    );
}
