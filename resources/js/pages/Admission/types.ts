/**
 * What the public admission form is drawn from. The school's own form
 * (groups and fields) and what it offers (years, grade levels, plans and
 * prices) arrive separately, because the first is the school's and the
 * second follows its fee setup.
 */

export type FieldType =
    | 'text'
    | 'email'
    | 'date'
    | 'select'
    | 'checkbox'
    | 'radio'
    | 'address'
    | 'file'
    | 'school_year'
    | 'level_category'
    | 'grade_level'
    | 'student_category';

export interface FormField {
    key: string;
    label: string;
    type: FieldType;
    options: string[];
    helpText: string | null;
    width: 'full' | 'half';
    required: boolean;
    /** Shown only when another field has this value. */
    showIf: { field: string; equals: string } | null;
}

export interface FormGroup {
    key: string;
    label: string;
    fields: FormField[];
}

export interface OfferedGradeLevel {
    id: number;
    name: string;
    /** The plans complete for it, which are the only ones it offers. */
    planIds: number[];
}

export interface OfferedLevel {
    id: number;
    name: string;
    gradeLevels: OfferedGradeLevel[];
}

export interface OfferedPlan {
    id: number;
    name: string;
    payments: { id: number; name: string; dueOn: string | null }[];
}

export interface FeeRow {
    key: string;
    label: string;
    option: string | null;
    /** The size's id, sent back as the parent's pick. Null for anything without sizes. */
    optionId: number | null;
    groupKey: string;
    splitAcrossPayments: boolean;
}

/** One grade level's price list: its rows, then each row's price per plan, in centavos. */
export interface GradeLevelFees {
    rows: FeeRow[];
    prices: Record<string, Record<string, number>>;
}

export interface OpenYear {
    id: number;
    name: string;
    when: 'current' | 'upcoming';
    levels: OfferedLevel[];
    /** Empty when the school leaves the plan to staff. */
    plans: OfferedPlan[];
    fees: Record<string, GradeLevelFees>;
}

export interface Place {
    code: string;
    name: string;
}

export interface AddressAnswer {
    region: string;
    province: string;
    city: string;
    barangay: string;
    street: string;
}

/**
 * A document attached on this form: one just uploaded and held, known by its
 * token, or, on an application sent back for changes, one already sent with
 * it, known by its document id. The server only reads the token or the id.
 */
export type FileAnswer =
    | { token: string; name: string; size: number }
    | { document_id: number; name: string; size: number };

export type Answer = string | boolean | string[] | AddressAnswer | FileAnswer | null;
export type Answers = Record<string, Answer>;

/** What the form opens with when a family changes an application the school sent back. */
export interface InitialAnswers {
    answers: Answers;
    sizes: Record<string, number>;
    paymentPlanId: number | null;
}

/** The application being changed, and what the school asked for. */
export interface UpdateOf {
    reference: string;
    note: string | null;
    statusUrl: string;
}

/**
 * The same question the server asks in AdmissionForm::isShown. A rule that
 * depends on a field the form does not ask can never be met, so it is
 * ignored and the field shows as if it had none.
 */
export function isShown(field: FormField, answers: Answers, asked: Set<string>): boolean {
    if (field.showIf === null || !asked.has(field.showIf.field)) {
        return true;
    }

    const answer = answers[field.showIf.field];

    return Array.isArray(answer)
        ? answer.includes(field.showIf.equals)
        : String(answer ?? '') === field.showIf.equals;
}

/** The answer to the one field of a type, such as the school year chosen. */
export function answerOfType(groups: FormGroup[], answers: Answers, type: FieldType): string {
    const field = groups
        .flatMap((group) => group.fields)
        .find((candidate) => candidate.type === type);
    const answer = field === undefined ? null : answers[field.key];

    return typeof answer === 'string' ? answer : '';
}

export function keyOfType(groups: FormGroup[], type: FieldType): string | undefined {
    return groups.flatMap((group) => group.fields).find((field) => field.type === type)?.key;
}
