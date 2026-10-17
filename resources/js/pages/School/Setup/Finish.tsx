import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Card } from '@/components/ui';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface Props extends WizardProps {
    summary: {
        termSets: { name: string; terms: string[] }[];
        categories: { name: string; termSet: string | null; gradeLevels: string[] }[];
        schoolYear: {
            name: string;
            starts_on: string;
            ends_on: string;
            terms: { name: string; starts_on: string; ends_on: string }[];
        };
        sections: { gradeLevel: string; names: string[] }[];
    };
}

/**
 * Step seven. Everything set up, in one place, before the school opens.
 *
 * Worth a screen of its own: this is the last moment anything can be changed
 * without going round the settings screens, and a grade level in the wrong
 * place is far cheaper to spot here than after students are enrolled into it.
 */
export default function Finish({ summary, ...wizard }: Props) {
    const [processing, setProcessing] = useState(false);

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    setProcessing(true);
                    router.post(window.location.pathname, {}, { onFinish: () => setProcessing(false) });
                }}
            >
                <div className="space-y-3">
                    <Card title="Terms">
                        <dl className="space-y-2">
                            {summary.termSets.map((termSet) => (
                                <SummaryRow
                                    key={termSet.name}
                                    term={termSet.name}
                                    detail={termSet.terms.join(', ')}
                                />
                            ))}
                        </dl>
                    </Card>

                    <Card title="Grade levels" description="Lowest to highest.">
                        <dl className="space-y-2">
                            {summary.categories.map((category) => (
                                <SummaryRow
                                    key={category.name}
                                    term={`${category.name}${category.termSet ? ` · ${category.termSet}` : ''}`}
                                    detail={category.gradeLevels.join(', ')}
                                />
                            ))}
                        </dl>
                    </Card>

                    <Card
                        title={summary.schoolYear.name}
                        description={`${summary.schoolYear.starts_on} to ${summary.schoolYear.ends_on}`}
                    >
                        <dl className="space-y-2">
                            {summary.schoolYear.terms.map((term) => (
                                <SummaryRow
                                    key={term.name}
                                    term={term.name}
                                    detail={`${term.starts_on} to ${term.ends_on}`}
                                />
                            ))}
                        </dl>
                    </Card>

                    <Card title="Sections">
                        {summary.sections.length === 0 ? (
                            <p className="text-muted-foreground">
                                None yet. You can add them from the Sections screen once your
                                school is open, and pick advisers once your teachers have
                                accounts.
                            </p>
                        ) : (
                            <dl className="space-y-2">
                                {summary.sections.map((group) => (
                                    <SummaryRow
                                        key={group.gradeLevel}
                                        term={group.gradeLevel}
                                        detail={group.names.join(', ')}
                                    />
                                ))}
                            </dl>
                        )}
                    </Card>
                </div>

                <StepActions processing={processing} label="Finish setup and open the school" />
            </form>
        </SetupShell>
    );
}

function SummaryRow({ term, detail }: { term: string; detail: string }) {
    return (
        <div className="grid gap-x-4 sm:grid-cols-[12rem_1fr]">
            <dt className="text-foreground font-medium">{term}</dt>
            <dd className="text-muted-foreground">{detail}</dd>
        </div>
    );
}
