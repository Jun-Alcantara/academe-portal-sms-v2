import { Field, Select } from '@/components/ui';

type Section = { id: number; name: string; adviser: string | null };

/**
 * The section of the student's grade level to place them in, with its
 * adviser, and the plan they pay on. Only sections of that grade level in
 * that year, and only plans complete for it, are offered.
 */
export function PlacementFields({
    sections,
    plans,
    sectionId,
    planId,
    parentsPickPlan,
    errors,
    onSection,
    onPlan,
}: {
    sections: Section[];
    plans: { id: number; name: string }[];
    sectionId: string;
    planId: string;
    parentsPickPlan: boolean;
    errors: { section_id?: string; payment_plan_id?: string };
    onSection: (sectionId: string) => void;
    onPlan: (planId: string) => void;
}) {
    const section = sections.find((one) => String(one.id) === sectionId);

    return (
        <>
            <Field
                label="Section"
                htmlFor="section"
                error={errors.section_id}
                help={section ? `Adviser: ${section.adviser ?? 'none picked yet'}` : undefined}
                required
            >
                <Select
                    id="section"
                    placeholder="Pick a section"
                    value={sectionId}
                    hasError={Boolean(errors.section_id)}
                    options={sections.map((one) => ({ value: String(one.id), label: one.name }))}
                    onChange={(event) => onSection(event.target.value)}
                />
            </Field>

            <Field
                label="Payment plan"
                htmlFor="plan"
                error={errors.payment_plan_id}
                help={
                    parentsPickPlan
                        ? 'Starts on the plan the parent picked. Change it if another was agreed.'
                        : 'Your school picks the plan at enrollment.'
                }
                required
            >
                <Select
                    id="plan"
                    placeholder="Pick a plan"
                    value={planId}
                    hasError={Boolean(errors.payment_plan_id)}
                    options={plans.map((plan) => ({ value: String(plan.id), label: plan.name }))}
                    onChange={(event) => onPlan(event.target.value)}
                />
            </Field>
        </>
    );
}
