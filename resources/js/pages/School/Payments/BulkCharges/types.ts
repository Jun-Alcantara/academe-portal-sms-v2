/** Who a bulk charge goes to: everyone, chosen grade levels, or chosen sections. */
export type TargetType = 'school' | 'grade_levels' | 'sections';

/** One bulk charge in the list, newest first. */
export interface BulkChargeRow {
    id: number;
    label: string;
    schoolYear: string;
    amount: number;
    dueOn: string;
    /** "Whole school", "Grade 5, Grade 6" or "Grade 5 · Rizal, …". */
    target: string;
    /** How many students it is charged to now, leaving out removed shares. */
    charged: number;
    createdBy: string;
    createdOn: string;
    url: string;
}

export interface FeeItemChoice {
    id: number;
    name: string;
    /** Sizes, in the school's order; empty when the item has none. */
    options: { id: number; name: string; price: number }[];
}

export interface Named {
    id: number;
    name: string;
}

export interface SectionChoice extends Named {
    gradeLevelId: number;
    schoolYearId: number;
}

/** A student Enrolled in a year that takes changes. The id is their yearly record's. */
export interface EnrolledStudent {
    id: number;
    name: string;
    number: string | null;
    schoolYearId: number;
    gradeLevelId: number;
    sectionId: number | null;
    gradeLevel: string;
    section: string | null;
}

/** What the create form sends. Money in centavos, dates as Y-m-d. */
export interface BulkChargeForm {
    school_year_id: number | null;
    fee_item_id: number | null;
    fee_item_option_id: number | null;
    amount: number | null;
    due_on: string;
    target_type: TargetType;
    target_ids: number[];
    student_year_ids: number[];
}

/** A student on a bulk charge's own page, and where they stand with it. */
export interface BulkChargeStudent {
    id: number;
    name: string;
    number: string | null;
    gradeLevel: string;
    section: string | null;
    state: 'charged' | 'removed' | 'not_charged';
    paid: number;
    chargeUrl: string;
}

/** Enough of a student to put a tick box beside. */
export type CheckableStudent = Pick<
    EnrolledStudent,
    'id' | 'name' | 'number' | 'gradeLevel' | 'section'
>;
