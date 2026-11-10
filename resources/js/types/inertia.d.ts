/**
 * Props every page gets, shared from the server on every request.
 *
 * Declared against Inertia's own `PageProps` so `usePage()` is typed without
 * each page restating the shape. Anything added to the shared data on the
 * server belongs here too, or the pages reading it are guessing.
 */

/** The signed-in person, or null when nobody is. Only what a screen draws. */
export interface AuthUser {
    name: string;
    email: string;
}

/** The school whose address this is, or null on the Super Admin's. */
export interface CurrentSchool {
    name: string;
    logoUrl: string;
    status: string;
    /**
     * What the side menu offers this person, in order. Null while setup is
     * unfinished. Only items they are allowed to open are sent.
     */
    menu: SchoolMenuItem[] | null;
}

/** One menu entry. The address is built from a named route on the server. */
export interface SchoolMenuItem {
    key:
        | 'dashboard'
        | 'school_years'
        | 'grade_levels'
        | 'sections'
        | 'fees.items'
        | 'fees.plans'
        | 'fees.schedule'
        | 'fees.discounts'
        | 'settings.payment'
        | 'settings.payment_categories'
        | 'payments.collect'
        | 'payments.charges'
        | 'payments.bulk_charges'
        | 'payments'
        | 'applicants'
        | 'admission.settings'
        | 'students'
        | 'staff'
        | 'roles';
    href: string;
}

declare module '@inertiajs/core' {
    interface PageProps {
        auth: {
            user: AuthUser | null;
        };
        school: CurrentSchool | null;
        /** Set while the Super Admin is signed in as someone at this school. */
        impersonating: { stopUrl: string } | null;
        flash: {
            status: string | null;
            warning: string | null;
            /** New for every message, so a repeat still shows. */
            id: string | null;
        };
    }
}

export {};
