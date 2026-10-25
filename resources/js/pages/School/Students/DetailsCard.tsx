import { Card, DetailList } from '@/components/ui';
import type { YearRecord } from './types';

/**
 * The few things staff look up about a student most: where they are placed
 * in their latest school year, and their birthday.
 */
export function DetailsCard({
    birthdate,
    current,
}: {
    birthdate: string;
    current: YearRecord | null;
}) {
    return (
        <Card title="Details" description={current?.schoolYear}>
            <DetailList
                blank="Not yet"
                items={[
                    { key: 'grade', label: 'Grade level', value: current?.gradeLevel },
                    { key: 'section', label: 'Section', value: current?.section },
                    { key: 'birthday', label: 'Birthday', value: birthdate },
                ]}
            />
        </Card>
    );
}
