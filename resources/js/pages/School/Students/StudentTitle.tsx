import { router } from '@inertiajs/react';
import { Avatar, Badge, Button, type AvatarPlaceholderKind } from '@/components/ui';
import { CancelEnrollmentModal } from './CancelEnrollmentModal';
import type { YearRecord } from './types';

/**
 * The page's title line: the student's name with where they stand, colour
 * coded, and their student number right under it. On the right, the one
 * thing to do next: Enroll while they wait, Cancel enrollment once in.
 */
export function StudentTitle({
    name,
    number,
    gender,
    current,
}: {
    name: string;
    number: string;
    /** As the application gave it: Male or Female. */
    gender: string;
    /** The latest school year's record. Null for a student with none yet. */
    current: YearRecord | null;
}) {
    const cancelModal = current ? `cancel-enrollment-${current.id}` : '';

    return (
        <div className="flex flex-wrap items-start justify-between gap-4">
            <div className="flex min-w-0 items-center gap-4">
                <Avatar name={name} size="lg" placeholder={placeholderFor(gender)} />
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-foreground text-2xl font-semibold">{name}</h1>
                        {current && <Badge tone={current.statusTone}>{current.status}</Badge>}
                    </div>
                    <p className="text-muted-foreground mt-1 text-sm tabular-nums">{number}</p>
                </div>
            </div>

            {current?.enrollUrl && (
                <Button onClick={() => router.visit(current.enrollUrl as string)}>Enroll</Button>
            )}

            {current?.cancelUrl && (
                <>
                    {/* A ghost button: pulled out by its padding, so the words end on the cards' edge. */}
                    <div className="-me-3">
                        <Button variant="ghost-destructive" data-hs-overlay={`#${cancelModal}`}>
                            Cancel enrollment
                        </Button>
                    </div>
                    <CancelEnrollmentModal
                        id={cancelModal}
                        studentName={name}
                        schoolYear={current.schoolYear}
                        submitUrl={current.cancelUrl}
                    />
                </>
            )}
        </div>
    );
}

/** The drawn figure for the gender on record. Anything else falls back to the initials. */
function placeholderFor(gender: string): AvatarPlaceholderKind | null {
    return ({ Male: 'male', Female: 'female' } as const)[gender as 'Male' | 'Female'] ?? null;
}
