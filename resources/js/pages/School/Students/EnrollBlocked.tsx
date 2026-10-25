import { Alert } from '@/components/ui';

/**
 * Why a student cannot be enrolled yet, when they cannot: their grade level
 * has no plan ready this year, or no section to be placed in.
 */
export function EnrollBlocked({
    hasPlans,
    hasSections,
    schoolYear,
    gradeLevel,
}: {
    hasPlans: boolean;
    hasSections: boolean;
    schoolYear: string;
    gradeLevel: string;
}) {
    if (!hasPlans) {
        return (
            <div className="mt-6">
                <Alert tone="warning" title="No payment plan is ready for this grade level">
                    {gradeLevel} needs prices on at least one plan, and every payment of that plan a
                    due date in {schoolYear}, before anyone can be enrolled in it.
                </Alert>
            </div>
        );
    }

    if (!hasSections) {
        return (
            <div className="mt-6">
                <Alert tone="warning" title="No sections yet">
                    {gradeLevel} has no sections in {schoolYear}. Add one on the Sections screen
                    first.
                </Alert>
            </div>
        );
    }

    return null;
}
