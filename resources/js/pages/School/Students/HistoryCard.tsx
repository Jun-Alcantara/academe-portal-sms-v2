import { ActivityList, Card } from '@/components/ui';
import type { YearRecord } from './types';

/**
 * Every status the student has passed through, newest first: who changed
 * it, when, and why. One list per school year once there is more than one.
 */
export function HistoryCard({ years }: { years: YearRecord[] }) {
    return (
        <Card title="History">
            <div className="space-y-6">
                {years.map((record) => (
                    <div key={record.id}>
                        {years.length > 1 && (
                            <p className="text-muted-foreground mb-3 text-xs font-semibold tracking-wide uppercase">
                                {record.schoolYear}
                            </p>
                        )}
                        <ActivityList items={record.history} />
                    </div>
                ))}
            </div>
        </Card>
    );
}
