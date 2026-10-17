import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Button } from '@/components/ui';
import { SchoolShell } from './SchoolShell';
import {
    SectionEditor,
    groupByLevel,
    toSectionsPayload,
    type GradeLevel,
    type SectionInput,
    type SectionsByLevel,
} from './SectionEditor';

interface Props {
    schoolYearName: string | null;
    gradeLevels: GradeLevel[];
    sections: SectionInput[];
    submitUrl: string;
    logoutUrl: string;
}

/**
 * The sections of the school year currently running.
 *
 * Setup lets the sections step be skipped, so without this screen a school
 * that skipped it would have no way to ever add one. The editor is the same
 * one the step uses, so the two cannot drift apart.
 */
export default function Sections({
    schoolYearName,
    gradeLevels,
    sections,
    submitUrl,
    logoutUrl,
}: Props) {
    const status = usePage().props.flash.status;
    const [rows, setRows] = useState<SectionsByLevel>(() => groupByLevel(gradeLevels, sections));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Sections" />

            <div className="mx-auto max-w-3xl">
                <h1 className="text-foreground text-xl font-semibold">Sections</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    {schoolYearName
                        ? `The sections running in ${schoolYearName}.`
                        : 'The sections of your current school year.'}
                </p>

                {status && (
                    <div className="mt-4">
                        <Alert tone="success" title={status} />
                    </div>
                )}

                <form
                    className="mt-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        setProcessing(true);
                        router.post(
                            submitUrl,
                            { sections: toSectionsPayload(rows) },
                            {
                                preserveScroll: true,
                                onError: setErrors,
                                onFinish: () => setProcessing(false),
                            },
                        );
                    }}
                >
                    <Alert tone="info" title="Advisers come later">
                        A section&rsquo;s adviser is picked once your teachers have accounts.
                        Inviting staff is its own screen.
                    </Alert>

                    <div className="mt-4">
                        <SectionEditor
                            gradeLevels={gradeLevels}
                            sections={rows}
                            onChange={setRows}
                            errors={errors}
                        />
                    </div>

                    <div className="mt-6">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving…' : 'Save sections'}
                        </Button>
                    </div>
                </form>
            </div>
        </SchoolShell>
    );
}
