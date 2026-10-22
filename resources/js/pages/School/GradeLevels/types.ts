/** One grade level in use, as the Grade levels screen reads it. */
export interface GradeLevelProp {
    id: number;
    name: string;
    /** Its place in the whole order, 1 to n across every group. */
    number: number;
}

/** One grade level group in use, with its levels in order. */
export interface GroupProp {
    id: number;
    name: string;
    term_set_id: number | null;
    /**
     * The term set this group started the running year on, or null with no
     * running year. A change made on this screen leaves the running year on
     * this one.
     */
    running_term_set_id: number | null;
    grade_levels: GradeLevelProp[];
}

export interface TermSetOption {
    id: number;
    name: string;
}
