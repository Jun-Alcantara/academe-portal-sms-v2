/**
 * The admission form as the builder edits it: every group and every
 * question, on or off. The same shape the server keeps a draft in, and
 * checks in FormPicture.
 */

export interface PictureField {
    key: string;
    label: string;
    type: string;
    options: string[];
    helpText: string;
    width: 'full' | 'half';
    required: boolean;
    enabled: boolean;
    /** Always asked and always required. */
    system: boolean;
    /** Added by the school, so it can be removed. */
    custom: boolean;
    showIf: { field: string; equals: string } | null;
}

export interface PictureGroup {
    key: string;
    label: string;
    /** Added by the school, so it can be removed. */
    custom: boolean;
    fields: PictureField[];
}

export interface Choice {
    value: string;
    label: string;
}

/**
 * The group no school may change ("Applying for"): its name, its four
 * questions and its place, first. The server refuses any change to it.
 */
export const LOCKED_GROUP = 'system';

/** How each kind of question reads in the builder. */
export const TYPE_LABELS: Record<string, string> = {
    text: 'Short answer',
    email: 'Email address',
    date: 'Date',
    select: 'Drop-down',
    radio: 'One of several',
    checkbox: 'Tick boxes',
    address: 'Address',
    file: 'File upload',
    school_year: 'School year',
    level_category: 'Level',
    grade_level: 'Grade level',
    student_category: 'Student category',
};

/** Kinds of question whose answer is one of a list, which a rule can depend on. */
const RULE_TARGETS = ['select', 'radio', 'checkbox', 'student_category'];

/** Kinds of question whose choices are typed by the school. */
export const TYPED_CHOICES = ['select', 'radio', 'checkbox'];

/** Twelve letters or digits, for a key the server accepts as new. */
function randomPart(): string {
    const letters = 'abcdefghijklmnopqrstuvwxyz0123456789';

    return Array.from(crypto.getRandomValues(new Uint8Array(12)))
        .map((byte) => letters[byte % letters.length])
        .join('');
}

/** A new group, empty, with a key made the same way as a new question's. */
export function newGroup(): PictureGroup {
    return { key: `group_${randomPart()}`, label: '', custom: true, fields: [] };
}

/**
 * A new question. Its key is made here, in the shape the server accepts
 * for one, so another question can depend on it before it is ever saved.
 */
export function newField(): PictureField {
    return {
        key: `custom_${randomPart()}`,
        label: '',
        type: 'text',
        options: [],
        helpText: '',
        width: 'half',
        required: false,
        enabled: true,
        system: false,
        custom: true,
        showIf: null,
    };
}

/** "Yes, No , Maybe" as the list the server keeps. */
export function splitOptions(text: string): string[] {
    return text
        .split(',')
        .map((option) => option.trim())
        .filter((option) => option !== '');
}

/** Every question another can depend on, other than itself. */
export function ruleTargets(groups: PictureGroup[], self: string): PictureField[] {
    return groups
        .flatMap((group) => group.fields)
        .filter((field) => field.key !== self && RULE_TARGETS.includes(field.type));
}

/** The choices of a question a rule depends on. */
export function choicesOf(field: PictureField | undefined, studentCategories: Choice[]): Choice[] {
    if (field === undefined) {
        return [];
    }

    return field.type === 'student_category'
        ? studentCategories
        : field.options.map((option) => ({ value: option, label: option }));
}

/** A question whose rule depends on one the form does not ask: the rule can never be met. */
export function hasDeadRule(field: PictureField, groups: PictureGroup[]): boolean {
    if (field.showIf === null) {
        return false;
    }

    const target = groups
        .flatMap((group) => group.fields)
        .find((candidate) => candidate.key === field.showIf?.field);

    return target === undefined || !(target.enabled || target.system);
}
