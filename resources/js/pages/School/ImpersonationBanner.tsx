import { router, usePage } from '@inertiajs/react';
import { Alert, Button } from '@/components/ui';

/**
 * Said on every school page while the Super Admin is signed in as someone,
 * so it is never forgotten that what is saved here goes under their name.
 */
export function ImpersonationBanner() {
    const { auth, impersonating } = usePage().props;

    if (!impersonating) {
        return null;
    }

    return (
        <div className="mb-4">
            <Alert tone="warning" title={`You are signed in as ${auth.user?.name ?? 'someone else'}.`}>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <span>Anything you save shows under their name.</span>
                    <Button size="sm" variant="secondary" onClick={() => router.post(impersonating.stopUrl)}>
                        Back to admin
                    </Button>
                </div>
            </Alert>
        </div>
    );
}
