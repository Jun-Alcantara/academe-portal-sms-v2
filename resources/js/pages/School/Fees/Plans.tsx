import { Head, router, usePage } from '@inertiajs/react';
import { Alert, Button, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { PlusIcon } from '../icons';
import { SchoolShell } from '../SchoolShell';
import { FeesActions } from './FeesActions';
import { FeesSaveBar } from './FeesSaveBar';
import { PaymentPlanDetail } from './PaymentPlanDetail';
import { PaymentPlanList } from './PaymentPlanList';
import type { PaymentPlanProp } from './types';
import { usePaymentPlanDrafts } from './usePaymentPlanDrafts';
import { useUnsavedChangesGuard } from './useUnsavedChangesGuard';

interface Props {
    plans: PaymentPlanProp[];
    saveUrl: string;
    dueDatesUrl: string;
    logoutUrl: string;
}

/**
 * The ways a family can spread what they owe, and the payments each one
 * splits into.
 *
 * Names only. When each payment falls due belongs to a school year and
 * gets rewritten every June, so it has a screen of its own — asking for a
 * name and a date in the same breath meant one screen doing two jobs when
 * only one of them was ever being changed.
 */
export default function Plans({ plans, saveUrl, dueDatesUrl, logoutUrl }: Props) {
    const status = usePage().props.flash.status;
    const editor = usePaymentPlanDrafts(plans, saveUrl);

    useUnsavedChangesGuard(editor.unsaved, 'payment plan');

    const selected = editor.selected;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Payment plans" />

            <div>
                <h1 className="text-foreground text-xl font-semibold">Payment plans</h1>
                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                    The ways a family can spread what they owe. Named once and used every school
                    year — only the due dates change.
                </p>
            </div>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            <FeesActions
                left={
                    <Button type="button" variant="ghost-primary" onClick={editor.add}>
                        <PlusIcon />
                        Add a payment plan
                    </Button>
                }
            >
                <FeesSaveBar
                    added={editor.added}
                    updated={editor.updated}
                    processing={editor.processing}
                    onSave={editor.save}
                    onDiscard={editor.discardAll}
                />

                {/* Last, so it stays put when Save and Discard appear. */}
                <Button variant="secondary" onClick={() => router.visit(dueDatesUrl)}>
                    Manage due dates
                </Button>
            </FeesActions>

            <div>
                <MasterDetail
                    list={
                        <PaymentPlanList
                            rows={editor.rows}
                            selectedKey={editor.selectedKey}
                            isDirty={editor.isDirty}
                            hasError={editor.hasError}
                            onSelect={editor.select}
                        />
                    }
                    detail={
                        selected === null ? (
                            <MasterDetailEmpty>
                                Add a way to pay to begin — most schools offer cash in full and one
                                or two ways to spread it.
                            </MasterDetailEmpty>
                        ) : (
                            <PaymentPlanDetail
                                /* Keyed, so switching plans remounts the
                                   panel — which is what lets the name field
                                   focus itself on a plan just added. */
                                key={selected.key}
                                row={selected}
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
        </SchoolShell>
    );
}
