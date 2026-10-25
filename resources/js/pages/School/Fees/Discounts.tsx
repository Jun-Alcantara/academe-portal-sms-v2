import { Head } from '@inertiajs/react';
import { Button, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { PlusIcon } from '../icons';
import { SchoolShell } from '../SchoolShell';
import { DiscountDetail } from './DiscountDetail';
import { DiscountList } from './DiscountList';
import type { DiscountProp, FeeItemGroup } from './discountTypes';
import { FeesActions } from './FeesActions';
import { FeesSaveBar } from './FeesSaveBar';
import { useDiscountDrafts } from './useDiscountDrafts';
import { useUnsavedChangesGuard } from './useUnsavedChangesGuard';

interface Props {
    discounts: DiscountProp[];
    feeItemGroups: FeeItemGroup[];
    feeItemsUrl: string;
    saveUrl: string;
    logoutUrl: string;
}

/**
 * The discounts a school offers, written once so staff pick from a list
 * rather than inventing one at the counter.
 */
export default function Discounts({
    discounts,
    feeItemGroups,
    feeItemsUrl,
    saveUrl,
    logoutUrl,
}: Props) {
    const editor = useDiscountDrafts(discounts, saveUrl);

    useUnsavedChangesGuard(editor.unsaved ? 1 : 0, 'change');

    const selected = editor.selected;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Discounts" />

            <div>
                <h1 className="text-foreground text-xl font-semibold">Discounts</h1>
                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                    The discounts your school offers, and the fee items each one comes off. Staff
                    give a student a discount by picking it from this list.
                </p>
            </div>

            <FeesActions
                left={
                    <Button type="button" variant="ghost-primary" onClick={editor.add}>
                        <PlusIcon />
                        Add a discount
                    </Button>
                }
            >
                <FeesSaveBar
                    added={0}
                    updated={editor.unsaved ? 1 : 0}
                    label="Save discounts"
                    processing={editor.processing}
                    onSave={editor.save}
                    onDiscard={editor.discard}
                />
            </FeesActions>

            <MasterDetail
                list={
                    <DiscountList
                        rows={editor.rows}
                        selectedKey={editor.selectedKey}
                        hasError={editor.hasError}
                        onSelect={editor.select}
                        onReorder={editor.setRows}
                    />
                }
                detail={
                    selected === null ? (
                        <MasterDetailEmpty>
                            Add a discount to begin, such as a sibling discount or an academic
                            scholarship.
                        </MasterDetailEmpty>
                    ) : (
                        <DiscountDetail
                            key={selected.key}
                            row={selected}
                            errors={editor.errorsFor(selected.key)}
                            feeItemGroups={feeItemGroups}
                            feeItemsUrl={feeItemsUrl}
                            autoFocusName={selected.key === editor.focusKey}
                            onChange={editor.edit}
                            onRemove={() => editor.remove(selected)}
                        />
                    )
                }
            />
        </SchoolShell>
    );
}
