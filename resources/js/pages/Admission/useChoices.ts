import type { Choice } from './answerParts';
import { answerOfType, type Answers, type FieldType, type FormGroup, type OpenYear } from './types';

/**
 * The lists the form's own fields choose from, for the answers so far:
 * the open years, then the levels of the year chosen, then the grade
 * levels of the level chosen. The same narrowing the server checks.
 */
export function useChoices(
    groups: FormGroup[],
    years: OpenYear[],
    answers: Answers,
    studentCategories: Choice[],
) {
    const year = years.find(
        (candidate) => String(candidate.id) === answerOfType(groups, answers, 'school_year'),
    );
    const level = year?.levels.find(
        (candidate) => String(candidate.id) === answerOfType(groups, answers, 'level_category'),
    );
    const gradeLevel = level?.gradeLevels.find(
        (candidate) => String(candidate.id) === answerOfType(groups, answers, 'grade_level'),
    );

    const lists: Partial<Record<FieldType, Choice[]>> = {
        school_year: years.map((candidate) => ({
            value: String(candidate.id),
            label: `${candidate.name} (${candidate.when === 'current' ? 'current school year' : 'upcoming school year'})`,
        })),
        level_category: (year?.levels ?? []).map((candidate) => ({
            value: String(candidate.id),
            label: candidate.name,
        })),
        grade_level: (level?.gradeLevels ?? []).map((candidate) => ({
            value: String(candidate.id),
            label: candidate.name,
        })),
        student_category: studentCategories,
    };

    return {
        year,
        gradeLevel,
        choicesFor: (type: FieldType) => lists[type],
    };
}
