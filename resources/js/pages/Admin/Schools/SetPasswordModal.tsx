import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';
import { Button, Field, Modal, PasswordInput, closeOverlay } from '@/components/ui';
import type { SchoolUser } from './SchoolUsersTable';

export const SET_PASSWORD_MODAL = 'set-user-password';

/**
 * A new password for someone who has already joined, typed twice.
 *
 * Closed only once the server has taken it, so a weak or mismatched password
 * leaves the box open with the reason on show.
 */
export function SetPasswordModal({ user }: { user: SchoolUser | null }) {
    const form = useForm({ password: '', password_confirmation: '' });

    // A fresh box for each person, never the last one's half-typed password.
    useEffect(() => {
        form.reset();
        form.clearErrors();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [user?.id]);

    const submit = () => {
        if (!user?.passwordUrl) {
            return;
        }

        form.put(user.passwordUrl, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                closeOverlay(SET_PASSWORD_MODAL);
            },
        });
    };

    return (
        <Modal
            id={SET_PASSWORD_MODAL}
            title={`Set a password for ${user?.name ?? ''}`}
            description="Their old password stops working. Tell them the new one yourself; no email is sent."
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${SET_PASSWORD_MODAL}`}>
                        Cancel
                    </Button>
                    <Button loading={form.processing} onClick={submit}>
                        Set password
                    </Button>
                </>
            }
        >
            <div className="space-y-4">
                <Field label="New password" htmlFor="new-password" error={form.errors.password} required>
                    <PasswordInput
                        id="new-password"
                        autoComplete="new-password"
                        value={form.data.password}
                        hasError={Boolean(form.errors.password)}
                        onChange={(event) => form.setData('password', event.target.value)}
                    />
                </Field>

                <Field label="Type it again" htmlFor="new-password-confirmation" required>
                    <PasswordInput
                        id="new-password-confirmation"
                        autoComplete="new-password"
                        value={form.data.password_confirmation}
                        onChange={(event) => form.setData('password_confirmation', event.target.value)}
                    />
                </Field>
            </div>
        </Modal>
    );
}
