import { useForm } from '@inertiajs/react';
import {
    keyOfType,
    type Answer,
    type Answers,
    type FieldType,
    type FormGroup,
    type InitialAnswers,
    type OpenYear,
} from './types';

/** Choosing one of these clears the ones after it, which depended on it. */
const DEPENDENTS: Partial<Record<FieldType, FieldType[]>> = {
    school_year: ['level_category', 'grade_level'],
    level_category: ['grade_level'],
};

/** A change to any of these can change which plans are offered. */
const CHANGES_PLAN: FieldType[] = ['school_year', 'level_category', 'grade_level'];

/**
 * The form's answers, the sizes and the plan chosen, with the narrowing
 * kept honest: a new school year clears the level and grade level picked
 * under the old one, and any of the three clears the sizes and the plan,
 * since another grade level sells other things at other prices.
 *
 * An application sent back for changes starts from its earlier answers.
 */
export function useAdmissionForm(groups: FormGroup[], years: OpenYear[], initial: InitialAnswers | null = null) {
    const form = useForm<{
        answers: Answers;
        /** By fee item id: the size picked, such as which uniform. */
        sizes: Record<string, number>;
        payment_plan_id: number | null;
        privacy_accepted: boolean;
    }>({
        answers: initial?.answers ?? initialAnswers(groups, years),
        sizes: initial?.sizes ?? {},
        payment_plan_id: initial?.paymentPlanId ?? null,
        privacy_accepted: false,
    });

    const answer = (key: string, value: Answer) => {
        const type = groups
            .flatMap((group) => group.fields)
            .find((field) => field.key === key)?.type;
        const changesPlan = type !== undefined && CHANGES_PLAN.includes(type);
        const cleared = (type === undefined ? [] : (DEPENDENTS[type] ?? []))
            .map((dependent) => keyOfType(groups, dependent))
            .filter((dependentKey): dependentKey is string => dependentKey !== undefined);

        form.setData({
            ...form.data,
            answers: {
                ...form.data.answers,
                [key]: value,
                ...Object.fromEntries(cleared.map((dependentKey) => [dependentKey, ''])),
            },
            sizes: changesPlan ? {} : form.data.sizes,
            payment_plan_id: changesPlan ? null : form.data.payment_plan_id,
        });
    };

    return { form, answer };
}

/** With only one year open, there is nothing to choose, so it is chosen already. */
function initialAnswers(groups: FormGroup[], years: OpenYear[]): Answers {
    const yearKey = keyOfType(groups, 'school_year');

    return yearKey !== undefined && years.length === 1 ? { [yearKey]: String(years[0].id) } : {};
}
