/** A thing a school year still needs before it can take applications. */
export interface Missing {
    message: string;
    /** The screen that fixes it. */
    url: string;
}

export interface AdmissionYear {
    id: number;
    name: string;
    statusLabel: string;
    open: boolean;
    missing: Missing[];
    switchUrl: string;
}

export interface AdmissionSettings {
    privacyText: string;
    parentsPickPlan: boolean;
    /** What an approved family is told to do next; the standard text until the school changes it. */
    nextSteps: string;
}
