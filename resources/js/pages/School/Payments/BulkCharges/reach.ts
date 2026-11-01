import type { EnrolledStudent, TargetType } from './types';

/**
 * The enrolled students a bulk charge would reach, worked out the same way
 * the server does: everyone in the year, or those in the ticked grade
 * levels or sections. Shown before anything is charged, so the list can be
 * checked first.
 */
export function reach(
    students: EnrolledStudent[],
    schoolYearId: number | null,
    targetType: TargetType,
    targetIds: number[],
): EnrolledStudent[] {
    const inYear = students.filter((student) => student.schoolYearId === schoolYearId);

    if (targetType === 'school') {
        return inYear;
    }

    const ticked = new Set(targetIds);

    return inYear.filter((student) =>
        targetType === 'grade_levels'
            ? ticked.has(student.gradeLevelId)
            : student.sectionId !== null && ticked.has(student.sectionId),
    );
}
