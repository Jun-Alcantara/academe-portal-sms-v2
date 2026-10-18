import { Head, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Alert, Button, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { PlusIcon } from '../icons';
import { SchoolShell } from '../SchoolShell';
import { FEE_CATEGORIES_MODAL, FeeCategoriesModal } from './FeeCategoriesModal';
import { FeeItemDetail } from './FeeItemDetail';
import { FeeItemList } from './FeeItemList';
import { FeesActions } from './FeesActions';
import { FeesSaveBar } from './FeesSaveBar';
import { groupRows } from './grouping';
import { matchesSearch, toCategoryRows, type CategoryProp, type FeeItemProp } from './types';
import { useFeeItemDrafts } from './useFeeItemDrafts';
import { useUnsavedChangesGuard } from './useUnsavedChangesGuard';

interface Props {
    items: FeeItemProp[];
    categories: CategoryProp[];
    saveUrl: string;
    categoriesUrl: string;
    logoutUrl: string;
}

/**
 * What the school charges for.
 *
 * The first of the two lists everything else about fees is built on: the
 * price list needs these to be about, and a charge put on one student
 * names one of them.
 *
 * The list is long — tens or hundreds of items — so it is grouped and
 * searchable, and the one Save counts out loud what it is about to write.
 * Those go together: once a search can hide most of the list, a Save that
 * said nothing would be writing rows the person cannot see.
 */
export default function Items({
    items,
    categories,
    saveUrl,
    categoriesUrl,
    logoutUrl,
}: Props) {
    const status = usePage().props.flash.status;
    const groups = useMemo(() => toCategoryRows(categories), [categories]);
    const editor = useFeeItemDrafts(items, saveUrl);
    const [query, setQuery] = useState('');

    useUnsavedChangesGuard(editor.unsaved, 'fee item');

    const nameOf = (id: number | null) =>
        groups.find((group) => group.id === id)?.name ?? 'Not grouped';

    const visible = editor.rows.filter((row) => matchesSearch(row, query, nameOf));
    const selected = editor.selected;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Fee items" />

            <div>
                <h1 className="text-foreground text-xl font-semibold">Fee items</h1>
                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                    Everything your school charges for, grouped however your school groups it.
                    Written down once and used every school year — only the prices change, and
                    those are set on the schedule of fees.
                </p>
            </div>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            <FeesActions
                left={
                    <>
                        <Button
                            type="button"
                            variant="ghost-primary"
                            // Into whichever group is being looked at, which
                            // is nearly always the one the next item is for.
                            onClick={() => editor.add(selected?.categoryId ?? null)}
                        >
                            <PlusIcon />
                            Add a fee item
                        </Button>

                        <Button
                            type="button"
                            variant="ghost"
                            data-hs-overlay={`#${FEE_CATEGORIES_MODAL}`}
                        >
                            {groups.length === 0 ? 'Set up groups' : 'Edit groups'}
                        </Button>
                    </>
                }
            >
                <FeesSaveBar
                    added={editor.added}
                    updated={editor.updated}
                    processing={editor.processing}
                    onSave={editor.save}
                    onDiscard={editor.discardAll}
                />
            </FeesActions>

            <div>
                <MasterDetail
                    list={
                        <FeeItemList
                            groups={groupRows(visible, groups)}
                            query={query}
                            total={editor.rows.length}
                            shown={visible.length}
                            selectedKey={editor.selectedKey}
                            isDirty={editor.isDirty}
                            hasError={editor.hasError}
                            onQueryChange={setQuery}
                            onSelect={editor.select}
                        />
                    }
                    detail={
                        selected === null ? (
                            <MasterDetailEmpty>
                                Pick a fee item to work on, or add what your school charges for —
                                Tuition, Library, Uniform.
                            </MasterDetailEmpty>
                        ) : (
                            <FeeItemDetail
                                /* Keyed, so switching items remounts the
                                   panel — which is what lets the name field
                                   focus itself on an item just added, and
                                   only on that one. */
                                key={selected.key}
                                row={selected}
                                categories={groups}
                                errors={editor.errorsFor(selected.key)}
                                autoFocusName={selected.key === editor.focusKey}
                                onChange={editor.edit}
                                onDrop={() => editor.drop(selected)}
                                onRemovedOnServer={() => editor.removed(selected)}
                            />
                        )
                    }
                />
            </div>

            <FeeCategoriesModal categories={groups} saveUrl={categoriesUrl} />
        </SchoolShell>
    );
}
