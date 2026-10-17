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

declare module '@inertiajs/core' {
    interface PageProps {
        auth: {
            user: AuthUser | null;
        };
    }
}

export {};
