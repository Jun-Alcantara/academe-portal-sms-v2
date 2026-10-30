import { CardSection, DetailList } from '@/components/ui';
import type { YearRecord } from './types';

/**
 * The few things staff look up about a student most: where they are placed
 * in their latest school year, and their birthday. The school year shows
 * on the right of the heading.
 */
export function DetailsSection({
    birthdate,
    current,
}: {
    birthdate: string;
    current: YearRecord | null;
}) {
    return (
        <CardSection title="Details" aside={current?.schoolYear}>
            <DetailList
                blank="Not yet"
                items={[
                    { key: 'grade', label: 'Grade level', value: current?.gradeLevel },
                    { key: 'section', label: 'Section', value: current?.section },
                    { key: 'birthday', label: 'Birthday', value: birthdate },
                ]}
            />
        </CardSection>
    );
}
