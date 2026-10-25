import { Card } from '@/components/ui';
import { AnswerGroups } from '../Applicants/AnswerGroups';
import type { AnswerGroup } from '../Applicants/types';

/**
 * Who the student is, as the family wrote it on the application, grouped
 * as on the form. The files sent with it are on the Documents tab.
 */
export function InformationTab({ details }: { details: AnswerGroup[] }) {
    if (details.length === 0) {
        return (
            <Card title="Information">
                <p className="text-muted-foreground text-sm">
                    No application on file for this student.
                </p>
            </Card>
        );
    }

    return <AnswerGroups groups={details} />;
}
