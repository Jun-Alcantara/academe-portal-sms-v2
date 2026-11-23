import { router, usePage } from '@inertiajs/react';
import { WarningStrip } from '@/components/ui';

/**
 * Said across the top of every school page while the Super Admin is signed
 * in as someone, so it is never forgotten that what is saved here goes
 * under their name.
 */
export function ImpersonationBanner() {
    const { auth, impersonating } = usePage().props;

    if (!impersonating) {
        return null;
    }

    return (
        <WarningStrip action={{ label: 'Back to admin', onClick: () => router.post(impersonating.stopUrl) }}>
            You are signed in as <strong>{auth.user?.name ?? 'someone else'}</strong>. Anything you save
            shows under their name.
        </WarningStrip>
    );
}
