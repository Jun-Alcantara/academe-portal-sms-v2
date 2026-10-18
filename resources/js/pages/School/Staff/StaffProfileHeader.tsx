import { router, useForm } from '@inertiajs/react';
import { AvatarPicker, Button } from '@/components/ui';
import { StaffStatusBadge } from './StaffStatusBadge';
import type { StaffRow } from './types';

interface StaffProfileHeaderProps {
    staff: StaffRow;
    /** False when this person is beyond the reach of whoever is looking. */
    editable: boolean;
    submitUrl: string;
    removeUrl: string;
}

/**
 * Who this page is about: their picture, their name, their email, and where
 * their account stands.
 *
 * The picture is its own small form rather than part of Details, because it
 * is chosen by clicking the picture itself — there is nothing to type, and
 * nothing to read back. Choosing one shows it straight away and offers to
 * save it; nothing reaches the server until that is pressed.
 */
export function StaffProfileHeader({
    staff,
    editable,
    submitUrl,
    removeUrl,
}: StaffProfileHeaderProps) {
    const form = useForm<{ avatar: File | null }>({ avatar: null });

    const save = () =>
        form.post(submitUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset('avatar'),
        });

    return (
        <div className="mt-3 flex flex-wrap items-center gap-5">
            <AvatarPicker
                name={staff.name}
                currentUrl={staff.avatarUrl}
                file={form.data.avatar}
                onChange={(file) => form.setData('avatar', file)}
                readOnly={!editable}
            />

            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-foreground text-xl font-semibold">{staff.name}</h1>
                    <StaffStatusBadge staff={staff} />
                </div>

                <p className="text-muted-foreground mt-1 text-sm">{staff.email}</p>

                {form.errors.avatar && (
                    <p className="text-destructive mt-2 text-sm">{form.errors.avatar}</p>
                )}

                {editable && (
                    <div className="mt-3 flex flex-wrap items-center gap-2">
                        {form.data.avatar === null ? (
                            <PictureHint staff={staff} removeUrl={removeUrl} />
                        ) : (
                            <>
                                <Button size="sm" loading={form.processing} onClick={save}>
                                    Save picture
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => form.setData('avatar', null)}
                                >
                                    Undo
                                </Button>
                            </>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}

/**
 * What to do when no new picture has been chosen: take the current one away,
 * or — when there is none — a word on how to add one, since a circle of
 * initials does not look like something you can click.
 */
function PictureHint({ staff, removeUrl }: { staff: StaffRow; removeUrl: string }) {
    if (staff.avatarUrl === null) {
        return (
            <p className="text-muted-foreground text-xs">
                Click the circle to add a picture, or drop one on it. Without one, their initials
                are shown.
            </p>
        );
    }

    return (
        <Button
            variant="ghost"
            size="sm"
            onClick={() => router.post(removeUrl, {}, { preserveScroll: true })}
        >
            Remove picture
        </Button>
    );
}
