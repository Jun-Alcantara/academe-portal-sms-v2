import { CardSection, DetailList } from '@/components/ui';
import type { AnswerGroup } from '../Applicants/types';

/**
 * Who the student is, as the family wrote it on the application: one part
 * per group of the form, every answer lined up under its question. The
 * files sent with it are on the Documents tab.
 */
export function InformationTab({ details }: { details: AnswerGroup[] }) {
    if (details.length === 0) {
        return (
            <p className="text-muted-foreground text-sm">
                No application on file for this student.
            </p>
        );
    }

    return (
        <div className="space-y-5">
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
    );
}
