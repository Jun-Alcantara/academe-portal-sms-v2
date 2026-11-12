import { Head } from '@inertiajs/react';
import { Button, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { PlusIcon } from '../icons';
import { SchoolShell } from '../SchoolShell';
import { CopyPreviousYear } from './CopyPreviousYear';
import { FeesActions } from './FeesActions';
import { FeesSaveBar } from './FeesSaveBar';
import { PaymentPlanDetail, type PlanYear } from './PaymentPlanDetail';
import { PaymentPlanList } from './PaymentPlanList';
import { ReadyMadePlanButtons } from './ReadyMadePlanButtons';
import { SchoolYearPicker, type SchoolYearOption } from './SchoolYearPicker';
import type { PaymentPlanProp } from './types';
import { usePaymentPlanDrafts } from './usePaymentPlanDrafts';
import { useUnsavedChangesGuard } from './useUnsavedChangesGuard';

interface Props {
    plans: PaymentPlanProp[];
    /** The year whose dates are on screen, or null at a school with no school year yet. */
    schoolYear: SchoolYearOption | null;
    schoolYears: SchoolYearOption[];
    /** The year Copy would take from, or null when there is nothing to copy. */
    copyFrom: { name: string } | null;
    saveUrl: string;
    copyUrl: string;
    logoutUrl: string;
}

/**
 * The ways a family can spread what they owe, the payments each one splits
 * into, and when each payment falls due.
 *
 * The names are written once and used every year. The dates belong to the
 * school year picked beside the plan's name, and are the only part that
 * changes from one year to the next. One Save writes both.
 */
export default function Plans({
    plans,
    schoolYear,
    schoolYears,
    copyFrom,
    saveUrl,
    copyUrl,
    logoutUrl,
}: Props) {
    const editor = usePaymentPlanDrafts(plans, saveUrl, schoolYear?.id ?? null);

    useUnsavedChangesGuard(editor.unsaved, 'payment plan');

    const selected = editor.selected;

    const year: PlanYear | null =
        schoolYear === null
            ? null
            : {
                  name: schoolYear.name,
                  startsOn: schoolYear.startsOn ?? '',
                  picker: (id) => (
                      <SchoolYearPicker
                          id={id}
                          current={schoolYear}
                          years={schoolYears}
                          /* The open plan stays open. Any edits are dropped:
                             the guard has already asked, and dates typed for
                             one year must never be saved into another. */
                          visit={{
                              preserveState: true,
                              preserveScroll: true,
                              onSuccess: editor.discardAll,
                          }}
                      />
                  ),
                  copyOffer: copyFrom && (
                      <CopyPreviousYear
                          previousYearName={copyFrom.name}
                          schoolYearId={schoolYear.id}
                          copyUrl={copyUrl}
                          title={`Copy the dates from ${copyFrom.name}?`}
                          blocked={
                              editor.unsaved > 0 ? 'Save or discard your changes first.' : undefined
                          }
                      >
                          Every plan&rsquo;s dates become last year&rsquo;s, moved on a year. It
                          replaces the dates here now, and each one is still worth checking.
                      </CopyPreviousYear>
                  ),
              };

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Payment plans" />

            <div>
                <h1 className="text-foreground text-xl font-semibold">Payment plans</h1>
                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                    The ways a family can spread what they owe, and when each payment is due. Named
                    once and used every school year. Only the due dates change.
                </p>
            </div>

            <FeesActions
                left={
                    <Button type="button" variant="ghost-primary" onClick={() => editor.add()}>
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
            </FeesActions>

            <div>
                <MasterDetail
                    list={
                        <PaymentPlanList
                            rows={editor.rows}
                            dated={schoolYear !== null}
                            selectedKey={editor.selectedKey}
                            isDirty={editor.isDirty}
                            hasError={editor.hasError}
                            onSelect={editor.select}
                            after={
                                schoolYear?.startsOn &&
                                schoolYear.endsOn && (
                                    <ReadyMadePlanButtons
                                        rows={editor.rows}
                                        startsOn={schoolYear.startsOn}
                                        endsOn={schoolYear.endsOn}
                                        onAdd={editor.add}
                                    />
                                )
                            }
                        />
                    }
                    detail={
                        selected === null ? (
                            <MasterDetailEmpty>
                                Add a way to pay to begin. Most schools offer cash in full and one
                                or two ways to spread it.
                            </MasterDetailEmpty>
                        ) : (
                            <PaymentPlanDetail
                                /* Keyed, so switching plans remounts the
                                   panel, which is what lets the name field
                                   focus itself on a plan just added. */
                                key={selected.key}
                                row={selected}
                                year={year}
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
