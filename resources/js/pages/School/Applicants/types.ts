import type { StatusTone } from '@/components/ui';

/** One application, as the review page shows it. */
export interface ApplicationSummary {
    id: number;
    reference: string;
    studentName: string;
    status: string;
    statusTone: StatusTone;
    gradeLevel: string;
    schoolYear: string;
    category: string;
    /** Null when the school leaves the plan to staff at enrollment. */
    plan: string | null;
    /** The sizes the parent picked, such as which uniform. Empty when staff pick them at enrollment. */
    sizes: { item: string; size: string }[];
    guardianName: string;
    guardianEmail: string;
    submittedOn: string;
    /** When the family last sent it again after it was sent back; null if never. */
    resubmittedOn: string | null;
}

/** The latest note sent to the family before a decision. */
export interface StaffNote {
    /** Where the application stands now: still with the family, waiting for a seat, or sent again. */
    status: 'needs_changes' | 'waiting_list' | 'submitted';
    text: string | null;
    by: string;
    on: string;
}

/** One question and what the parent answered, as text or as a file to open. */
export interface AnswerRow {
    key: string;
    label: string;
    value: string | null;
    document: { name: string; url: string } | null;
    /** A file question, whether or not a file was sent for it. */
    isFile: boolean;
}

export interface AnswerGroup {
    label: string;
    answers: AnswerRow[];
}

/** Who decided, when, and why for a decline. Decided once, never changed. */
export interface Decision {
    status: 'approved' | 'declined';
    by: string;
    on: string;
    reason: string | null;
}

/** Another application this year for a student with the same name and birthdate. */
export interface Lookalike {
    reference: string;
    status: string;
    url: string;
}

/** The student an approval made. Of each guardian, only who they are and how to reach them. */
export interface ApprovedStudent {
    number: string;
    numberUrl: string;
    guardians: {
        id: number;
        name: string;
        email: string;
        relationship: string | null;
        /** False until they have chosen a password from their invite. */
        joined: boolean;
    }[];
}
