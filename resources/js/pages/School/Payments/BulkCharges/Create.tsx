import { Head } from '@inertiajs/react';
import { Breadcrumb, Card } from '@/components/ui';
import { SchoolShell } from '../../SchoolShell';
import { BulkChargeFields } from './BulkChargeFields';
import { ChargeStep } from './ChargeStep';
import { StudentStep } from './StudentStep';
import { chargeSummary } from './summary';
import { TargetPicker } from './TargetPicker';
import type { EnrolledStudent, FeeItemChoice, Named, SectionChoice } from './types';
import { useBulkChargeForm } from './useBulkChargeForm';

interface CreateProps {
    /** School years that still take changes, the active one first. */
    years: Named[];
    defaultYearId: number | null;
    feeItems: FeeItemChoice[];
    gradeLevels: Named[];
    sections: SectionChoice[];
    students: EnrolledStudent[];
    today: string;
    storeUrl: string;
    indexUrl: string;
    logoutUrl: string;
}

/**
 * A charge for many students at once, in two steps: first the charge and
 * who it is for, then the students that reaches, all ticked, to untick
 * anyone who should not pay. Only students enrolled right now are listed.
 */
export default function Create(props: CreateProps) {
    const { form, step, setStep, reached, item, ready, change, next, apply } =
        useBulkChargeForm(props);
    const { data } = form;
    const errors = form.errors as Record<string, string>;

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title="New bulk charge" />

            <Breadcrumb
                crumbs={[
                    { label: 'Bulk charges', href: props.indexUrl },
                    { label: 'New bulk charge' },
                ]}
            />

            <div className="mx-auto mt-4 max-w-2xl">
                <h1 className="text-foreground text-xl font-semibold">New bulk charge</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    Say what the charge is and who it is for, then check the students before it is
                    applied.
                </p>

                <div className="mt-6">
                    {props.years.length === 0 ? (
                        <Card>
                            <p className="text-muted-foreground">
                                No school year is open for changes, so there is no one to charge.
                            </p>
                        </Card>
                    ) : step === 1 ? (
                        <ChargeStep ready={ready} onNext={next}>
                            <BulkChargeFields
                                data={data}
                                errors={errors}
                                years={props.years}
                                feeItems={props.feeItems}
                                today={props.today}
                                onChange={change}
                            />
                            <TargetPicker
                                targetType={data.target_type}
                                targetIds={data.target_ids}
                                gradeLevels={props.gradeLevels}
                                sections={props.sections.filter(
                                    (section) => section.schoolYearId === data.school_year_id,
                                )}
                                error={errors.target_ids ?? errors.target_type}
                                onChange={(targetType, targetIds) =>
                                    change({ target_type: targetType, target_ids: targetIds })
                                }
                            />
                        </ChargeStep>
                    ) : (
                        <StudentStep
                            summary={chargeSummary(
                                item,
                                data.fee_item_option_id,
                                data.amount,
                                data.due_on,
                            )}
                            students={reached}
                            ticked={data.student_year_ids}
                            error={errors.students ?? errors.student_year_ids ?? errors.charge}
                            processing={form.processing}
                            onTick={(ticked) => form.setData('student_year_ids', ticked)}
                            onBack={() => setStep(1)}
                            onApply={apply}
                        />
                    )}
                </div>
            </div>
        </SchoolShell>
    );
}
