import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { reach } from './reach';
import { isFirstStepError, readyToCheck } from './steps';
import type { BulkChargeForm, EnrolledStudent, FeeItemChoice, Named } from './types';

/**
 * The bulk charge being set up, across both steps: the form, the students
 * it reaches, which step is showing, and moving between them.
 *
 * Unticking a student holds for as long as they stay in reach, so going
 * back to change the charge, or being sent back by a refusal, never ticks
 * them again. Only students newly reached come in ticked.
 */
export function useBulkChargeForm({
    years,
    defaultYearId,
    feeItems,
    students,
    today,
    storeUrl,
}: {
    years: Named[];
    defaultYearId: number | null;
    feeItems: FeeItemChoice[];
    students: EnrolledStudent[];
    today: string;
    storeUrl: string;
}) {
    const [step, setStep] = useState<1 | 2>(1);
    // Everyone listed the last time the students were shown, ticked or not.
    const [listed, setListed] = useState<number[]>([]);
    const firstYear = defaultYearId ?? years[0]?.id ?? null;
    const form = useForm<BulkChargeForm>({
        school_year_id: firstYear,
        fee_item_id: null,
        fee_item_option_id: null,
        amount: null,
        due_on: today,
        target_type: 'school',
        target_ids: [],
        student_year_ids: [],
    });
    const { data } = form;

    // A year that closed while the page was open drops out of the list it came back with.
    useEffect(() => {
        if (!years.some((year) => year.id === data.school_year_id)) {
            form.setData('school_year_id', firstYear);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [years]);

    const reached = reach(students, data.school_year_id, data.target_type, data.target_ids);
    const item = feeItems.find((feeItem) => feeItem.id === data.fee_item_id);

    // Sections belong to one year, so ticked ones are dropped when the year changes.
    const change = (changes: Partial<BulkChargeForm>) => {
        const yearChanged =
            changes.school_year_id !== undefined && changes.school_year_id !== data.school_year_id;
        form.setData({
            ...data,
            ...changes,
            ...(yearChanged && data.target_type === 'sections' ? { target_ids: [] } : {}),
        });
    };

    const next = () => {
        form.setData(
            'student_year_ids',
            reached
                .filter(
                    (student) =>
                        !listed.includes(student.id) || data.student_year_ids.includes(student.id),
                )
                .map((student) => student.id),
        );
        setListed(reached.map((student) => student.id));
        setStep(2);
    };

    const apply = () =>
        form.post(storeUrl, {
            onError: (refused) => {
                if (Object.keys(refused).some(isFirstStepError)) {
                    setStep(1);
                }
            },
        });

    return {
        form,
        step,
        setStep,
        reached,
        item,
        ready: readyToCheck(data, item),
        change,
        next,
        apply,
    };
}
