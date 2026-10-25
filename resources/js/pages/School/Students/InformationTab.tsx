import { ActivityList, Card } from '@/components/ui';
import { AnswerGroups } from '../Applicants/AnswerGroups';
import type { AnswerGroup } from '../Applicants/types';
import { PlacementCard } from './PlacementCard';
import type { YearRecord } from './types';

/**
 * Who the student is, as the family wrote it on the application, and where
 * they stand each school year with the history of how they got there.
 * The files sent with the application are on the Documents tab.
 */
export function InformationTab({
    details,
    years,
    studentName,
}: {
    details: AnswerGroup[];
    years: YearRecord[];
    studentName: string;
}) {
    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            {/* First on a phone, where the status and the next step matter most. */}
            <div className="space-y-6 lg:order-2">
                {years.map((record) => (
                    <div key={record.id} className="space-y-6">
                        <PlacementCard record={record} studentName={studentName} />
                        <Card title={`History, ${record.schoolYear}`}>
                            <ActivityList items={record.history} />
                        </Card>
                    </div>
                ))}
            </div>

            <div className="lg:order-1">
                {details.length > 0 ? (
                    <AnswerGroups groups={details} />
                ) : (
                    <Card title="Information">
                        <p className="text-muted-foreground text-sm">
                            No application on file for this student.
                        </p>
                    </Card>
                )}
            </div>
        </div>
    );
}
