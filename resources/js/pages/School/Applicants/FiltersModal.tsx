import { useEffect, useState } from 'react';
import { Button, DateRangePicker, Field, Modal, Select, closeOverlay } from '@/components/ui';

/** What the plan filter sends for applications where staff will choose the plan. */
export const NO_PLAN = 'staff';

export const FILTERS_ID = 'applicant-filters';

type Choice = { id: number; name: string };

/** The filters kept in the box, as the list's address carries them. */
export interface MoreFilters {
    grade: number | null;
    plan: string | null;
    status: string | null;
    sentFrom: string | null;
    sentTo: string | null;
}

export const NO_FILTERS: MoreFilters = {
    grade: null,
    plan: null,
    status: null,
    sentFrom: null,
    sentTo: null,
};

/** How many of the box's filters are on, for its button. The date span counts once. */
export function countOn(filters: MoreFilters): number {
    return [filters.grade, filters.plan, filters.status, filters.sentFrom ?? filters.sentTo].filter(
        (value) => value !== null,
    ).length;
}

/**
 * The less used ways of narrowing the Applicants list, in a box so the bar
 * keeps only the search and the school year. Nothing changes until Apply;
 * Clear takes every filter in the box off at once.
 */
export function FiltersModal({
    value,
    gradeLevels,
    paymentPlans,
    statuses,
    onApply,
}: {
    value: MoreFilters;
    gradeLevels: Choice[];
    paymentPlans: Choice[];
    statuses: { value: string; label: string }[];
    onApply: (filters: MoreFilters) => void;
}) {
    const [draft, setDraft] = useState(value);
    const set = (changes: Partial<MoreFilters>) => setDraft({ ...draft, ...changes });

    // What the list shows can change from outside, such as going back a page.
    useEffect(() => setDraft(value), [JSON.stringify(value)]); // eslint-disable-line react-hooks/exhaustive-deps

    const apply = (filters: MoreFilters) => {
        onApply(filters);
        closeOverlay(FILTERS_ID);
    };

    return (
        <Modal
            id={FILTERS_ID}
            title="Filter applications"
            footer={
                <>
                    <Button variant="ghost" onClick={() => apply(NO_FILTERS)}>
                        Clear
                    </Button>
                    <Button onClick={() => apply(draft)}>Apply</Button>
                </>
            }
        >
            <div className="space-y-4">
                <Field label="Grade level" htmlFor="filter-grade">
                    <Select
                        id="filter-grade"
                        value={draft.grade === null ? '' : String(draft.grade)}
                        options={[
                            { value: '', label: 'Every grade level' },
                            ...choices(gradeLevels),
                        ]}
                        onChange={(event) =>
                            set({ grade: event.target.value ? Number(event.target.value) : null })
                        }
                    />
                </Field>

                <Field label="Payment plan" htmlFor="filter-plan">
                    <Select
                        id="filter-plan"
                        value={draft.plan ?? ''}
                        options={[
                            { value: '', label: 'Every payment plan' },
                            ...choices(paymentPlans),
                            { value: NO_PLAN, label: 'Staff will choose' },
                        ]}
                        onChange={(event) => set({ plan: event.target.value || null })}
                    />
                </Field>

                <Field label="Status" htmlFor="filter-status">
                    <Select
                        id="filter-status"
                        value={draft.status ?? ''}
                        options={[{ value: '', label: 'Every status' }, ...statuses]}
                        onChange={(event) => set({ status: event.target.value || null })}
                    />
                </Field>

                <Field
                    label="Sent between"
                    htmlFor="filter-sent"
                    help="Click the first day, then the last. Both days are included."
                >
                    <DateRangePicker
                        id="filter-sent"
                        placeholder="First day to last day"
                        start={draft.sentFrom ?? ''}
                        end={draft.sentTo ?? ''}
                        onChange={(start, end) =>
                            set({ sentFrom: start || null, sentTo: end || null })
                        }
                    />
                </Field>
            </div>
        </Modal>
    );
}

function choices(list: Choice[]) {
    return list.map((choice) => ({ value: String(choice.id), label: choice.name }));
}
