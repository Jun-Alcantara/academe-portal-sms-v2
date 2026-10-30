import { Badge, Button, Timeline } from '@/components/ui';
import { Specimen } from './Section';

/**
 * Timeline as a student's payment history uses it: two payments on one day,
 * one of them voided, and one on an earlier day.
 */
export function TimelineSpecimen() {
    return (
        <Specimen name="Timeline" note="entries grouped under their day, newest first; an entry can carry an action">
            <div className="max-w-xl">
                <Timeline
                    days={[
                        {
                            key: 'oct-30',
                            heading: 'Oct 30, 2026',
                            entries: [
                                {
                                    key: 1,
                                    title: '₱4,000.00 in Cash',
                                    body: 'Tuition Fee · Due at enrollment',
                                    meta: 'Invoice no. 1002 · Recorded by Jun Alcantara',
                                    action: (
                                        <Button variant="ghost-destructive" size="sm">
                                            Void
                                        </Button>
                                    ),
                                },
                                {
                                    key: 2,
                                    title: (
                                        <span className="flex items-center gap-2">
                                            <span className="line-through">₱375.00 in GCash</span>
                                            <Badge tone="error">Voided</Badge>
                                        </span>
                                    ),
                                    body: 'Field Trip · 1st Payment',
                                    meta: 'Invoice no. 1001 · Recorded by Jun Alcantara',
                                },
                            ],
                        },
                        {
                            key: 'oct-25',
                            heading: 'Oct 25, 2026',
                            entries: [
                                {
                                    key: 3,
                                    title: '₱1,000.00 in Bank Transfer',
                                    body: 'Tuition Fee · Due at enrollment',
                                    meta: 'Invoice no. 1000 · Recorded by Maria Santos',
                                },
                            ],
                        },
                    ]}
                />
            </div>
        </Specimen>
    );
}
