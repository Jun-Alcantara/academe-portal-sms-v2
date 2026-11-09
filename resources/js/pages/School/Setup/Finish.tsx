import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ButtonLink, Card, GradeLadder, TermRibbon, YearTimeline } from '@/components/ui';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface SummaryTerm {
    name: string;
    termSet: string;
    starts_on: string;
    ends_on: string;
    startsOnDate: string;
    endsOnDate: string;
}

interface Props extends WizardProps {
    summary: {
        termSets: { name: string; terms: string[] }[];
        categories: { name: string; termSet: string | null; gradeLevels: string[] }[];
        schoolYear: {
            name: string;
            starts_on: string;
            ends_on: string;
            startsOnDate: string;
            endsOnDate: string;
            terms: SummaryTerm[];
        };
        sections: { gradeLevel: string; names: string[] }[];
    };
    editUrls: { termSets: string; gradeLevels: string; schoolYear: string; sections: string };
}

/**
 * Step seven. Everything set up, in one place, before the school opens.
 *
 * Worth a screen of its own: this is the last moment anything can be changed
 * without going round the settings screens, and a grade level in the wrong
 * place is far cheaper to spot here than after students are enrolled into it.
 * Each part is drawn the way its step drew it, with a link straight back.
 */
export default function Finish({ summary, editUrls, ...wizard }: Props) {
    const [processing, setProcessing] = useState(false);
    const year = summary.schoolYear;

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
                    <Card title="Terms" actions={<EditLink href={editUrls.termSets} />}>
                        <dl className="space-y-3">
                            {summary.termSets.map((termSet) => (
                                <div key={termSet.name} className="grid items-center gap-x-4 gap-y-1 sm:grid-cols-[8rem_1fr]">
                                    <dt className="text-foreground font-medium">{termSet.name}</dt>
                                    <dd>
                                        <TermRibbon label={termSet.name} terms={termSet.terms} />
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </Card>

                    <Card title="Grade levels" description="Lowest to highest." actions={<EditLink href={editUrls.gradeLevels} />}>
                        <GradeLadder
                            groups={summary.categories.map((category) => ({
                                name: category.termSet ? `${category.name} · ${category.termSet}` : category.name,
                                levels: category.gradeLevels,
                            }))}
                        />
                    </Card>

                    <Card
                        title={year.name}
                        description={`${year.starts_on} to ${year.ends_on}`}
                        actions={<EditLink href={editUrls.schoolYear} />}
                    >
                        <YearTimeline
                            startsOn={year.startsOnDate}
                            endsOn={year.endsOnDate}
                            rows={summary.termSets.map((termSet) => ({
                                name: termSet.name,
                                terms: year.terms
                                    .filter((term) => term.termSet === termSet.name)
                                    .map((term) => ({ name: term.name, starts_on: term.startsOnDate, ends_on: term.endsOnDate })),
                            }))}
                        />
                        <dl className="mt-4 grid gap-x-6 gap-y-1 sm:grid-cols-2">
                            {year.terms.map((term) => (
                                <div key={`${term.termSet}-${term.name}`} className="flex gap-3">
                                    <dt className="text-foreground w-28 shrink-0 font-medium">{term.name}</dt>
                                    <dd className="text-muted-foreground">
                                        {term.starts_on} to {term.ends_on}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </Card>

                    <Card title="Sections" actions={<EditLink href={editUrls.sections} />}>
                        {summary.sections.length === 0 ? (
                            <p className="text-muted-foreground">
                                None yet. You can add them from the Sections screen once your school is open,
                                and pick advisers once your teachers have accounts.
                            </p>
                        ) : (
                            <dl className="space-y-2">
                                {summary.sections.map((group) => (
                                    <div key={group.gradeLevel} className="grid gap-x-4 sm:grid-cols-[8rem_1fr]">
                                        <dt className="text-foreground font-medium">{group.gradeLevel}</dt>
                                        <dd className="text-muted-foreground">{group.names.join(', ')}</dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                    </Card>
                </div>

                <StepActions processing={processing} label="Open my school" />
            </form>
        </SetupShell>
    );
}

function EditLink({ href }: { href: string }) {
    return (
        <ButtonLink href={href} variant="ghost-primary" size="sm">
            Edit
        </ButtonLink>
    );
}
