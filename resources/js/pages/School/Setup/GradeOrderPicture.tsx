import { Card, GradeLadder } from '@/components/ui';
import type { CategoryRow } from './GradeLevelGroupDetail';

/**
 * The Grade levels step's order, drawn rather than explained: students climb
 * one step a year and graduate from the top. Redrawn as rows are dragged.
 *
 * The Grade levels screen after setup keeps the written note instead, since
 * it also names the grade students graduate from.
 */
export function GradeOrderPicture({ rows }: { rows: CategoryRow[] }) {
    return (
        <Card
            title="Lowest to highest"
            description="Students move up one step each year and graduate from the last one. Drag to change the order."
        >
            <GradeLadder
                groups={rows.map((row) => ({
                    name: row.name,
                    levels: row.gradeLevels.map((level) => level.name),
                }))}
            />
        </Card>
    );
}
