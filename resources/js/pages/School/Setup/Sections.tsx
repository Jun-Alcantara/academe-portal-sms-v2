import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Button } from '@/components/ui';
import {
    SectionEditor,
    groupByLevel,
    toSectionsPayload,
    type GradeLevel,
    type SectionInput,
    type SectionsByLevel,
} from '../SectionEditor';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface Props extends WizardProps {
    schoolYearName: string;
    gradeLevels: GradeLevel[];
    sections: SectionInput[];
}

/**
 * Step six, and the only one that can be skipped.
 *
 * A school that has not decided its sections yet should not be held out of
 * its own system over it, and it can add them later on the sections screen,
 * which is the same editor as this one.
 */
export default function Sections({ schoolYearName, gradeLevels, sections, ...wizard }: Props) {
    const [rows, setRows] = useState<SectionsByLevel>(() => groupByLevel(gradeLevels, sections));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    // Skipped tells the server to remind the admin about sections on the dashboard.
    const save = (payload: ReturnType<typeof toSectionsPayload>, skipped = false) => {
        setProcessing(true);
        router.post(
            window.location.pathname,
            { sections: payload, skipped },
            { onError: setErrors, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    save(toSectionsPayload(rows));
                }}
            >
                <Alert tone="info" title={`Sections for ${schoolYearName}`}>
                    Advisers are not picked here because nobody has been invited to your school yet. You
                    can set them once your teachers have accounts, and you can come back and add
                    sections at any time.
                </Alert>

                <div className="mt-4">
                    <SectionEditor
                        gradeLevels={gradeLevels}
                        sections={rows}
                        onChange={setRows}
                        errors={errors}
                    />
                </div>

                <StepActions processing={processing} error={errors.sections}>
                    {/* Skipping is saving nothing, not saving something empty:
                        anything already typed is left where it is. */}
                    <Button
                        type="button"
                        variant="ghost"
                        disabled={processing}
                        onClick={() => save(toSectionsPayload(groupByLevel(gradeLevels, sections)), true)}
                    >
                        Skip for now
                    </Button>
                </StepActions>
            </form>
        </SetupShell>
    );
}
