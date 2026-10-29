import { Head } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Alert, Button } from '@/components/ui';
import { SchoolMasthead } from '../School/SchoolMasthead';
import type { Choice } from './answerParts';
import { FormGroupCard } from './FormGroupCard';
import { PlanChoice } from './PlanChoice';
import { PrivacyConsent } from './PrivacyConsent';
import { SizeChoice } from './SizeChoice';
import type { FormGroup, InitialAnswers, OpenYear, UpdateOf } from './types';
import { UpdateBanner } from './UpdateBanner';
import { useAdmissionForm } from './useAdmissionForm';
import { useChoices } from './useChoices';

interface Props {
    schoolName: string;
    logoUrl: string;
    privacyText: string | null;
    parentsPickPlan: boolean;
    groups: FormGroup[];
    years: OpenYear[];
    studentCategories: Choice[];
    /** A draft's preview: drawn the same, but nothing can be sent. */
    preview: boolean;
    submitUrl: string | null;
    placesUrl: string;
    /** Null on a draft's preview, which takes no documents. */
    documentsUrl: string | null;
    /** Set when a family is changing an application the school sent back. */
    update?: UpdateOf;
    /** The earlier answers such a change starts from. */
    initial?: InitialAnswers;
}

/**
 * The school's admission form, on its own address, for a parent to fill in
 * without an account.
 *
 * Drawn entirely from what the school set: its own fields in its own order,
 * and only the school years, grade levels and payment plans that are open
 * and complete. The server checks the answers against the same things.
 */
export default function Form(props: Props) {
    const { groups, years, parentsPickPlan } = props;
    const { form, answer } = useAdmissionForm(groups, years, props.initial);
    const asked = new Set(groups.flatMap((group) => group.fields.map((field) => field.key)));
    const choices = useChoices(groups, years, form.data.answers, props.studentCategories);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (props.submitUrl !== null && !props.preview) {
            form.post(props.submitUrl, { preserveScroll: true });
        }
    };

    const errors = form.errors as Record<string, string>;
    const fees = choices.gradeLevel ? choices.year?.fees[choices.gradeLevel.id] : undefined;
    const hasErrors = Object.keys(errors).length > 0;

    return (
        <div className="bg-background min-h-screen px-4 py-8 sm:px-6">
            <Head title={`Online admission · ${props.schoolName}`} />

            <div className="mx-auto max-w-3xl">
                <SchoolMasthead
                    schoolName={props.schoolName}
                    logoUrl={props.logoUrl}
                    tagline="Online admission"
                />

                {props.preview && (
                    <div className="mb-5">
                        <Alert tone="warning" title="This is a preview of a draft">
                            Parents do not see these changes yet, and nothing can be sent from this
                            page.
                        </Alert>
                    </div>
                )}

                {props.update && <UpdateBanner update={props.update} />}

                {years.length === 0 ? (
                    <Alert tone="info" title="Admission is closed">
                        {props.schoolName} is not taking applications online right now. Please check
                        again later, or contact the school.
                    </Alert>
                ) : (
                    <form onSubmit={submit} className="space-y-5" noValidate>
                        {errors.form && <Alert tone="error" title={errors.form} />}

                        {groups.map((group) => (
                            <FormGroupCard
                                key={group.key}
                                group={group}
                                asked={asked}
                                answers={form.data.answers}
                                errors={errors}
                                choicesFor={choices.choicesFor}
                                placesUrl={props.placesUrl}
                                documentsUrl={props.preview ? null : props.documentsUrl}
                                onAnswer={answer}
                            />
                        ))}

                        {parentsPickPlan && (
                            <SizeChoice
                                fees={fees}
                                picked={form.data.sizes}
                                errors={errors}
                                onPick={(feeItemId, optionId) =>
                                    form.setData('sizes', {
                                        ...form.data.sizes,
                                        [feeItemId]: optionId,
                                    })
                                }
                            />
                        )}

                        {parentsPickPlan && (
                            <PlanChoice
                                gradeLevel={choices.gradeLevel}
                                plans={choices.year?.plans ?? []}
                                fees={fees}
                                sizes={form.data.sizes}
                                selected={form.data.payment_plan_id}
                                error={errors.payment_plan_id}
                                onPick={(planId) => form.setData('payment_plan_id', planId)}
                            />
                        )}

                        {hasErrors && (
                            <Alert tone="error" title="Some answers need another look">
                                Nothing was sent yet. Check the fields marked in red, then send the
                                application again.
                            </Alert>
                        )}

                        {props.privacyText && (
                            <PrivacyConsent
                                schoolName={props.schoolName}
                                text={props.privacyText}
                                accepted={form.data.privacy_accepted}
                                error={errors.privacy_accepted}
                                onChange={(accepted) => form.setData('privacy_accepted', accepted)}
                            />
                        )}

                        <div className="[&>button]:w-full sm:[&>button]:w-auto">
                            <Button
                                type="submit"
                                size="lg"
                                loading={form.processing}
                                disabled={
                                    props.preview ||
                                    (Boolean(props.privacyText) && !form.data.privacy_accepted)
                                }
                            >
                                {props.update ? 'Send changes' : 'Send application'}
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </div>
    );
}
