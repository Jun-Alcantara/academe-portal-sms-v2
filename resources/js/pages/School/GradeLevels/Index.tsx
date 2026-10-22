import { Head } from '@inertiajs/react';
import { Badge, Card } from '@/components/ui';
import { GradeOrderNote } from '../GradeOrderNote';
import { SchoolShell } from '../SchoolShell';
import type { GroupProp, TermSetOption } from './types';

interface Props {
    categories: GroupProp[];
    termSets: TermSetOption[];
    /** The last grade level in use, where students graduate. */
    graduatingGrade: string | null;
    runningYearName: string | null;
    upcomingYearName: string | null;
    submitUrl: string;
    logoutUrl: string;
}

/**
 * A school's grade level groups and grade levels, after setup.
 *
 * For now an outline of what is in use: every group in order, the terms it
 * follows, and its grade levels numbered across the whole order. Editing
 * arrives on this same page.
 */
export default function GradeLevels({
    categories,
    termSets,
    graduatingGrade,
    runningYearName,
    logoutUrl,
}: Props) {
    const termSetName = (id: number | null) =>
        termSets.find((termSet) => termSet.id === id)?.name ?? 'No terms chosen';

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Grade levels" />

            <div className="mx-auto max-w-3xl">
                <h1 className="text-foreground text-xl font-semibold">Grade levels</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    {runningYearName
                        ? `The grade levels your school teaches, in ${runningYearName} and after.`
                        : 'The grade levels your school teaches.'}
                </p>

                <div className="mt-6">
                    <GradeOrderNote graduatingGrade={graduatingGrade} />
                </div>

                <div className="mt-4 space-y-4">
                    {categories.map((group) => (
                        <Card
                            key={group.id}
                            title={group.name}
                            description={`Follows ${termSetName(group.term_set_id)}`}
                        >
                            <ol className="divide-border divide-y">
                                {group.grade_levels.map((level) => (
                                    <li key={level.id} className="flex items-center gap-x-3 py-2">
                                        <span className="text-muted-foreground w-6 text-end text-xs tabular-nums">
                                            {level.number}
                                        </span>
                                        <span className="text-foreground grow">{level.name}</span>
                                        {group === categories.at(-1) &&
                                            level === group.grade_levels.at(-1) && (
                                                <Badge>Graduating</Badge>
                                            )}
                                    </li>
                                ))}
                            </ol>
                        </Card>
                    ))}
                </div>
            </div>
        </SchoolShell>
    );
}
