import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Alert, Breadcrumb, Button, Card, DetailList } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { DiscountPicker } from './DiscountPicker';
import { EnrollBlocked } from './EnrollBlocked';
import { firstSizes, type PickedSizes, type SizeGroup } from './enrollChoices';
import { PlacementFields } from './PlacementFields';
import { SizeFields } from './SizeFields';
import type { DiscountChoice } from './types';

interface EnrollProps {
    student: { name: string; number: string };
    /** Fixed by the application: not chosen here. */
    record: { schoolYear: string; gradeLevel: string };
    /** Seats is null for no limit. Taken is how many students are in it already. */
    sections: { id: number; name: string; adviser: string | null; seats: number | null; taken: number }[];
    /** The plans complete for this grade level this year. */
    plans: { id: number; name: string }[];
    /** The parent's pick, when it is still one of the plans above. */
    planId: number | null;
    parentsPickPlan: boolean;
    /** By plan id: the things that come in sizes on that plan. */
    sizes: Record<string, SizeGroup[]>;
    /** The sizes the parent picked on the admission form, by fee item id. */
    parentSizes: PickedSizes;
    discounts: DiscountChoice[];
    allowsMultipleDiscounts: boolean;
    canGiveDiscounts: boolean;
    saveUrl: string;
    studentUrl: string;
    listUrl: string;
    logoutUrl: string;
}

/**
 * Enrolling one student. The school year and grade level come from the
 * application; staff pick the section, confirm or change the plan, pick
 * sizes, and give any discounts. Saving enrolls them at once and writes
 * their fees; payment is not needed to be enrolled.
 */
export default function Enroll(props: EnrollProps) {
    const form = useForm({
        section_id: props.sections.length === 1 ? String(props.sections[0].id) : '',
        payment_plan_id: props.planId === null ? '' : String(props.planId),
        sizes: firstSizes(
            props.planId === null ? undefined : props.sizes[props.planId],
            props.parentSizes,
        ),
        discount_type_ids: [] as number[],
    });

    const sizeGroups = props.sizes[form.data.payment_plan_id] ?? [];
    const blocked = props.plans.length === 0 || props.sections.length === 0;

    // Another plan prices other sizes, so each choice starts over: on the parent's, where the new plan has it.
    const pickPlan = (planId: string) =>
        form.setData({
            ...form.data,
            payment_plan_id: planId,
            sizes: firstSizes(props.sizes[planId], props.parentSizes),
        });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(props.saveUrl);
    };

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={`Enroll ${props.student.name}`} />

            <Breadcrumb
                crumbs={[
                    { label: 'Students', href: props.listUrl },
                    { label: props.student.name, href: props.studentUrl },
                    { label: 'Enroll' },
                ]}
            />

            <h1 className="text-foreground mt-4 text-xl font-semibold">
                Enroll {props.student.name}
            </h1>
            <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                {props.student.number}
            </p>

            {(form.errors as Record<string, string | undefined>).enrollment && (
                <div className="mt-6">
                    <Alert tone="error" title="Not enrolled">
                        {(form.errors as Record<string, string | undefined>).enrollment}
                    </Alert>
                </div>
            )}

            <EnrollBlocked
                hasPlans={props.plans.length > 0}
                hasSections={props.sections.length > 0}
                schoolYear={props.record.schoolYear}
                gradeLevel={props.record.gradeLevel}
            />

            <form onSubmit={submit} className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                {/* First on a phone: who is being enrolled into what, before the choices. */}
                <div className="space-y-6 lg:order-2">
                    <Card title="Enrolling for">
                        <DetailList
                            items={[
                                {
                                    key: 'year',
                                    label: 'School year',
                                    value: props.record.schoolYear,
                                },
                                {
                                    key: 'grade',
                                    label: 'Grade level',
                                    value: props.record.gradeLevel,
                                },
                            ]}
                        />
                    </Card>

                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" loading={form.processing} disabled={blocked}>
                            Enroll
                        </Button>
                        <Button variant="secondary" onClick={() => router.visit(props.studentUrl)}>
                            Cancel
                        </Button>
                    </div>
                </div>
                <div className="lg:order-1">
                    <Card title="Placement and fees">
                        <div className="space-y-5">
                            <PlacementFields
                                sections={props.sections}
                                plans={props.plans}
                                sectionId={form.data.section_id}
                                planId={form.data.payment_plan_id}
                                parentsPickPlan={props.parentsPickPlan}
                                errors={form.errors}
                                onSection={(sectionId) => form.setData('section_id', sectionId)}
                                onPlan={pickPlan}
                            />

                            <SizeFields
                                groups={sizeGroups}
                                picked={form.data.sizes}
                                errors={form.errors as Record<string, string | undefined>}
                                onPick={(feeItemId, optionId) =>
                                    form.setData('sizes', {
                                        ...form.data.sizes,
                                        [String(feeItemId)]: optionId,
                                    })
                                }
                            />

                            {props.canGiveDiscounts && (
                                <DiscountPicker
                                    choices={props.discounts}
                                    allowsMultiple={props.allowsMultipleDiscounts}
                                    picked={form.data.discount_type_ids}
                                    error={form.errors.discount_type_ids}
                                    onChange={(picked) => form.setData('discount_type_ids', picked)}
                                />
                            )}
                        </div>
                    </Card>
                </div>
            </form>
        </SchoolShell>
    );
}
