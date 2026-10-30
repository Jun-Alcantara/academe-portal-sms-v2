import { Card, CardSection, DetailList } from '@/components/ui';
import type { AnswerGroup } from '../Applicants/types';
import { DetailsSection } from './DetailsSection';
import { HistoryCard } from './HistoryCard';
import type { YearRecord } from './types';

/**
 * Who the student is, in two cards side by side. On the left, their
 * placement and birthday, then what the family wrote on the application,
 * one part per group of the form, every answer lined up under its
 * question. On the right, every status they have passed through. The
 * files sent with the application are on the Documents tab.
 *
 * On a phone the history follows the answers.
 */
export function InformationTab({
    details,
    birthdate,
    years,
}: {
    details: AnswerGroup[];
    birthdate: string;
    /** Newest school year first. */
    years: YearRecord[];
}) {
    return (
        <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <Card>
                <div className="space-y-5">
                    <DetailsSection birthdate={birthdate} current={years[0] ?? null} />

                    {details.length === 0 && (
                        <p className="text-muted-foreground border-card-divider border-t pt-5 text-sm">
                            No application on file for this student.
                        </p>
                    )}

                    {details.map((group) => (
                        <CardSection key={group.label} title={group.label}>
                            <DetailList
                                items={group.answers.map((answer) => ({
                                    key: answer.key,
                                    label: answer.label,
                                    value: answer.value,
                                }))}
                            />
                        </CardSection>
                    ))}
                </div>
            </Card>

            <HistoryCard years={years} />
        </div>
    );
}
