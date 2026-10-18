import { router } from '@inertiajs/react';
import { Button, Modal } from '@/components/ui';

interface RemoveRoleProps {
    name: string;
    staffCount: number;
    url: string;
}

/**
 * Removing a role, behind a warning that says how many people lose it.
 * They keep every other role they hold, and each of them gets a line in
 * their history saying who removed it.
 */
export function RemoveRole({ name, staffCount, url }: RemoveRoleProps) {
    const who =
        staffCount === 0
            ? 'Nobody holds it, so nobody loses anything.'
            : `${staffCount} ${staffCount === 1 ? 'person holds' : 'people hold'} it and will lose what it allows. They keep their other roles.`;

    return (
        <>
            <Button variant="ghost-destructive" data-hs-overlay="#remove-role">
                Remove role
            </Button>

            <Modal
                id="remove-role"
                title={`Remove the ${name} role?`}
                description={who}
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay="#remove-role">
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            data-hs-overlay="#remove-role"
                            onClick={() => router.post(url)}
                        >
                            Remove role
                        </Button>
                    </>
                }
            />
        </>
    );
}
