import { Alert, Field, Select } from '@/components/ui';

type Section = {
    id: number;
    name: string;
    adviser: string | null;
    /** Null for no limit. */
    seats: number | null;
    /** Students already placed in it. */
    taken: number;
};

/**
 * The section of the student's grade level to place them in, with its
 * adviser, and the plan they pay on. Only sections of that grade level in
 * that year, and only plans complete for it, are offered.
 *
 * Each section says how many of its seats are taken. A full one is still
 * offered and still saves; picking it only brings up a warning, because
 * schools do squeeze one more in.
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
    const full = section !== undefined && section.seats !== null && section.taken >= section.seats;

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
                    options={sections.map((one) => ({ value: String(one.id), label: optionLabel(one) }))}
                    onChange={(event) => onSection(event.target.value)}
                />
            </Field>

            {full && (
                <Alert tone="warning" title={`${section.name} is full`}>
                    {section.taken} of {section.seats} seats are taken. You can still enroll this
                    student here.
                </Alert>
            )}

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

/** A section as the list shows it, with how full it is when it has a limit. */
function optionLabel(section: Section): string {
    if (section.seats === null) {
        return section.name;
    }

    const state = section.taken >= section.seats ? ', full' : '';

    return `${section.name} (${section.taken} of ${section.seats} seats taken${state})`;
}
