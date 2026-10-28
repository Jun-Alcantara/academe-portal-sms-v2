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
    guardianName: string;
    guardianEmail: string;
    submittedOn: string;
    /** When the family last sent it again after it was sent back; null if never. */
    resubmittedOn: string | null;
}

/** Whose move it is while the application is undecided, said plainly. */
export interface NextStep {
    waitingOn: 'staff' | 'family';
    text: string;
}

/** What staff can do from where the application stands. */
export type ApplicantAction = 'approve' | 'send_back' | 'waitlist' | 'decline';

/** One answer the family changed, in words, as it read at the time. */
export interface AnswerChange {
    label: string;
    before: string | null;
    after: string | null;
}

/** One step of the back and forth between the family and the school. */
export interface HistoryEntry {
    id: number;
    kind: 'sent' | 'sent_back' | 'waitlisted' | 'changed' | 'approved' | 'declined';
    title: string;
    actor: string;
    at: string;
    note: string | null;
    noteLabel: string;
    /** On a family change: what changed. Null where that was never recorded. */
    changes: AnswerChange[] | null;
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
    key: string;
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
